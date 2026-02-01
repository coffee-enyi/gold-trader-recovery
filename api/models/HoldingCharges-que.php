<?php

namespace Models;

class HoldingCharges extends AaModel
{
    // ───────────────────────────────
    // CORE COLUMNS (Indexed for Speed)
    // ───────────────────────────────

    public $ai;                   // Auto-increment PK (internal only)
    public $chargeid;             // Public numeric ID: 25098882866
    public $holdingfk;            // FK → Holdings.ai (internal)
    public $holdingid;            // Copy of holdingid as INT (for fast lookup)
    public $userid;               // FK → Users.intid (owner)
    public $productid;            // Product identifier as INT (e.g., 2509099898882)
    public $vaultid;              // Vault identifier as INT (e.g., 1287797667001)
    public $currency;             // ISO 4217: AED, NGN, USD

    public $type;                 // Charge type: 1=storage, 2=insurance, 3=servicing, 4=special

    public $enddate;              // NULL = ongoing
    public $starttime;            // DATETIME: 2025-01-01 00:05:00
    public $lasttime;             // Last charge application time
    public $nexttime;             // Next due date/time (critical for cron)

    public $timescharged;         // How many times charged (SMALLINT)
    public $accruedamount;        // Total accrued so far (×1000, e.g., ₦8,250.00 = 8250000)

    public $status;               // 1=active, 2=paused, 3=waived, 4=completed, 5=error, 6=paid
    public $activekey;            // 1=active, 0=inactive (soft delete)

    public $detailsjson;          // TEXT: Full fee structure in JSON

    public $batchid;              // BATCH-202509181000-abcd1234 → traceable to cron run
    public $processinglock;       // DATETIME: Prevents race conditions

    public $createdat;            // When record created
    public $updatedat;            // Auto-updates on save

    // ───────────────────────────────
    // ENUM CONSTANTS (integers for performance)
    // ───────────────────────────────

    // Charge Types
    const TYPE_STORAGE     = 1;
    const TYPE_INSURANCE   = 2;
    const TYPE_SERVICING   = 3;
    const TYPE_SPECIAL     = 4;

    // Status Codes
    const STATUS_ACTIVE    = 1;  // Accruing charges
    const STATUS_PAUSED    = 2;  // Temporarily frozen
    const STATUS_WAIVED    = 3;  // Manually waived by admin
    const STATUS_COMPLETED = 4;  // Lifecycle complete
    const STATUS_ERROR     = 5;  // Processing failed
    const STATUS_PAID      = 6;  // Settled at sale/delivery

    // Active Key
    const ACTIVEKEY_ACTIVE   = 1;
    const ACTIVEKEY_INACTIVE = 0;

    // ───────────────────────────────
    // BUSINESS LOGIC METHODS
    // ───────────────────────────────

    /**
     * Get all active charges due for processing
     * Used by cron: "Find all charges where nexttime <= now"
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
     * Get all active charges for a user
     */
    public static function getActiveByUser(int $userid)
    {
        return self::find([
            'conditions' => 'userid = ?0 AND status = ?1 AND activekey = ?2',
            'bind' => [$userid, self::STATUS_ACTIVE, self::ACTIVEKEY_ACTIVE],
            'order' => 'nexttime ASC'
        ]);
    }

    /**
     * Get charges by holding (public ID)
     */
    public static function getByHoldingId(int $holdingid)
    {
        return self::find([
            'conditions' => 'holdingid = ?0',
            'bind' => [$holdingid],
            'order' => 'createdat DESC'
        ]);
    }

    /**
     * Check if holding has any active charges
     */
    public static function hasActiveChargesForHolding(int $holdingid): bool
    {
        return self::count([
            'conditions' => 'holdingid = ?0 AND status = ?1 AND activekey = ?2',
            'bind' => [$holdingid, self::STATUS_ACTIVE, self::ACTIVEKEY_ACTIVE]
        ]) > 0;
    }

