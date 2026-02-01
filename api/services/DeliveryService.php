<?php

namespace Services;

use Models\Deliveries;
use Models\DeliveryItems;
use Models\Holdings;
use Models\Traxns;
//use AaService;

class DeliveryService extends AaService
{
    /**
     * Request a vault withdrawal (multi-holding, FIFO)
     */
    public function requestVaultWithdrawal(int $userid, int $productfk, float $quantity, string $type, array $address): array
    {
        $db = $this->db;
        $db->begin();

        try {
            // Validate address
            if (empty($address['fullName']) || empty($address['street']) || empty($address['city']) || empty($address['countryCode'])) {
                throw new \Exception("Incomplete address provided");
            }

            // Calculate accrued charges + delivery fee
            $accruedChargesThousandths = $this->calculateAccruedChargesForProduct($userid, $productfk, $quantity);
            $deliveryFeeThousandths = DBMoneyFormat::toDB(50.00, 'AED'); // Configurable
            $totalDeductThousandths = $accruedChargesThousandths + $deliveryFeeThousandths;

            // Deduct from wallet
            if ($totalDeductThousandths > 0) {
                $this->walletService->takeAmount(
                    userid: $userid,
                    amount: DBMoneyFormat::fromDBasNumeric($totalDeductThousandths, 'AED'),
                    reason: "Delivery charges: {$quantity}g",
                    reftype: "DELIVERY_FEE",
                    refid: "DLV-FEE-" . $this->randno(6),
                    currency: 'AED'
                );
            }

            // Deduct from vault stock
            if (!$this->vaultService->releaseReserved($userid, $productfk, $quantity)) {
                throw new \Exception("Failed to release vault stock");
            }

            // Generate delivery ID
            $deliveryId = Deliveries::generateDeliveryId();

            // Create delivery record
            $delivery = new Deliveries();
            $delivery->deliveryid = $deliveryId;
            $delivery->orderid = 0;
            $delivery->userid = $userid;
            $delivery->holdingid = 0;
            $delivery->detailsjson = json_encode($address);
            $delivery->status = Deliveries::STATUS_PENDING;
            $delivery->estimateddays = 3;
            $delivery->createdat = $this->nowtime();
            $delivery->updatedat = $this->nowtime();

            if (!$delivery->save()) {
                throw new \Exception("Failed to create delivery: " . implode(', ', $delivery->getMessages()));
            }

            // Close/reduce holdings (FIFO) AND create delivery_items
            $result = Holdings::sellFromUser(
                userid: $userid,
                productId: $productfk,
                quantity: $quantity,
                ppu: 0.0,
                deliveryId: $deliveryId
            );

            if (!$result['success']) {
                throw new \Exception($result['message']);
            }

            // Log movements: vault → delivery
            foreach ($result['soldFrom'] ?? [] as $item) {
                $this->storageMovementService->logWithdraw(
                    orderfk: 0,
                    userid: $userid,
                    productfk: $productfk,
                    holdingfk: $item['holdingId'],
                    sourcetype: 'vault',
                    destinationtype: 'delivery',
                    quantity: $item['quantitySold'],
                    amount: $item['acquisitionValue'],
                    currency: 'AED'
                );
            }

            // Create traxn for fees
            if ($totalDeductThousandths > 0) {
                $trxn = new Traxns();
                $trxn->userid = $userid;
                $trxn->amount = $totalDeductThousandths;
                $trxn->currency = 'AED';
                $trxn->sourcetype = Traxns::TYPE_DELIVERY;
                $trxn->sourceid = $deliveryId;
                $trxn->desttype = Traxns::TYPE_FEE;
                $trxn->status = Traxns::STATUS_COMPLETED;
                $trxn->reason = "Delivery & accrued charges";
                $trxn->createdat = $this->nowtime();
                $trxn->updatedat = $this->nowtime();

                if (!$trxn->save()) {
                    throw new \Exception("Failed to create traxn");
                }
            }

            $db->commit();

            return [
                'deliveryId' => $deliveryId,
                'totalQuantity' => $quantity,
                'chargesPaid' => DBMoneyFormat::fromDBasNumeric($totalDeductThousandths, 'AED'),
                'message' => 'Delivery request submitted'
            ];
        } catch (\Exception $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Initiate direct delivery on purchase
     */
    public function initiateDirectDelivery($order, $holding, array $address): ?array
    {
        $db = $this->db;
        $db->begin();

        try {
            // Validate address
            if (empty($address['fullName']) || empty($address['street']) || empty($address['city']) || empty($address['countryCode'])) {
                throw new \Exception("Incomplete address provided");
            }

            // Mark holding as released
            $holding->status = Holdings::STATUS_RELEASED;
            $holding->updatedat = $this->nowtime();
            $holding->save();

            // Log movement: transfer out
            $this->storageMovementService->logTransfer(
                userid: $order->userid,
                productfk: $order->productfk,
                holdingfk: $holding->ai,
                quantity: $order->quantity,
                action: \Models\HoldingMovements::ACTION_TRANSFER_OUT
            );

            // Deduct from vault
            if (!$this->vaultService->releaseReserved($order->userid, $order->productfk, $order->quantity)) {
                throw new \Exception("Failed to release vault stock");
            }

            // Create delivery
            $deliveryId = Deliveries::generateDeliveryId();
            $delivery = new Deliveries();
            $delivery->deliveryid = $deliveryId;
            $delivery->orderid = $order->orderid;
            $delivery->userid = $order->userid;
            $delivery->holdingid = $holding->holdingid;
            $delivery->detailsjson = json_encode($address);
            $delivery->status = Deliveries::STATUS_PENDING;
            $delivery->estimateddays = 3;
            $delivery->createdat = $this->nowtime();
            $delivery->updatedat = $this->nowtime();

            if (!$delivery->save()) {
                throw new \Exception("Failed to create delivery");
            }

            // Create delivery item
            $di = new DeliveryItems();
            $di->deliveryid = $deliveryId;
            $di->holdingid = $holding->holdingid;
            $di->productid = $order->productfk;
            $di->quantity = $order->quantity;
            $di->vaultfk = $holding->vaultfk;
            $di->status = DeliveryItems::STATUS_ACTIVE;
            $di->createdat = $this->nowtime();
            $di->updatedat = $this->nowtime();

            if (!$di->save()) {
                throw new \Exception("Failed to save delivery item");
            }

            // Create traxn for delivery fee
            $deliveryFee = 50.00;
            $feeThousandths = DBMoneyFormat::toDB($deliveryFee, 'AED');

            $trxn = new Traxns();
            $trxn->userid = $order->userid;
            $trxn->amount = $feeThousandths;
            $trxn->currency = 'AED';
            $trxn->sourcetype = Traxns::TYPE_DELIVERY;
            $trxn->sourceid = $deliveryId;
            $trxn->desttype = Traxns::TYPE_FEE;
            $trxn->status = Traxns::STATUS_COMPLETED;
            $trxn->reason = "Direct delivery fee";
            $trxn->createdat = $this->nowtime();
            $trxn->updatedat = $this->nowtime();

            if (!$trxn->save()) {
                throw new \Exception("Failed to create traxn");
            }

            $db->commit();

            return [
                'deliveryId' => $deliveryId,
                'message' => 'Direct delivery initiated'
            ];
        } catch (\Exception $e) {
            $db->rollback();
            error_log("Direct delivery failed: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Mark delivery as shipped
     */
    public function markAsShipped(int $deliveryId, string $trackingCode): bool
    {
        $delivery = Deliveries::findFirst(['deliveryid = ?0', 'bind' => [$deliveryId]]);
        if (!$delivery || $delivery->status != Deliveries::STATUS_PENDING) {
            return false;
        }

        $delivery->status = Deliveries::STATUS_SHIPPED;
        $delivery->trackingcode = $trackingCode;
        $delivery->updatedat = $this->nowtime();

        if (!$delivery->save()) {
            return false;
        }

        // Notify user
        $userEmail = $this->userService->getUserEmail($delivery->userid);
        if ($userEmail) {
            $this->emailService->sendHtmlEmail(
                $userEmail,
                'Gold Shipped!',
                "<p>Your gold has been shipped.</p>
                 <p>Tracking: <strong>{$trackingCode}</strong></p>"
            );
        }

        return true;
    }

    /**
     * Cancel a pending delivery
     */
    public function cancelDelivery(int $deliveryId): bool
    {
        $delivery = Deliveries::findFirst(['deliveryid = ?0', 'bind' => [$deliveryId]]);
        if (!$delivery || $delivery->status != Deliveries::STATUS_PENDING) {
            return false;
        }

        $items = DeliveryItems::getActiveByDeliveryId($deliveryId);
        $db = $this->db;
        $db->begin();

        try {
            foreach ($items as $item) {
                $holding = Holdings::findFirst(['holdingid = ?0', 'bind' => [$item->holdingid]]);
                if (!$holding) continue;

                // Restore quantity
                $holding->quantity += $item->quantity;
                $holding->acquisitionvalue += $this->getAcquisitionValueForItem($item);
                $holding->status = Holdings::STATUS_ACTIVE;
                $holding->updatedat = $this->nowtime();
                $holding->save();

                // Reverse movement
                $this->storageMovementService->logDeposit(
                    orderfk: 0,
                    userid: $delivery->userid,
                    productfk: $item->productid,
                    holdingfk: $holding->ai,
                    quantity: $item->quantity,
                    amount: $this->getAcquisitionValueForItem($item),
                    currency: 'AED'
                );
            }

            // Soft-delete items
            foreach ($items as $item) {
                $item->markAsDeleted();
            }

            // Update delivery
            $delivery->status = Deliveries::STATUS_CANCELLED;
            $delivery->updatedat = $this->nowtime();
            $delivery->save();

            $db->commit();
            return true;
        } catch (\Exception $e) {
            $db->rollback();
            return false;
        }
    }

    private function calculateAccruedChargesForProduct(int $userid, int $productfk, float $quantity): int
    {
        // Implement based on holding age, value, etc.
        return 0; // Placeholder
    }

    private function getAcquisitionValueForItem($item): int
    {
        $holding = Holdings::findFirst(['holdingid = ?0', 'bind' => [$item->holdingid]]);
        if (!$holding) return 0;
        $proportion = $item->quantity / $holding->quantity;
        return (int)round($holding->acquisitionvalue * $proportion);
    }
}