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
    public $accruedamount;        // Total accrued (×1000)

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
        
        $productDetails = json_decode($product->propertiesjson, true) ?? [];
        $chargeRules = $productDetails['charge_rules'] ?? [];
        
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
                    $charge->starttime = date('Y-m-d H:i:s');
                    $charge->nexttime = null;
                    $charge->timescharged = 1;
                    $charge->status = self::STATUS_COMPLETED;
                    // Set delivery amount immediately
                    $charge->accruedamount = DBMoneyFormat::toDB($rule['amount'] ?? 0, $charge->currency);
                    break;
                    
                case self::TYPE_TAX:
                    $charge->starttime = date('Y-m-d H:i:s');
                    $charge->nexttime = null;
                    $charge->timescharged = 0;
                    $charge->status = self::STATUS_ACTIVE;
                    break;
                    
                case self::TYPE_STORAGE:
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
                'rule_history' => [],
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
    // CHARGE PROCESSING (With Rule Versioning)
    // ───────────────────────────────

    /**
     * Get all due charges for processing
     */
    public static function getDueCharges()
    {
        return self::find([
            'conditions' => 'status = ?0 AND activekey = ?1 AND nexttime <= ?2',
            'bind' => [self::STATUS_ACTIVE, self::ACTIVEKEY_ACTIVE, date('Y-m-d H:i:s')],
            'order' => 'nexttime ASC'
        ]);
    }

    /**
     * Process charge with rule version checking
     */
    public function calculateAndAccrueCharge(): bool
    {
        if (!$this->lockForProcessing('CHARGE-' . date('YmdHis'))) {
            return false;
        }

        try {
            // Get latest rules from product
            $product = Product::findFirst($this->productid);
            if (!$product) {
                return false;
            }

            $productDetails = json_decode($product->propertiesjson, true) ?? [];
            $currentProductRules = $productDetails['charge_rules'] ?? [];
            
            // Find current rule for this charge type
            $currentProductRule = null;
            foreach ($currentProductRules as $rule) {
                if ($rule['type'] === $this->getTypeString()) {
                    $currentProductRule = $rule;
                    break;
                }
            }

            if (!$currentProductRule) {
                return false;
            }

            // Check if rule has changed and update if needed
            $ruleChanged = $this->updateRuleIfChanged($currentProductRule);
            
            // Calculate charge amount
            $chargeAmount = $this->calculateChargeAmount();
            
            if ($chargeAmount > 0) {
                $previousTotal = $this->accruedamount;
                
                // Update core columns
                $this->accruedamount += $chargeAmount;
                $this->timescharged += 1;
                $this->lasttime = date('Y-m-d H:i:s');
                $this->nexttime = $this->calculateNextChargeDate();
                $this->updatedat = date('Y-m-d H:i:s');
                
                // Record charge calculation with proper structure
                $this->recordChargeCalculation($chargeAmount, $previousTotal, $ruleChanged);
                
                return $this->save();
            }
            
            return true;
            
        } finally {
            $this->unlock();
        }
    }

    /**
     * Update rule if it has changed from product
     */
    private function updateRuleIfChanged(array $newRule): bool
    {
        $details = json_decode($this->detailsjson, true);
        $currentRule = $details['current_rule'] ?? [];
        
        // Compare rules (deep comparison excluding runtime fields)
        if ($this->rulesAreDifferent($currentRule, $newRule)) {
            // Move current rule to history
            $details['rule_history'][] = [
                'rule' => $currentRule,
                'retired_at' => date('Y-m-d H:i:s'),
                'reason' => 'rule_updated'
            ];
            
            // Set new rule
            $details['current_rule'] = $newRule;
            
            $this->detailsjson = json_encode($details);
            return true;
        }
        
        return false;
    }

    // /**
    //  * Compare rules for changes (excluding runtime fields)
    //  */
    // private function rulesAreDifferent(array $oldRule, array $newRule): bool
    // {
    //     // Fields to compare (exclude runtime/audit fields)
    //     $comparisonFields = ['type', 'calculation', 'amount', 'rate_per_gram', 'min_charge', 'max_charge', 'description'];
        
    //     foreach ($comparisonFields as $field) {
    //         $oldValue = $oldRule[$field] ?? null;
    //         $newValue = $newRule[$field] ?? null;
            
    //         if ($oldValue !== $newValue) {
    //             return true;
    //         }
    //     }
        
    //     return false;
    // }

    /**
     * Compare rules for changes using proper deep comparison
     */
    private function rulesAreDifferent(array $oldRule, array $newRule): bool
    {
        // Normalize both arrays for comparison
        $normalizedOld = $this->normalizeRuleForComparison($oldRule);
        $normalizedNew = $this->normalizeRuleForComparison($newRule);
        
        return $normalizedOld != $normalizedNew;
    }

    /**
     * Normalize rule by removing runtime fields and sorting
     */
    private function normalizeRuleForComparison(array $rule): array
    {
        // Remove runtime/audit fields that shouldn't affect comparison
        $runtimeFields = ['id', 'created_at', 'updated_at', 'version', 'batch_id', 'last_applied'];
        
        $normalized = $rule;
        
        // Remove runtime fields
        foreach ($runtimeFields as $field) {
            unset($normalized[$field]);
        }
        
        // Recursively sort arrays for consistent comparison
        $normalized = $this->recursiveSort($normalized);
        
        return $normalized;
    }

    /**
     * Recursively sort arrays
     */
    private function recursiveSort($array)
    {
        if (!is_array($array)) {
            return $array;
        }
        
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $array[$key] = $this->recursiveSort($value);
            }
        }
        
        ksort($array);
        return $array;
    }

    /**
     * Calculate charge amount based on current rule
     */
    private function calculateChargeAmount(): int
    {
        $details = json_decode($this->detailsjson, true);
        $rule = $details['current_rule'];
        
        switch ($this->type) {
            case self::TYPE_STORAGE:
                return $this->calculateStorageCharge($rule);
                
            case self::TYPE_TAX:
                return $this->calculateTaxCharge($rule);
                
            default:
                return 0;
        }
    }

    /**
     * Calculate storage charge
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
            $amount = $rule['amount'] ?? 0;
        } 
        else if ($calculationType === 'per_gram') {
            $ratePerGram = $rule['rate_per_gram'] ?? 0;
            $quantity = $holding->quantity ?? 0;
            $amount = $ratePerGram * $quantity;
        }

        // Apply min/max
        $minCharge = $rule['min_charge'] ?? 0;
        $maxCharge = $rule['max_charge'] ?? PHP_FLOAT_MAX;
        
        $amount = max($minCharge, $amount);
        $amount = min($maxCharge, $amount);

        return DBMoneyFormat::toDB($amount, $this->currency);
    }

    /**
     * Calculate tax charge
     */
    private function calculateTaxCharge(array $rule): int
    {
        $holding = Holdings::findFirst($this->holdingfk);
        if (!$holding) {
            return 0;
        }

        $baseAmount = $holding->current_value ?? $holding->acquisition_value ?? 0;
        $taxRate = $rule['rate'] ?? 0;
        $amount = $baseAmount * ($taxRate / 100);

        return DBMoneyFormat::toDB($amount, $this->currency);
    }

    /**
     * Record charge calculation with proper structure
     */
    private function recordChargeCalculation(int $chargeAmount, int $previousTotal, bool $ruleChanged): void
    {
        $details = json_decode($this->detailsjson, true);
        
        $chargeRecord = [
            'batch_id' => $this->batchid,
            'rule_applied' => $details['current_rule']['id'] ?? 'UNKNOWN',
            'rule_changed' => $ruleChanged,
            'calculation_data' => [
                'rule_used' => $details['current_rule'],
                'currency' => $this->currency,
                'base_amount_used' => $this->getBaseAmountForCalculation()
            ],
            'timing' => [
                'scheduled_time' => $this->nexttime, // Old next time (before processing)
                'processed_time' => date('Y-m-d H:i:s'),
                'next_schedule' => $this->calculateNextChargeDate() // New next time
            ],
            'accrual_impact' => [
                'charge_amount' => $chargeAmount,
                'previous_total' => $previousTotal,
                'new_total' => $this->accruedamount,
                'times_charged' => $this->timescharged
            ]
        ];
        
        $details['charge_history'][] = $chargeRecord;
        
        // Keep reasonable history
        if (count($details['charge_history']) > 100) {
            array_shift($details['charge_history']);
        }
        
        $this->detailsjson = json_encode($details);
    }

    /**
     * Get base amount for calculation (for audit purposes)
     */
    private function getBaseAmountForCalculation(): float
    {
        $holding = Holdings::findFirst($this->holdingfk);
        if (!$holding) return 0.0;

        $details = json_decode($this->detailsjson, true);
        $rule = $details['current_rule'];
        
        if ($this->type === self::TYPE_STORAGE && ($rule['calculation'] ?? '') === 'per_gram') {
            return $holding->quantity ?? 0.0;
        }
        
        return $holding->current_value ?? $holding->acquisition_value ?? 0.0;
    }

    // ───────────────────────────────
    // TAX CHARGE METHODS (Manual application)
    // ───────────────────────────────

    /**
     * Apply tax charge manually
     */
    public function applyTaxCharge(float $taxAmount, string $description = ''): bool
    {
        if ($this->type !== self::TYPE_TAX) {
            return false;
        }

        $taxAmountDB = DBMoneyFormat::toDB($taxAmount, $this->currency);
        $previousTotal = $this->accruedamount;
        
        $this->accruedamount += $taxAmountDB;
        $this->timescharged += 1;
        $this->lasttime = date('Y-m-d H:i:s');
        $this->updatedat = date('Y-m-d H:i:s');
        
        // Record tax application
        $this->recordTaxApplication($taxAmountDB, $previousTotal, $description);
        
        return $this->save();
    }

    private function recordTaxApplication(int $taxAmount, int $previousTotal, string $description): void
    {
        $details = json_decode($this->detailsjson, true);
        
        $taxRecord = [
            'batch_id' => 'MANUAL-' . date('YmdHis'),
            'rule_applied' => $details['current_rule']['id'] ?? 'UNKNOWN',
            'calculation_data' => [
                'rule_used' => $details['current_rule'],
                'manual_description' => $description,
                'currency' => $this->currency
            ],
            'timing' => [
                'scheduled_time' => null,
                'processed_time' => date('Y-m-d H:i:s'),
                'next_schedule' => null
            ],
            'accrual_impact' => [
                'charge_amount' => $taxAmount,
                'previous_total' => $previousTotal,
                'new_total' => $this->accruedamount,
                'times_charged' => $this->timescharged
            ]
        ];
        
        $details['charge_history'][] = $taxRecord;
        $this->detailsjson = json_encode($details);
    }

    // ───────────────────────────────
    // SETTLEMENT METHODS
    // ───────────────────────────────

    /**
     * Get total accrued charges for a holding
     */
    public static function getTotalAccruedForHolding(int $holdingId): int
    {
        $total = self::sum([
            'column' => 'accruedamount',
            'conditions' => 'holdingid = ?0 AND status IN (?1, ?2)',
            'bind' => [$holdingId, self::STATUS_ACTIVE, self::STATUS_PAID]
        ]);
        
        return (int)($total ?? 0);
    }

    /**
     * Mark charges as paid after settlement
     */
    public function markAsPaid(): bool
    {
        $this->status = self::STATUS_PAID;
        $this->nexttime = null;
        $this->updatedat = date('Y-m-d H:i:s');
        return $this->save();
    }

    // ───────────────────────────────
    // UTILITY METHODS
    // ───────────────────────────────

    private function calculateNextChargeDate(): string
    {
        $details = json_decode($this->detailsjson, true);
        $frequency = $details['current_rule']['frequency'] ?? 'monthly';
        
        switch ($frequency) {
            case 'daily': return date('Y-m-d H:i:s', strtotime('+1 day'));
            case 'weekly': return date('Y-m-d H:i:s', strtotime('+1 week'));
            case 'monthly': return date('Y-m-d H:i:s', strtotime('+1 month'));
            case 'quarterly': return date('Y-m-d H:i:s', strtotime('+3 months'));
            default: return date('Y-m-d H:i:s', strtotime('+1 month'));
        }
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

    public static function advanceChargeTime(int $chargeAi, int $hours): bool
    {
        $charge = self::findFirst($chargeAi);
        if (!$charge) return false;

        $charge->nexttime = date('Y-m-d H:i:s', strtotime($charge->nexttime) + ($hours * 3600));
        $charge->updatedat = date('Y-m-d H:i:s');
        return $charge->save();
    }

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
                'id' => 'STORAGE-2025-001',
                'type' => 'storage',
                'calculation' => 'per_gram',
                'rate_per_gram' => 2.50,
                'min_charge' => 10.00,
                'max_charge' => 100.00,
                'frequency' => 'monthly'
            ],
            'rule_history' => [],
            'charge_history' => []
        ]);
        
        $charge->createdat = date('Y-m-d H:i:s');
        $charge->updatedat = date('Y-m-d H:i:s');
        
        return $charge->save() ? $charge : null;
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

    private function getTypeString(): string
    {
        $map = [
            self::TYPE_DELIVERY => 'delivery',
            self::TYPE_TAX => 'tax',
            self::TYPE_STORAGE => 'storage'
        ];
        return $map[$this->type] ?? 'unknown';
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
}