    /**
     * Lock this charge for processing (idempotent)
     */
    public function lockForProcessing(string $batchId): bool
    {
        if ($this->processinglock && strtotime($this->processinglock) > time() - 300) {
            return false; // Already locked within last 5 mins
        }

        $this->processinglock = date('Y-m-d H:i:s');
        $this->batchid = $batchId;
        $this->updatedat = date('Y-m-d H:i:s');

        return $this->save();
    }

    /**
     * Unlock after processing
     */
    public function unlock(): void
    {
        $this->processinglock = null;
        $this->updatedat = date('Y-m-d H:i:s');
        $this->save();
    }

    /**
     * Mark as paid (after settlement at sale/delivery)
     */
    public function markAsPaid(): bool
    {
        $this->status = self::STATUS_PAID;
        $this->nexttime = null;
        $this->updatedat = date('Y-m-d H:i:s');
        return $this->save();
    }

    /**
     * Waive this charge (admin action)
     */
    public function waive(string $reason = ''): bool
    {
        $this->status = self::STATUS_WAIVED;
        $this->nexttime = null;
        $this->updatedat = date('Y-m-d H:i:s');
        // Optional: store reason in detailsjson
        $details = json_decode($this->detailsjson ?? '{}', true);
        $details['waived_reason'] = $reason;
        $this->detailsjson = json_encode($details);
        return $this->save();
    }
    
    private static function mapChargeType(string $type): int
    {
        $map = [
            'storage' => self::TYPE_STORAGE,
            'insurance' => self::TYPE_INSURANCE,
            'servicing' => self::TYPE_SERVICING,
            'tax' => self::TYPE_SPECIAL,
            'fee' => self::TYPE_SPECIAL,
            'administrative' => self::TYPE_SPECIAL
        ];
        
        return $map[$type] ?? self::TYPE_SPECIAL;
    }

    /**
     * TESTING METHOD: Advance all charge schedules by X hours
     * This simulates time passing for testing purposes
     */
    public static function advanceAllCharges(int $hours): array
    {
        $results = [
            'advanced' => 0,
            'errors' => [],
            'now_simulated' => date('Y-m-d H:i:s', time() + ($hours * 3600))
        ];

        $allCharges = self::find([
            'conditions' => 'activekey = ?0',
            'bind' => [self::ACTIVEKEY_ACTIVE]
        ]);

        foreach ($allCharges as $charge) {
            try {
                $charge->advanceSchedule($hours);
                $results['advanced']++;
            } catch (Exception $e) {
                $results['errors'][$charge->chargeid] = $e->getMessage();
            }
        }

        return $results;
    }

    /**
     * TESTING METHOD: Advance this specific charge's schedule
     */
    public function advanceSchedule(int $hours): bool
    {
        // Advance nexttime
        if ($this->nexttime) {
            $this->nexttime = date('Y-m-d H:i:s', strtotime($this->nexttime) + ($hours * 3600));
        }

        // Advance starttime if it's in the future
        if ($this->starttime && strtotime($this->starttime) > time()) {
            $this->starttime = date('Y-m-d H:i:s', strtotime($this->starttime) + ($hours * 3600));
        }

        // Advance lasttime if it exists
        if ($this->lasttime) {
            $this->lasttime = date('Y-m-d H:i:s', strtotime($this->lasttime) + ($hours * 3600));
        }

        $this->updatedat = date('Y-m-d H:i:s');
        return $this->save();
    }

