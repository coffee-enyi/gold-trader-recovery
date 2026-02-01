<?php

namespace Services;

use Models\Products;
use Models\Holdings;
use Models\HoldingCharges;
use Phalcon\Di\Di;

class AssetService
{
    /**
     * Get all active products with prices
     */
    public function getProducts(): array
    {
        $di = Di::getDefault();
        $priceService = $di->getShared('priceService');

        $product = Products::findFirst(['conditions' => 'activekey = 1']);
        if (!$product) {
            return ['success' => false, 'message' => 'No active product'];
        }

        $priceResult = $priceService->getCurrentBuySellPrices($product->ai, 'NGN');
        if (!$priceResult['success']) {
            return ['success' => false, 'message' => 'Price unavailable'];
        }

        $buyPrice = \Models\DBMoneyFormat::fromDB($priceResult['buy'], 'NGN');
        $sellPrice = \Models\DBMoneyFormat::fromDB($priceResult['sell'], 'NGN');

        return [
            'success' => true,
            'data' => [
                'products' => [[
                    'productid' => $product->productid,
                    'name' => $product->shortname,
                    'shortname' => $product->shortname,
                    'symbolCode' => $product->symbolcode,
                    'unit' => $product->unit,
                    'purity' => $product->purity,
                    'minBuyQuantity' => $product->minorderquantity,
                    'maxBuyQuantity' => $product->maxorderquantity,
                    'certification' => $product->certification,
                    'price' => [
                        ['currency' => 'NGN', 'buy' => $buyPrice, 'sell' => $sellPrice]
                    ],
                    'media' => json_decode($product->mediajson, true) ?: []
                ]]
            ]
        ];
    }

    /**
     * Get locked buy price quote
     */
    public function getBuyQuote(int $userid, int $productid, string $currency): array
    {
        $di = Di::getDefault();
        $priceService = $di->getShared('priceService');
        $walletService = $di->getShared('walletService');

        $product = Products::findFirst(['productid = ?0', 'bind' => [$productid]]);
        if (!$product) {
            return ['success' => false, 'message' => 'Product not found'];
        }

        $priceResult = $priceService->getCurrentBuyPriceWithId($product->ai, $currency);
        if (!$priceResult['success']) {
            return ['success' => false, 'message' => 'Price unavailable'];
        }

        $pricePerUnit = \Models\DBMoneyFormat::fromDB($priceResult['price'], $currency);
        $lockedAt = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', strtotime('+30 minutes'));

        // Save active quote in UserProperties
        $this->saveActiveBuyQuote($userid, [
            'priceid' => $priceResult['priceid'],
            'productid' => $productid,
            'currency' => $currency,
            'price_per_unit' => $pricePerUnit,
            'locked_at' => $lockedAt,
            'expires_at' => $expiresAt
        ]);

        $walletBalance = $walletService->getBalanceForCurrency($userid, $currency);

        return [
            'success' => true,
            'data' => [
                'quote' => [
                    'priceid' => $priceResult['priceid'],
                    'productid' => $productid,
                    'productName' => $product->shortname,
                    'unit' => $product->unit,
                    'currency' => $currency,
                    'pricePerUnit' => $pricePerUnit,
                    'validUntil' => $expiresAt,
                    'ttlSeconds' => 1800,
                    'charges' => $this->calculateFeeCharges($pricePerUnit, $currency)
                ],
                'wallet' => [
                    'currency' => $currency,
                    'balance' => $walletBalance
                ]
            ],
            'message' => 'Price locked for 30 minutes'
        ];
    }

