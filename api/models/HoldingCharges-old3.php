<?php

namespace Models;

class HoldingCharges extends AaModel
{
    // ───────────────────────────────
    // CORE COLUMNS
    // ───────────────────────────────

    public $ai;
    public $chargeid;
    public $holdingfk;
    public $holdingid;
    public $userid;
    public $productid;
    public $vaultid;
    public $currency;

    public $type;                 // 1=delivery, 2=tax, 3=storage

    public $enddate;
    public $starttime;
    public $lasttime;
    public $nexttime;

    public $timescharged;
    public $accruedamount;        // Total accrued (×100)

    public $status;               // 1=active, 2=paused, 3=waived, 4=completed, 5=error, 6=paid
    public $activekey;

    public $detailsjson;

    public $batchid;
    public $processinglock;

    public $createdat;
    public $updatedat;

    // ───────────────────────────────
    // ENUM CONSTANTS
    // ───────────────────────────────

    const TYPE_DELIVERY = 1;
    const TYPE_TAX      = 2;
    const TYPE_STORAGE  = 3;

    const STATUS_ACTIVE    = 1;
    const STATUS_PAUSED    = 2;
    const STATUS_WAIVED    = 3;
    const STATUS_COMPLETED = 4;
    const STATUS_ERROR     = 5;
    const STATUS_PAID      = 6;

    const ACTIVEKEY_ACTIVE   = 1;
    const ACTIVEKEY_INACTIVE = 0;

    // ───────────────────────────────
    // CHARGE CREATION (Called during purchase)
    // ───────────────────────────────

    /**
     * Create charges from product rules during purchase
     */
    public static function createFromPurchase(array $purchaseData, int $holdingId, int $userId, int $productId, int $vaultId, int $holdingFk): array
    {
        $createdCharges = [];
        
        // Get product to read current charge rules
        $product = Product::findFirst($productId);
        if (!$product) {
            return $createdCharges;
        }
        
        $chargeRules = json_decode($product->charge_rules, true) ?? [];
        
        foreach ($chargeRules as $rule) {
            $charge = new self();
            $charge->chargeid = random_int(900000000, 999999999);
            $charge->holdingid = $holdingId;
            $charge->holdingfk = $holdingFk;
            $charge->userid = $userId;
            $charge->productid = $productId;
            $charge->vaultid = $vaultId;
            $charge->type = self::mapChargeType($rule['type']);
            $charge->currency = $purchaseData['buy']['currency'] ?? 'AED';
            $charge->status = self::STATUS_ACTIVE;
            $charge->activekey = self::ACTIVEKEY_ACTIVE;
            $charge->accruedamount = 0;
            $charge->timescharged = 0;
            
            // Set up based on charge type
            switch ($charge->type) {
                case self::TYPE_DELIVERY:
                    // One-time charge, mark as completed immediately
                    $charge->starttime = date('Y-m-d H:i:s');
                    $charge->nexttime = null;
                    $charge->timescharged = 1;
                    $charge->status = self::STATUS_COMPLETED;
                    // Set delivery amount immediately
                    $charge->accruedamount = (int)round(($rule['amount'] ?? 0) * 100);
                    break;
                    
                case self::TYPE_TAX:
                    // Tax can be applied multiple times, starts active
                    $charge->starttime = date('Y-m-d H:i:s');
                    $charge->nexttime = null;
                    $charge->timescharged = 0;
                    $charge->status = self::STATUS_ACTIVE;
                    break;
                    
                case self::TYPE_STORAGE:
                    // Monthly recurring charge
                    $charge->starttime = date('Y-m-d H:i:s');
                    $charge->nexttime = date('Y-m-d H:i:s', strtotime('+1 month'));
                    $charge->timescharged = 0;
                    $charge->status = self::STATUS_ACTIVE;
                    break;
            }
            
            $charge->detailsjson = json_encode([
                'version' => '1.0',
                'created_at' => date('Y-m-d H:i:s'),
                'source' => 'purchase_creation',
                'current_rule' => $rule,
                'charge_history' => []
            ]);
            
            $charge->createdat = date('Y-m-d H:i:s');
            $charge->updatedat = date('Y-m-d H:i:s');
            
            if ($charge->save()) {
                $createdCharges[] = $charge->chargeid;
            }
        }
        
        return $createdCharges;
    }

    // ───────────────────────────────
    // TAX CHARGE METHODS (Manual application)
    // ───────────────────────────────

    /**
     * Apply tax charge manually (for audit purposes)
     */
    public function applyTaxCharge(float $taxAmount, string $description = ''): bool
    {
        if ($this->type !== self::TYPE_TAX) {
            return false;
        }

        $taxAmountCents = (int)round($taxAmount * 100);
        
        $this->accruedamount += $taxAmountCents;
        $this->timescharged += 1;
        $this->lasttime = date('Y-m-d H:i:s');
        $this->updatedat = date('Y-m-d H:i:s');
        
        // Record tax application in history
        $this->recordTaxApplication($taxAmountCents, $description);
        
        return $this->save();
    }

