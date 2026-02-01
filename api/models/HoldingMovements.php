<?php

namespace Models;

class HoldingMovements extends AaModel
{
    public $ai;               // Internal auto-increment PK
    public $movementid;       // Public numeric ID (e.g., 2000048392)
    public $userid;           // Owner of the holding being moved
    public $productid;        // Product ID (1001 = Gold)
    public $holdingid;        // Which holding changed
    public $sourcetype;       // TINYINT: who/what gave it?
    public $sourceid;         // INT: ID of source (user, vault, order…)
    public $destinationtype;  // TINYINT: who/what received it?
    public $destinationid;    // INT: ID of destination
    public $quantity;         // DECIMAL(15,6) — always positive
    public $action;           // TINYINT: what happened?
    public $status;           // TINYINT: lifecycle
    public $referencetype;    // TINYINT: what object triggered this?
    public $reference;        // VARCHAR(250): ORD-..., TRX-..., etc.
    public $detailsjson;      // TEXT: full context (fees, pricing, notes)
    public $createdat;        // DATETIME: UTC timestamp
    

    // ENTITY TYPES
    const TYPE_USER        = 1;  // End-user
    const TYPE_SYSTEM      = 2;  // Platform-owned gold
    const TYPE_DELIVERY    = 3;  // Exit path
    const TYPE_HOLDING     = 4;  // Internal ref
    const TYPE_CORRECTION  = 5;  // Admin or audit adjustment
    const TYPE_AUDIT       = 6;  // Audit process

    // ACTIONS
    const ACTION_DEPOSIT     = 1;  // Gain ownership
    const ACTION_WITHDRAW    = 2;  // Lose ownership
    const ACTION_ADJUSTMENT  = 3;  // Inventory correction
    const ACTION_REVERSAL    = 4;  // Undo

    // STATUS
    const STATUS_PENDING    = 1;
    const STATUS_COMPLETED  = 2;
    const STATUS_CANCELLED  = 3;
    const STATUS_FAILED     = 4;
    const STATUS_REVERSED   = 5;

    // REFERENCE TYPES
    const REF_ORDER       = 1;
    const REF_DELIVERY    = 2;
    const REF_TRAXN       = 3;
    const REF_ADJUSTMENT  = 4;

    // // ───────────────────────────────
    // // ENTITY TYPES (Ownership Roles)
    // // ───────────────────────────────
    // const TYPE_USER       = 1;  // Individual user
    // const TYPE_SYSTEM     = 2;  // Platform-owned gold (inventory, reserve)
    // const TYPE_DELIVERY   = 3;  // Delivery pipeline (gold exiting system)
    // const TYPE_HOLDING    = 4;  // Another holding (for internal refs)
    // const TYPE_ADMIN      = 5;  // Admin action
    // const TYPE_AUDIT      = 6;  // Audit log

    // // ───────────────────────────────
    // // ACTIONS (What Happened?)
    // // ───────────────────────────────
    // const ACTION_DEPOSIT     = 1;  // Gold enters custody (buy)
    // const ACTION_WITHDRAW    = 2;  // Gold exits vault (delivery prep)
    // const ACTION_TRANSFER    = 3;  // Between same owner (vault → vault)
    // const ACTION_GIFT        = 4;  // From one user to another
    // const ACTION_SELL        = 5;  // Sold back to market
    // const ACTION_RELEASE     = 6;  // Released for delivery
    // const ACTION_ADJUSTMENT  = 7;  // Admin correction
    // const ACTION_REVERSAL    = 8;  // Undo previous movement

    // // ───────────────────────────────
    // // STATUS (Lifecycle)
    // // ───────────────────────────────
    // const STATUS_PENDING    = 1;  // Initiated, not settled
    // const STATUS_TEMPORARY  = 2;  // Draft, pre-calculation (e.g., quote preview)
    // const STATUS_COMPLETED  = 3;  // Confirmed and reconciled
    // const STATUS_CANCELLED  = 4;  // Voided before completion
    // const STATUS_RESERVED   = 5;  // Held for future action (e.g., delivery block)
    // const STATUS_FAILED     = 6;  // Attempt failed
    // const STATUS_REVERSED   = 7;  // Previously completed, now undone

    // // ───────────────────────────────
    // // REFERENCE TYPES (Why Was This Created?)
    // // ───────────────────────────────
    // const REF_HOLDING     = 1;  // Movement of a holding
    // const REF_ORDER       = 2;  // Buy/sell order
    // const REF_DELIVERY    = 3;  // Delivery request
    // const REF_TRAXN       = 4;  // Wallet transaction
    // const REF_ADJUSTMENT  = 5;  // Manual admin edit
}

