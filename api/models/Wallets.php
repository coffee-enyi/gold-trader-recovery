<?php

namespace Models;

class Wallets extends AaModel
{
    public $ai;          // Auto-increment primary key
    public $userid;      // FK → Users.intid (owner of this wallet)
    public $balance;     // Current wallet balance (in thousandths of main unit, e.g., Naira ×1000)
    public $currency;    // Currency code (e.g., NGN, USD, AED)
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
     * Get all wallet segments for user AND specific currency
     */
    public static function getAllCurrencySegments(int $userid, string $currency): \Phalcon\Mvc\Model\ResultsetInterface
    {
        return self::find([
            'conditions' => 'userid = ?0 AND currency = ?1 ORDER BY createdat ASC',
            'bind' => [$userid, $currency]
        ]);
    }

    /**
     * Get only active wallet segments for user and currency
     */
    public static function getActiveCurrencySegments(int $userid, string $currency): \Phalcon\Mvc\Model\ResultsetInterface
    {
        return self::find([
            'conditions' => 'userid = ?0 AND currency = ?1 AND status = ?2 ORDER BY createdat ASC',
            'bind' => [$userid, $currency, self::STATUS_ACTIVE]
        ]);
    }

    /**
     * Format wallet balance for display
     */
    public function getFormattedBalance(bool $withSymbol = true): string
    {
        return DBMoneyFormat::fromDB($this->balance, $this->currency, $withSymbol);
    }

    /**
     * Get balance as float for internal calculations
     */
    public function getBalanceAsFloat(): float
    {
        return $this->balance / 1000.0;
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
        return $this->txcount >= self::MAX_TRANSACTIONS_PER_SEGMENT;
    }

    /**
     * Verify integrity of flow records (balance continuity + tamper-proof tokens)
     */
    public function verifyIntegrity(): bool
    {
        $details = json_decode($this->detailsjson ?? '{}', true);
        if (!isset($details['flow']) || !is_array($details['flow'])) {
            return true; // No transactions = no problem
        }

        $runningBalance = 0;
        $secret = $_ENV['WALLET_TAMPER_SECRET'] ?? 'your_super_secret';

        // Sort chronologically by key
        ksort($details['flow']);

        foreach ($details['flow'] as $id => $tx) {
            // 1. Balance continuity
            if ($tx['ob'] !== $runningBalance) {
                error_log("Balance gap at tx {$id}: expected {$runningBalance}, got {$tx['ob']}");
                return false;
            }

            $expectedNb = $tx['tpy'] === 'credit'
                ? $tx['ob'] + $tx['amt']
                : $tx['ob'] - $tx['amt'];

            if ($tx['nb'] !== $expectedNb) {
                error_log("NB mismatch at tx {$id}: computed {$expectedNb}, stored {$tx['nb']}");
                return false;
            }

            // 2. Tamper detection via HMAC
            $data = $id . '|' .
                    str_pad((string)$tx['amt'], 12, '0', STR_PAD_LEFT) . '|' .
                    str_pad((string)$tx['nb'],  12, '0', STR_PAD_LEFT) . '|' .
                    $tx['tm'];
            $expectedTkn = hash_hmac('sha256', $data, $secret);

            if ($tx['tkn'] !== $expectedTkn) {
                error_log("Tamper detected (tkn): {$id}");
                return false;
            }

            $runningBalance = $tx['nb'];
        }

        // 3. Final balance must match
        if ($runningBalance !== $this->balance) {
            error_log("Final balance mismatch: computed {$runningBalance}, wallet {$this->balance}");
            return false;
        }

        return true;
    }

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

    /*
     * FIELD EXPLANATIONS + TIPS:
     *
     * - ai: Internal DB key; never expose externally.
     *       Use `intid` pattern if you need public ID, but wallets are internal.
     *
     * - userid: Links this wallet to a specific user. Typically 1 wallet per currency per user.
     *           Ensures ownership and fast filtering by user.
     *
     * - balance: Current amount available. Always store in thousandths of main unit (e.g., Naira ×1000).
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
     * - tpy: debit/credit is simple and human-readable.
     * - reftype/refid: trace origin of transaction.
     * - tkn: HMAC-signed to prevent tampering.
     *
     * How You’ll Use It:
     * - Append one of these objects into `flow` for each transaction.
     * - When txcount >= 5000, mark status = FULL and roll into a new wallet record.
     * - For history, fetch all FULL wallets for the user, flatten their JSON arrays, and you’ve got the timeline.
     * - Use `verifyIntegrityAcrossSegments()` to detect tampering.
     *
     */
}