    private function recordTaxApplication(int $taxAmount, string $description): void
    {
        $details = json_decode($this->detailsjson, true);
        
        $details['tax_applications'][] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'amount' => $taxAmount,
            'description' => $description,
            'total_accrued' => $this->accruedamount
        ];
        
        $this->detailsjson = json_encode($details);
    }

    // ───────────────────────────────
    // STORAGE CHARGE PROCESSING
    // ───────────────────────────────

    /**
     * Get all due storage charges for processing
     */
    public static function getDueStorageCharges()
    {
        return self::find([
            'conditions' => 'type = ?0 AND status = ?1 AND activekey = ?2 AND nexttime <= ?3',
            'bind' => [self::TYPE_STORAGE, self::STATUS_ACTIVE, self::ACTIVEKEY_ACTIVE, date('Y-m-d H:i:s')],
            'order' => 'nexttime ASC'
        ]);
    }

    /**
     * Process storage charge - reads latest rules from product
     */
    public function calculateAndAccrueStorageCharge(): bool
    {
        if ($this->type !== self::TYPE_STORAGE) {
            return false;
        }

        if (!$this->lockForProcessing('STORAGE-' . date('YmdHis'))) {
            return false;
        }

        try {
            // Get latest rules from product in case they changed
            $product = Product::findFirst($this->productid);
            if (!$product) {
                return false;
            }

            $currentRules = json_decode($product->charge_rules, true) ?? [];
            $storageRule = null;
            
            foreach ($currentRules as $rule) {
                if ($rule['type'] === 'storage') {
                    $storageRule = $rule;
                    break;
                }
            }

            if (!$storageRule) {
                return false;
            }

            $chargeAmount = $this->calculateStorageCharge($storageRule);
            
            if ($chargeAmount > 0) {
                // Update core columns
                $this->accruedamount += $chargeAmount;
                $this->timescharged += 1;
                $this->lasttime = date('Y-m-d H:i:s');
                $this->nexttime = date('Y-m-d H:i:s', strtotime('+1 month'));
                $this->updatedat = date('Y-m-d H:i:s');
                
                // Update detailsjson with calculation history
                $this->recordChargeCalculation($chargeAmount, $storageRule);
                
                return $this->save();
            }
            
            return true; // Zero amount is still successful
            
        } finally {
            $this->unlock();
        }
    }

    /**
     * Calculate storage charge based on rule - ONLY FLAT OR PER_GRAM
     */
    private function calculateStorageCharge(array $rule): int
    {
        $holding = Holdings::findFirst($this->holdingfk);
        if (!$holding) {
            return 0;
        }

        $calculationType = $rule['calculation'] ?? 'flat';
        $amount = 0;

        if ($calculationType === 'flat') {
            // Flat monthly rate
            $amount = $rule['amount'] ?? 0;
        } 
        else if ($calculationType === 'per_gram') {
            // Rate per gram × holding quantity
            $ratePerGram = $rule['rate_per_gram'] ?? 0;
            $quantity = $holding->quantity ?? 0;
            $amount = $ratePerGram * $quantity;
        }

        // Apply minimum charge if specified
        $minCharge = $rule['min_charge'] ?? 0;
        if ($minCharge > 0 && $amount < $minCharge) {
            $amount = $minCharge;
        }

        // Apply maximum charge if specified  
        $maxCharge = $rule['max_charge'] ?? PHP_FLOAT_MAX;
        if ($amount > $maxCharge) {
            $amount = $maxCharge;
        }

        return (int)round($amount * 100); // Convert to cents
    }

    // ───────────────────────────────
    // SETTLEMENT METHODS (Called during sale)
    // ───────────────────────────────

    /**
     * Get total accrued charges for a holding (storage + tax)
     */
    public static function getTotalAccruedForHolding(int $holdingId): int
    {
        $total = self::sum([
            'column' => 'accruedamount',
            'conditions' => 'holdingid = ?0 AND type IN (?1, ?2) AND status IN (?3, ?4)',
            'bind' => [$holdingId, self::TYPE_STORAGE, self::TYPE_TAX, self::STATUS_ACTIVE, self::STATUS_PAID]
        ]);
        
        return (int)($total ?? 0);
    }

    /**
     * Get breakdown of accrued charges for a holding
     */
    public static function getAccruedBreakdownForHolding(int $holdingId): array
    {
        $charges = self::find([
            'conditions' => 'holdingid = ?0 AND type IN (?1, ?2) AND status IN (?3, ?4) AND accruedamount > 0',
            'bind' => [$holdingId, self::TYPE_STORAGE, self::TYPE_TAX, self::STATUS_ACTIVE, self::STATUS_PAID]
        ]);

        $breakdown = [
            'storage' => 0,
            'tax' => 0,
            'delivery' => 0,
            'total' => 0
        ];

        foreach ($charges as $charge) {
            switch ($charge->type) {
                case self::TYPE_STORAGE:
                    $breakdown['storage'] += $charge->accruedamount;
                    break;
                case self::TYPE_TAX:
                    $breakdown['tax'] += $charge->accruedamount;
                    break;
                case self::TYPE_DELIVERY:
                    $breakdown['delivery'] += $charge->accruedamount;
                    break;
            }
            $breakdown['total'] += $charge->accruedamount;
        }

        return $breakdown;
    }

    /**
     * Mark charges as paid after sale settlement
     */
    public static function markChargesAsPaidForHolding(int $holdingId): bool
    {
        $charges = self::find([
            'conditions' => 'holdingid = ?0 AND status = ?1',
            'bind' => [$holdingId, self::STATUS_ACTIVE]
        ]);

        foreach ($charges as $charge) {
            $charge->status = self::STATUS_PAID;
            $charge->nexttime = null;
            $charge->updatedat = date('Y-m-d H:i:s');
            $charge->save();
        }

        return true;
    }

    // ───────────────────────────────
    // UTILITY METHODS
    // ───────────────────────────────

    private function recordChargeCalculation(int $chargeAmount, array $ruleUsed): void
    {
        $details = json_decode($this->detailsjson, true);
        
        $details['charge_history'][] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'charge_amount' => $chargeAmount,
            'total_accrued' => $this->accruedamount,
            'times_charged' => $this->timescharged,
            'rule_used' => $ruleUsed
        ];
        
        // Keep last 12 months of calculations
        if (count($details['charge_history']) > 12) {
            array_shift($details['charge_history']);
        }
        
        $this->detailsjson = json_encode($details);
    }

    public function lockForProcessing(string $batchId): bool
    {
        if ($this->processinglock && strtotime($this->processinglock) > time() - 300) {
            return false;
        }

        $this->processinglock = date('Y-m-d H:i:s');
        $this->batchid = $batchId;
        $this->updatedat = date('Y-m-d H:i:s');
        return $this->save();
    }

    public function unlock(): void
    {
        $this->processinglock = null;
        $this->updatedat = date('Y-m-d H:i:s');
        $this->save();
    }

    // ───────────────────────────────
    // TESTING METHODS
    // ───────────────────────────────

    public static function advanceStorageChargeTime(int $chargeAi, int $hours): array
    {
        $charge = self::findFirst([
            'conditions' => 'ai = ?0 AND type = ?1',
            'bind' => [$chargeAi, self::TYPE_STORAGE]
        ]);
        
        if (!$charge) return ['success' => false, 'error' => "Storage charge not found"];

        $oldNextTime = $charge->nexttime;
        $charge->nexttime = date('Y-m-d H:i:s', strtotime($charge->nexttime) + ($hours * 3600));
        $charge->updatedat = date('Y-m-d H:i:s');
        
        return $charge->save() ? [
            'success' => true,
            'old_next_time' => $oldNextTime,
            'new_next_time' => $charge->nexttime
        ] : ['success' => false, 'error' => 'Save failed'];
    }

    public static function backdateStorageChargeTime(int $chargeAi, string $backdateTo): array
    {
        $charge = self::findFirst([
            'conditions' => 'ai = ?0 AND type = ?1', 
            'bind' => [$chargeAi, self::TYPE_STORAGE]
        ]);
        
        if (!$charge) return ['success' => false, 'error' => "Storage charge not found"];

        $oldNextTime = $charge->nexttime;
        $charge->nexttime = $backdateTo;
        $charge->updatedat = date('Y-m-d H:i:s');
        
        return $charge->save() ? [
            'success' => true,
            'old_next_time' => $oldNextTime,
            'new_next_time' => $charge->nexttime
        ] : ['success' => false, 'error' => 'Save failed'];
    }

    // ───────────────────────────────
    // HELPER METHODS
    // ───────────────────────────────

    private static function mapChargeType(string $type): int
    {
        $map = [
            'delivery' => self::TYPE_DELIVERY,
            'tax' => self::TYPE_TAX,
            'storage' => self::TYPE_STORAGE,
        ];
        return $map[$type] ?? self::TYPE_STORAGE;
    }

    public function getTypeName(): string
    {
        $map = [
            self::TYPE_DELIVERY => 'Delivery',
            self::TYPE_TAX => 'Tax', 
            self::TYPE_STORAGE => 'Storage'
        ];
        return $map[$this->type] ?? 'Unknown';
    }



    
    
    
    /**
     * TESTING: Create a mock storage charge for manual testing
     */
    public static function createMockStorageCharge(int $holdingId, int $userId, int $productId, int $vaultId, int $holdingFk): ?self
    {
        $charge = new self();
        $charge->chargeid = random_int(900000000, 999999999);
        $charge->holdingid = $holdingId;
        $charge->holdingfk = $holdingFk;
        $charge->userid = $userId;
        $charge->productid = $productId;
        $charge->vaultid = $vaultId;
        $charge->type = self::TYPE_STORAGE;
        $charge->currency = 'AED';
        $charge->starttime = date('Y-m-d H:i:s');
        $charge->nexttime = date('Y-m-d H:i:s', strtotime('+1 month'));
        $charge->status = self::STATUS_ACTIVE;
        $charge->activekey = self::ACTIVEKEY_ACTIVE;
        $charge->accruedamount = 0;
        $charge->timescharged = 0;
        
        $charge->detailsjson = json_encode([
            'version' => '1.0',
            'created_at' => date('Y-m-d H:i:s'),
            'source' => 'mock_testing',
            'current_rule' => [
                'type' => 'storage',
                'calculation' => 'per_gram', // or 'flat'
                'rate_per_gram' => 2.50,
                'amount' => 25.00,
                'min_charge' => 10.00,
                'max_charge' => 100.00
            ],
            'charge_history' => []
        ]);
        
        $charge->createdat = date('Y-m-d H:i:s');
        $charge->updatedat = date('Y-m-d H:i:s');
        
        return $charge->save() ? $charge->chargeid : null;
    }

    /**
     * TESTING: Process storage charge (reads rule from detailsjson)
     */
    public function processStorageCharge(): bool
    {
        if ($this->type !== self::TYPE_STORAGE) {
            return false;
        }

        $details = json_decode($this->detailsjson, true);
        $rule = $details['current_rule'];
        
        // Mock holding data for testing
        $mockQuantity = 10.5; // 10.5 grams
        $chargeAmount = $this->calculateStorageAmount($rule, $mockQuantity);
        
        $this->accruedamount += $chargeAmount;
        $this->timescharged += 1;
        $this->lasttime = date('Y-m-d H:i:s');
        $this->nexttime = date('Y-m-d H:i:s', strtotime('+1 month'));
        $this->updatedat = date('Y-m-d H:i:s');
        
        // Record in history
        $details['charge_history'][] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'charge_amount' => $chargeAmount,
            'total_accrued' => $this->accruedamount,
            'times_charged' => $this->timescharged
        ];
        
        $this->detailsjson = json_encode($details);
        return $this->save();
    }

    /**
     * TESTING: Calculate storage amount
     */
    private function calculateStorageAmount(array $rule, float $quantity): int
    {
        $calculationType = $rule['calculation'] ?? 'flat';
        $amount = 0;

        if ($calculationType === 'flat') {
            $amount = $rule['amount'] ?? 0;
        } 
        else if ($calculationType === 'per_gram') {
            $ratePerGram = $rule['rate_per_gram'] ?? 0;
            $amount = $ratePerGram * $quantity;
        }

        // Apply min/max
        $minCharge = $rule['min_charge'] ?? 0;
        $maxCharge = $rule['max_charge'] ?? PHP_FLOAT_MAX;
        
        $amount = max($minCharge, $amount);
        $amount = min($maxCharge, $amount);

        return (int)round($amount * 100);
    }

    /**
     * TESTING: Advance nexttime by hours
     */
    public function advanceTime(int $hours): bool
    {
        $this->nexttime = date('Y-m-d H:i:s', strtotime($this->nexttime) + ($hours * 3600));
        $this->updatedat = date('Y-m-d H:i:s');
        return $this->save();
    }

    /**
     * TESTING: Set nexttime to specific date
     */
    public function setNextTime(string $datetime): bool
    {
        $this->nexttime = $datetime;
        $this->updatedat = date('Y-m-d H:i:s');
        return $this->save();
    }

    /**
     * TESTING: List all storage charges with basic info
     */
    public static function listStorageCharges(): array
    {
        $charges = self::find([
            'conditions' => 'type = ?0 AND activekey = ?1',
            'bind' => [self::TYPE_STORAGE, self::ACTIVEKEY_ACTIVE],
            'order' => 'ai ASC'
        ]);

        $list = [];
        foreach ($charges as $charge) {
            $list[] = [
                'ai' => $charge->ai,
                'chargeid' => $charge->chargeid,
                'next_time' => $charge->nexttime,
                'times_charged' => $charge->timescharged,
                'total_accrued' => $charge->accruedamount / 100
            ];
        }

        return $list;
    }
}