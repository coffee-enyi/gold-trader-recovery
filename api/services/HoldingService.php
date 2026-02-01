<?php

namespace Services;

use Models\Holdings;
use Models\HoldingCharges;
//use AaService;

class HoldingService extends AaService
{
    /**
     * Transfer gold from one user to another
     *
     * @param int $holdingId Sender's holding ID
     * @param int $toUserfk Recipient user ID
     * @param float $quantity Amount to transfer
     * @param int $fromUserfk Sender user ID (for security)
     *
     * @return array|null ['from' => old, 'to' => new] or null on failure
     */
    public function transferToUser(
        int $holdingId,
        int $toUserfk,
        float $quantity,
        int $fromUserfk
    ): ?array {
        // Let model handle validation and update
        $result = Holdings::transferOut($holdingId, $fromUserfk, $quantity);
        if (!$result) {
            return null;
        }

        // Create new holding for recipient
        $newHolding = Holdings::createFromTransfer(
            $toUserfk,
            $result['holding'],
            $quantity
        );

        if (!$newHolding) {
            return null;
        }

        // Log movements via StorageMovementService
        // Note: If StorageMovementService is not in DI, we'll need to inject or instantiate
        // For now, assuming it's available via DI or static call
        $this->storageMovementService->logTransfer(
            orderfk: 0,
            userid: $fromUserfk,
            productfk: $result['holding']->productid,
            holdingfk: $result['holding']->ai,
            fromVaultId: 0,
            toVaultId: 0,
            quantity: $quantity,
            reason: "Gift to user $toUserfk",
            adminUserId: 0
        );

        $this->storageMovementService->logDeposit(
            orderfk: 0,
            userid: $toUserfk,
            productfk: $newHolding->productid,
            holdingfk: $newHolding->ai,
            quantity: $quantity,
            amount: $newHolding->acquisitionvalue,
            currency: $newHolding->currency ?? 'AED'
        );

        return [
            'from' => $result['holding'],
            'to' => $newHolding,
            'transferredQuantity' => $quantity
        ];
    }

    /**
     * Close a holding (e.g., full sell)
     *
     * @param int $holdingId
     * @param int $userid
     * @return bool
     */
    public function close(int $holdingId, int $userid): bool
    {
        return Holdings::closeIfOwned($holdingId, $userid);
    }

    /**
     * Get total accrued fees for a holding (in monetary value ×1000)
     *
     * @param int $holdingId
     * @return int Total accrued amount in thousandths (e.g., AED 6.25 → 6250)
     */
    public function getAccruedFeesForSale(int $holdingId): int
    {
        return HoldingCharges::getTotalAccruedForHolding($holdingId);
    }

    /**
     * Settle all charges for a holding (on sale)
     *
     * @param int $holdingId
     * @return bool
     */
    public function settleCharges(int $holdingId): bool
    {
        return HoldingCharges::markAllAsPaidForHolding($holdingId);
    }

    /**
     * Convert monetary fee to equivalent grams using current price
     * (Used only for reporting — no actual gram deduction)
     *
     * @param int $amountInThousandths e.g., 6250 = AED 6.25
     * @param int $holdingId To get product context
     * @return float Equivalent grams
     */
    public function convertFeeAmountToGrams(int $amountInThousandths, int $holdingId): float
    {
        $holding = Holdings::findFirst($holdingId);
        if (!$holding) return 0.0;

        $currentPricePerUnit = $this->getCurrentPricePerGram($holding->productid);
        if ($currentPricePerUnit <= 0) return 0.0;

        $amountInCurrency = $amountInThousandths / 1000; // Back to AED
        return $amountInCurrency / $currentPricePerUnit;
    }

    /**
     * Get current market price per gram
     * Uses injected PriceService if available, falls back to direct query
     */
    private function getCurrentPricePerGram(int $productid): float
    {
        try {
            // If PriceService is registered in DI
            if (isset($this->priceService)) {
                $price = $this->priceService->getCurrentBuyPrice($productid);
                return $price['buy'] ?? 0.0;
            }
        } catch (\Exception $e) {
            error_log("PriceService not available: " . $e->getMessage());
        }

        // Fallback: direct DB query
        $latestPrice = \Models\Prices::findFirst([
            'conditions' => 'productid = ?0 AND effectiveto > ?1',
            'bind' => [$productid, $this->nowtime()],
            'order' => 'createdat DESC'
        ]);

        return $latestPrice ? (float)$latestPrice->ratevalue : 0.0;
    }
}