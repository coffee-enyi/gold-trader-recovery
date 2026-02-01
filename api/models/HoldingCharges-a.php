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
    const TYPE_STORAGE         = 1;
    const TYPE_INSURANCE       = 2;
    const TYPE_SERVICING       = 3;
    const TYPE_TAX             = 4; 
    const TYPE_PLATFORM_FEE    = 5;  
    const TYPE_PENALTY         = 6;  
    const TYPE_PROMOTIONAL     = 7;  
    const TYPE_ADMINISTRATIVE  = 8;  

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
        
        $details = json_decode($this->detailsjson ?? '{}', true);
        $details['waived_reason'] = $reason;
        $details['waived_at'] = date('Y-m-d H:i:s');
        $this->detailsjson = json_encode($details);
        
        return $this->save();
    }

    /**
     * Main charge calculation method - dispatches to type-specific methods
     */
    public function calculateAndAccrueCharge(): bool
    {
        if (!$this->lockForProcessing('CHARGE-' . date('YmdHis'))) {
            return false;
        }

        try {
            $chargeAmount = $this->calculateChargeAmount();
            
            if ($chargeAmount > 0) {
                $this->accruedamount += $chargeAmount;
                $this->timescharged += 1;
                $this->lasttime = date('Y-m-d H:i:s');
                $this->nexttime = $this->calculateNextChargeDate();
                $this->updatedat = date('Y-m-d H:i:s');
                
                $this->recordChargeCalculation($chargeAmount);
                return $this->save();
            }
            
            return true; // Zero amount is still successful
            
        } finally {
            $this->unlock();
        }
    }

    /**
     * Calculate charge amount based on type - each type handles its own logic
     */
    private function calculateChargeAmount(): int
    {
        $details = json_decode($this->detailsjson, true);
        $rule = $details['current_rule'];
        
        switch ($this->type) {
            case self::TYPE_STORAGE:
                return $this->calculateStorageCharge($rule);
                
            case self::TYPE_INSURANCE:
                return $this->calculateInsuranceCharge($rule);
                
            case self::TYPE_SERVICING:
                return $this->calculateServicingCharge($rule);
                
            case self::TYPE_TAX:
                return $this->calculateTaxCharge($rule);
                
            case self::TYPE_PLATFORM_FEE:
                return $this->calculatePlatformFee($rule);
                
            case self::TYPE_PENALTY:
                return $this->calculatePenaltyCharge($rule);
                
            case self::TYPE_PROMOTIONAL:
                return $this->calculatePromotionalCharge($rule);
                
            case self::TYPE_ADMINISTRATIVE:
                return $this->calculateAdministrativeCharge($rule);
                
            default:
                throw new Exception("Unknown charge type: {$this->type}");
        }
    }

    // ───────────────────────────────
    // STORAGE CHARGE CALCULATIONS
    // ───────────────────────────────

    private function calculateStorageCharge(array $rule): int
    {
        $baseAmount = $this->getHoldingCurrentValue();
        
        switch ($rule['calculation']) {
            case 'percentage':
                $amount = $baseAmount * ($rule['rate'] / 100);
                break;
                
            case 'flat':
                $amount = $rule['amount'];
                break;
                
            case 'tiered':
                $amount = $this->calculateStorageTiered($rule, $baseAmount);
                break;
                
            case 'minimum_threshold':
                $calculated = $baseAmount * ($rule['rate'] / 100);
                $amount = max($calculated, $rule['minimum_amount']);
                break;
                
            case 'capped_percentage':
                $calculated = $baseAmount * ($rule['rate'] / 100);
                $amount = min($calculated, $rule['cap_amount']);
                break;
                
            case 'fixed_plus_percentage':
                $fixed = $rule['fixed_amount'];
                $percentage = $baseAmount * ($rule['percentage_rate'] / 100);
                $amount = $fixed + $percentage;
                break;
                
            default:
                $amount = 0;
        }
        
        return $this->applyStorageLimits($rule, $amount);
    }

    private function calculateStorageTiered(array $rule, float $baseAmount): float
    {
        $totalCharge = 0;
        $remainingAmount = $baseAmount;
        $tiers = $rule['tiers'];
        
        usort($tiers, function($a, $b) {
            return $a['threshold'] <=> $b['threshold'];
        });
        
        foreach ($tiers as $index => $tier) {
            $nextTier = $tiers[$index + 1] ?? null;
            
            if ($nextTier) {
                $tierBand = $nextTier['threshold'] - $tier['threshold'];
                $amountInTier = min($remainingAmount, $tierBand);
            } else {
                $amountInTier = $remainingAmount; // Last tier
            }
            
            $totalCharge += $amountInTier * ($tier['rate'] / 100);
            $remainingAmount -= $amountInTier;
            
            if ($remainingAmount <= 0) break;
        }
        
        return $totalCharge;
    }

    private function getHoldingCurrentValue(): float
    {
        $holding = Holdings::findFirst($this->holdingfk);
        if (!$holding) {
            throw new Exception("Holding not found for storage charge");
        }
        
        // Get current market value of the holding
        return $holding->current_value ?? $holding->purchase_value ?? 0.0;
    }

    // ───────────────────────────────
    // INSURANCE CHARGE CALCULATIONS
    // ───────────────────────────────

    private function calculateInsuranceCharge(array $rule): int
    {
        $insuredValue = $this->getInsuredValue();
        $riskFactor = $this->getRiskFactor();
        
        switch ($rule['calculation']) {
            case 'percentage':
                $amount = $insuredValue * ($rule['rate'] / 100) * $riskFactor;
                break;
                
            case 'flat':
                $amount = $rule['amount'] * $riskFactor;
                break;
                
            case 'value_band':
                $amount = $this->calculateInsuranceValueBand($rule, $insuredValue);
                break;
                
            case 'tiered':
                $amount = $this->calculateStorageTiered($rule, $insuredValue) * $riskFactor;
                break;
                
            default:
                $amount = 0;
        }
        
        return $this->applyInsuranceLimits($rule, $amount);
    }

    private function getInsuredValue(): float
    {
        $holding = Holdings::findFirst($this->holdingfk);
        return $holding->insured_value ?? $holding->current_value ?? 0.0;
    }

    private function getRiskFactor(): float
    {
        $vault = Vaults::findFirst($this->vaultid);
        return $vault->risk_factor ?? 1.0;
    }

    private function calculateInsuranceValueBand(array $rule, float $insuredValue): float
    {
        foreach ($rule['value_bands'] as $band) {
            if ($insuredValue >= $band['min'] && $insuredValue <= $band['max']) {
                return $band['premium'];
            }
        }
        return $rule['default_premium'] ?? 0;
    }

    // ───────────────────────────────
    // SERVICING CHARGE CALCULATIONS
    // ───────────────────────────────

    private function calculateServicingCharge(array $rule): int
    {
        $serviceType = $rule['service_type'] ?? 'standard';
        
        switch ($serviceType) {
            case 'vault_maintenance':
                return $this->calculateVaultMaintenanceCharge($rule);
                
            case 'item_servicing':
                return $this->calculateItemServicingCharge($rule);
                
            case 'account_management':
                return $this->calculateAccountManagementCharge($rule);
                
            default:
                return (int)round(($rule['amount'] ?? 0) * 100);
        }
    }

    private function calculateVaultMaintenanceCharge(array $rule): int
    {
        $vault = Vaults::findFirst($this->vaultid);
        $holdingsInVault = Holdings::count([
            'conditions' => 'vaultid = ?0 AND activekey = ?1',
            'bind' => [$this->vaultid, 1]
        ]);
        
        $baseFee = $rule['base_fee'] ?? 0;
        $perHoldingFee = $rule['per_holding_fee'] ?? 0;
        
        return (int)round(($baseFee + ($perHoldingFee * $holdingsInVault)) * 100);
    }

    private function calculateItemServicingCharge(array $rule): int
    {
        $holding = Holdings::findFirst($this->holdingfk);
        $complexity = $this->getItemComplexity($holding);
        
        $baseAmount = $rule['base_amount'] ?? 0;
        $complexityMultiplier = $rule['complexity_multipliers'][$complexity] ?? 1.0;
        
        return (int)round(($baseAmount * $complexityMultiplier) * 100);
    }

    private function calculateAccountManagementCharge(array $rule): int
    {
        $userHoldings = Holdings::count([
            'conditions' => 'userid = ?0 AND activekey = ?1',
            'bind' => [$this->userid, 1]
        ]);
        
        $baseFee = $rule['base_fee'] ?? 0;
        $perHoldingFee = $rule['per_holding_fee'] ?? 0;
        
        return (int)round(($baseFee + ($perHoldingFee * $userHoldings)) * 100);
    }

    private function getItemComplexity($holding): string
    {
        // Determine complexity based on holding characteristics
        if ($holding->item_type === 'bullion') return 'low';
        if ($holding->item_type === 'jewelry') return 'high';
        if ($holding->item_type === 'collectible') return 'medium';
        return 'standard';
    }

    // ───────────────────────────────
    // SPECIAL CHARGE CALCULATIONS
    // ───────────────────────────────

    private function calculateSpecialCharge(array $rule): int
    {
        $chargeSubtype = $rule['subtype'] ?? 'custom';
        
        switch ($chargeSubtype) {
            case 'tax':
                return $this->calculateTaxCharge($rule);
                
            case 'penalty':
                return $this->calculatePenaltyCharge($rule);
                
            case 'promotional':
                return $this->calculatePromotionalCharge($rule);
                
            case 'platform_fee':
                return $this->calculatePlatformFee($rule);
                
            default:
                return (int)round(($rule['amount'] ?? 0) * 100);
        }
    }

    private function calculateTaxCharge(array $rule): int
    {
        $taxableBase = $rule['applies_to'] === 'accrued_charges' 
            ? $this->getTotalAccruedCharges() 
            : $this->getHoldingCurrentValue();
            
        $amount = $taxableBase * ($rule['rate'] / 100);
        return $this->applyTaxLimits($rule, $amount);
    }

    private function applyTaxLimits(array $rule, float $amount): int
    {
        $min = $rule['min_tax'] ?? 0;
        $max = $rule['max_tax'] ?? PHP_FLOAT_MAX;
        
        $amount = max($min, $amount);
        $amount = min($max, $amount);
        
        return (int)round($amount * 100);
    }

    // ───────────────────────────────
    // PENALTY CHARGE CALCULATIONS
    // ───────────────────────────────

    private function calculatePenaltyCharge(array $rule): int
    {
        $penaltyType = $rule['penalty_type'] ?? 'late_payment';
        
        switch ($penaltyType) {
            case 'late_payment':
                return $this->calculateLatePaymentPenalty($rule);
            case 'early_withdrawal':
                return $this->calculateEarlyWithdrawalPenalty($rule);
            case 'minimum_balance':
                return $this->calculateMinimumBalancePenalty($rule);
            default:
                return (int)round(($rule['amount'] ?? 0) * 100);
        }
    }

    private function calculateLatePaymentPenalty(array $rule): int
    {
        $overdueDays = $this->getOverdueDays();
        $penalty = $rule['base_penalty'] ?? 0;
        
        if ($overdueDays > 0 && isset($rule['daily_penalty'])) {
            $penalty += $overdueDays * $rule['daily_penalty'];
        }
        
        return (int)round(min($penalty, $rule['max_penalty'] ?? PHP_FLOAT_MAX) * 100);
    }

    private function calculateEarlyWithdrawalPenalty(array $rule): int
    {
        $holding = Holdings::findFirst($this->holdingfk);
        $earlyWithdrawalFee = $holding->current_value * ($rule['rate'] / 100);
        return (int)round($earlyWithdrawalFee * 100);
    }

    private function calculateMinimumBalancePenalty(array $rule): int
    {
        $currentValue = $this->getHoldingCurrentValue();
        $minRequired = $rule['minimum_balance'] ?? 0;
        
        if ($currentValue < $minRequired) {
            return (int)round(($rule['penalty_amount'] ?? 0) * 100);
        }
        
        return 0;
    }

    private function calculatePlatformFee(array $rule): int
    {
        $baseAmount = $this->getHoldingCurrentValue();
        
        switch ($rule['calculation']) {
            case 'percentage':
                $amount = $baseAmount * ($rule['rate'] / 100);
                break;
                
            case 'flat':
                $amount = $rule['amount'];
                break;
                
            case 'tiered':
                $amount = $this->calculateStorageTiered($rule, $baseAmount);
                break;
                
            default:
                $amount = 0;
        }
        
        return $this->applyPlatformFeeLimits($rule, $amount);
    }

    private function applyPlatformFeeLimits(array $rule, float $amount): int
    {
        $min = $rule['min_fee'] ?? 0;
        $max = $rule['max_fee'] ?? PHP_FLOAT_MAX;
        
        $amount = max($min, $amount);
        $amount = min($max, $amount);
        
        return (int)round($amount * 100);
    }

    // ───────────────────────────────
    // PROMOTIONAL CHARGE CALCULATIONS
    // ───────────────────────────────

    private function calculatePromotionalCharge(array $rule): int
    {
        // Promotional charges are typically discounts (negative amounts)
        $baseAmount = $this->getHoldingCurrentValue();
        
        if (isset($rule['discount_rate'])) {
            $discount = $baseAmount * ($rule['discount_rate'] / 100);
            return (int)round($discount * -100); // Negative for discount
        }
        
        if (isset($rule['fixed_discount'])) {
            return (int)round($rule['fixed_discount'] * -100); // Negative for discount
        }
        
        // If it's a special promotional rate (not a discount)
        if (isset($rule['promotional_rate'])) {
            $amount = $baseAmount * ($rule['promotional_rate'] / 100);
            return (int)round($amount * 100);
        }
        
        return 0;
    }

    // private function calculateLatePaymentPenalty(array $rule): int
    // {
    //     $overdueDays = $this->getOverdueDays();
    //     $penalty = $rule['base_penalty'] ?? 0;
        
    //     if ($overdueDays > 0 && isset($rule['daily_penalty'])) {
    //         $penalty += $overdueDays * $rule['daily_penalty'];
    //     }
        
    //     return (int)round(min($penalty, $rule['max_penalty'] ?? PHP_FLOAT_MAX) * 100);
    // }

    private function getOverdueDays(): int
    {
        // Calculate days since last expected payment
        $lastExpected = date('Y-m-d H:i:s', strtotime($this->nexttime . ' -1 month'));
        $diff = time() - strtotime($lastExpected);
        return max(0, (int)floor($diff / (60 * 60 * 24)));
    }

    private function getTotalAccruedCharges(): float
    {
        $total = self::sum([
            'column' => 'accruedamount',
            'conditions' => 'holdingid = ?0 AND status IN (?1, ?2)',
            'bind' => [$this->holdingid, self::STATUS_ACTIVE, self::STATUS_PAID]
        ]);
        
        return (float)($total ?? 0) / 100;
    }

    // ───────────────────────────────
    // ADMINISTRATIVE CHARGE CALCULATIONS
    // ───────────────────────────────

    private function calculateAdministrativeCharge(array $rule): int
    {
        $chargeType = $rule['admin_type'] ?? 'account_maintenance';
        
        switch ($chargeType) {
            case 'account_maintenance':
                return $this->calculateAccountMaintenanceFee($rule);
            case 'document_processing':
                return $this->calculateDocumentProcessingFee($rule);
            case 'wire_transfer':
                return $this->calculateWireTransferFee($rule);
            case 'custom_service':
                return $this->calculateCustomServiceFee($rule);
            default:
                return (int)round(($rule['amount'] ?? 0) * 100);
        }
    }

    private function calculateAccountMaintenanceFee(array $rule): int
    {
        $userHoldings = Holdings::count([
            'conditions' => 'userid = ?0 AND activekey = ?1',
            'bind' => [$this->userid, 1]
        ]);
        
        $baseFee = $rule['base_fee'] ?? 0;
        $perHoldingFee = $rule['per_holding_fee'] ?? 0;
        
        return (int)round(($baseFee + ($perHoldingFee * $userHoldings)) * 100);
    }

    private function calculateDocumentProcessingFee(array $rule): int
    {
        $documentType = $rule['document_type'] ?? 'standard';
        $fees = $rule['fees'] ?? ['standard' => 0];
        
        return (int)round(($fees[$documentType] ?? $fees['standard']) * 100);
    }

    private function calculateWireTransferFee(array $rule): int
    {
        $transferAmount = $rule['transfer_amount'] ?? 0;
        
        if ($transferAmount > 0 && isset($rule['percentage_fee'])) {
            $fee = $transferAmount * ($rule['percentage_fee'] / 100);
            $minFee = $rule['min_fee'] ?? 0;
            $maxFee = $rule['max_fee'] ?? PHP_FLOAT_MAX;
            
            $fee = max($minFee, $fee);
            $fee = min($maxFee, $fee);
            
            return (int)round($fee * 100);
        }
        
        return (int)round(($rule['flat_fee'] ?? 0) * 100);
    }

    private function calculateCustomServiceFee(array $rule): int
    {
        // Custom service fees are typically flat fees
        return (int)round(($rule['amount'] ?? 0) * 100);
    }

    // ───────────────────────────────
    // UTILITY METHODS
    // ───────────────────────────────

    private function applyStorageLimits(array $rule, float $amount): int
    {
        $min = $rule['metadata']['min_charge'] ?? 0;
        $max = $rule['metadata']['max_charge'] ?? PHP_FLOAT_MAX;
        
        $amount = max($min, $amount);
        $amount = min($max, $amount);
        
        return (int)round($amount * 100);
    }

    private function applyInsuranceLimits(array $rule, float $amount): int
    {
        $min = $rule['min_premium'] ?? 0;
        $max = $rule['max_premium'] ?? PHP_FLOAT_MAX;
        
        $amount = max($min, $amount);
        $amount = min($max, $amount);
        
        return (int)round($amount * 100);
    }

    private function calculateNextChargeDate(): string
    {
        $details = json_decode($this->detailsjson, true);
        $frequency = $details['current_rule']['frequency'] ?? 'monthly';
        
        switch ($frequency) {
            case 'daily': return date('Y-m-d H:i:s', strtotime('+1 day'));
            case '2days': return date('Y-m-d H:i:s', strtotime('+2 days'));
            case '3days': return date('Y-m-d H:i:s', strtotime('+3 days'));
            case '4days': return date('Y-m-d H:i:s', strtotime('+4 days'));
            case '5days': return date('Y-m-d H:i:s', strtotime('+5 days'));
            case 'weekly': return date('Y-m-d H:i:s', strtotime('+1 week'));
            case 'monthly': return date('Y-m-d H:i:s', strtotime('+1 month'));
            case 'quarterly': return date('Y-m-d H:i:s', strtotime('+3 months'));
            case 'annually': return date('Y-m-d H:i:s', strtotime('+1 year'));
            default: return date('Y-m-d H:i:s', strtotime('+1 month'));
        }
    }

    private function recordChargeCalculation(int $chargeAmount): void
    {
        $details = json_decode($this->detailsjson, true);
        
        $details['charge_calculations'][] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'charge_amount' => $chargeAmount,
            'total_accrued' => $this->accruedamount,
            'times_charged' => $this->timescharged,
            'method_used' => $this->getTypeName()
        ];
        
        if (count($details['charge_calculations']) > 50) {
            array_shift($details['charge_calculations']);
        }
        
        $this->detailsjson = json_encode($details);
    }

    // ───────────────────────────────
    // TESTING METHODS
    // ───────────────────────────────

    /**
     * TESTING METHOD: Advance only nexttime by X hours for a single charge
     */
    public static function advanceNextTimeById(int $chargeAi, int $hours): array
    {
        $charge = self::findFirst(['conditions' => 'ai = ?0', 'bind' => [$chargeAi]]);

        if (!$charge) {
            return ['success' => false, 'error' => "Charge with AI {$chargeAi} not found"];
        }

        try {
            $oldNextTime = $charge->nexttime;
            
            if ($charge->nexttime) {
                $charge->nexttime = date('Y-m-d H:i:s', strtotime($charge->nexttime) + ($hours * 3600));
            } else {
                $charge->nexttime = date('Y-m-d H:i:s', time() + ($hours * 3600));
            }

            $charge->updatedat = date('Y-m-d H:i:s');
            
            if ($charge->save()) {
                return [
                    'success' => true,
                    'charge_ai' => $charge->ai,
                    'chargeid' => $charge->chargeid,
                    'hours_advanced' => $hours,
                    'old_next_time' => $oldNextTime,
                    'new_next_time' => $charge->nexttime,
                    'description' => $charge->getDescriptionFromDetails(),
                    'is_now_due' => strtotime($charge->nexttime) <= time()
                ];
            } else {
                return ['success' => false, 'error' => 'Failed to save charge'];
            }

        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * TESTING METHOD: Backdate nexttime to a specific past date
     */
    public static function backdateNextTimeById(int $chargeAi, string $backdateTo): array
    {
        $charge = self::findFirst(['conditions' => 'ai = ?0', 'bind' => [$chargeAi]]);

        if (!$charge) {
            return ['success' => false, 'error' => "Charge with AI {$chargeAi} not found"];
        }

        try {
            $oldNextTime = $charge->nexttime;
            $charge->nexttime = $backdateTo;
            $charge->updatedat = date('Y-m-d H:i:s');
            
            if ($charge->save()) {
                return [
                    'success' => true,
                    'charge_ai' => $charge->ai,
                    'chargeid' => $charge->chargeid,
                    'old_next_time' => $oldNextTime,
                    'new_next_time' => $charge->nexttime,
                    'backdated_to' => $backdateTo,
                    'description' => $charge->getDescriptionFromDetails(),
                    'is_now_due' => strtotime($charge->nexttime) <= time()
                ];
            } else {
                return ['success' => false, 'error' => 'Failed to save charge'];
            }

        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * TESTING METHOD: Create test charges with short cycles (2-5 days)
     */
    public static function createTestCharges(int $holdingId, int $userId, int $productId, int $vaultId, int $holdingFk): array
    {
        $testCharges = [
            [
                'type' => 'storage',
                'description' => 'TEST - 2 Day Storage',
                'calculation' => 'flat',
                'amount' => 10.00,
                'frequency' => '2days',
                'mandatory' => true,
                'metadata' => ['currency' => 'AED', 'test_charge' => true]
            ],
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
            [
                'type' => 'platform_fee',
                'description' => 'TEST - 5 Day Platform Fee',
                'calculation' => 'capped_percentage',
                'rate' => 1.0,
                'cap_amount' => 15.00,
                'applies_to' => 'holding_value',
                'frequency' => '5days',
                'mandatory' => true,
                'metadata' => ['currency' => 'AED', 'test_charge' => true]
            ],
            [
                'type' => 'tax',
                'description' => 'TEST - VAT Charge',
                'calculation' => 'percentage', 
                'rate' => 7.5,
                'applies_to' => 'subtotal',
                'frequency' => 'monthly',
                'mandatory' => true,
                'metadata' => ['currency' => 'AED', 'test_charge' => true]
            ]
        ];

        $created = [];
        foreach ($testCharges as $chargeConfig) {
            $charge = new self();
            $charge->chargeid = random_int(900000000, 999999999);
            $charge->holdingid = $holdingId;
            $charge->holdingfk = $holdingFk;
            $charge->userid = $userId;
            $charge->productid = $productId;
            $charge->vaultid = $vaultId;
            $charge->type = self::mapChargeType($chargeConfig['type']);
            $charge->currency = 'AED';
            $charge->starttime = date('Y-m-d H:i:s');
            $charge->nexttime = self::calculateTestNextTime($chargeConfig['frequency']);
            $charge->status = self::STATUS_ACTIVE;
            $charge->activekey = self::ACTIVEKEY_ACTIVE;
            $charge->accruedamount = 0;
            $charge->timescharged = 0;
            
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
            }
        }

        return $created;
    }

    /**
     * Calculate next time for test frequencies (2-5 days)
     */
    private static function calculateTestNextTime(string $frequency): string
    {
        switch ($frequency) {
            case '2days': return date('Y-m-d H:i:s', strtotime('+2 days'));
            case '3days': return date('Y-m-d H:i:s', strtotime('+3 days'));
            case '4days': return date('Y-m-d H:i:s', strtotime('+4 days'));
            case '5days': return date('Y-m-d H:i:s', strtotime('+5 days'));
            default: return date('Y-m-d H:i:s', strtotime('+1 day'));
        }
    }

    /**
     * TESTING METHOD: Quick create with sample data for testing
     */
    public static function createQuickTestCharges(): array
    {
        $holdingId = 100001;
        $holdingFk = 1;
        $userId = 200001; 
        $productId = 300001;
        $vaultId = 400001;
        
        return self::createTestCharges($holdingId, $userId, $productId, $vaultId, $holdingFk);
    }

    /**
     * TESTING METHOD: List all charges with their AI and basic info
     */
    public static function listAllChargesForTesting(): array
    {
        $charges = self::find([
            'conditions' => 'activekey = ?0',
            'bind' => [self::ACTIVEKEY_ACTIVE],
            'order' => 'ai ASC'
        ]);

        $list = [];
        foreach ($charges as $charge) {
            $list[] = [
                'ai' => $charge->ai,
                'chargeid' => $charge->chargeid,
                'type' => $charge->getTypeName(),
                'description' => $charge->getDescriptionFromDetails(),
                'next_time' => $charge->nexttime,
                'status' => $charge->getStatusName(),
                'times_charged' => $charge->timescharged,
                'total_accrued' => $charge->accruedamount / 100
            ];
        }

        return $list;
    }

    /**
     * Get charge description from detailsjson
     */
    private function getDescriptionFromDetails(): string
    {
        $details = json_decode($this->detailsjson, true);
        return $details['current_rule']['description'] ?? 'Unknown Charge';
    }

    /**
     * Get type name for display
     */
    public function getTypeName(): string
    {
        $map = [
            self::TYPE_STORAGE        => 'Storage',
            self::TYPE_INSURANCE      => 'Insurance',
            self::TYPE_SERVICING      => 'Servicing',
            self::TYPE_TAX            => 'Tax',
            self::TYPE_PLATFORM_FEE   => 'Platform Fee',
            self::TYPE_PENALTY        => 'Penalty',
            self::TYPE_PROMOTIONAL    => 'Promotional',
            self::TYPE_ADMINISTRATIVE => 'Administrative'
        ];
        return $map[$this->type] ?? 'Unknown';
    }

    /**
     * Get status name for display
     */
    public function getStatusName(): string
    {
        $map = [
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_PAUSED => 'Paused',
            self::STATUS_WAIVED => 'Waived',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_ERROR => 'Error',
            self::STATUS_PAID => 'Paid'
        ];
        return $map[$this->status] ?? 'Unknown';
    }

    /**
     * Map string type to integer constant
     */
    private static function mapChargeType(string $type): int
    {
        $map = [
            'storage'        => self::TYPE_STORAGE,
            'insurance'      => self::TYPE_INSURANCE,
            'servicing'      => self::TYPE_SERVICING,
            'tax'            => self::TYPE_TAX,
            'platform_fee'   => self::TYPE_PLATFORM_FEE,
            'penalty'        => self::TYPE_PENALTY,
            'promotional'    => self::TYPE_PROMOTIONAL,
            'administrative' => self::TYPE_ADMINISTRATIVE,
            'fee'            => self::TYPE_PLATFORM_FEE, // Alias for platform_fee
        ];
        
        return $map[$type] ?? self::TYPE_ADMINISTRATIVE; // Default to administrative
    }

    /**
     * Process all due charges and return results
     */
    public static function processDueCharges(): array
    {
        $results = ['processed' => 0, 'failed' => 0, 'details' => []];
        $dueCharges = self::getDueCharges();
        
        foreach ($dueCharges as $charge) {
            if ($charge->calculateAndAccrueCharge()) {
                $results['processed']++;
                $results['details'][$charge->chargeid] = 'success';
            } else {
                $results['failed']++;
                $results['details'][$charge->chargeid] = 'failed';
            }
        }
        
        return $results;
    }










    /**
     * TESTING: Advance charge nexttime by X hours
     */
    public static function advanceChargeTime(int $chargeAi, int $hours): array
    {
        $charge = self::findFirst([
            'conditions' => 'ai = ?0',
            'bind' => [$chargeAi]
        ]);

        if (!$charge) {
            return ['success' => false, 'error' => "Charge with AI {$chargeAi} not found"];
        }

        try {
            $oldNextTime = $charge->nexttime;
            
            if ($charge->nexttime) {
                $charge->nexttime = date('Y-m-d H:i:s', strtotime($charge->nexttime) + ($hours * 3600));
            } else {
                $charge->nexttime = date('Y-m-d H:i:s', time() + ($hours * 3600));
            }

            $charge->updatedat = date('Y-m-d H:i:s');
            
            if ($charge->save()) {
                return [
                    'success' => true,
                    'charge_ai' => $charge->ai,
                    'chargeid' => $charge->chargeid,
                    'hours_advanced' => $hours,
                    'old_next_time' => $oldNextTime,
                    'new_next_time' => $charge->nexttime,
                    'description' => $charge->getDescriptionFromDetails(),
                    'is_now_due' => strtotime($charge->nexttime) <= time()
                ];
            } else {
                return ['success' => false, 'error' => 'Failed to save charge'];
            }

        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * TESTING: Backdate charge nexttime to specific past datetime
     */
    public static function backdateChargeTime(int $chargeAi, string $backdateTo): array
    {
        $charge = self::findFirst([
            'conditions' => 'ai = ?0',
            'bind' => [$chargeAi]
        ]);

        if (!$charge) {
            return ['success' => false, 'error' => "Charge with AI {$chargeAi} not found"];
        }

        try {
            $oldNextTime = $charge->nexttime;
            $charge->nexttime = $backdateTo;
            $charge->updatedat = date('Y-m-d H:i:s');
            
            if ($charge->save()) {
                return [
                    'success' => true,
                    'charge_ai' => $charge->ai,
                    'chargeid' => $charge->chargeid,
                    'old_next_time' => $oldNextTime,
                    'new_next_time' => $charge->nexttime,
                    'backdated_to' => $backdateTo,
                    'description' => $charge->getDescriptionFromDetails(),
                    'is_now_due' => strtotime($charge->nexttime) <= time()
                ];
            } else {
                return ['success' => false, 'error' => 'Failed to save charge'];
            }

        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * TESTING: Set charge nexttime to specific datetime
     */
    public static function setChargeTime(int $chargeAi, string $newDateTime): array
    {
        $charge = self::findFirst([
            'conditions' => 'ai = ?0',
            'bind' => [$chargeAi]
        ]);

        if (!$charge) {
            return ['success' => false, 'error' => "Charge with AI {$chargeAi} not found"];
        }

        try {
            $oldNextTime = $charge->nexttime;
            $charge->nexttime = $newDateTime;
            $charge->updatedat = date('Y-m-d H:i:s');
            
            if ($charge->save()) {
                $now = time();
                $newTime = strtotime($newDateTime);
                $hoursUntilDue = round(($newTime - $now) / 3600, 1);
                
                return [
                    'success' => true,
                    'charge_ai' => $charge->ai,
                    'chargeid' => $charge->chargeid,
                    'old_next_time' => $oldNextTime,
                    'new_next_time' => $charge->nexttime,
                    'set_to' => $newDateTime,
                    'hours_until_due' => $hoursUntilDue,
                    'is_past_due' => $newTime < $now,
                    'description' => $charge->getDescriptionFromDetails()
                ];
            } else {
                return ['success' => false, 'error' => 'Failed to set charge time'];
            }

        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}