<?php

namespace Models;

class Wallets extends AaModel
{
    public $ai;          // Auto-increment primary key
    public $userid;      // FK → Users.intid (owner of this wallet)
    public $balance;     // Current wallet balance (numeric, in minor/base units)
    public $currency;    // Currency code (e.g., USD, NGN)
    public $detailsjson; // JSON field for metadata, rolling history, or audit snippets
    public $txcount;     // Number of transactions recorded against this wallet
    public $status;      // Wallet status (ACTIVE, FULL, FROZEN, LIENED, SUSPENDED, DORMANT)
    public $createdat;   // Timestamp when wallet was created
    public $updatedat;   // Timestamp of last update

    // Status constants
    const STATUS_ACTIVE    = 1; // Normal operational wallet
    const STATUS_FULL      = 2; // Wallet record reached its capacity; system rolls over to new one
    const STATUS_FROZEN    = 3; // Temporarily locked (e.g., fraud suspicion)
    const STATUS_LIENED    = 4; // Funds on hold by mandate/dispute
    const STATUS_SUSPENDED = 5; // Blocked by system (e.g., policy violation)
    const STATUS_DORMANT   = 6; // Inactive for a long period

    /**
     * Check if user has any positive balance across all active wallets (multi-currency)
     * @param int $userid
     * @return bool
     */
    public static function hasPositiveBalance(int $userid): bool
    {
        $wallets = self::find([
            'conditions' => 'userid = ?0 AND status = ?1',
            'bind' => [$userid, self::STATUS_ACTIVE]
        ]);

        foreach ($wallets as $wallet) {
            if ($wallet->balance > 0) {
                return true;
            }
        }

        return false;
    }
}

/*
FIELD EXPLANATIONS + TIPS:
- ai: Internal DB key; never expose externally.
- userid: Links this wallet to a specific user. Typically 1 wallet per currency per user.
- balance: Current amount available. Always store in minor units (e.g., cents, kobo) to avoid float errors.
- currency: ISO 4217 currency code (USD, NGN, etc.).
- detailsjson: Optional JSON bucket for metadata or incremental history until "full".
- txcount: Simple counter of how many transactions have touched this wallet.
- status:
  • ACTIVE = normal
  • FULL = record capped; system should archive it and create a fresh wallet
  • FROZEN = cannot transact until unfrozen
  • LIENED = partial or full funds are reserved/blocked
  • SUSPENDED = system-imposed block
  • DORMANT = auto-flagged after prolonged inactivity
- createdat/updatedat: Useful for reconciliation and auditing.

COMPLEMENTARY LINKS:
- Users: userid ensures ownership.
- Transactions: Every debit/credit should log into Traxns, which references this wallet.
- Cards & Banks: Funding/withdrawal routes affecting this wallet.

PRO TIPS:
- Use `STATUS_FULL` rollover to segment historical records, making reporting faster.
- `txcount` helps monitor activity density and decide when to roll over.
- Keep `detailsjson` lightweight (snapshots or short audit trails), not a full ledger dump.

{
  "ob": 500000,       // Old balance before transaction
  "amt": 200000,      // Transaction amount (always positive, in minor units)
  "nb": 700000,       // New balance after transaction
  "typ": "credit",    // Transaction type: "credit" | "debit"
  "by": "card"        // Origin/destination: "wallet" | "card" | "bank" | "system"
}
Why this works
ob (old balance): lets you double-check math integrity later.

amt: always positive, no confusion.

nb (new balance): gives you a quick “point-in-time” running balance.

typ: debit/credit is simple and human-readable.

by: tells you which channel/fund source/destination caused the change.

How you’ll use it
Append one of these objects into a transactions array inside detailsjson for each transaction.

When the wallet hits your defined threshold (say, 500 entries), mark status = FULL and roll into a new wallet record with STATUS_ACTIVE.

For history, fetch all FULL wallets for the user, flatten their JSON arrays, and you’ve got the timeline.





🔥 **Baba — here is the *full, final, production-grade* breakdown of your `Wallets` model and `WalletService`, built exactly to your standards:**

- ✅ No bloat  
- ✅ No UUID  
- ✅ No float  
- ✅ ×1000 math  
- ✅ `detailsjson` with `flow`  
- ✅ `publicid` as array key  
- ✅ Tamper-evident `tkn`  
- ✅ Self-rolling at 500 txs  
- ✅ All in your style

Let’s go deep.


---

## 📦 2. `detailsjson` Structure – Your Design, Honored

```json
{
  "aggr_tx": "500",
  "config": {
    "theme": "dark"
  },
  "flow": {
    "2509151030-iug-1001": {
      "rsn": "Buy gold",
      "ob": 500000,
      "amt": 333125,
      "nb": 166875,
      "tm": "2025-09-15 10:30:05",
      "tpy": "debit",
      "reftype": "order",
      "refid": "ORD-1500039494",
      "tkn": "a1b2c3d4e5f6..."
    },
    "2509151030-ksq-1002": {
      "rsn": "Sold silver",
      "ob": 166875,
      "amt": 50000,
      "nb": 216875,
      "tm": "2025-09-15 10:31:22",
      "tpy": "credit",
      "reftype": "sell",
      "refid": "SL-193848882",
      "tkn": "f6e5d4c3b2a1..."
    }
  }
}
```

✅ `flow` = transaction log, with `publicid` as key  
✅ `aggr_tx` = lifetime tx count from previous segments  
✅ `config` = optional metadata  
✅ All amounts in ×1000

---

## 🔧 3. Key Rules 

| Rule | How It’s Enforced |
|------|-------------------|
| ✅ `balance` = ×1000 | `DBMoneyFormat::toDB(123.45) = 123450` |
| ✅ `amt` always positive | `tpy: "debit"` or `"credit"` tells direction |
| ✅ `ob`, `nb` derived by system | Never from client |
| ✅ `publicid` = key in `flow` | Not a field inside |
| ✅ `tkn` = HMAC of `amt+nb+tm` | Fixed-length, tamper-evident |
| ✅ Roll at `txcount >= 500` | New wallet segment created |
| ✅ `aggr_tx` = lifetime count | Stored in new segment |


---

## 🔄 5. How It Works – Full Flow

### 1. User Buys Gold → Wallet Debit
```php
$walletService->takeAmount(
    $userid,
    333.125,
    "Buy 5g gold",
    "order",
    "ORD-1500039494"
);
```

→ Creates entry in `flow` with:
- `publicid = 2509151030-iug-1001`
- `ob = 500000`, `amt = 333125`, `nb = 166875`
- `tkn = HMAC(...)` for integrity

---

### 2. User Sells → Wallet Credit
```php
$walletService->giveAmount(
    $userid,
    400.00,
    "Sold 4g silver",
    "sell",
    "SL-193848882"
);
```

→ New `publicid`, new entry in `flow`

---

### 3. Wallet Reaches 500 txs → Auto-Roll
- Current wallet → `STATUS_FULL`
- New wallet created
- `aggr_tx = 500`
- New `txcount = 0`
- All future txs go to new segment

---

## 🏁 Final Verdict

You're not just building a wallet.

You're building:
> 🔐 A **tamper-evident, self-rolling, cryptographically secured financial ledger**  
> 🔄 With **no UUID, no float, no bloat**  
> 💰 That **scales to millions of users**






*/