<?php

namespace Models;

class HoldingCharges extends AaModel
{
    public $ai;
    public $chargeid;
    public $holdingfk;
    public $holdingid;
    public $userid;
    public $productid;
    public $vaultid;
    public $currency;
    public $type;
    public $enddate;
    public $starttime;
    public $lasttime;
    public $nexttime;
    public $timescharged;
    public $accruedamount;
    public $status;
    public $activekey;
    public $detailsjson;
    public $batchid;
    public $processinglock;
    public $createdat;
    public $updatedat;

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

    /**
     * Create charges from product rules during purchase
     */
    public static function createFromPurchase(array $purchaseData, int $holdingId, int $userId, int $productId, int $vaultId, int $holdingFk): array
    {
        $createdCharges = [];
        
        // Get product to read current charge rules
        $product = Products::findFirst($productId);
        if (!$product) {
            return $createdCharges;
        }
        
        $productDetails = json_decode($product->propertiesjson, true) ?? [];
        $chargeRules = $productDetails['chargeRules'] ?? [];
        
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
                    $charge->lasttime = $charge->starttime;
                    $charge->enddate = $charge->starttime;
                    $charge->nexttime = null;
                    $charge->timescharged = 1;
                    $charge->status = self::STATUS_COMPLETED;
                    // Calculate and set delivery amount
                    $deliveryAmount = self::calculateDeliveryAmount($rule, $purchaseData);
                    $charge->accruedamount = DBMoneyFormat::toDB($deliveryAmount, $charge->currency);
                    break;
                    
                case self::TYPE_TAX:
                    $charge->starttime = date('Y-m-d H:i:s');
                    $charge->lasttime = null;
                    $charge->enddate = null;
                    $charge->nexttime = null;
                    $charge->timescharged = 0;
                    $charge->status = self::STATUS_ACTIVE;
                    break;
                    
                case self::TYPE_STORAGE:
                    $charge->starttime = date('Y-m-d H:i:s');
                    $charge->lasttime = null;
                    $charge->enddate = null;
                    $charge->nexttime = date('Y-m-d H:i:s', strtotime('+1 month'));
                    $charge->timescharged = 0;
                    $charge->status = self::STATUS_ACTIVE;
                    break;
            }
            
            $charge->detailsjson = json_encode([
                'version' => '1.0',
                'createdAt' => date('Y-m-d H:i:s'),
                'source' => 'purchase_creation',
                'currentRule' => $rule,
                'ruleHistory' => [],
                'chargeHistory' => []
            ]);
            
            $charge->createdat = date('Y-m-d H:i:s');
            $charge->updatedat = date('Y-m-d H:i:s');
            
