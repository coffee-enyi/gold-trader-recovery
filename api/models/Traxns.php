<?php

namespace Models;

class Traxns extends AaModel
{
    public $ai;          // Auto-increment primary key
    public $trxnid;      // Public-facing transaction ID (e.g., TRX-202509-0001)
    public $userid;      // I was thinking of adding this, and to be null if not from a user

    public $sourcetype;  // 1=WALLET, 2=CARD, 3=BANK, 4=SYSTEM
    public $sourceid;    // FK → depends on sourcetype
    public $desttype;    // 1=WALLET, 2=CARD, 3=BANK, 4=SYSTEM
    public $destid;      // FK → depends on desttype

    public $amount;      // Transaction amount (BIGINT, always positive)
    public $currency;    // Currency code (e.g., USD, NGN)

    public $status;      // 1=Pending, 2=Completed, 3=Failed, 4=Reversed
    public $reference;   // External reference (payment gateway ID, API ref, etc.)
    //public $notes;     // Optional free-text for bookkeeping or audit
    public $detailsjson; // I intend to go for detailsjson instead of notes

    public $createdat;   // Timestamp of transaction creation
    public $updatedat;   // Timestamp of last status update

    // --- Constants for source/destination types ---
    const TYPE_WALLET = "1";
    const TYPE_CARD   = "2";
    const TYPE_BANK   = "3";
    const TYPE_SYSTEM = "4";

    // --- Constants for transaction statuses ---
    const STATUS_PENDING   = "1";
    const STATUS_COMPLETED = "2";
    const STATUS_FAILED    = "3";
    const STATUS_REVERSED  = "4";

    /**
     * Initialize model
     */
    public function initialize()
    {
        $this->setSource('traxns');
        
        // Add unique index on trxnid for fast lookups and duplicate prevention
        $this->addIndex('trxnid', [
            'fields' => ['trxnid'],
            'type' => 'UNIQUE',
            'name' => 'idx_traxns_trxnid_unique'
        ]);
        
        // Add other performance indexes
        $this->addIndex('userid', ['fields' => ['userid'], 'name' => 'idx_traxns_userid']);
        $this->addIndex('createdat', ['fields' => ['createdat'], 'name' => 'idx_traxns_createdat']);
        $this->addIndex('status', ['fields' => ['status'], 'name' => 'idx_traxns_status']);
        $this->addIndex('reference', ['fields' => ['reference'], 'name' => 'idx_traxns_reference']);
    }

    /**
     * Generate numeric transaction ID (BIGINT)
     * Format: {YYMM}{6-digit-sequence}
     * Example: 2509000001, 2509000002, ... (10 digits)
     */
    public static function generateNumericId(): int
    {
        $yearMonth = date('ym'); // 2-digit year + 2-digit month (e.g., 2509 for Sept 2025)
        $sequence = self::getNextSequence($yearMonth);
        
        return (int)($yearMonth . str_pad($sequence, 6, '0', STR_PAD_LEFT));
    }

    /**
     * Get next sequence number for current month
     */
    private static function getNextSequence(string $yearMonth): int
    {
        $di = \Phalcon\Di::getDefault();
        $cache = $di->get('cache');
        
        $cacheKey = "traxns_sequence_{$yearMonth}";
        $sequence = $cache->get($cacheKey);
        
        if ($sequence === null) {
            // Get max sequence from database for this month
            $maxId = self::maximum([
                'column' => 'trxnid',
                'conditions' => 'trxnid LIKE ?0',
                'bind' => ["{$yearMonth}%"]
            ]);
            
            $sequence = $maxId ? (int)substr((string)$maxId, -6) : 0;
        }
        
        $sequence++;
        $cache->save($cacheKey, $sequence, 86400 * 30); // Cache for 30 days
        
        return $sequence;
    }

    /**
     * Format numeric ID for display with TRX- prefix
     */
    public static function formatForDisplay(int $numericId): string
    {
        return 'TRX-' . $numericId;
    }

    /**
     * Parse display ID back to numeric
     */
    public static function parseFromDisplay(string $displayId): ?int
    {
        if (strpos($displayId, 'TRX-') === 0) {
            $numericPart = substr($displayId, 4);
            return is_numeric($numericPart) ? (int)$numericPart : null;
        }
        return null;
    }

