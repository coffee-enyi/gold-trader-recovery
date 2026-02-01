<?php

namespace Models;

class HoldingMovements extends AaModel
{
    public $ai;              // Internal auto-increment PK
    public $movementid;      // Public numeric ID (e.g., 2000048392)
    public $userid;          // FK → Users.intid (owner)
    public $productid;       // FK → Products.productid (1001 = Gold)
    public $holdingid;       // FK → Holdings.holdingid
    public $sourcetype;      // TINYINT: 1=vault, 2=market, 3=delivery, 4=fee_pool
    public $destinationtype; // TINYINT: 1=vault, 2=market, 3=delivery, 4=fee_pool
    public $quantity;        // DECIMAL(15,6) — always positive
    public $action;          // TINYINT: deposit, sell, fee, etc.
    public $status;          // TINYINT: pending, confirmed, reversed
    public $referencetype;   // TINYINT: 1=order, 2=delivery, 3=holding, 4=traxn
    public $reference;       // VARCHAR(250): ORD-..., DEL-..., TRX-...
    public $detailsjson;     // TEXT: full context (replaces notes)
    public $createdat;       // DATETIME: UTC timestamp

    // ACTION TYPES
    const ACTION_DEPOSIT     = 1; // Buy → vault
    const ACTION_WITHDRAW    = 2; // Vault → delivery (withdrawal)
    const ACTION_TRANSFER    = 3; // Vault → vault (gift, move)
    const ACTION_RELEASE     = 4; // Leaving system (sell or deliver)
    const ACTION_ADJUSTMENT  = 5; // Admin correction
    const ACTION_AUDIT       = 6; // Record-only audit log
    const ACTION_FEE         = 7; // Storage/insurance deduction
    const ACTION_SELL        = 8; // Sold back to platform

    // STATUS TYPES
    const STATUS_PENDING     = 1;
    const STATUS_CONFIRMED   = 2;
    const STATUS_CANCELLED   = 3;
    const STATUS_FAILED      = 4;
    const STATUS_REVERSED    = 5;

    // SOURCE / DESTINATION TYPES
    const TYPE_VAULT         = 1;
    const TYPE_MARKET        = 2;
    const TYPE_DELIVERY      = 3;
    const TYPE_FEE_POOL      = 4;
    const TYPE_GIFT_SENDER   = 5;
    const TYPE_GIFT_RECEIVER = 6;

    // REFERENCE TYPES
    const REF_ORDER          = 1;
    const REF_DELIVERY       = 2;
    const REF_HOLDING        = 3;
    const REF_TRAXN          = 4;
    const REF_ADJUSTMENT     = 5;
}