    /**
     * Buy gold/silver
     */
    public function buy(
        int $userid,
        int $productid,
        float $quantity,
        string $currency,
        ?int $priceid,
        bool $deliveryRequested,
        ?string $deliveryAddressId,
        ?array $deliveryAddress
    ): array {
        $di = Di::getDefault();
        $priceService = $di->getShared('priceService');
        $walletService = $di->getShared('walletService');
        $holdingService = $di->getShared('holdingService');
        $vaultStockService = $di->getShared('vaultStockService');
        $holdingMovementService = $di->getShared('holdingMovementService');
        $deliveryService = $di->getShared('deliveryService');

        // Resolve price (locked or current)
        $finalPrice = $this->resolveBuyPrice($userid, $productid, $currency, $priceid);
        if (!$finalPrice['success']) {
            return $finalPrice;
        }

        $totalAmount = $quantity * $finalPrice['pricePerUnit'];

        // Debit wallet
        $takeResult = $walletService->takeAmount(
            userid: $userid,
            amount: $totalAmount,
            reason: "Buy {$quantity}g of gold",
            reftype: 'order',
            refid: "ORD-" . $this->generateOrderId()
        );

        if (!$takeResult['success']) {
            return $takeResult;
        }

        // Create holding
        $holdingResult = $holdingService->createHolding(
            userid: $userid,
            productid: $productid,
            quantity: $quantity,
            acquisitionValue: $totalAmount,
            currency: $currency,
            orderId: "ORD-" . $this->generateOrderId()
        );

        if (!$holdingResult['success']) {
            // Log and alert — payment succeeded but holding failed
            error_log("Buy failed after debit: user={$userid}, amount={$totalAmount}");
            return ['success' => false, 'message' => 'Purchase failed after payment. Contact support.'];
        }

        $holding = $holdingResult['holding'];

        // Move stock: +5g to GIP (INTAKE_VAULT = 999)
        $vaultStockService->adjustStock(
            vaultfk: 999,
            productfk: $productid,
            quantity: $quantity,
            movementType: \Services\VaultStockService::MOVEMENTTYPE_HOLDING_CREATE
        );

        // Log movement
        $holdingMovementService->log(
            action: 'allocated_to_pool',
            source: null,
            destination: 'vault_999',
            holdingfk: $holding->ai,
            quantity: $quantity,
            reference: "ORD-{$holding->holdingid}",
            status: 'confirmed'
        );

        // Handle delivery if requested
        if ($deliveryRequested) {
            $deliveryService->requestDelivery(
                userid: $userid,
                holdingid: $holding->holdingid,
                quantity: $quantity,
                deliveryAddressId: $deliveryAddressId,
                deliveryAddress: $deliveryAddress,
                insurance: true
            );
        }

        return [
            'success' => true,
            'data' => [
                'order' => [
                    'orderid' => "ORD-{$holding->holdingid}",
                    'productid' => $productid,
                    'productName' => 'Gold',
                    'quantity' => $quantity,
                    'totalAmount' => ['currency' => $currency, 'amount' => $totalAmount],
                    'priceUsed' => $finalPrice['pricePerUnit'],
                    'priceidUsed' => $finalPrice['priceid'],
                    'priceLocked' => $finalPrice['usedLocked']
                ],
                'wallet' => [
                    'currency' => $currency,
                    'newBalance' => $walletService->getBalanceForCurrency($userid, $currency)
                ]
            ],
            'message' => 'Purchase successful'
        ];
    }

    // Helper: Save active quote in UserProperties
    private function saveActiveBuyQuote(int $userid, array $quote): bool
    {
        $props = \Models\UserProperties::findFirst(['ai' => $userid]);
        if (!$props) return false;

        $json = $this->getOtherProperties($props);
        $json['activeBuyQuote'] = $quote;
        $props->otherpropertiesjson = json_encode($json);
        return $props->save();
    }

    // Helper: Resolve price from quote or current
    private function resolveBuyPrice(int $userid, int $productid, string $currency, ?int $clientPriceid): array
    {
        $props = \Models\UserProperties::findFirst(['ai' => $userid]);
        $json = $props ? $this->getOtherProperties($props) : [];
        $activeQuote = $json['activeBuyQuote'] ?? null;

        $now = new \DateTime('now', new \DateTimeZone('UTC'));

        if ($activeQuote &&
            $activeQuote['productid'] == $productid &&
            $activeQuote['currency'] == $currency &&
            $clientPriceid == $activeQuote['priceid']) {

            $expiresAt = new \DateTime($activeQuote['expires_at'], new \DateTimeZone('UTC'));
            if ($now <= $expiresAt) {
                return [
                    'success' => true,
                    'pricePerUnit' => $activeQuote['price_per_unit'],
                    'priceid' => $activeQuote['priceid'],
                    'usedLocked' => true
                ];
            }
        }

        // Fallback to current price
        $di = \Phalcon\Di::getDefault();
        $priceService = $di->getShared('priceService');
        $result = $priceService->getCurrentBuyPriceWithId($productid, $currency);

        if (!$result['success']) {
            return ['success' => false, 'message' => 'Could not get current price'];
        }

        return [
            'success' => true,
            'pricePerUnit' => \Models\DBMoneyFormat::fromDB($result['price'], $currency),
            'priceid' => $result['priceid'],
            'usedLocked' => false
        ];
    }

    private function generateOrderId(): string
    {
        return rand(1000000, 9999999);
    }

    private function calculateFeeCharges(float $pricePerUnit, string $currency): array
    {
        $product = \Models\Products::findFirst(['activekey = 1']);
        $rules = json_decode($product->propertiesjson, true)['fee_rules'] ?? [];

        $charges = [];
        foreach ($rules as $rule) {
            if (!empty($rule['active'])) {
                $amount = $pricePerUnit * ($rule['rate'] / 100);
                $charges[] = [
                    'type' => $rule['type'],
                    'rate' => $rule['rate'],
                    'amount' => round($amount, 2),
                    'currency' => $currency
                ];
            }
        }
        return $charges;
    }

    private function getOtherProperties($props): array
    {
        return $props->otherpropertiesjson ? json_decode($props->otherpropertiesjson, true) : [];
    }
}