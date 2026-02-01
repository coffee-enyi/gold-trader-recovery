<?php

namespace Models;

class Wallets extends AaModel
{
    public $ai;          // Auto-increment primary key
    public $userid;      // FK → Users.intid (owner of this wallet)
    public $balance;     // Current wallet balance (numeric, in minor/base units)
    public $currency;    // Currency code (e.g., USD, AED)
    public $detailsjson; // JSON field for metadata, rolling history, or audit snippets
    public $txcount;     // Number of transactions recorded against this wallet
    public $status;      // Wallet status (ACTIVE, FULL, FROZEN, LIENED, SUSPENDED, DORMANT)
    public $createdat;   // Timestamp when wallet was created
    public $updatedat;   // Timestamp of last update
    public $filledat;    // When this wallet was marked full (used to chain segments)

    // Status constants
    const STATUS_ACTIVE    = 1; // Normal operational wallet
    const STATUS_FULL      = 2; // Wallet record reached its capacity; system rolls over to new one
    const STATUS_FROZEN    = 3; // Temporarily locked (e.g., fraud suspicion)
    const STATUS_LIENED    = 4; // Funds on hold by mandate/dispute
    const STATUS_SUSPENDED = 5; // Blocked by system (e.g., policy violation)
    const STATUS_DORMANT   = 6; // Inactive for a long period

    // Transaction limits
    const MAX_TRANSACTIONS_PER_SEGMENT = 5000;
    const DEFAULT_CURRENCY = 'AED';

    /**
     * Get all wallet segments for user (for audit/history)
     */
    public static function getAllSegments(int $userid): \Phalcon\Mvc\Model\ResultsetInterface
    {
        return self::find([
            'conditions' => 'userid = ?0 ORDER BY createdat ASC',
            'bind' => [$userid]
        ]);
    }

    /**
     * Format wallet balance for display
     */
    public function getFormattedBalance($withSymbol = true): string
    {
        return DBMoneyFormat::fromDB($this->balance, $this->currency, 'unit', $withSymbol);
    }

    /**
     * Get balance in subunits (cents, kobo, etc.)
     */
    public function getBalanceInSubunits($withSymbol = false): string
    {
        return DBMoneyFormat::fromDB($this->balance, $this->currency, 'subunit', $withSymbol);
    }