/*

 Field-by-Field Breakdown — Why Each Matters

| Field | Purpose | Why It’s Genius |
|------|--------|-----------------|
| ✅ `ai` | Internal DB key | Safe for joins, never exposed |
| ✅ `movementid` | Public ID (INT) | Used in logs, support, audit — e.g., `MOV-202509-0001` formatted from int |
| ✅ `userid` | Owner (`Users.intid`) | Direct link to user identity |
| ✅ `productid` | Product (`Products.productid`) | No join needed — uses your public integer ID |
| ✅ `holdingid` | Which holding changed | Full traceability without `holdings.ai` |
| ✅ `sourcetype`, `destinationtype` | Financial flow | Integer enums → fast queries, no string drift |
| ✅ `quantity` | Grams moved | Always positive, high precision |
| ✅ `action` | Type of event | Deposit, fee, sell — powers reporting |
| ✅ `status` | Lifecycle | Pending, confirmed, reversed |
| ✅ `referencetype` + `reference` | Traceability | Link to order, delivery, traxn |
| ✅ `detailsjson` | Full context | Replaces `notes` — can store breakdown, fees, addresses |
| ✅ `createdat` | When movement was recorded | UTC, for reconciliation |

---

## 🧠 The Core Idea: `HoldingMovements` as Financial Journal

> 🔥 Every `HoldingMovement` is a **double-entry style event**:
> _"On 2025-09-15, 5g of gold was deposited into User 1001’s vault from a buy order."_  
> _"On 2025-10-01, 0.002g was deducted as storage fee."_  
> _"On 2025-10-10, 2g was transferred to User 1005 as a gift."_

This is **not a warehouse log** — it’s a **custodial P&L journal**.

---

## 🔄 Full Movement Lifecycle

### 🛒 1. Buy → Deposit

```php
$mov = new HoldingMovements();
$mov->movementid = generateIntId(); // 2000048392
$mov->userid = $user->intid;
$mov->productid = 1001;
$mov->holdingid = $holding->holdingid;
$mov->sourcetype = HoldingMovements::TYPE_MARKET;
$mov->destinationtype = HoldingMovements::TYPE_VAULT;
$mov->quantity = $quantity;
$mov->action = HoldingMovements::ACTION_DEPOSIT;
$mov->status = HoldingMovements::STATUS_CONFIRMED;
$mov->referencetype = HoldingMovements::REF_ORDER;
$mov->reference = "ORD-{$order->orderid}";
$mov->detailsjson = json_encode([
    'subtotal' => '11000.00',
    'vat' => '825.00',
    'total' => '11825.00',
    'currency' => 'AED',
    'forDelivery' => false,
    'pricePerUnit' => '2200.00'
]);
$mov->createdat = date('Y-m-d H:i:s');
$mov->save();
```

✅ Gold enters custody  
✅ Full audit trail

---

### 💸 2. Monthly Storage Fee

```php
$mov = new HoldingMovements();
$mov->movementid = generateIntId();
$mov->userid = $holding->userid;
$mov->productid = 1001;
$mov->holdingid = $holding->holdingid;
$mov->sourcetype = HoldingMovements::TYPE_VAULT;
$mov->destinationtype = HoldingMovements::TYPE_FEE_POOL;
$mov->quantity = 0.002;
$mov->action = HoldingMovements::ACTION_FEE;
$mov->status = HoldingMovements::STATUS_CONFIRMED;
$mov->referencetype = HoldingMovements::REF_HOLDING;
$mov->reference = "HOLD-{$holding->holdingid}";
$mov->detailsjson = json_encode([
    'chargeType' => 'storage',
    'rate' => '0.1%',
    'period' => '2025-10',
    'chargedAt' => date('Y-m-d H:i:s')
]);
$mov->createdat = date('Y-m-d H:i:s');
$mov->save();
```

✅ Automatic  
✅ Audit trail  
✅ No wallet involved

---

### 🎁 3. Gift to Friend (Transfer)

```php
// Sender: Transfer Out
$movOut = new HoldingMovements();
$movOut->movementid = generateIntId();
$movOut->userid = $senderId;
$movOut->productid = 1001;
$movOut->holdingid = $fromHolding->holdingid;
$movOut->sourcetype = HoldingMovements::TYPE_VAULT;
$movOut->destinationtype = HoldingMovements::TYPE_GIFT_SENDER;
$movOut->quantity = $quantity;
$movOut->action = HoldingMovements::ACTION_TRANSFER;
$movOut->status = HoldingMovements::STATUS_CONFIRMED;
$movOut->referencetype = HoldingMovements::REF_HOLDING;
$movOut->reference = "HOLD-{$toHolding->holdingid}";
$movOut->detailsjson = json_encode(['recipientUserId' => $recipientId, 'note' => 'Happy birthday!']);
$movOut->createdat = date('Y-m-d H:i:s');
$movOut->save();

// Recipient: Deposit In
$movIn = new HoldingMovements();
$movIn->movementid = generateIntId();
$movIn->userid = $recipientId;
$movIn->productid = 1001;
$movIn->holdingid = $toHolding->holdingid;
$movIn->sourcetype = HoldingMovements::TYPE_GIFT_RECEIVER;
$movIn->destinationtype = HoldingMovements::TYPE_VAULT;
$movIn->quantity = $quantity;
$movIn->action = HoldingMovements::ACTION_DEPOSIT;
$movIn->status = HoldingMovements::STATUS_CONFIRMED;
$movIn->referencetype = HoldingMovements::REF_HOLDING;
$movIn->reference = "HOLD-{$fromHolding->holdingid}";
$movIn->detailsjson = json_encode(['senderUserId' => $senderId, 'note' => 'Received gift']);
$movIn->createdat = date('Y-m-d H:i:s');
$movIn->save();
```

✅ Full traceability  
✅ Both sides logged

---

### 🚚 4. Deliver to Address

```php
$mov = new HoldingMovements();
$mov->movementid = generateIntId();
$mov->userid = $user->intid;
$mov->productid = 1001;
$mov->holdingid = $holding->holdingid;
$mov->sourcetype = HoldingMovements::TYPE_VAULT;
$mov->destinationtype = HoldingMovements::TYPE_DELIVERY;
$mov->quantity = $quantity;
$mov->action = HoldingMovements::ACTION_RELEASE;
$mov->status = HoldingMovements::STATUS_CONFIRMED;
$mov->referencetype = HoldingMovements::REF_DELIVERY;
$mov->reference = "DEL-{$delivery->deliveryid}";
$mov->detailsjson = json_encode([
    'addressId' => $address->addressid,
    'carrier' => 'DHL Secure',
    'trackingUrl' => 'https://track.dhl.com/ABC123XYZ'
]);
$mov->createdat = date('Y-m-d H:i:s');
$mov->save();
```

✅ Gold leaves custody  
✅ Full audit trail

---

### 💰 5. Sell Back to Platform

```php
$mov = new HoldingMovements();
$mov->movementid = generateIntId();
$mov->userid = $user->intid;
$mov->productid = 1001;
$mov->holdingid = $holding->holdingid;
$mov->sourcetype = HoldingMovements::TYPE_VAULT;
$mov->destinationtype = HoldingMovements::TYPE_MARKET;
$mov->quantity = $quantity;
$mov->action = HoldingMovements::ACTION_SELL;
$mov->status = HoldingMovements::STATUS_CONFIRMED;
$mov->referencetype = HoldingMovements::REF_TRAXN;
$mov->reference = "TRX-{$traxn->trxnid}";
$mov->detailsjson = json_encode([
    'grossProceeds' => '6468.00',
    'accruedFees' => '102.75',
    'instantFee' => '10.00',
    'netProceeds' => '6355.25',
    'currency' => 'AED',
    'pricePerUnit' => '2156.00'
]);
$mov->createdat = date('Y-m-d H:i:s');
$mov->save();
```

✅ Ownership ends  
✅ Wallet credited

---

## 🔗 How `HoldingMovements` Connects to Other Models

| Model | Connection |
|------|-----------|
| ✅ `Users` | `userid` → `Users.intid` |
| ✅ `Products` | `productid` → `Products.productid` |
| ✅ `Holdings` | `holdingid` → `Holdings.holdingid` |
| ✅ `Orders` | `reference = ORD-...`, `referencetype = REF_ORDER` |
| ✅ `Deliveries` | `reference = DEL-...`, `referencetype = REF_DELIVERY` |
| ✅ `Traxns` | `reference = TRX-...`, `referencetype = REF_TRAXN` |
| ✅ `VaultStockMovements` | Same lifecycle events |

---

## 📊 Reporting & Admin Queries

### View All Movements
```sql
SELECT 
    hm.movementid,
    hm.userid,
    p.shortname AS product,
    hm.quantity,
    hm.action,
    hm.reference,
    hm.createdat
FROM holding_movements hm
JOIN products p ON hm.productid = p.productid
ORDER BY hm.createdat DESC;
```

### P&L Report by User
```sql
SELECT 
    userid,
    SUM(CASE WHEN action = 1 THEN quantity ELSE 0 END) AS deposits,
    SUM(CASE WHEN action = 7 THEN quantity ELSE 0 END) AS fees,
    SUM(CASE WHEN action = 8 THEN quantity ELSE 0 END) AS sales,
    SUM(CASE WHEN action = 4 THEN quantity ELSE 0 END) AS deliveries,
    (SUM(CASE WHEN action = 1 THEN quantity ELSE 0 END) - 
     SUM(CASE WHEN action IN (4,7,8) THEN quantity ELSE 0 END)) AS net_holdings
FROM holding_movements 
GROUP BY userid;
```

---

 ✅ Now:  
> - ✅ Every gram has a birth, life, and exit  
> - ✅ All data fits your schema: INT IDs, no JSON type, clean types  
> - ✅ Built on your segmented, tamper-evident engine  





*/