    /**
     * TESTING METHOD: Create test charges with short cycles (2-5 days)
     */
    public static function createTestCharges(int $holdingId, int $userId, int $productId, int $vaultId, int $holdingFk): array
    {
        $testCharges = [
            // 2-day cycle charge
            [
                'type' => 'storage',
                'description' => 'TEST - 2 Day Storage',
                'calculation' => 'flat',
                'amount' => 10.00,
                'frequency' => '2days',
                'mandatory' => true,
                'metadata' => ['currency' => 'AED', 'test_charge' => true]
            ],
            // 3-day cycle charge  
            [
                'type' => 'insurance',
                'description' => 'TEST - 3 Day Insurance',
                'calculation' => 'percentage',
                'rate' => 0.5,
                'applies_to' => 'holding_value',
                'frequency' => '3days',
                'mandatory' => true,
                'metadata' => ['currency' => 'AED', 'test_charge' => true]
            ],
            // 4-day cycle charge
            [
                'type' => 'servicing',
                'description' => 'TEST - 4 Day Servicing',
                'calculation' => 'minimum_threshold',
                'rate' => 0.3,
                'minimum_amount' => 5.00,
                'applies_to' => 'holding_value',
                'frequency' => '4days',
                'mandatory' => true,
                'metadata' => ['currency' => 'AED', 'test_charge' => true]
            ],
            // 5-day cycle charge
            [
                'type' => 'administrative',
                'description' => 'TEST - 5 Day Admin Fee',
                'calculation' => 'capped_percentage',
                'rate' => 1.0,
                'cap_amount' => 15.00,
                'applies_to' => 'holding_value',
                'frequency' => '5days',
                'mandatory' => true,
                'metadata' => ['currency' => 'AED', 'test_charge' => true]
            ]
        ];

        $created = [];
        foreach ($testCharges as $chargeConfig) {
            $charge = new self();
            $charge->chargeid = random_int(900000000, 999999999);
            $charge->holdingid = $holdingId;
            $charge->holdingfk = $holdingFk;        // ← ADDED
            $charge->userid = $userId;
            $charge->productid = $productId;        // ← ADDED
            $charge->vaultid = $vaultId;            // ← ADDED
            $charge->type = self::mapChargeType($chargeConfig['type']);
            $charge->currency = 'AED';
            $charge->starttime = date('Y-m-d H:i:s');
            $charge->nexttime = self::calculateTestNextTime($chargeConfig['frequency']);
            $charge->status = self::STATUS_ACTIVE;
            $charge->activekey = self::ACTIVEKEY_ACTIVE;
            $charge->accruedamount = 0;
            $charge->timescharged = 0;
            
            // Store in detailsjson
            $charge->detailsjson = json_encode([
                'version' => '1.0',
                'current_rule' => array_merge($chargeConfig, [
                    'rule_id' => 'TEST-' . strtoupper($chargeConfig['frequency']) . '-' . date('YmdHis')
                ])
            ]);
            
            $charge->createdat = date('Y-m-d H:i:s');
            $charge->updatedat = date('Y-m-d H:i:s');
            
            if ($charge->save()) {
                $created[] = $charge->chargeid;
            } else {
                // Debug: show validation errors
                error_log("Failed to create test charge: " . print_r($charge->getMessages(), true));
            }
        }

        return $created;
    }

        /**
     * Public entry: calculate and save next charge
     */
    public function calculateCharge(string $batchId): bool
    {
        if (!$this->canBeCharged()) {
            return false;
        }

        $details = json_decode($this->detailsjson, true);
        $rule = $details['current_rule'] ?? null;

        if (!$rule || !isset($rule['calculation'])) {
            $this->status = self::STATUS_ERROR;
            $this->save();
            return false;
        }

        // Dispatch to type-specific calculator
        $calcType = $rule['calculation'];
        $result = match($calcType) {
            'flat' => $this->calculateFlat($rule),
            'percentage' => $this->calculatePercentage($rule),
            'minimum_threshold' => $this->calculateMinimumThreshold($rule),
            'capped_percentage' => $this->calculateCappedPercentage($rule),
            'tiered' => $this->calculateTiered($rule),
            'fixed_plus_percentage' => $this->calculateFixedPlusPercentage($rule),
            default => null
        };

        if (!$result) {
            $this->status = self::STATUS_ERROR;
            $this->save();
            return false;
        }

        return $this->saveChargeResult($result, $batchId, $rule);
    }

    // ───────────────────────────────
    // CALCULATION METHODS (Self-Aware)
    // ───────────────────────────────

