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
     * TESTING METHOD: Quick create with sample data for testing
     */
    public static function createQuickTestCharges(): array
    {
        // Use sample data for quick testing
        $holdingId = 100001;
        $holdingFk = 1;
        $userId = 200001; 
        $productId = 300001;
        $vaultId = 400001;
        
        return self::createTestCharges($holdingId, $userId, $productId, $vaultId, $holdingFk);
    }

    /**
     * TESTING METHOD: Create test charges from existing holding data
     */
    public static function createTestChargesFromHolding(int $holdingId): array
    {
        // Get the holding to extract required foreign keys
        $holding = \Model\Holdings::findFirst($holdingId);
        if (!$holding) {
            throw new Exception("Holding $holdingId not found");
        }
        
        return self::createTestCharges(
            $holdingId,
            $holding->userid,      // userid from holding
            $holding->productid,   // productid from holding  
            $holding->vaultid,     // vaultid from holding
            $holding->ai           // holdingfk (internal PK)
        );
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
     * TESTING METHOD: Process all due charges and return detailed results
     */
    public static function processDueChargesWithReport(): array
    {
        $results = [
            'processed' => 0,
            'failed' => 0,
            'details' => [],
            'total_accrued' => 0,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        $dueCharges = self::getDueCharges();
        
        foreach ($dueCharges as $charge) {
            $beforeAmount = $charge->accruedamount;
            $beforeTimes = $charge->timescharged;
            
            if ($charge->processCharge(100000.00)) { // Using 100,000 as test base amount
                $results['processed']++;
                $results['total_accrued'] += ($charge->accruedamount - $beforeAmount);
                $results['details'][$charge->chargeid] = [
                    'status' => 'success',
                    'charge_type' => $charge->getTypeName(),
                    'before_amount' => $beforeAmount,
                    'after_amount' => $charge->accruedamount,
                    'charge_amount' => $charge->accruedamount - $beforeAmount,
                    'times_charged_before' => $beforeTimes,
                    'times_charged_after' => $charge->timescharged,
                    'next_charge_date' => $charge->nexttime
                ];
            } else {
                $results['failed']++;
                $results['details'][$charge->chargeid] = [
                    'status' => 'failed',
                    'charge_type' => $charge->getTypeName(),
                    'error' => 'Processing failed'
                ];
            }
        }

        return $results;
    }

    /**
     * TESTING METHOD: Get charge schedule overview
     */
    public static function getTestScheduleOverview(): array
    {
        $charges = self::find([
            'conditions' => 'activekey = ?0 AND detailsjson LIKE ?1',
            'bind' => [self::ACTIVEKEY_ACTIVE, '%test_charge%']
        ]);

        $overview = [];
        foreach ($charges as $charge) {
            $details = json_decode($charge->detailsjson, true);
            $overview[] = [
                'chargeid' => $charge->chargeid,
                'type' => $charge->getTypeName(),
                'description' => $details['current_rule']['description'] ?? 'Unknown',
                'frequency' => $details['current_rule']['frequency'] ?? 'unknown',
                'next_charge' => $charge->nexttime,
                'times_charged' => $charge->timescharged,
                'total_accrued' => $charge->accruedamount / 100, // Convert back to readable
                'status' => $charge->getStatusName()
            ];
        }

        return $overview;
    }

    /**
     * TESTING METHOD: Reset all test charges (clear accrued amounts)
     */
    public static function resetTestCharges(): array
    {
        $results = ['reset' => 0, 'errors' => []];

        $testCharges = self::find([
            'conditions' => 'activekey = ?0 AND detailsjson LIKE ?1',
            'bind' => [self::ACTIVEKEY_ACTIVE, '%test_charge%']
        ]);

        foreach ($testCharges as $charge) {
            try {
                $charge->accruedamount = 0;
                $charge->timescharged = 0;
                $charge->lasttime = null;
                $charge->nexttime = self::calculateTestNextTime(
                    json_decode($charge->detailsjson, true)['current_rule']['frequency'] ?? 'daily'
                );
                $charge->updatedat = date('Y-m-d H:i:s');
                
                if ($charge->save()) {
                    $results['reset']++;
                }
            } catch (Exception $e) {
                $results['errors'][$charge->chargeid] = $e->getMessage();
            }
        }

        return $results;
    }



    /**
     * TESTING METHOD: Advance only nexttime by X hours for a single charge
     */
    public static function advanceNextTimeById(int $chargeAi, int $hours): array
    {
        $charge = self::findFirst([
            'conditions' => 'ai = ?0',
            'bind' => [$chargeAi]
        ]);

        if (!$charge) {
            return [
                'success' => false,
                'error' => "Charge with AI {$chargeAi} not found"
            ];
        }

        return self::advanceNextTimeByInstance($charge, $hours);
    }

    /**
     * TESTING METHOD: Advance only nexttime by X hours for charge instance
     */
    private static function advanceNextTimeByInstance(self $charge, int $hours): array
    {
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
                return [
                    'success' => false,
                    'error' => 'Failed to save charge',
                    'validation_errors' => $charge->getMessages()
                ];
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * TESTING METHOD: Backdate nexttime to a specific past date
     */
    public static function backdateNextTimeById(int $chargeAi, string $backdateTo): array
    {
        $charge = self::findFirst([
            'conditions' => 'ai = ?0',
            'bind' => [$chargeAi]
        ]);

        if (!$charge) {
            return [
                'success' => false,
                'error' => "Charge with AI {$chargeAi} not found"
            ];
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
                return [
                    'success' => false,
                    'error' => 'Failed to save charge'
                ];
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * TESTING METHOD: Process charge pretending we're at a specific datetime
     */
    public static function processChargeAtTime(int $chargeAi, string $simulatedTime, float $baseAmount = null): array
    {
        $charge = self::findFirst([
            'conditions' => 'ai = ?0',
            'bind' => [$chargeAi]
        ]);

        if (!$charge) {
            return [
                'success' => false,
                'error' => "Charge with AI {$chargeAi} not found"
            ];
        }

        // Store original time for restoration
        $originalNextTime = $charge->nexttime;
        $originalLastTime = $charge->lasttime;

        try {
            // Simulate that we're at the specified time by checking if charge is due
            $isDueAtSimulatedTime = $charge->nexttime && strtotime($charge->nexttime) <= strtotime($simulatedTime);
            
            if (!$isDueAtSimulatedTime) {
                return [
                    'success' => false,
                    'error' => "Charge is not due at simulated time {$simulatedTime}",
                    'next_time' => $charge->nexttime,
                    'simulated_time' => $simulatedTime,
                    'is_due' => false
                ];
            }

            // Process the charge (this will use current time for timestamps, but that's okay for testing)
            $beforeAmount = $charge->accruedamount;
            $beforeTimes = $charge->timescharged;
            
            if ($charge->processCharge($baseAmount)) {
                return [
                    'success' => true,
                    'charge_ai' => $charge->ai,
                    'chargeid' => $charge->chargeid,
                    'simulated_time' => $simulatedTime,
                    'processed_at_actual' => date('Y-m-d H:i:s'),
                    'accrual_impact' => [
                        'before_amount' => $beforeAmount,
                        'after_amount' => $charge->accruedamount,
                        'charge_amount' => $charge->accruedamount - $beforeAmount,
                        'before_times' => $beforeTimes,
                        'after_times' => $charge->timescharged
                    ],
                    'description' => $charge->getDescriptionFromDetails(),
                    'next_charge_scheduled' => $charge->nexttime
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'Charge processing failed',
                    'simulated_time' => $simulatedTime
                ];
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * TESTING METHOD: Set charge to be due at a specific future datetime
     */
    public static function setDueAtTime(int $chargeAi, string $dueDateTime): array
    {
        $charge = self::findFirst([
            'conditions' => 'ai = ?0',
            'bind' => [$chargeAi]
        ]);

        if (!$charge) {
            return [
                'success' => false,
                'error' => "Charge with AI {$chargeAi} not found"
            ];
        }

        try {
            $oldNextTime = $charge->nexttime;
            $charge->nexttime = $dueDateTime;
            $charge->updatedat = date('Y-m-d H:i:s');
            
            if ($charge->save()) {
                $now = time();
                $dueTime = strtotime($dueDateTime);
                $hoursUntilDue = round(($dueTime - $now) / 3600, 1);
                
                return [
                    'success' => true,
                    'charge_ai' => $charge->ai,
                    'chargeid' => $charge->chargeid,
                    'old_next_time' => $oldNextTime,
                    'new_next_time' => $charge->nexttime,
                    'due_at' => $dueDateTime,
                    'hours_until_due' => $hoursUntilDue,
                    'is_past_due' => $dueTime < $now,
                    'description' => $charge->getDescriptionFromDetails()
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'Failed to set due time'
                ];
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * TESTING METHOD: Check if charge is due at specific time
     */
    public static function checkDueStatusAtTime(int $chargeAi, string $checkTime): array
    {
        $charge = self::findFirst([
            'conditions' => 'ai = ?0',
            'bind' => [$chargeAi]
        ]);

        if (!$charge) {
            return [
                'success' => false,
                'error' => "Charge with AI {$chargeAi} not found"
            ];
        }

        $checkTimestamp = strtotime($checkTime);
        $nextTimeTimestamp = $charge->nexttime ? strtotime($charge->nexttime) : null;
        
        $isDue = $nextTimeTimestamp && $nextTimeTimestamp <= $checkTimestamp;
        $hoursUntilDue = $nextTimeTimestamp ? round(($nextTimeTimestamp - $checkTimestamp) / 3600, 1) : null;

        return [
            'success' => true,
            'charge_ai' => $charge->ai,
            'chargeid' => $charge->chargeid,
            'check_time' => $checkTime,
            'next_charge_time' => $charge->nexttime,
            'is_due_at_check_time' => $isDue,
            'hours_until_due' => $hoursUntilDue,
            'description' => $charge->getDescriptionFromDetails()
        ];
    }

    /**
     * TESTING METHOD: Get charge description from detailsjson
     */
    private function getDescriptionFromDetails(): string
    {
        $details = json_decode($this->detailsjson, true);
        return $details['current_rule']['description'] ?? 'Unknown Charge';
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
     * TESTING METHOD: Find charges by description pattern
     */
    public static function findChargesByDescription(string $pattern): array
    {
        $charges = self::find([
            'conditions' => 'activekey = ?0 AND detailsjson LIKE ?1',
            'bind' => [self::ACTIVEKEY_ACTIVE, "%{$pattern}%"]
        ]);

        $results = [];
        foreach ($charges as $charge) {
            $results[] = [
                'ai' => $charge->ai,
                'chargeid' => $charge->chargeid,
                'description' => $charge->getDescriptionFromDetails(),
                'next_time' => $charge->nexttime
            ];
        }

        return $results;
    }
}