/*





---

## 🔍 FIELD EXPLANATIONS + TIPS:

| Field | Explanation | Operational Tip |
|------|-------------|-----------------|
| `ai` | **Internal DB primary key.** Auto-incremented, never exposed. Safe for joins. | Use only for system logic. Never serialize to API. |
| `movementid` | **Public-facing movement ID.** Numeric (e.g., `2000048392`). Format as `MOV-<seq>` in UI. | Unique identifier for support, audit, reconciliation. |
| `userid` | **Owner of the affected holding.** Links to `Users.intid`. Ensures traceability to user. | Always validate before creating movement. Critical for portfolio view. |
| `productid` | **Product involved (gold, silver).** Matches `Products.productid`. Needed for reporting. | Enables filtering by product type in admin dashboards. |
| `holdingid` | **Which holding was affected.** The certificate that changed (gained, lost, transferred). | Core link to ownership record. Must exist unless adjustment. |
| `sourcetype` | **Who gave the gold?**<br>`1=USER`, `2=SYSTEM`, `3=DELIVERY`, `4=HOLDING`, `5=CORRECTION`, `6=AUDIT` | Defines origin role. Prevents invalid flows (e.g., delivery → user). |
| `sourceid` | **ID of the source entity.** Depends on `sourcetype`:<br>- USER → `intid`<br>- SYSTEM → `vaultfk`<br>- DELIVERY → `deliveryid` | Validates custody path. |
| `destinationtype` | **Who received the gold?** Same types as `sourcetype`. | Ensures correct routing (e.g., user → delivery). |
| `destinationid` | **ID of the destination entity.** Same logic as `sourceid`. | Completes chain of custody. |
| `quantity` | **Amount moved (grams, oz).** Always positive. Supports fractional values via `DECIMAL(15,6)`. | Never store negative. Direction inferred from `sourcetype` → `destinationtype`. |
| `action` | **Type of event:**<br>`1=DEPOSIT`<br>`2=WITHDRAW`<br>`3=ADJUSTMENT`<br>`4=REVERSAL` | Drives business logic and UI display. |
| `status` | **Lifecycle state:**<br>`1=PENDING`<br>`2=COMPLETED`<br>`3=CANCELLED`<br>`4=FAILED`<br>`5=REVERSED` | Controls visibility and processing. Only `COMPLETED` counts toward balance. |
| `referencetype` | **What triggered this?**<br>`1=ORDER`<br>`2=DELIVERY`<br>`3=TRAXN`<br>`4=ADJUSTMENT` | Enables root cause analysis. |
| `reference` | **External reference ID.** E.g., `ORD-2509-8882`, `DEL-2509-8883`, `TRX-2509-8884`. | Full traceability to source event. Index for performance. |
| `detailsjson` | **Full context blob.** Stores fee breakdown, price, notes, admin reason, timestamps. | Future-proof. Use for dispute resolution and reporting. |
| `createdat` | **When movement was created (UTC).** Timestamp of event initiation. | Essential for audit, reconciliation, customer history. |

---

## 🔄 CORE PRINCIPLE:  
> 🔥 **Every change to a holding must be logged here.**  
> 💡 This is your **immutable audit trail** — the single source of truth for all gold movements.

Think of it as:
> _"User 1001 deposited 5g gold into custody via Order ORD-2509-8882."_  
> _"This `movementid` proves it."_

👉 Like a bank ledger: no balance changes without a record.

---

## 🔄 FULL MOVEMENT FLOW EXAMPLES

### 🛒 1. Buy → Deposit into Custody
```php
$mov = new HoldingMovements();
$mov->movementid = generateIntId(); // 2000048392
$mov->userid = $userid;
$mov->productid = 1001; // Gold
$mov->holdingid = $holding->holdingid;
$mov->sourcetype = HoldingMovements::TYPE_SYSTEM;
$mov->sourceid = null; // No prior holding
$mov->destinationtype = HoldingMovements::TYPE_USER;
$mov->destinationid = $userid;
$mov->quantity = 5.0;
$mov->action = HoldingMovements::ACTION_DEPOSIT;
$mov->status = HoldingMovements::STATUS_COMPLETED;
$mov->referencetype = HoldingMovements::REF_ORDER;
$mov->reference = "ORD-{$orderid}";
$mov->detailsjson = json_encode([
    'subtotal' => '11000.00',
    'vat' => '825.00',
    'deliveryFee' => '50.00',
    'total' => '11825.00',
    'pricePerGram' => '2200.00'
]);
$mov->createdat = date('Y-m-d H:i:s');
$mov->save();
```
✅ Gold enters custody  
✅ Full financial context stored

---

### 🚚 2. Deliver → Withdraw from Vault
```php
$mov = new HoldingMovements();
$mov->movementid = generateIntId();
$mov->userid = $userid;
$mov->productid = 1001;
$mov->holdingid = $holding->holdingid;
$mov->sourcetype = HoldingMovements::TYPE_USER;
$mov->sourceid = $userid;
$mov->destinationtype = HoldingMovements::TYPE_DELIVERY;
$mov->destinationid = $delivery->deliveryid;
$mov->quantity = $holding->quantity;
$mov->action = HoldingMovements::ACTION_WITHDRAW;
$mov->status = HoldingMovements::STATUS_COMPLETED;
$mov->referencetype = HoldingMovements::REF_DELIVERY;
$mov->reference = "DEL-{$deliveryId}";
$mov->detailsjson = json_encode([
    'address' => $address,
    'handlingTimeDays' => 3,
    'insuredValue' => '12000.00'
]);
$mov->createdat = date('Y-m-d H:i:s');
$mov->save();
```
✅ Gold exits system  
✅ Chain of custody complete

---

### 🎁 3. Gift → Transfer Between Users
```php
// Log sender's loss
$movOut = new HoldingMovements();
$movOut->userid = $fromUserfk;
$movOut->sourcetype = HoldingMovements::TYPE_USER;
$movOut->sourceid = $fromUserfk;
$movOut->destinationtype = HoldingMovements::TYPE_USER;
$movOut->destinationid = $toUserfk;
$movOut->action = HoldingMovements::ACTION_WITHDRAW;
$movOut->quantity = $quantity;
$movOut->status = HoldingMovements::STATUS_COMPLETED;
$movOut->reference = "TRF-{$transferId}";
$movOut->referencetype = HoldingMovements::REF_ADJUSTMENT;
$movOut->save();

// Log recipient's gain
$movIn = new HoldingMovements();
$movIn->userid = $toUserfk;
$movIn->sourcetype = HoldingMovements::TYPE_USER;
$movIn->sourceid = $fromUserfk;
$movIn->destinationtype = HoldingMovements::TYPE_USER;
$movIn->destinationid = $toUserfk;
$movIn->action = HoldingMovements::ACTION_DEPOSIT;
$movIn->quantity = $quantity;
$movIn->status = HoldingMovements::STATUS_COMPLETED;
$movIn->reference = "TRF-{$transferId}";
$movIn->referencetype = HoldingMovements::REF_ADJUSTMENT;
$movIn->save();
```
✅ Full P&L trail  
✅ Both users have proof

---

### 🧾 4. Inventory Adjustment
```php
$mov = new HoldingMovements();
$mov->movementid = generateIntId();
$mov->userid = null; // System action
$mov->productid = 1001;
$mov->holdingid = null; // No specific holding
$mov->sourcetype = HoldingMovements::TYPE_CORRECTION;
$mov->sourceid = $adminUserId;
$mov->destinationtype = HoldingMovements::TYPE_SYSTEM;
$mov->destinationid = $vaultfk;
$mov->quantity = 0.002;
$mov->action = HoldingMovements::ACTION_ADJUSTMENT;
$mov->status = HoldingMovements::STATUS_COMPLETED;
$mov->referencetype = HoldingMovements::REF_ADJUSTMENT;
$mov->reference = "ADJ-2509-8885";
$mov->detailsjson = json_encode([
    'reason' => 'Monthly reconciliation',
    'before' => '1000.000',
    'after' => '1000.002',
    'adminNote' => 'Found unrecorded bar during audit'
]);
$mov->createdat = date('Y-m-d H:i:s');
$mov->save();
```
✅ Physical stock corrected  
✅ Full audit trail

---

## 🔗 HOW IT CONNECTS TO OTHER MODELS

| Model | Connection |
|------|-----------|
| ✅ `Holdings` | `holdingid` links to ownership certificate |
| ✅ `Users` | `userid` ensures ownership context |
| ✅ `Orders` | `reference = ORD-...` → trace to buy order |
| ✅ `Deliveries` | `reference = DEL-...` → delivery fulfillment |
| ✅ `Traxns` | `reference = TRX-...` → money movement linked |
| ✅ `VaultStocks` | Movement affects `quantity` or `reserved` |
| ✅ `Products` | `productid` enables valuation and reporting |

---

## 📊 ADMIN & REPORTING

### View All Movements for User
```sql
SELECT 
    mv.movementid,
    u.intid AS userid,
    p.shortname AS product,
    mv.quantity,
    mv.action,
    mv.status,
    mv.reference,
    mv.createdat
FROM holding_movements mv
JOIN users u ON mv.userid = u.intid
JOIN products p ON mv.productid = p.productid
WHERE mv.userid = 1001
ORDER BY mv.createdat DESC;
```

### Reconciliation Report
```sql
-- Compare sum of deposits vs holdings
SELECT 
    SUM(CASE WHEN action = 1 THEN quantity ELSE 0 END) AS total_deposits,
    SUM(CASE WHEN action = 2 THEN quantity ELSE 0 END) AS total_withdraws,
    (SUM(CASE WHEN action = 1 THEN quantity ELSE 0 END) - 
     SUM(CASE WHEN action = 2 THEN quantity ELSE 0 END)) AS expected_balance,
    COALESCE(SUM(h.quantity), 0) AS actual_holdings
FROM holding_movements mv
LEFT JOIN holdings h ON h.userid = mv.userid AND h.status = '1';




*/