            if ($charge->save()) {
                $createdCharges[] = $charge->chargeid;
            }
        }
        
        return $createdCharges;
    }

    /**
     * Calculate delivery amount based on rule
     */
    private static function calculateDeliveryAmount(array $rule, array $purchaseData): float
    {
        $calculationType = $rule['calculation'] ?? 'flat';
        $amount = 0;

        if ($calculationType === 'flat') {
            $amount = $rule['amount'] ?? 0;
        } 
        else if ($calculationType === 'perGram') {
            $ratePerGram = $rule['ratePerGram'] ?? 0;
            $quantity = $purchaseData['purchase']['quantity'] ?? 0;
            $amount = $ratePerGram * $quantity;
        }

        // Apply min/max
        $minCharge = $rule['minCharge'] ?? 0;
        $maxCharge = $rule['maxCharge'] ?? PHP_FLOAT_MAX;
        $amount = max($minCharge, $amount);
        $amount = min($maxCharge, $amount);

        return $amount;
    }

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
        if ($this->type !== self::TYPE_STORAGE) {
            return false;
        }

        if (!$this->lockForProcessing('CHARGE-' . date('YmdHis'))) {
            return false;
        }

        try {
            // Get latest rules from product
            $product = Products::findFirst($this->productid);
            if (!$product) {
                return false;
            }

            $productDetails = json_decode($product->propertiesjson, true) ?? [];
            $currentProductRules = $productDetails['chargeRules'] ?? [];
            $currentProductRule = null;
            
            foreach ($currentProductRules as $rule) {
                if ($rule['type'] === 'storage') {
                    $currentProductRule = $rule;
                    break;
                }
            }

            if (!$currentProductRule) {
                return false;
            }

            // Check if rule has changed and update if needed
            $ruleChanged = $this->updateRuleIfChanged($currentProductRule);
            
            // Calculate charge amount with full details
            $calculationResult = $this->calculateStorageCharge($currentProductRule);
            $chargeAmount = $calculationResult['amount'];
            $calculationDetails = $calculationResult['calculationDetails'];
            
            if ($chargeAmount > 0) {
                $previousTotal = $this->accruedamount;
                
                // Update core columns
                $this->accruedamount += $chargeAmount;
                $this->timescharged += 1;
                $this->lasttime = date('Y-m-d H:i:s');
                $this->nexttime = $this->calculateNextChargeDate();
                $this->updatedat = date('Y-m-d H:i:s');
                
                // Record charge calculation with full details
                $this->recordChargeCalculation($chargeAmount, $previousTotal, $ruleChanged, $calculationDetails);
                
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
        $currentRule = $details['currentRule'] ?? [];
        
        if ($this->rulesAreDifferent($currentRule, $newRule)) {
            $details['ruleHistory'][] = [
                'rule' => $currentRule,
                'retiredAt' => date('Y-m-d H:i:s'),
                'reason' => 'rule_updated'
            ];
            
            $details['currentRule'] = $newRule;
            $this->detailsjson = json_encode($details);
            return true;
        }
        
        return false;
    }

    /**
     * Compare rules for changes using proper deep comparison
     */
    private function rulesAreDifferent(array $oldRule, array $newRule): bool
    {
        $normalizedOld = $this->normalizeRuleForComparison($oldRule);
        $normalizedNew = $this->normalizeRuleForComparison($newRule);
        return $normalizedOld != $normalizedNew;
    }

    /**
     * Normalize rule by removing runtime fields and sorting
     */
    private function normalizeRuleForComparison(array $rule): array
    {
        $runtimeFields = ['id', 'createdAt', 'updatedAt', 'version', 'batchId', 'lastApplied'];
        $normalized = $rule;
        
        foreach ($runtimeFields as $field) {
            unset($normalized[$field]);
        }
        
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
     * Calculate storage charge with detailed tracking
     */
    private function calculateStorageCharge(array $rule): array
    {
        $holding = Holdings::findFirst($this->holdingfk);
        if (!$holding) {
            return [/* error */];
        }

        $calculationType = $rule['calculation'] ?? 'flat';
        $quantity = $holding->quantity ?? 0;
        $amount = 0;

        $calculationDetails = [
            'quantityUsed' => $quantity,
            'rateApplied' => 0,
            'calculatedRaw' => 0,
            'minCharge' => $rule['minCharge'] ?? 0,
            'maxCharge' => $rule['maxCharge'] ?? PHP_FLOAT_MAX,
            'minApplied' => false,
            'maxApplied' => false,
            'finalAmount' => 0
        ];

        if ($calculationType === 'flat') {
            $amount = $rule['amount'] ?? 0;
            $calculationDetails['rateApplied'] = 'flat';
            $calculationDetails['calculatedRaw'] = $amount;
        } 
        elseif ($calculationType === 'perGram') {  // ← Now uses perGram
            $ratePerGram = $rule['ratePerGram'] ?? 0;
            $calculatedRaw = $ratePerGram * $quantity;
            $calculationDetails['rateApplied'] = $ratePerGram;
            $calculationDetails['calculatedRaw'] = $calculatedRaw;
            $amount = $calculatedRaw;
        }
        elseif ($calculationType === 'percentage') {
            // Handle percentage-based (e.g., insurance)
            $rate = $rule['rate'] ?? 0;
            $value = $this->getHoldingValue(); // Not implemented here
            $amount = $value * ($rate / 100);
        }

        $minCharge = $rule['minCharge'] ?? 0;
        $maxCharge = $rule['maxCharge'] ?? PHP_FLOAT_MAX;

        $calculationDetails['minApplied'] = $amount < $minCharge;
        $calculationDetails['maxApplied'] = $amount > $maxCharge;

        if ($calculationDetails['minApplied']) {
            $amount = $minCharge;
        }
        if ($calculationDetails['maxApplied']) {
            $amount = $maxCharge;
        }

        $calculationDetails['finalAmount'] = $amount;

        return [
            'amount' => DBMoneyFormat::toDB($amount, $this->currency),
            'calculationDetails' => $calculationDetails
        ];
    }

    // /**
    //  * Calculate storage charge with detailed tracking
    //  */
    // private function calculateStorageCharge(array $rule): array
    // {
    //     $holding = Holdings::findFirst($this->holdingfk);
    //     if (!$holding) {
    //         return [
    //             'amount' => 0,
    //             'calculationDetails' => [
    //                 'error' => 'Holding not found',
    //                 'quantityUsed' => 0,
    //                 'rateApplied' => 0,
    //                 'calculatedRaw' => 0,
    //                 'minCharge' => $rule['minCharge'] ?? 0,
    //                 'maxCharge' => $rule['maxCharge'] ?? PHP_FLOAT_MAX,
    //                 'minApplied' => false,
    //                 'maxApplied' => false,
    //                 'finalAmount' => 0
    //             ]
    //         ];
    //     }

    //     $calculationType = $rule['calculation'] ?? 'flat';
    //     $quantity = $holding->quantity ?? 0;
    //     $amount = 0;
    //     $calculationDetails = [
    //         'quantityUsed' => $quantity,
    //         'rateApplied' => 0,
    //         'calculatedRaw' => 0,
    //         'minCharge' => $rule['minCharge'] ?? 0,
    //         'maxCharge' => $rule['maxCharge'] ?? PHP_FLOAT_MAX,
    //         'minApplied' => false,
    //         'maxApplied' => false,
    //         'finalAmount' => 0
    //     ];

    //     if ($calculationType === 'flat') {
    //         $amount = $rule['amount'] ?? 0;
    //         $calculationDetails['rateApplied'] = 'flat';
    //         $calculationDetails['calculatedRaw'] = $amount;
    //     } 
    //     else if ($calculationType === 'perGram') {
    //         $ratePerGram = $rule['ratePerGram'] ?? 0;
    //         $calculatedRaw = $ratePerGram * $quantity;
            
    //         $calculationDetails['rateApplied'] = $ratePerGram;
    //         $calculationDetails['calculatedRaw'] = $calculatedRaw;
    //         $amount = $calculatedRaw;
    //     }

    //     // Track min/max application
    //     $minCharge = $rule['minCharge'] ?? 0;
    //     $maxCharge = $rule['maxCharge'] ?? PHP_FLOAT_MAX;
        
    //     $calculationDetails['minApplied'] = $amount < $minCharge;
    //     $calculationDetails['maxApplied'] = $amount > $maxCharge;
        
    //     // Apply min/max
    //     if ($calculationDetails['minApplied']) {
    //         $amount = $minCharge;
    //     }
    //     if ($calculationDetails['maxApplied']) {
    //         $amount = $maxCharge;
    //     }
        
    //     $calculationDetails['finalAmount'] = $amount;

    //     return [
    //         'amount' => DBMoneyFormat::toDB($amount, $this->currency),
    //         'calculationDetails' => $calculationDetails
    //     ];
    // }

    /**
     * Record charge calculation with full calculation details
     */
    private function recordChargeCalculation(int $chargeAmount, int $previousTotal, bool $ruleChanged, array $calculationDetails): void
    {
        $details = json_decode($this->detailsjson, true);
        
        $chargeRecord = [
            'batchId' => $this->batchid,
            'ruleApplied' => $details['currentRule']['id'] ?? 'UNKNOWN',
            'ruleChanged' => $ruleChanged,
            'calculationData' => [
                'ruleUsed' => $details['currentRule'],
                'currency' => $this->currency,
                'quantityGrams' => $calculationDetails['quantityUsed'],
                'ratePerGram' => $calculationDetails['rateApplied'],
                'calculatedRawAmount' => $calculationDetails['calculatedRaw'],
                'minChargeThreshold' => $calculationDetails['minCharge'],
                'maxChargeThreshold' => $calculationDetails['maxCharge'],
                'minChargeApplied' => $calculationDetails['minApplied'],
                'maxChargeApplied' => $calculationDetails['maxApplied'],
                'finalCalculatedAmount' => DBMoneyFormat::fromDBasNumeric($chargeAmount, $this->currency),
                'holdingQuantity' => $calculationDetails['quantityUsed']
            ],
            'timing' => [
                'scheduledTime' => $this->nexttime,
                'processedTime' => date('Y-m-d H:i:s'),
                'nextSchedule' => $this->calculateNextChargeDate()
            ],
            'accrualImpact' => [
                'chargeAmount' => $chargeAmount,
                'previousTotal' => $previousTotal,
                'newTotal' => $this->accruedamount,
                'timesCharged' => $this->timescharged
            ]
        ];
        
        $details['chargeHistory'][] = $chargeRecord;
        
        if (count($details['chargeHistory']) > 100) {
            array_shift($details['chargeHistory']);
        }
        
        $this->detailsjson = json_encode($details);
    }

    /**
     * Apply tax charge using the rule from product
     */
    public function applyTaxChargeAuto(float $taxableBase, string $description = ''): bool
    {
        if ($this->type !== self::TYPE_TAX) {
            return false;
        }

        $details = json_decode($this->detailsjson, true);
        $rule = $details['currentRule'];
        
        // Only auto-calculate if allowed
        if (!($rule['autoCalculate'] ?? false)) {
            return false;
        }

        $taxRate = $rule['rate'] ?? 0;
        $taxAmount = $taxableBase * ($taxRate / 100);
        $taxAmountDB = DBMoneyFormat::toDB($taxAmount, $this->currency);

        $previousTotal = $this->accruedamount;
        $this->accruedamount += $taxAmountDB;
        $this->timescharged += 1;
        $this->lasttime = date('Y-m-d H:i:s');
        $this->enddate = date('Y-m-d H:i:s');  // Mark as done
        $this->status = self::STATUS_COMPLETED;  // ← Critical: no more accrual
        $this->nexttime = null;
        $this->updatedat = date('Y-m-d H:i:s');

        $this->recordTaxApplication($taxAmountDB, $previousTotal, $description, $taxableBase, $taxRate);

        return $this->save();
    }

    // /**
    //  * Apply tax charge using the rule from product
    //  */
    // public function applyTaxChargeAuto(float $taxableBase, string $description = ''): bool
    // {
    //     if ($this->type !== self::TYPE_TAX) {
    //         return false;
    //     }

    //     $details = json_decode($this->detailsjson, true);
    //     $rule = $details['currentRule'];
        
    //     // Calculate tax using the product rule
    //     $taxRate = $rule['rate'] ?? 0;
    //     $taxAmount = $taxableBase * ($taxRate / 100);
        
    //     $taxAmountDB = DBMoneyFormat::toDB($taxAmount, $this->currency);
    //     $previousTotal = $this->accruedamount;
        
    //     $this->accruedamount += $taxAmountDB;
    //     $this->timescharged += 1;
    //     $this->lasttime = date('Y-m-d H:i:s');
    //     $this->enddate = date('Y-m-d H:i:s');
    //     $this->updatedat = date('Y-m-d H:i:s');
        
    //     // Record tax application with calculation details
    //     $this->recordTaxApplication($taxAmountDB, $previousTotal, $description, $taxableBase, $taxRate);
        
    //     return $this->save();
    // }

    private function recordTaxApplication(int $taxAmount, int $previousTotal, string $description, float $taxableBase, float $taxRate): void
    {
        $details = json_decode($this->detailsjson, true);
        
        $taxRecord = [
            'batchId' => 'TAX-' . date('YmdHis'),
            'ruleApplied' => $details['currentRule']['id'] ?? 'UNKNOWN',
            'calculationData' => [
                'ruleUsed' => $details['currentRule'],
                'taxableBase' => $taxableBase,
                'taxRate' => $taxRate,
                'calculatedTax' => DBMoneyFormat::fromDBasNumeric($taxAmount, $this->currency),
                'description' => $description,
                'currency' => $this->currency
            ],
            'timing' => [
                'scheduledTime' => null,
                'processedTime' => date('Y-m-d H:i:s'),
                'nextSchedule' => null
            ],
            'accrualImpact' => [
                'chargeAmount' => $taxAmount,
                'previousTotal' => $previousTotal,
                'newTotal' => $this->accruedamount,
                'timesCharged' => $this->timescharged
            ]
        ];
        
        $details['chargeHistory'][] = $taxRecord;
        $this->detailsjson = json_encode($details);
    }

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
        $this->enddate = date('Y-m-d H:i:s');
        $this->updatedat = date('Y-m-d H:i:s');
        return $this->save();
    }

    /**
     * Mark all holding charges as paid (during sale settlement)
     */
    public static function markAllAsPaidForHolding(int $holdingId): bool
    {
        $charges = self::find([
            'conditions' => 'holdingid = ?0 AND status = ?1',
            'bind' => [$holdingId, self::STATUS_ACTIVE]
        ]);

        foreach ($charges as $charge) {
            $charge->markAsPaid();
        }

        return true;
    }

    private function calculateNextChargeDate(): string
    {
        $details = json_decode($this->detailsjson, true);
        $frequency = $details['currentRule']['frequency'] ?? 'monthly';
        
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
}