    private function calculateFlat(array $rule): ?array
    {
        $amount = $rule['amount'] ?? 0;
        return $this->buildResult(
            baseAmount: 0.0,
            rawAmount: $amount,
            finalAmount: $amount,
            nextDue: $this->computeNextDue($rule['frequency'] ?? 'monthly')
        );
    }

    private function calculatePercentage(array $rule): ?array
    {
        $base = $this->fetchBaseValue($rule['applies_to'] ?? 'holding_value');
        $rate = ($rule['rate'] ?? 0) / 100;
        $raw = $base * $rate;
        $min = $rule['metadata']['min_amount'] ?? 0;
        $max = $rule['metadata']['max_amount'] ?? PHP_FLOAT_MAX;
        $final = max($min, min($max, $raw));

        return $this->buildResult(
            baseAmount: $base,
            rawAmount: $raw,
            finalAmount: $final,
            nextDue: $this->computeNextDue($rule['frequency'] ?? 'monthly'),
            typeSpecific: [
                'applied_min' => $min > 0 ? $min : null,
                'applied_max' => $max < PHP_FLOAT_MAX ? $max : null,
            ]
        );
    }

    private function calculateMinimumThreshold(array $rule): ?array
    {
        $base = $this->fetchBaseValue($rule['applies_to'] ?? 'holding_value');
        $rate = ($rule['rate'] ?? 0) / 100;
        $raw = $base * $rate;
        $min = $rule['minimum_amount'] ?? 0;
        $final = max($min, $raw);

        return $this->buildResult(
            baseAmount: $base,
            rawAmount: $raw,
            finalAmount: $final,
            nextDue: $this->computeNextDue($rule['frequency'] ?? 'monthly'),
            typeSpecific: ['applied_min' => $min]
        );
    }

    private function calculateCappedPercentage(array $rule): ?array
    {
        $base = $this->fetchBaseValue($rule['applies_to'] ?? 'holding_value');
        $rate = ($rule['rate'] ?? 0) / 100;
        $raw = $base * $rate;
        $cap = $rule['cap_amount'] ?? PHP_FLOAT_MAX;
        $final = min($cap, $raw);

        return $this->buildResult(
            baseAmount: $base,
            rawAmount: $raw,
            finalAmount: $final,
            nextDue: $this->computeNextDue($rule['frequency'] ?? 'monthly'),
            typeSpecific: ['applied_max' => $cap < PHP_FLOAT_MAX ? $cap : null]
        );
    }

        private function calculateTiered(array $rule): ?array
    {
        $base = $this->fetchBaseValue($rule['applies_to'] ?? 'holding_value');
        $tiers = $rule['tiers'] ?? [];
        usort($tiers, fn($a, $b) => $a['threshold'] <=> $b['threshold']);

        $total = 0;
        $remaining = $base;
        $usedTiers = [];

        foreach ($tiers as $i => $tier) {
            $nextThresh = $tiers[$i + 1]['threshold'] ?? PHP_FLOAT_MAX;
            $slice = min($remaining, $nextThresh - $tier['threshold']);
            $fee = $slice * ($tier['rate'] / 100);
            $total += $fee;
            $usedTiers[] = [
                'threshold' => $tier['threshold'],
                'rate' => $tier['rate'],
                'amount' => $slice,
                'fee' => $fee
            ];
            $remaining -= $slice;
            if ($remaining <= 0) break;
        }

        return $this->buildResult(
            baseAmount: $base,
            rawAmount: $total,
            finalAmount: $total,
            nextDue: $this->computeNextDue($rule['frequency'] ?? 'monthly'),
            typeSpecific: ['tiers_used' => $usedTiers]
        );
    }

