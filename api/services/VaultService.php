<?php

namespace Services;

use Models\VaultStocks;
use Models\Holdings;
use Services\StorageMovementService;

class VaultService
{
    private $storageMovementService;

    public function __construct()
    {
        $this->storageMovementService = new StorageMovementService();
    }

    /**
     * Allocate gold to a user's vault holding after a buy order
     *
     * @param object $order  The completed buy order
     * @param int    $userid
     * @param int    $productfk
     * @param float  $quantity  Amount in grams, oz, etc.
     * @param int    $vaultfk   Optional: specific vault (default: 1)
     *
     * @return Holdings|false
     */
    public function allocateToUser($order, int $userid, int $productfk, float $quantity, int $vaultfk = 1)
    {
        // 1. Reserve stock in vault
        if (!$this->reserveStock($vaultfk, $productfk, $quantity)) {
            error_log("Failed to reserve stock for order {$order->orderid}");
            return false;
        }

        // 2. Create Holdings record
        $holding = new Holdings();
        $holding->holdingid = $this->generateNumericId();
        $holding->userid = $userid;
        $holding->productfk = $productfk;
        $holding->vaultfk = $vaultfk;
        $holding->quantity = $quantity;
        $holding->acquisition_value = $order->totalamount; // ×1000
        $holding->cost_basis_per_unit = (int)($order->totalamount / $quantity); // ×1000
        $holding->acquiredat = date('Y-m-d H:i:s');
        $holding->reference = $order->orderid;
        $holding->source_type = Holdings::SOURCE_BUY;
        $holding->status = Holdings::STATUS_ACTIVE;
        $holding->createdat = date('Y-m-d H:i:s');
        $holding->updatedat = date('Y-m-d H:i:s');

        if (!$holding->save()) {
            error_log("Holding save failed: " . implode(', ', $holding->getMessages()));
            return false;
        }

        // 3. Log movement: market → vault
        $this->storageMovementService->logDeposit(
            $order->ai,
            $userid,
            $productfk,
            $holding->ai,
            $quantity,
            $order->totalamount,
            $order->currency
        );

        return $holding;
    }

    /**
     * Reserve stock in vault (before allocation)
     */
    private function reserveStock(int $vaultfk, int $productfk, float $quantity): bool
    {
        $stock = VaultStocks::findFirst([
            'conditions' => 'vaultfk = :v: AND productfk = :p:',
            'bind' => ['v' => $vaultfk, 'p' => $productfk]
        ]);

        if (!$stock) {
            // Create if not exists
            $stock = new VaultStocks();
            $stock->vaultfk = $vaultfk;
            $stock->productfk = $productfk;
            $stock->quantity = 0.0;
            $stock->reserved = 0.0;
            $stock->total_in = 0.0;
            $stock->total_out = 0.0;
            $stock->createdat = date('Y-m-d H:i:s');
            $stock->updatedat = date('Y-m-d H:i:s');
        }

        if (($stock->quantity + $stock->reserved) < $quantity) {
            error_log("Insufficient stock: need $quantity");
            return false;
        }

        $stock->reserved += $quantity;
        $stock->updatedat = date('Y-m-d H:i:s');

        return $stock->save();
    }

    /**
     * Release reserved stock (on cancellation)
     */
    public function releaseReserved(int $vaultfk, int $productfk, float $quantity): bool
    {
        $stock = VaultStocks::findFirst([
            'conditions' => 'vaultfk = :v: AND productfk = :p:',
            'bind' => ['v' => $vaultfk, 'p' => $productfk]
        ]);

        if (!$stock || $stock->reserved < $quantity) {
            return false;
        }

        $stock->reserved -= $quantity;
        $stock->updatedat = date('Y-m-d H:i:s');

        return $stock->save();
    }

    /**
     * Transfer stock between vaults (e.g., reception → permanent)
     */
    public function transferBetweenVaults(
        int $fromVaultId,
        int $toVaultId,
        int $productfk,
        float $quantity,
        int $adminUserId,
        string $reason = 'relocation'
    ): bool {
        // Deduct from source
        $fromStock = VaultStocks::findFirst([
            'conditions' => 'vaultfk = :v: AND productfk = :p:',
            'bind' => ['v' => $fromVaultId, 'p' => $productfk]
        ]);

        if (!$fromStock || $fromStock->quantity < $quantity) {
            return false;
        }

        $fromStock->quantity -= $quantity;
        $fromStock->total_out += $quantity;
        $fromStock->updatedat = date('Y-m-d H:i:s');
        if (!$fromStock->save()) {
            return false;
        }

        // Add to destination
        $toStock = VaultStocks::findFirst([
            'conditions' => 'vaultfk = :v: AND productfk = :p:',
            'bind' => ['v' => $toVaultId, 'p' => $productfk]
        ]);

        if (!$toStock) {
            $toStock = new VaultStocks();
            $toStock->vaultfk = $toVaultId;
            $toStock->productfk = $productfk;
            $toStock->quantity = 0.0;
            $toStock->reserved = 0.0;
            $toStock->total_in = 0.0;
            $toStock->total_out = 0.0;
            $toStock->createdat = date('Y-m-d H:i:s');
            $toStock->updatedat = date('Y-m-d H:i:s');
        }

        $toStock->quantity += $quantity;
        $toStock->total_in += $quantity;
        $toStock->updatedat = date('Y-m-d H:i:s');

        if (!$toStock->save()) {
            return false;
        }

        // Log movement
        $this->storageMovementService->logTransfer(
            0, // no orderfk
            0, // no userid (admin action)
            $productfk,
            0, // no holdingfk
            $fromVaultId,
            $toVaultId,
            $quantity,
            $reason,
            $adminUserId
        );

        return true;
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
}