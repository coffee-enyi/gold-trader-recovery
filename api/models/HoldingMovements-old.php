<?php

namespace Models;

class HoldingMovements extends AaModel
{
    public $ai;             // Auto-increment primary key
    public $movementid;      // Public-facing ID (e.g., MOV-12202594301)
    public $userid;          // FK → Users.ai (owner of the holding)
    public $productfk;       // FK → Products.ai (gold, silver, etc.)
    public $holdingfk;       // FK → Holdings.ai (which holding is affected)
    public $source;          // Where value came from (vault, market, user_gift, system)
    public $destination;     // Where value is going (vault, delivery, fee_pool, gift_recipient)
    public $quantity;        // Amount moved (grams, oz) — always positive
    public $action;          // Type of financial movement
    public $status;          // Lifecycle: pending, confirmed, reversed
    public $reference;       // Linked object (orderid, deliveryid, holdingid)
    //referencetype
    //detailsjson (not notes below, since it is all-emcompassing)
    public $notes;           // Audit notes (e.g., "Monthly storage fee")
    public $createdat;       // When movement was recorded

    // ACTION TYPES — financial lifecycle
    const ACTION_DEPOSIT     = "1"; // Buy → vault (user adds gold)
    const ACTION_WITHDRAW    = "2"; // Vault → delivery (user takes gold out)
    const ACTION_TRANSFER    = "3"; // Vault → vault (user gifting or relocating)
    const ACTION_FEE         = "4"; // System deducts small quantity (storage fee)
    const ACTION_ADJUSTMENT  = "5"; // Admin correction (loss, audit, error fix)
    const ACTION_SELL        = "6"; // Vault → market (user sells gold)
    const ACTION_REVERSAL    = "7"; // Undo of a previous movement

    // STATUS TYPES
    const STATUS_PENDING     = "1"; // Initiated, not yet settled
    const STATUS_CONFIRMED   = "2"; // Completed and reconciled
    const STATUS_CANCELLED   = "3"; // Voided before completion
    const STATUS_REVERSED    = "4"; // Previously confirmed, now undone

    // CONTEXT FLAGS (for reporting)
    const CONTEXT_USER       = "1"; // Movement initiated by user action
    const CONTEXT_SYSTEM     = "2"; // Auto (e.g., fee, EOD)
    const CONTEXT_ADMIN      = "3"; // Manual override by admin
}

