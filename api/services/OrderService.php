<?php

namespace Services;

use Models\Orders;
use Models\Holdings;
use Models\Deliveries;
use Services\PriceService;
use Services\WalletService;
use Services\VaultService;
use Services\DeliveryService;
use Services\StorageMovementService;
use DBMoneyFormat;

class OrderService
{
    private $priceService;
    private $walletService;
    private $vaultService;
    private $deliveryService;
    private $storageMovementService;

    public function __construct()
    {
        $this->priceService               = new PriceService();
        $this->walletService              = new WalletService();
        $this->vaultService               = new VaultService();
        $this->deliveryService            = new DeliveryService();
        $this->storageMovementService     = new StorageMovementService();
    }

    /**
     * Create a buy order for gold or other product
     *
     * @param array $data
     *   - userid (int)
     *   - priceid (int) – public price ID
     *   - quantity (float) – e.g., 5.0 grams
     *   - payment_method (string) – 'wallet', 'card', 'bank'
     *   - delivery_required (bool)
     *   - delivery_address_id (int, optional)
     *   - productfk (int) – which product is being bought
     *
     * @return Orders|false
     */
    public function createBuyOrder(array $data)
    {
        $userid = (int)$data['userid'];
        $priceid = (int)$data['priceid'];
        $quantity = (float)$data['quantity'];
        $paymentMethod = $data['payment_method'];
        $deliveryRequired = !empty($data['delivery_required']);
        $deliveryAddressId = $data['delivery_address_id'] ?? null;
        $productfk = (int)$data['productfk'];

        // 1. Validate price exists and is active
        $price = $this->priceService->getById($priceid);
        if (!$price) {
            error_log("Invalid priceid: $priceid");
            return false;
        }

        // 2. Calculate final price with markup
        $baseRate = $price->ratevalue; // e.g., 65000 (USD per oz)
        $markupBuy = (float)$price->markupbuy; // e.g., "2.5"
        $finalRate = $baseRate + ($baseRate * $markupBuy / 100); // 66625

        // 3. Total amount in smallest unit (×1000)
        $totalAmount = $finalRate * $quantity;
        $totalInThousandths = DBMoneyFormat::toDB($totalAmount, $price->currency);

        // 4. Deduct from user's wallet/card/bank
        if (!$this->walletService->debit($userid, $totalInThousandths, $paymentMethod)) {
            error_log("Payment failed for user $userid");
            return false;
        }

        // 5. Create Order record
        $order = new Orders();
        $order->orderid = $this->generateOrderId(); // e.g., ORD-202509-0001
        $order->userid = $userid;
        $order->productfk = $productfk;
        $order->type = Orders::TYPE_BUY;
        $order->quantity = $quantity;
        $order->priceid = $priceid;
        $order->total_amount = $totalInThousandths;
        $order->currency = $price->currency;
        $order->paymentmethod = $paymentMethod;
        $order->deliveryrequired = $deliveryRequired ? 1 : 0;
        $order->status = Orders::STATUS_COMPLETED;
        $order->createdat = date('Y-m-d H:i:s');
        $order->updatedat = date('Y-m-d H:i:s');

        if (!$order->save()) {
            error_log("Order save failed: " . implode(', ', $order->getMessages()));
            return false;
        }

        // 6. Allocate stock: Vault or Delivery
        if ($deliveryRequired) {
            // → Will be shipped to user's house
            $this->deliveryService->initiateFromOrder($order, $deliveryAddressId);
        } else {
            // → Store in vault under user's name
            $holding = $this->vaultService->allocateToUser($order, $userid, $productfk, $quantity);
            if ($holding) {
                // Log movement: market → vault
                $this->storageMovementService->logDeposit($order->ai, $userid, $productfk, $holding->ai, $quantity);
            }
        }

        return $order;
    }

    /**
     * Generate order ID
     * Format: ORD-2XXXX
     */
    private function generateOrderId(): string
    {
        $prefix = 'ORD-' . date('Ym');
        $counter = rand(2000000000, 2999999999);
        return $prefix . '-' . $counter;
    }
}