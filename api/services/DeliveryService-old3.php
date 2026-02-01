<?php

namespace Services;

use Models\Deliveries;
use Models\DeliveryItems;
use Models\Holdings;
use AaService;

class DeliveryService extends AaService
{
    /**
     * Request a vault withdrawal (multi-holding, FIFO)
     */
    public function requestVaultWithdrawal(int $userid, int $productId, float $quantity, string $type, array $address): array
    {
        $db = $this->db;
        $db->begin();

        try {
            // Validate address
            if (empty($address['fullName']) || empty($address['street']) || empty($address['city']) || empty($address['countryCode'])) {
                throw new \Exception("Incomplete address provided");
            }

            $deliveryType = in_array($type, ['gift', 'present']) ? 'vault_gift' : 'vault_owner';

            // Get all active holdings for product (FIFO: oldest first)
            $holdings = Holdings::find([
                'conditions' => 'userid = ?0 AND productid = ?1 AND status = ?2',
                'bind' => [$userid, $productId, Holdings::STATUS_ACTIVE],
                'order' => 'createdat ASC'
            ]);

            if (!$holdings) {
                throw new \Exception("No active holdings found for this product");
            }

            $remainingToDeliver = $quantity;
            $itemRecords = [];
            $totalAcquisitionValueThousandths = 0;

            foreach ($holdings as $holding) {
                if ($remainingToDeliver <= 0.0001) break;

                $available = $holding->quantity;
                $takeFromThis = min($available, $remainingToDeliver);

                // Calculate proportional acquisition value (×1000)
                $proportion = $takeFromThis / $holding->quantity;
                $acqValueForThis = (int)round($holding->acquisitionvalue * $proportion);
                $totalAcquisitionValueThousandths += $acqValueForThis;

                // Create delivery item record
                $item = new DeliveryItems();
                $item->deliveryid = 0; // Set after delivery creation
                $item->holdingid = $holding->holdingid;
                $item->productid = $holding->productid;
                $item->quantity = $takeFromThis;
                $item->vaultfk = $holding->vaultfk; // Can be NULL
                $item->status = DeliveryItems::STATUS_ACTIVE;
                $item->createdat = $this->nowtime();
                $item->updatedat = $this->nowtime();

                $itemRecords[] = [
                    'model' => $item,
                    'holding' => $holding,
                    'takeQty' => $takeFromThis,
                    'acqValue' => $acqValueForThis
                ];

                // Update holding: close or reduce
                if ($takeFromThis >= $available - 0.0001) {
                    $holding->status = Holdings::STATUS_RELEASED;
                } else {
                    $holding->quantity -= $takeFromThis;
                    $holding->acquisitionvalue -= $acqValueForThis;
                }
                $holding->updatedat = $this->nowtime();
                $holding->save();

                // Log movement: withdraw from vault
                $this->storageMovementService->logWithdraw(
                    orderfk: 0,
                    userid: $userid,
                    productfk: $holding->productid,
                    holdingfk: $holding->ai,
                    sourcetype: 'vault',
                    destinationtype: 'delivery',
                    quantity: $takeFromThis,
                    amount: $acqValueForThis,
                    currency: $holding->currency
                );

                $remainingToDeliver -= $takeFromThis;
            }

            if ($remainingToDeliver > 0.0001) {
                throw new \Exception("Insufficient holdings to fulfill delivery");
            }

            // Generate delivery ID
            $deliveryId = Deliveries::generateDeliveryId();

            // Create delivery record
            $delivery = new Deliveries();
            $delivery->deliveryid = $deliveryId;
            $delivery->orderid = 0; // 0 if from vault
            $delivery->userid = $userid;
            $delivery->holdingid = 0; // 0 if multiple holdings
            $delivery->detailsjson = json_encode($address);
            $delivery->status = Deliveries::STATUS_PENDING;
            $delivery->estimateddays = 3;
            $delivery->createdat = $this->nowtime();
            $delivery->updatedat = $this->nowtime();

            if (!$delivery->save()) {
                throw new \Exception("Failed to create delivery: " . implode(', ', $delivery->getMessages()));
            }

            // Save delivery items with correct deliveryid
            foreach ($itemRecords as $record) {
                $record['model']->deliveryid = $deliveryId;
                if (!$record['model']->save()) {
                    throw new \Exception("Failed to save delivery item");
                }
            }

            // Calculate and deduct accrued charges
            $accruedChargesTotalThousandths = $this->calculateAccruedChargesForItems($itemRecords);
            if ($accruedChargesTotalThousandths > 0) {
                $chargeAmount = DBMoneyFormat::fromDBasNumeric($accruedChargesTotalThousandths, 'AED');
                $this->walletService->takeAmount(
                    userid: $userid,
                    amount: $chargeAmount,
                    reason: "Delivery fee: {$deliveryId}",
                    reftype: "DELIVERY",
                    refid: "DLV-{$deliveryId}",
                    currency: 'AED'
                );
            }

            $db->commit();

            return [
                'deliveryId' => $deliveryId,
                'totalQuantity' => $quantity,
                'itemCount' => count($itemRecords),
                'accruedChargesPaid' => DBMoneyFormat::fromDBasNumeric($accruedChargesTotalThousandths, 'AED'),
                'message' => 'Delivery request submitted. Awaiting processing.'
            ];
        } catch (\Exception $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Initiate immediate delivery on purchase
     */
    public function initiateFromPurchase($order, $holding, array $address): ?array
    {
        $db = $this->db;
        $db->begin();

        try {
            // Validate address
            if (empty($address['fullName']) || empty($address['street']) || empty($address['city']) || empty($address['countryCode'])) {
                throw new \Exception("Incomplete address provided");
            }

            $deliveryId = Deliveries::generateDeliveryId();

            // Create delivery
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
                throw new \Exception("Failed to create delivery: " . implode(', ', $delivery->getMessages()));
            }

            // Create delivery item
            $item = new DeliveryItems();
            $item->deliveryid = $deliveryId;
            $item->holdingid = $holding->holdingid;
            $item->productid = $holding->productid;
            $item->quantity = $holding->quantity;
            $item->vaultfk = $holding->vaultfk;
            $item->status = DeliveryItems::STATUS_ACTIVE;
            $item->createdat = $this->nowtime();
            $item->updatedat = $this->nowtime();

            if (!$item->save()) {
                throw new \Exception("Failed to save delivery item");
            }

            // Mark holding as released
            $holding->status = Holdings::STATUS_RELEASED;
            $holding->updatedat = $this->nowtime();
            $holding->save();

            // Log movement
            $this->storageMovementService->logWithdraw(
                orderfk: $order->ai,
                userid: $order->userid,
                productfk: $order->productfk,
                holdingfk: $holding->ai,
                sourcetype: 'order',
                destinationtype: 'delivery',
                quantity: $order->quantity,
                amount: $order->totalamount,
                currency: $order->currency
            );

            $db->commit();

            return [
                'deliveryId' => $deliveryId,
                'message' => 'Immediate delivery initiated'
            ];
        } catch (\Exception $e) {
            $db->rollback();
            error_log("Immediate delivery failed: " . $e->getMessage());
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

    private function calculateAccruedChargesForItems(array $items): int
    {
        $total = 0;
        foreach ($items as $item) {
            $monthlyRate = 0.001; // 0.1% storage
            $value = $item['acqValue'];
            $monthsHeld = $this->estimateMonthsHeld($item['holding']->ai);
            $charge = (int)($value * $monthlyRate * $monthsHeld);
            $total += $charge;
        }
        return $total;
    }

    private function estimateMonthsHeld(int $holdingAi): float
    {
        $holding = Holdings::findFirst($holdingAi);
        $created = new \DateTime($holding->createdat);
        $now = new \DateTime();
        $diff = $now->diff($created);
        return $diff->m + ($diff->d / 30);
    }

    private function getAcquisitionValueForItem($item): int
    {
        $holding = Holdings::findFirst(['holdingid = ?0', 'bind' => [$item->holdingid]]);
        if (!$holding) return 0;
        $proportion = $item->quantity / $holding->quantity;
        return (int)round($holding->acquisitionvalue * $proportion);
    }
}