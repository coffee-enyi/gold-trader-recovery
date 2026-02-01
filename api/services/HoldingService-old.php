<?php

namespace Services;

use Models\Holdings;
use Services\StorageMovementService;

class HoldingService
{
    private $storageMovementService;

    public function __construct()
    {
        // $this->storageMovementService = new StorageMovementService();
    }

    /**
     * Transfer a holding (or part of it) to another user (gifting)
     */
    public function transferToUser(int $holdingId, int $toUserfk, float $quantity, int $fromUserfk): ?array
    {
        $holding = Holdings::findFirst($holdingId);
        if (!$holding || $holding->userid != $fromUserfk) {
            return null;
        }

        if ($holding->quantity < $quantity) {
            return null;
        }

        // Deduct from sender
        if ($quantity >= $holding->quantity) {
            $holding->status = Holdings::STATUS_CLOSED;
        }
        $holding->quantity -= $quantity;
        $holding->updatedat = date('Y-m-d H:i:s');
        $holding->save();

        // Create new holding for receiver
        $newHolding = new Holdings();
        $newHolding->holdingid = (string) $this->generateNumericId();
        $newHolding->userid = $toUserfk;
        $newHolding->productfk = $holding->productfk;
        $newHolding->vaultfk = $holding->vaultfk;
        $newHolding->quantity = $quantity;
        $newHolding->acquisition_value = $this->proRateValue($holding, $quantity);
        $newHolding->cost_basis_per_unit = $holding->cost_basis_per_unit;
        $newHolding->acquiredat = date('Y-m-d H:i:s');
        $newHolding->reference = $holding->holdingid;
        $newHolding->source_type = Holdings::SOURCE_TRANSFER;
        $newHolding->status = Holdings::STATUS_ACTIVE;
        $newHolding->createdat = date('Y-m-d H:i:s');
        $newHolding->updatedat = date('Y-m-d H:i:s');

        if (!$newHolding->save()) {
            return null;
        }

        // Log movement
        $this->storageMovementService->logTransfer(
            0,
            $fromUserfk,
            $holding->productfk,
            $holding->ai,
            0,
            0,
            $quantity,
            "Transfer to user $toUserfk",
            0
        );

        $this->storageMovementService->logDeposit(
            0,
            $toUserfk,
            $holding->productfk,
            $newHolding->ai,
            $quantity,
            $newHolding->acquisition_value,
            'USD'
        );

        return [
            'from' => $holding,
            'to' => $newHolding
        ];
    }

    /**
     * Apply monthly storage fee (deduct small quantity)
     */
    public function applyStorageFee(int $holdingId, float $feeInGrams): bool
    {
        $holding = Holdings::findFirst($holdingId);
        if (!$holding || $holding->status != Holdings::STATUS_ACTIVE) {
            return false;
        }

        if ($holding->quantity <= $feeInGrams) {
            return false; // Not enough to cover fee
        }

        $holding->quantity -= $feeInGrams;
        $holding->updatedat = date('Y-m-d H:i:s');
        $holding->save();

        $this->storageMovementService->logFee(
            0,
            $holding->userid,
            $holding->productfk,
            $holding->ai,
            $feeInGrams
        );

        return true;
    }

    /**
     * Close a holding (e.g., after full sell or delivery)
     */
    public function close(int $holdingId): bool
    {
        $holding = Holdings::findFirst($holdingId);
        if (!$holding || $holding->status != Holdings::STATUS_ACTIVE) {
            return false;
        }

        $holding->status = Holdings::STATUS_CLOSED;
        $holding->updatedat = date('Y-m-d H:i:s');

        return $holding->save();
    }

    private function generateNumericId(): int
    {
        do {
            $id = random_int(1000000000000, 9999999999999);
        } while (
            Holdings::count([
                'conditions' => 'holdingid = :hid:',
                'bind' => ['hid' => $id]
            ]) > 0
        );
        return $id;
    }

    private function proRateValue($holding, float $quantity): int
    {
        $proRate = ($quantity / $holding->quantity) * $holding->acquisition_value;
        return (int)$proRate;
    }

    //  // TODO: this is a hint for an implementation where the customer is adviced to buy more to reach block limit for delivery
    // private function suggestConsolidation($userId, $productId) 
    // {
    //     $fractionsHoldings = Holdings::where('userid', $userId)
    //                             ->where('productfk', $productId)  
    //                             ->where('vaultfk', VAULT_FRACTIONS)
    //                             ->sum('quantity');
        
    //     $deliveryBlocks = Product::find($productId)->delivery_blocks; // [10, 50, 100]
        
    //     $nextBlock = collect($deliveryBlocks)->first(fn($block) => $block > $fractionsHoldings);
    //     $needed = $nextBlock - $fractionsHoldings;
        
    //     return [
    //         'current_fractions' => $fractionsHoldings,
    //         'next_deliverable_block' => $nextBlock,
    //         'additional_needed' => $needed,
    //         'message' => "Buy {$needed}g more to unlock {$nextBlock}g delivery option"
    //     ];
    // }


    // -- 5. Suggesting we may add batch processing support to holding_charges
    // ALTER TABLE `holding_charges`
    // ADD COLUMN `batch_id` varchar(50) DEFAULT NULL COMMENT 'For grouping cron processing batches',
    // ADD COLUMN `processing_lock` timestamp NULL DEFAULT NULL COMMENT 'Prevents double-processing',
    // ADD INDEX `idx_batch_processing` (`nextdate`, `status`, `activekey`),
    // ADD INDEX `idx_batch_id` (`batch_id`);

    // -- 6. CRITICAL INDEXES (Performance Required)
    // -- Holdings: Fast user portfolio queries
    // ALTER TABLE `holdings` ADD INDEX `idx_user_product_vault_status` (`userid`, `productfk`, `vaultfk`, `status`);
    // ALTER TABLE `holdings` ADD INDEX `idx_vault_status` (`vaultfk`, `status`);
    // ALTER TABLE `holdings` ADD INDEX `idx_acquiredat_status` (`acquiredat`, `status`); -- For FIFO

    // -- Holding Movements: Fast audit queries
    // ALTER TABLE `holding_movements` ADD INDEX `idx_holding_action` (`holdingfk`, `action`);
    // ALTER TABLE `holding_movements` ADD INDEX `idx_user_createdat` (`userid`, `createdat`);
    // ALTER TABLE `holding_movements` ADD INDEX `idx_reference` (`reference`);

    // -- Vault Stock Movements: Reconciliation queries
    // ALTER TABLE `vault_stock_movements` ADD INDEX `idx_vault_product_createdat` (`vaultfk`, `productfk`, `createdat`);
    // ALTER TABLE `vault_stock_movements` ADD INDEX `idx_movementref` (`movementref`);

    // -- Holding Charges: Cron efficiency (CRITICAL!)
    // ALTER TABLE `holding_charges` ADD INDEX `idx_cron_efficiency` (`nextdate`, `status`, `activekey`) USING BTREE;
}