    private function calculateFixedPlusPercentage(array $rule): ?array
    {
        $base = $this->fetchBaseValue($rule['applies_to'] ?? 'holding_value');
        $fixed = $rule['fixed_amount'] ?? 0;
        $pctRate = ($rule['percentage_rate'] ?? 0) / 100;
        $pctAmount = $base * $pctRate;
        $total = $fixed + $pctAmount;

        return $this->buildResult(
            baseAmount: $base,
            rawAmount: $total,
            finalAmount: $total,
            nextDue: $this->computeNextDue($rule['frequency'] ?? 'monthly'),
            typeSpecific: [
                'fixed_component' => $fixed,
                'percentage_component' => $pctAmount
            ]
        );
    }

    // ───────────────────────────────
    // HELPER METHODS
    // ───────────────────────────────

    private function buildResult(
        float $baseAmount,
        float $rawAmount,
        float $finalAmount,
        string $nextDue,
        array $typeSpecific = []
    ): array {
        return [
            'base_amount' => $baseAmount,
            'raw_amount' => $rawAmount,
            'final_amount' => $finalAmount,
            'final_amount_cents' => (int)round($finalAmount * 1000),
            'next_due' => $nextDue,
            'type_specific' => array_filter($typeSpecific, fn($v) => $v !== null)
        ];
    }

    private function computeNextDue(string $frequency): string
    {
        $next = new \DateTime($this->nexttime);
        switch ($frequency) {
            case 'daily': $next->modify('+1 day'); break;
            case 'weekly': $next->modify('+1 week'); break;
            case 'monthly': $next->modify('+1 month'); break;
            case 'quarterly': $next->modify('+3 months'); break;
            case 'annually': $next->modify('+1 year'); break;
            default: throw new \InvalidArgumentException("Unknown frequency: $frequency");
        }
        return $next->format('Y-m-d H:i:s');
    }

        private function fetchBaseValue(string $appliesTo): float
    {
        switch ($appliesTo) {
            case 'holding_value':
                $holding = Holdings::findFirst($this->holdingfk);
                return $holding ? (float)$holding->current_value : 0.0;
            case 'product_value':
                $product = Products::findFirst($this->productid);
                return $product ? (float)$product->value : 0.0;
            case 'vault_value':
                $vault = Vaults::findFirst($this->vaultid);
                return $vault ? (float)$vault->total_value : 0.0;
            default:
                return 0.0;
        }
    }

    private function canBeCharged(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && $this->activekey === self::ACTIVEKEY_ACTIVE
            && $this->nexttime
            && strtotime($this->nexttime) <= time();
    }

    /**
     * Save result + update history & summary
     */
    private function saveChargeResult(array $result, string $batchId, array $rule): bool
    {
        // Update model
        $this->accruedamount += $result['final_amount_cents'];
        $this->timescharged += 1;
        $this->lasttime = $this->nexttime;
        $this->nexttime = $result['next_due'];
        $this->updatedat = date('Y-m-d H:i:s');

        // Build history entry (universal structure)
        $processedAt = date('Y-m-d H:i:s');
        $period = date('Y-m', strtotime($this->lasttime));
        $historyEntry = [
            'period' => $period,
            'batch_id' => $batchId,
            'rule_id' => $rule['rule_id'] ?? 'UNKNOWN',
            'base_amount' => $result['base_amount'],
            'base_currency' => $this->currency,
            'raw_amount' => $result['raw_amount'],
            'final_amount' => $result['final_amount'],
            'final_amount_cents' => $result['final_amount_cents'],
            'scheduled_time' => $this->lasttime,
            'processed_time' => $processedAt,
            'next_schedule' => $result['next_due'],
            'accrual_delta_cents' => $result['final_amount_cents'],
            'accrual_total_after_cents' => $this->accruedamount,
            'type_specific' => $result['type_specific'],
        ];

        // Update JSON
        $details = json_decode($this->detailsjson, true);
        $details['charge_history'] = array_merge($details['charge_history'] ?? [], [$historyEntry]);
        $details['summary'] = $this->buildSummary($details['charge_history']);
        $this->detailsjson = json_encode($details, JSON_UNESCAPED_SLASHES | JSON_NUMERIC_CHECK);

        return $this->save();
    }

}