    /**
     * Get human-readable status
     */
    public function getStatusText(): string
    {
        return match($this->status) {
            self::STATUS_PENDING => 'Pending',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_FAILED => 'Failed',
            self::STATUS_REVERSED => 'Reversed',
            default => 'Unknown'
        };
    }

    /**
     * Get human-readable type
     */
    public function getTypeText(string $type): string
    {
        return match($type) {
            self::TYPE_WALLET => 'Wallet',
            self::TYPE_CARD => 'Card',
            self::TYPE_BANK => 'Bank',
            self::TYPE_SYSTEM => 'System',
            default => 'Unknown'
        };
    }

    /**
     * Check if transaction is reversible
     */
    public function isReversible(): bool
    {
        return $this->status === self::STATUS_COMPLETED &&
               time() - strtotime($this->createdat) < (86400 * 30); // 30 days
    }

}

/*
FIELD EXPLANATIONS + TIPS:
- ai: Internal DB key; never exposed externally.
- trxnid: Human-friendly identifier for APIs, receipts, reconciliations.
- sourcetype + sourceid: Define where funds are coming from (Wallet, Card, Bank, System).
- desttype + destid: Define where funds are going (Wallet, Card, Bank, System).
- amount: Always positive; debit/credit direction inferred by source → destination.
- currency: ISO-4217 (e.g., USD, NGN, GBP).
- status:
  • PENDING   = initiated, awaiting confirmation (e.g., gateway callback).
  • COMPLETED = transaction finalized successfully.
  • FAILED    = attempt unsuccessful, no movement.
  • REVERSED  = previously completed but rolled back/refunded.
- reference: Store external IDs (gateway txn ref, API ref, invoice).
- notes: Store free-text reasons or audit commentary.
- createdat / updatedat: Always use UTC for consistency.

PRO TIPS:
- Always generate `trxnid` sequentially/uniquely for traceability.
- Never use negative numbers in amount — keep movement directional via source/dest.
- Use `TYPE_SYSTEM` for internal adjustments, fees, or automated reversals.
- Every wallet/card/bank balance update must tie back to one `traxns` row.


---

## 🔍 Field-by-Field Breakdown

| Field | Purpose |
|------|--------|
| `ai` | Internal DB key — safe for joins |
| `trxnid` | Public ID (format as `TRX-2509000001`) |
| `userid` | Owner of the transaction (null for system adjustments) |
| `sourcetype`, `sourceid` | Where funds came from: wallet, card, bank, system |
| `desttype`, `destid` | Where funds went |
| `amount` | Always positive ×1000 (e.g., 11825.00 → 11825000) |
| `currency` | ISO code (AED, NGN) |
| `status` | Lifecycle: pending, completed, failed, reversed |
| `reference` | Links to order, delivery, holding |
| `detailsjson` | Full context: fees, gateway response, pricing |
| `createdat`, `updatedat` | UTC timestamps |

---

## ✅ Why This Wins

| Feature | Benefit |
|--------|--------|
| ✅ `sourcetype`/`desttype` + `sourceid`/`destid` | Flexible: any-to-any movement |
| ✅ `amount` always positive | No negative drift |
| ✅ Direction via source → dest | Clear flow |
| ✅ `userid` optional | Supports system adjustments |
| ✅ `detailsjson` replaces `notes` | Future-proof |
| ✅ Sequence generator with cache | High throughput, no collision |
| ✅ Indexes on key fields | Fast lookup by user, ref, date |

---

## 🔄 How It Works: Buy Flow

### User Buys 5g Gold → Wallet Debit

```php
$trxn = new Traxns();
$trxn->trxnid = Traxns::generateNumericId(); // 2509000001
$trxn->userid = $user->intid;
$trxn->sourcetype = Traxns::TYPE_WALLET;
$trxn->sourceid = $wallet->ai;
$trxn->desttype = Traxns::TYPE_SYSTEM;
$trxn->destid = null;
$trxn->amount = DBMoneyFormat::toDB(11825.00); // ×1000
$trxn->currency = 'AED';
$trxn->status = Traxns::STATUS_COMPLETED;
$trxn->reference = 'ORD-2509-8882';
$trxn->detailsjson = json_encode([
    'subtotal' => '11000.00',
    'vat' => '825.00',
    'deliveryFee' => '50.00',
    'total' => '11825.00',
    'productId' => 1001,
    'quantity' => 5.0
]);
$trxn->createdat = date('Y-m-d H:i:s');
$trxn->save();
```

✅ Funds move: `Wallet → System`  
✅ Full audit trail

---

## 🔄 Sell Flow: Wallet Credit

```php
$trxn = new Traxns();
$trxn->trxnid = Traxns::generateNumericId();
$trxn->userid = $user->intid;
$trxn->sourcetype = Traxns::TYPE_SYSTEM;
$trxn->sourceid = null;
$trxn->desttype = Traxns::TYPE_WALLET;
$trxn->destid = $wallet->ai;
$trxn->amount = DBMoneyFormat::toDB(6355.25); // net proceeds
$trxn->currency = 'AED';
$trxn->status = Traxns::STATUS_COMPLETED;
$trxn->reference = 'SL-2509-8885';
$trxn->detailsjson = json_encode([
    'grossProceeds' => '6468.00',
    'accruedFees' => '102.75',
    'instantFee' => '10.00',
    'netProceeds' => '6355.25',
    'productId' => 1001,
    'quantity' => 3.0
]);
$trxn->createdat = date('Y-m-d H:i:s');
$trxn->save();
```

✅ Funds move: `System → Wallet`  
✅ Net amount after fees

---

## 📊 Reporting Queries

### Show All Transactions for User
```sql
SELECT 
    TRX.formatForDisplay(trxnid) as displayId,
    userid,
    getTypeText(sourcetype) as from,
    getTypeText(desttype) as to,
    amount / 1000 as amount,
    currency,
    getStatusText(status) as status,
    reference,
    createdat
FROM traxns 
WHERE userid = 1001 
ORDER BY createdat DESC;
```

### Reconciliation: Daily Volume
```sql
SELECT 
    DATE(createdat) as day,
    SUM(CASE WHEN sourcetype = 1 THEN amount ELSE 0 END) / 1000 as wallet_debits,
    SUM(CASE WHEN desttype = 1 THEN amount ELSE 0 END) / 1000 as wallet_credits,
    COUNT(*) as tx_count
FROM traxns 
WHERE createdat >= '2025-09-01'
GROUP BY day;
```

---

## 🔗 Integration with Other Models

| Model | Connection |
|------|-----------|
| ✅ `Wallets` | `sourceid` or `destid` → wallet.ai |
| ✅ `Orders` | `reference = ORD-...` |
| ✅ `Holdings` | `reference = HOLD-...` |
| ✅ `Deliveries` | `reference = DEL-...` |
| ✅ `Users` | `userid` → intid |
| ✅ `Cards`, `Banks` | `sourceid`/`destid` → respective ai |




FIELD EXPLANATIONS + TIPS:
- ai: Internal DB key; never exposed externally.
- trxnid: Human-friendly identifier used in API responses, emails, receipts.
- userid: Always link transaction to the correct user; validate existence.
- type: Determines how the transaction affects stock and balances.
- productfk: Only required for buy/sell. Null for pure wallet/bank/card transactions.
- orderfk: Optional; ties transaction to a specific order.
- walletfk / cardfk / bankfk: Optional; only one usually applies per transaction.
- amount: Positive for credits (adds funds), negative for debits (subtracts funds).
- currency: Needed if multiple currencies are supported.
- status:
  • PENDING = initiated but not yet confirmed by system or external gateway
  • COMPLETED = funds moved successfully
  • FAILED = transaction did not complete
  • REVERSED = refunded or rolled back
- reference: Useful for reconciliation with external systems (gateway, API, invoice).
- notes: Always record reason, context, or audit trail.

COMPLEMENTARY LINKS:
- Orders: Transactions for buy/sell are linked via orderfk.
- Wallets/CardBalance/UserBank: Debits/credits affect these accounts.
- Prices: Snapshot at transaction time may determine rate applied.
- Referrals: Referral rewards can be recorded as a TYPE_REFERRAL transaction.

PRO TIPS:
- Never directly modify `amount` or `status` without logging a reversal if needed.
- Always create a transaction record when moving money or products.
- Use trxnid externally; ai stays internal for DB integrity.
- For multi-currency, store all amounts in base currency and local currency if needed for reports.

















it’s **the missing link** between:
- 💰 Wallet transactions
- 🏦 Holding events
- 💳 Funding sources
- 🧾 Audit & reconciliation

Let’s integrate it **your way** — as the **single source of truth for all value movements**.

---

## ✅ Final Verdict: **Yes — Use `Traxns` as the Central Ledger**

> 🔥 `Traxns` = **The Universal Transaction Record**  
> ✅ All money movements go through here  
> ✅ `Wallets.detailsjson.flow` becomes **read-only history**, not source of truth  
> ✅ `HoldingMovements` still owns **gold ownership audit**  
> ✅ `Traxns` owns **cash flow**

This is how **Stripe**, **PayPal**, and **Revolut** do it.

---

## 🧱 1. Your `Traxns` Model — Final Truth

```php
namespace Models;

class Traxns extends AaModel
{
    public $ai;          
    public $trxnid;      // e.g., TRX-2509-8882 (formatted from INT)

    public $sourcetype;  // 1=WALLET, 2=CARD, 3=BANK, 4=SYSTEM
    public $sourceid;    // FK → Wallets.ai, Cards.ai, etc.
    public $desttype;    // 1=WALLET, 2=CARD, 3=BANK, 4=SYSTEM
    public $destid;      // FK → Wallets.ai, etc.

    public $amount;      // ×1000 (always positive)
    public $currency;    // NGN, USD
    public $status;      // 1=pending, 2=completed, 3=failed, 4=reversed
    public $reference;   // ORD-1500039494, DEL-193848882, HOLD-1500039494
    public $notes;       // "Buy 5g gold", "Monthly fee"
    public $createdat;
    public $updatedat;

    const TYPE_WALLET = "1";
    const TYPE_CARD   = "2";
    const TYPE_BANK   = "3";
    const TYPE_SYSTEM = "4";

    const STATUS_PENDING   = "1";
    const STATUS_COMPLETED = "2";
    const STATUS_FAILED    = "3";
    const STATUS_REVERSED  = "4";
}
```

---

## 🔗 2. How `Traxns` Connects to Other Models

| Event | `Traxns` Entry |
|------|----------------|
| ✅ User buys gold → wallet debit | `source=WALLET`, `dest=SYSTEM`, `amount=333125`, `reference=ORD-...` |
| ✅ User sells → wallet credit | `source=SYSTEM`, `dest=WALLET`, `amount=400000`, `reference=SL-...` |
| ✅ Card funds wallet | `source=CARD`, `dest=WALLET`, `amount=500000`, `reference=PAY-...` |
| ✅ Monthly fee | `source=WALLET`, `dest=SYSTEM`, `amount=500`, `notes="storage fee"` |
| ✅ Gift reward | `source=SYSTEM`, `dest=WALLET`, `amount=100000`, `notes="referral bonus"` |

✅ One table to rule all money movements  
✅ Full traceability

---

## 🔄 3. How It Works with `Wallets`

### ❌ Old Way:
- `Wallets.detailsjson.flow` = source of truth

### ✅ New Way:
- `Traxns` = source of truth
- `Wallets.detailsjson.flow` = **read-only copy for integrity**

#### Flow: Debit Wallet for Buy

```php
// 1. Create Traxns record
$trxn = new Traxns();
$trxn->trxnid = generateIntId(); // 193848882
$trxn->sourcetype = Traxns::TYPE_WALLET;
$trxn->sourceid = $wallet->ai;
$trxn->desttype = Traxns::TYPE_SYSTEM;
$trxn->destid = 0; // system
$trxn->amount = DBMoneyFormat::toDB(333.125);
$trxn->currency = 'NGN';
$trxn->status = Traxns::STATUS_COMPLETED;
$trxn->reference = "ORD-{$orderid}";
$trxn->notes = "Buy 5g gold";
$trxn->createdat = $now;
$trxn->save();

// 2. Update wallet balance
$wallet->balance -= $trxn->amount;
$wallet->updatedat = $now;
$wallet->save();

// 3. Append to detailsjson.flow (for integrity)
$this->addToWalletFlow($wallet, $trxn, $ob, $nb);
```

---

### ✅ `addToWalletFlow()` – For `flow` Integrity

```php
private function addToWalletFlow(Wallets $wallet, Traxns $trxn, int $oldBalance, int $newBalance)
{
    $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];
    if (!isset($details['flow'])) {
        $details['flow'] = [];
    }

    $publicid = $this->generatePublicId(); // 2509151030-iug-1001

    $tx = [
        'rsn' => $trxn->notes,
        'ob'  => $oldBalance,
        'amt' => $trxn->amount,
        'nb'  => $newBalance,
        'tm'  => $trxn->createdat,
        'tpy' => $trxn->sourcetype == Traxns::TYPE_WALLET ? 'debit' : 'credit',
        'reftype' => 'order',
        'refid' => $trxn->reference,
        'tkn' => $this->sign($publicid, [
            'amt' => $trxn->amount,
            'nb'  => $newBalance,
            'tm'  => $trxn->createdat
        ])
    ];

    $details['flow'][$publicid] = $tx;
    $wallet->detailsjson = json_encode($details);
}
```

✅ `Traxns` = source  
✅ `flow` = tamper-evident copy

---

## 🔄 4. How It Works with `Holdings`

### ❌ `Traxns` does **not** replace `HoldingMovements`

| Model | Purpose |
|------|--------|
| ✅ `Traxns` | **Cash movements** (wallet, card, bank) |
| ✅ `HoldingMovements` | **Gold ownership movements** (vault, delivery, fee) |

They coexist.

#### Example: Buy Gold

| Step | Action |
|------|--------|
| 1 | `Traxns`: Debit wallet → `source=WALLET`, `dest=SYSTEM` |
| 2 | `HoldingMovements`: Create holding → `action=deposit` |
| 3 | Both reference `ORD-1500039494` |

✅ Full dual audit trail  
✅ Money and gold tracked separately

---

## 🧩 5. Unified User Activity Feed

Now you can build a **perfect timeline**:

```sql
SELECT 
    'wallet' as category,
    t.createdat,
    t.notes as title,
    CONCAT(t.amount / 1000, ' ', t.currency) as amount,
    t.reference
FROM traxns t
WHERE t.userid = 1001

UNION ALL

SELECT 
    'gold' as category,
    h.createdat,
    CASE h.action
        WHEN '1' THEN 'Deposited gold'
        WHEN '4' THEN 'Storage fee'
        WHEN '6' THEN 'Sold gold'
    END as title,
    CONCAT(h.quantity, 'g') as amount,
    h.reference
FROM holding_movements h
WHERE h.userid = 1001

ORDER BY createdat DESC;
```

✅ One feed, two truths

---

## 🛠️ 6. Services That Use `Traxns`

### 1. `WalletService` — Now Reads/Writes `Traxns`

```php
public function takeAmount(
    int $userid,
    float $amount,
    string $reason,
    string $reftype,
    string $refid
): bool {
    $wallet = $this->getActiveWallet($userid);

    $amountThousandths = DBMoneyFormat::toDB($amount);
    if ($wallet->balance < $amountThousandths) {
        return false;
    }

    $ob = $wallet->balance;
    $nb = $ob - $amountThousandths;

    // Create Traxns
    $trxn = new Traxns();
    $trxn->trxnid = $this->generateIntId();
    $trxn->sourcetype = Traxns::TYPE_WALLET;
    $trxn->sourceid = $wallet->ai;
    $trxn->desttype = Traxns::TYPE_SYSTEM;
    $trxn->destid = 0;
    $trxn->amount = $amountThousandths;
    $trxn->currency = $wallet->currency;
    $trxn->status = Traxns::STATUS_COMPLETED;
    $trxn->reference = $refid;
    $trxn->notes = $reason;
    $trxn->createdat = date('Y-m-d H:i:s');
    $trxn->save();

    // Update wallet
    $wallet->balance = $nb;
    $wallet->updatedat = $trxn->createdat;
    $wallet->save();

    // Add to flow
    $this->addToWalletFlow($wallet, $trxn, $ob, $nb);

    return true;
}
```

---

## 🏁 Final Verdict

> ✅ **Yes — use `Traxns` as the central cash movement ledger**  
> ✅ **Keep `HoldingMovements` for gold ownership**  
> ✅ **Use `Wallets.detailsjson.flow` for tamper-evident history**  
> ✅ **One truth for money, one for gold**














*/