    /**
     * Validate wallet can accept transaction
     */
    public function canTransact(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if wallet is at capacity
     */
    public function isAtCapacity(): bool
    {
        return $this->txcount >= 5000; // Make this configurable
    }

    /**
     * Verify integrity of flow records
     */
    public function verifyIntegrity(): bool
    {
        $details = json_decode($this->detailsjson, true);
        if (!isset($details['flow'])) return true;

        $runningBalance = 0; // Or get from previous segment
        
        foreach ($details['flow'] as $txKey => $tx) {
            // Verify old balance matches running total
            if ($tx['ob'] !== $runningBalance) {
                return false;
            }
            
            // Calculate new balance
            $expectedBalance = $tx['tpy'] === 'credit' 
                ? $tx['ob'] + $tx['amt']
                : $tx['ob'] - $tx['amt'];
                
            if ($tx['nb'] !== $expectedBalance) {
                return false;
            }
            
            $runningBalance = $tx['nb'];
        }
        
        return $runningBalance === $this->balance;
    }

    // /**
    //  * Add transaction to flow
    //  */
    // public function addTransaction(array $txData): void
    // {
    //     $details = json_decode($this->detailsjson ?: '{}', true);
        
    //     if (!isset($details['flow'])) {
    //         $details['flow'] = [];
    //     }
        
    //     // Generate transaction key (ymd-version-counter format)
    //     $txKey = $this->generateTransactionKey();
    //     $details['flow'][$txKey] = $txData;
        
    //     $this->detailsjson = json_encode($details);
    //     $this->txcount++;
    //     $this->updatedat = date('Y-m-d H:i:s');
    // }

    // private function generateTransactionKey(): string
    // {
    //     return date('ymd') . '-' . substr(md5(uniqid()), 0, 3) . '-' . str_pad($this->txcount + 1, 4, '0', STR_PAD_LEFT);
    // }

    // /**
    //  * Generate secure random lowercase characters
    //  */
    // private function generateRandomChars(int $length): string
    // {
    //     $result = '';
    //     for ($i = 0; $i < $length; $i++) {
    //         $result .= $this->chars[random_int(0, 25)];
    //     }
    //     return $result;
    // }

    // /**
    //  * Generate next transaction ID: {ymd}-{random3chars}-{counter}
    //  *
    //  * Format: 250918-gtd-1001, 250918-efr-1002, 250918-ser-1003
    //  * - ymd: today's date (changes daily)
    //  * - random3chars: 3 random lowercase letters for each transaction  
    //  * - counter: sequential counter continuing from previous segments for the same day
    //  *
    //  * @param array $flow Current flow from detailsjson
    //  * @param string $walletCreatedAt When wallet was created
    //  * @return string New transaction ID
    //  */
    // private function generateNextTransactionId(array $flow, string $walletCreatedAt): string
    // {
    //     $today = date('ymd');
        
    //     // Generate random 3 characters
    //     $randomChars = $this->generateRandomChars(3);
        
    //     // Get the maximum counter from ALL segments for today
    //     $maxCounter = $this->getMaxCounterForToday($today);
        
    //     // If no transactions found for today, start from 1001
    //     if ($maxCounter === 0) {
    //         return "$today-$randomChars-1001";
    //     }
        
    //     // Continue sequence from last counter across all segments
    //     $nextCounter = $maxCounter + 1;
        
    //     // Safety check: if somehow we exceed 9999, wrap around (unlikely but safe)
    //     if ($nextCounter > 9999) {
    //         $nextCounter = 1001;
    //     }
        
    //     return sprintf("%s-%s-%04d", $today, $randomChars, $nextCounter);
    // }

    // /**
    //  * Get the maximum counter value from ALL wallet segments for today
    //  */
    // private function getMaxCounterForToday(string $today): int
    // {
    //     $maxCounter = 0;
        
    //     // Get all wallet segments for the current user (you'll need to pass user ID)
    //     // For this to work, we need access to the user ID, so we'll need to modify the method signature
    //     $userid = $this->getCurrentUserId(); // You'll need to implement this
        
    //     $wallets = Wallets::find([
    //         'conditions' => 'userid = ?0 AND createdat LIKE ?1',
    //         'bind' => [$userid, $today . '%'] // All wallets created today
    //     ]);
        
    //     foreach ($wallets as $wallet) {
    //         $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];
            
    //         if (isset($details['flow']) && is_array($details['flow'])) {
    //             foreach ($details['flow'] as $key => $transaction) {
    //                 if (preg_match('/^(\d{6})-([a-z]{3})-(\d{4})$/', $key, $matches)) {
    //                     $datePart = $matches[1];
    //                     $counter = (int)$matches[3];
                        
    //                     // Only consider transactions from today
    //                     if ($datePart === $today && $counter > $maxCounter) {
    //                         $maxCounter = $counter;
    //                     }
    //                 }
    //             }
    //         }
    //     }
        
    //     return $maxCounter;
    // }

    /**
     * Get or create active wallet for user and currency
     */
    public static function getActiveWallet(int $userid, string $currency = 'AED'): ?self
    {
        return self::findFirst([
            'conditions' => 'userid = ?0 AND currency = ?1 AND status = ?2',
            'bind' => [$userid, $currency, self::STATUS_ACTIVE],
            'order' => 'createdat DESC'
        ]);
    }

    /**
     * Create new wallet segment when current is full
     */
    public static function createNewSegment(int $userid, string $currency, int $carryOverBalance): self
    {
        $wallet = new self();
        $wallet->userid = $userid;
        $wallet->currency = $currency;
        $wallet->balance = $carryOverBalance;
        $wallet->status = self::STATUS_ACTIVE;
        $wallet->txcount = 0;
        $wallet->detailsjson = json_encode(['aggr_tx' => '0', 'flow' => []]);
        $wallet->createdat = date('Y-m-d H:i:s');
        $wallet->updatedat = date('Y-m-d H:i:s');
        
        return $wallet;
    }

    /**
     * Get wallet transaction counter for today with automatic cleanup of all non-today counters
     */
    public function getWalletCounter(string $currency, string $today): int
    {
        $properties = json_decode($this->otherpropertiesjson, true) ?: [];
        
        // Clean up ALL non-today counters before returning the value
        $properties = $this->cleanupNonTodayCounters($properties, $today);
        
        $counterKey = "wallet_counter_{$currency}_{$today}";
        
        return isset($properties[$counterKey]) ? (int)$properties[$counterKey] : 0;
    }

    /**
     * Update wallet transaction counter for today with automatic cleanup of all non-today counters
     */
    public function updateWalletCounter(string $currency, string $today, int $counter): bool
    {
        $properties = json_decode($this->otherpropertiesjson, true) ?: [];
        
        // Clean up ALL non-today counters before updating
        $properties = $this->cleanupNonTodayCounters($properties, $today);
        
        $counterKey = "wallet_counter_{$currency}_{$today}";
        $properties[$counterKey] = $counter;
        
        $this->otherpropertiesjson = json_encode($properties);
        $this->updatedat = date('Y-m-d H:i:s');
        
        return $this->save();
    }

    /**
     * Clean up ALL counter entries that are not from today
     */
    private function cleanupNonTodayCounters(array $properties, string $today): array
    {
        $hasChanges = false;
        
        foreach ($properties as $key => $value) {
            if (strpos($key, 'wallet_counter_') === 0) {
                // Extract date from key: wallet_counter_USD_250918
                $parts = explode('_', $key);
                if (count($parts) >= 4) {
                    $datePart = $parts[3];
                    // Clean up ANY counter that's not from today
                    if ($datePart !== $today) {
                        unset($properties[$key]);
                        $hasChanges = true;
                    }
                }
            }
        }
        
        // Only update if we actually made changes
        if ($hasChanges) {
            $this->otherpropertiesjson = json_encode($properties);
            $this->updatedat = date('Y-m-d H:i:s');
            $this->save();
        }
        
        return $properties;
    }

    /**
     * Get all wallet counters (for debugging)
     */
    public function getAllWalletCounters(): array
    {
        $properties = json_decode($this->otherpropertiesjson, true) ?: [];
        $counters = [];
        
        foreach ($properties as $key => $value) {
            if (strpos($key, 'wallet_counter_') === 0) {
                $counters[$key] = $value;
            }
        }
        
        return $counters;
    }

    // /**
    //  * Get wallet transaction counter for today with automatic cleanup
    //  */
    // public function getWalletCounter(string $currency, string $today): int
    // {
    //     $properties = json_decode($this->otherpropertiesjson, true) ?: [];
        
    //     // Clean up old counters before returning the value
    //     $properties = $this->cleanupOldCounters($properties);
        
    //     $counterKey = "wallet_counter_{$currency}_{$today}";
        
    //     return isset($properties[$counterKey]) ? (int)$properties[$counterKey] : 0;
    // }

    // /**
    //  * Update wallet transaction counter for today with automatic cleanup
    //  */
    // public function updateWalletCounter(string $currency, string $today, int $counter): bool
    // {
    //     $properties = json_decode($this->otherpropertiesjson, true) ?: [];
        
    //     // Clean up old counters before updating
    //     $properties = $this->cleanupOldCounters($properties);
        
    //     $counterKey = "wallet_counter_{$currency}_{$today}";
    //     $properties[$counterKey] = $counter;
        
    //     $this->otherpropertiesjson = json_encode($properties);
    //     $this->updatedat = date('Y-m-d H:i:s');
        
    //     return $this->save();
    // }

    // /**
    //  * Clean up counter entries older than 30 days
    //  */
    // private function cleanupOldCounters(array $properties): array
    // {
    //     $cutoffDate = date('ymd', strtotime('-30 days'));
    //     $hasChanges = false;
        
    //     foreach ($properties as $key => $value) {
    //         if (strpos($key, 'wallet_counter_') === 0) {
    //             // Extract date from key: wallet_counter_USD_250918
    //             $parts = explode('_', $key);
    //             if (count($parts) >= 4) {
    //                 $datePart = $parts[3];
    //                 if ($datePart < $cutoffDate) {
    //                     unset($properties[$key]);
    //                     $hasChanges = true;
    //                 }
    //             }
    //         }
    //     }
        
    //     // Only update if we actually made changes
    //     if ($hasChanges) {
    //         $this->otherpropertiesjson = json_encode($properties);
    //         $this->updatedat = date('Y-m-d H:i:s');
    //         $this->save();
    //     }
        
    //     return $properties;
    // }

    // /**
    //  * Get all wallet counters (for debugging or admin purposes)
    //  */
    // public function getAllWalletCounters(): array
    // {
    //     $properties = json_decode($this->otherpropertiesjson, true) ?: [];
    //     $counters = [];
        
    //     foreach ($properties as $key => $value) {
    //         if (strpos($key, 'wallet_counter_') === 0) {
    //             $counters[$key] = $value;
    //         }
    //     }
        
    //     return $counters;
    // }

    /*
     * FIELD EXPLANATIONS + TIPS:
     *
     * - ai: Internal DB key; never expose externally.
     *       Use `intid` pattern if you need public ID, but wallets are internal.
     *
     * - userid: Links this wallet to a specific user. Typically 1 wallet per currency per user.
     *           Ensures ownership and fast filtering by user.
     *
     * - balance: Current amount available. Always store in minor units (e.g., Naira ×1000).
     *            Never use float. Example: ₦7,200.00 = 720000000 (×1000).
     *            This prevents floating-point errors and ensures precision.
     *
     * - currency: ISO 4217 currency code (NGN, USD, AED). Default = 'AED'.
     *             One wallet per currency. No multi-currency wallets.
     *
     * - detailsjson: Optional JSON bucket for metadata or incremental history until "full".
     *                Structure:
     *                {
     *                  "aggr_tx": "500",        // Lifetime tx count from previous segments
     *                  "config": { ... },       // User preferences (theme, language)
     *                  "flow": {
     *                    "250918-azk-1001": {
     *                      "rsn": "Buy gold",
     *                      "ob": 5000000000,
     *                      "amt": 2750000000,
     *                      "nb": 2250000000,
     *                      "tm": "2025-09-18 10:30:00",
     *                      "tpy": "debit",
     *                      "reftype": "order",
     *                      "refid": "ORD-1500039494",
     *                      "tkn": "sha256..."
     *                    }
     *                  }
     *                }
     *                The `flow` object uses structured keys (`ymd-version-counter`) for tamper-evident logging.
     *
     * - txcount: Simple counter of how many transactions have touched this wallet.
     *            Used to trigger rollover when limit is reached (e.g., 5000).
     *            Not the same as `count(flow)` — but should match.
     *
     * - status:
     *   • ACTIVE = normal, accepting transactions
     *   • FULL = record capped; system should archive it and create a fresh wallet
     *   • FROZEN = cannot transact until unfrozen (security)
     *   • LIENED = partial or full funds are reserved/blocked (legal, dispute)
     *   • SUSPENDED = system-imposed block (policy, KYC fail)
     *   • DORMANT = auto-flagged after prolonged inactivity (e.g., 1 year no login)
     *
     * - createdat/updatedat: Useful for reconciliation, debugging, and audit trails.
     *                        updatedat auto-updates on every save.
     *
     * - filledat: NEW FIELD. When wallet was marked FULL. Allows proper chaining of segments.
     *             Enables: "Get last wallet that closed today" or "Verify continuity between segments"
     *
     * COMPLEMENTARY LINKS:
     * - Users: userid ensures ownership.
     * - Transactions: Every debit/credit appends to `flow` in detailsjson.
     * - WalletService: Orchestrates transaction flow, integrity checks, rollover.
     * - DBMoneyFormat: Converts float ↔ ×1000 safely.
     *
     * PRO TIPS:
     * - Use `STATUS_FULL` rollover to segment historical records, making reporting faster.
     * - Keep `detailsjson` lightweight — do not dump full ledger here forever.
     * - Rollover at 5000 txs (not 500) → reduces fragmentation for real users.
     * - `filledat` + `createdat` allow full timeline reconstruction.
     * - Never delete a wallet — mark as FULL or FROZEN. Audit trail must survive.
     * - Integrity verification: replay all `flow` entries and ensure final balance matches.
     *
     * Why This Works:
     * - ob (old balance): lets you double-check math integrity later.
     * - amt: always positive, no confusion.
     * - nb (new balance): gives you a quick “point-in-time” running balance.
     * - typ: debit/credit is simple and human-readable.
     * - by: tells you which channel/fund source/destination caused the change.
     *
     * How You’ll Use It:
     * - Append one of these objects into `flow` for each transaction.
     * - When txcount >= 5000, mark status = FULL and roll into a new wallet record.
     * - For history, fetch all FULL wallets for the user, flatten their JSON arrays, and you’ve got the timeline.
     * - Use `verifyIntegrityAcrossSegments()` to detect tampering.
     *
     */
}

/*
{
  "ob": 500000,       // Old balance before transaction
  "amt": 200000,      // Transaction amount (always positive, in minor units)
  "nb": 700000,       // New balance after transaction
  "typ": "credit",    // Transaction type: "credit" | "debit"
  "by": "card"        // Origin/destination: "wallet" | "card" | "bank" | "system"
}
*/

/*
 * EXAMPLE detailsjson AFTER 2 TXs:
 *
 * {
 *   "aggr_tx": "0",
 *   "flow": {
 *     "250918-abc-1001": {
 *       "rsn": "Initial deposit",
 *       "ob": 0,
 *       "amt": 500000000,
 *       "nb": 500000000,
 *       "tm": "2025-09-18 08:00:00",
 *       "tpy": "credit",
 *       "reftype": "system",
 *       "refid": "INIT-001",
 *       "tkn": "a1b2c3d4e5f6..."
 *     },
 *     "250918-zyx-1002": {
 *       "rsn": "Buy gold",
 *       "ob": 500000000,
 *       "amt": 275000000,
 *       "nb": 225000000,
 *       "tm": "2025-09-18 10:30:00",
 *       "tpy": "debit",
 *       "reftype": "order",
 *       "refid": "ORD-1500039494",
 *       "tkn": "f6e5d4c3b2a1..."
 *     }
 *   }
 * }
 */

/*
 * 🧠 INTEGRITY CHECK LOGIC:
 *
 * To verify wallet hasn’t been tampered with:
 * 1. Start with initial balance (0 or seed value)
 * 2. Replay every tx in `flow` chronologically
 * 3. At each step:
 *    - Check that `ob` matches expected balance
 *    - Recompute `nb = ob ± amt`
 *    - Verify `tkn` matches HMAC of (amt, nb, tm)
 * 4. Final computed balance must equal wallet->balance
 *
 * Do this across all segments for full audit.
 */