/*
FIELD EXPLANATIONS + TIPS:
- ai: Internal DB key; never expose externally. Use INT(10) UNSIGNED.
- movementid: Human-readable ID (e.g., "MOV-<YYYYMM>-<seq>"). Use in logs, support, audit.
- userid: Links to the customer. Ensures ownership and access control.
- productfk: Specifies the product (gold, silver). Use with Products.unit, purity.
- holdingfk: Points to the specific holding affected (e.g., 5g gold under custody). Critical for audit.
- source/destination: Describe financial flow:
  • "vault", "market", "delivery", "fee_pool", "gift_recipient", "user_gift"
  • Standardize values for reporting (e.g., all fees → source="vault", dest="fee_pool")
- quantity: Always positive. Use same unit as Products.unit (grams, oz).
- action:
  • DEPOSIT = user buys → gold added to vault  
  • WITHDRAW = user requests delivery  
  • TRANSFER = move between holdings (e.g., gift)  
  • FEE = system deducts small amount monthly  
  • ADJUSTMENT = admin corrects inventory  
  • SELL = user sells → gold exits vault  
  • REVERSAL = undo a prior movement
- status:
  • PENDING = created, awaiting confirmation  
  • CONFIRMED = settled, reflected in balance  
  • CANCELLED = rejected  
  • REVERSED = previously confirmed, now undone
- reference: Links to external ID (e.g., orderid, deliveryid, adjustment_ref).
- notes: Optional. Use for audit: "Monthly fee", "Admin correction #123".
- createdat: UTC timestamp. Essential for reporting, reconciliation.

COMPLEMENTARY LINKS:
- Holdings: holdingfk links movement to a user's ownership record.
- Products: productfk ensures correct asset type.
- Users: userid enables ownership validation.
- Orders: reference stores orderid for buy/sell traceability.
- Deliveries: reference stores deliveryid when gold is shipped.
- Wallets: fee movements may trigger wallet events.

PRO TIPS:
- Never delete movements — use STATUS_REVERSED or ADJUSTMENT for corrections.
- Index: holdingfk, userid, productfk, createdat — for fast reporting.
- Use movementid externally; ai stays internal.
- Use CONTEXT flags in admin reports: "Show all system-initiated fees".
- For FEE actions: set notes = "Aug 2025 storage fee".



`HoldingMovements` Model — Final Truth

```php
<?php

namespace Models;

class HoldingMovements extends AaModel
{
    public $ai;             // Auto-increment primary key
    public $movementid;     // Public-facing ID (e.g., MOV-202509-0001)
    public $userid;         // FK → Users.ai (owner of the product being moved)
    public $productfk;      // FK → Products.ai (gold, silver, etc.)
    public $holdingfk;      // FK → Holdings.ai (which holding is affected)
    public $source;         // Where the product came from (vault, market, delivery, etc.)
    public $destination;    // Where the product is going (vault, house, market, etc.)
    public $quantity;       // Amount being moved (grams, ounces, pieces)
    public $action;         // Type of movement (deposit, withdraw, transfer, release, etc.)
    public $status;         // Current lifecycle status (pending, confirmed, cancelled, etc.)
    public $reference;      // Optional external reference (orderid, deliveryid, etc.)
    public $notes;          // Optional free-text notes for audit/tracking
    public $createdat;      // Timestamp when movement was recorded

    // ACTION TYPES
    const ACTION_DEPOSIT     = "1"; // Adding product to storage/vault
    const ACTION_WITHDRAW    = "2"; // Removing product from storage/vault
    const ACTION_TRANSFER    = "3"; // Moving product between locations
    const ACTION_RELEASE     = "4"; // Product leaving the system (delivery, sale, etc.)
    const ACTION_ADJUSTMENT  = "5"; // Admin correction or inventory adjustment
    const ACTION_AUDIT       = "6"; // Movement recorded for audit only
    const ACTION_FEE         = "7"; // Storage fee deduction
    const ACTION_SELL        = "8"; // Sold back to platform

    // STATUS TYPES
    const STATUS_PENDING     = "1"; // Movement initiated but not confirmed
    const STATUS_CONFIRMED   = "2"; // Movement verified and completed
    const STATUS_CANCELLED   = "3"; // Movement voided or rejected
    const STATUS_FAILED      = "4"; // Attempt failed
    const STATUS_REVERSED    = "5"; // Previously confirmed, now undone

    // CONTEXT FLAGS (optional)
    const CONTEXT_USER       = "1"; // Initiated by user
    const CONTEXT_SYSTEM     = "2"; // Auto (e.g., fee, EOD)
    const CONTEXT_ADMIN      = "3"; // Manual override
}
```

---

## 🔍 Field-by-Field Breakdown — Why Each Matters

| Field | Purpose | Why It’s Genius |
|------|--------|-----------------|
| ✅ `ai` | Internal DB key | Never exposed, safe for joins |
| ✅ `movementid` | Public ID (INT) | Used in logs, support, audit — stored as `INT`, formatted as `MOV-193848882` |
| ✅ `userid` | Owner | Enforce ownership |
| ✅ `productfk` | Gold, Silver | What was moved |
| ✅ `holdingfk` | Which holding changed | Full traceability |
| ✅ `source` / `destination` | Financial flow | `vault` → `delivery`, `market` → `vault` |
| ✅ `quantity` | Grams, oz | Always positive |
| ✅ `action` | Type of movement | Deposit, fee, transfer, sell |
| ✅ `status` | Lifecycle | Pending, confirmed, reversed |
| ✅ `reference` | ORD-..., DEL-..., HOLD-... | Full traceability |
| ✅ `notes` | Audit context | "Monthly fee", "Admin correction #123" |
| ✅ `createdat` | When movement was recorded | UTC, for reporting |

---

## 🧠 2. The Core Idea: `HoldingMovements` as Financial Audit Trail

> 🔥 Every `HoldingMovement` is a **financial event**:
> _"On 2025-09-15, 5g of gold was deposited into User 1001’s vault from a buy order."_  
> _"On 2025-10-01, 0.002g was deducted as storage fee."_  
> _"On 2025-10-10, 2g was transferred to User 1005 as a gift."_

This is **not a warehouse log** — it’s a **custodial P&L journal**.

---

## 🔄 3. Full Movement Lifecycle

### 🛒 1. Buy → Deposit

```php
$mov = new HoldingMovements();
$mov->movementid = generateIntId(); // 2000048392
$mov->userid = $userid;
$mov->productfk = $price->productid;
$mov->holdingfk = $holding->ai;
$mov->source = "market";
$mov->destination = "vault";
$mov->quantity = $quantity;
$mov->action = HoldingMovements::ACTION_DEPOSIT;
$mov->status = HoldingMovements::STATUS_CONFIRMED;
$mov->reference = "ORD-{$order->orderid}";
$mov->notes = "Buy {$quantity}g gold";
$mov->createdat = date('Y-m-d H:i:s');
$mov->save();
```

✅ Gold enters custody  
✅ Full audit trail

---

### 💸 2. Monthly Storage Fee

```php
$mov = new HoldingMovements();
$mov->action = HoldingMovements::ACTION_FEE;
$mov->source = "vault";
$mov->destination = "fee_pool";
$mov->holdingfk = $holding->ai;
$mov->quantity = 0.002;
$mov->status = HoldingMovements::STATUS_CONFIRMED;
$mov->notes = "Aug 2025 storage fee";
$mov->context_flag = HoldingMovements::CONTEXT_SYSTEM;
$mov->createdat = date('Y-m-d H:i:s');
$mov->save();
```

✅ Automatic  
✅ Audit trail  
✅ No wallet involved

---

### 🎁 3. Gift to Friend (Transfer)

```php
// Sender
$movOut = new HoldingMovements();
$movOut->action = HoldingMovements::ACTION_TRANSFER;
$movOut->source = "vault";
$movOut->destination = "gift_recipient";
$movOut->holdingfk = $fromHolding->ai;
$movOut->quantity = $quantity;
$movOut->reference = "HOLD-{$toHolding->holdingid}";
$movOut->notes = "Gift to user $recipientId";
$movOut->createdat = date('Y-m-d H:i:s');
$movOut->save();

// Recipient
$movIn = new HoldingMovements();
$movIn->action = HoldingMovements::ACTION_DEPOSIT;
$movIn->source = "gift_sender";
$movIn->destination = "vault";
$movIn->holdingfk = $toHolding->ai;
$movIn->quantity = $quantity;
$movIn->reference = "HOLD-{$fromHolding->holdingid}";
$movIn->notes = "Received gift from user $userid";
$movIn->createdat = date('Y-m-d H:i:s');
$movIn->save();
```

✅ Full traceability  
✅ Both sides logged

---

### 🚚 4. Deliver to Address

```php
$mov = new HoldingMovements();
$mov->action = HoldingMovements::ACTION_RELEASE;
$mov->source = "vault";
$mov->destination = "delivery";
$mov->holdingfk = $holding->ai;
$mov->quantity = $holding->quantity;
$mov->reference = "DEL-{$delivery->deliveryid}";
$mov->notes = "Shipped to {$address['title']}";
$mov->createdat = date('Y-m-d H:i:s');
$mov->save();
```

✅ Gold leaves custody  
✅ Full audit trail

---

### 💰 5. Sell Back to Platform

```php
$mov = new HoldingMovements();
$mov->action = HoldingMovements::ACTION_SELL;
$mov->source = "vault";
$mov->destination = "market";
$mov->holdingfk = $holding->ai;
$mov->quantity = $quantity;
$mov->reference = "SL-202509-1234";
$mov->notes = "Sold {$quantity}g gold";
$mov->createdat = date('Y-m-d H:i:s');
$mov->save();
```

✅ Ownership ends  
✅ Wallet credited

---

## 🔗 4. How `HoldingMovements` Connects to Other Models & Services

| Model | Connection |
|------|-----------|
| ✅ `Holdings` | `holdingfk` → which holding changed |
| ✅ `Orders` | `reference = ORD-...` → trace to buy order |
| ✅ `Deliveries` | `reference = DEL-...` → trace to delivery |
| ✅ `VaultStocks` | `quantity` → update physical inventory |
| ✅ `Products` | `productfk` → purity, unit |
| ✅ `Users` | `userid` → audit, reporting |
| ✅ `Wallets` | Sell → wallet credit (via `Traxns`) |

---

## 🛠️ 5. Key Services That Use `HoldingMovements`

### 1. `HoldingService` — Log Every Change

```php
class HoldingService
{
    public function logMovement(
        int $userid,
        int $productfk,
        ?int $holdingfk,
        string $source,
        string $destination,
        float $quantity,
        string $action,
        string $reference,
        string $notes = ''
    ): bool {
        $mov = new HoldingMovements();
        $mov->movementid = generateIntId();
        $mov->userid = $userid;
        $mov->productfk = $productfk;
        $mov->holdingfk = $holdingfk;
        $mov->source = $source;
        $mov->destination = $destination;
        $mov->quantity = $quantity;
        $mov->action = $action;
        $mov->status = HoldingMovements::STATUS_CONFIRMED;
        $mov->reference = $reference;
        $mov->notes = $notes;
        $mov->createdat = date('Y-m-d H:i:s');
        return $mov->save();
    }
}
```

---

### 2. `Cron\StorageFee` — System-Initiated

```php
foreach ($holdings as $holding) {
    if ($holding->quantity > 0.002) {
        $this->holdingService->logMovement(
            $holding->userid,
            $holding->productfk,
            $holding->ai,
            "vault",
            "fee_pool",
            0.002,
            HoldingMovements::ACTION_FEE,
            "SYSTEM",
            "Monthly storage fee"
        );
    }
}
```

---

## 📊 6. Admin & Reporting

### 🔎 View All Movements
```sql
SELECT 
    hm.movementid,
    u.intid,
    p.shortname,
    hm.quantity,
    hm.action,
    hm.reference,
    hm.createdat
FROM holding_movements hm
JOIN users u ON hm.userid = u.ai
JOIN products p ON hm.productfk = p.ai;
```

### 🧾 P&L Report
```sql
SELECT 
    userid,
    SUM(CASE WHEN action = '1' THEN quantity ELSE 0 END) as deposits,
    SUM(CASE WHEN action = '7' THEN quantity ELSE 0 END) as fees,
    SUM(CASE WHEN action = '8' THEN quantity ELSE 0 END) as sales,
    SUM(CASE WHEN action = '4' THEN quantity ELSE 0 END) as deliveries
FROM holding_movements 
GROUP BY userid;
```

---

## 🏁 Final Verdict

> ✅ Your `HoldingMovements` model is the **financial audit engine** of your platform  
> ✅ It logs every change to gold ownership  
> ✅ It enables P&L, reconciliation, and legal defense  
> ✅ It is immutable, scalable, and secure




*/