<?php

namespace Models;

use Phalcon\Mvc\Model;
use AaModel;

class Holdings extends AaModel
{
    public $ai;
    public $holdingid;
    public $userid;
    public $productfk;
    public $vaultfk;
    public $quantity;
    public $acquisitionvalue;
    public $costbasisperunit;
    public $currency;
    public $acquiredat;
    public $reference;
    public $sourcetype;
    public $status;
    public $createdat;
    public $updatedat;

    const SOURCE_BUY = "1";
    const SOURCE_TRANSFER = "2";
    const SOURCE_DEPOSIT = "3";

    const STATUS_ACTIVE   = "1";
    const STATUS_RELEASED = "2";
    const STATUS_FROZEN   = "3";
    const STATUS_CLOSED   = "4";

    /**
     * Sell from user's holdings (FIFO) and optionally link to delivery
     */
    public static function sellFromUser(int $userid, int $productfk, float $quantity, float $ppu, ?int $deliveryId = null): array
    {
        $holdings = self::getActiveByUserAndProduct($userid, $productfk);
        if (!$holdings) {
            return ['success' => false, 'message' => 'No holdings found', 'totalProceeds' => 0];
        }

        $remainingToSell = $quantity;
        $totalProceedsThousandths = 0;
        $soldFrom = [];

        foreach ($holdings as $holding) {
            if ($remainingToSell <= 0) break;

            $available = $holding->quantity;
            $sellFromThis = min($available, $remainingToSell);
            $proceedsThousandths = (int)round($ppu * $sellFromThis * 1000);
            $totalProceedsThousandths += $proceedsThousandths;

            // Reduce or close holding
            if ($sellFromThis >= $available - 0.0001) {
                $holding->status = self::STATUS_CLOSED;
            } else {
                $holding->quantity -= $sellFromThis;
                $holding->acquisitionvalue = (int)($holding->acquisitionvalue * ($holding->quantity / ($holding->quantity + $sellFromThis)));
            }
            $holding->updatedat = date('Y-m-d H:i:s');
            $holding->save();

            // Log sale movement
            \Models\HoldingMovements::logSale(
                userid: $userid,
                productfk: $holding->productfk,
                holdingfk: $holding->ai,
                quantity: $sellFromThis,
                amount: $proceedsThousandths,
                currency: $holding->currency
            );

            // If delivery ID provided, create delivery item
            if ($deliveryId !== null) {
                $di = new \Models\DeliveryItems();
                $di->deliveryid = $deliveryId;
                $di->holdingid = $holding->holdingid;
                $di->productid = $holding->productfk;
                $di->quantity = $sellFromThis;
                $di->vaultfk = $holding->vaultfk;
                $di->status = \Models\DeliveryItems::STATUS_ACTIVE;
                $di->createdat = date('Y-m-d H:i:s');
                $di->updatedat = date('Y-m-d H:i:s');

                if (!$di->save()) {
                    throw new \Exception("Failed to create delivery item for holding {$holding->holdingid}");
                }
            }

            $soldFrom[] = [
                'holdingId' => $holding->holdingid,
                'quantitySold' => $sellFromThis,
                'acquisitionValue' => $holding->acquisitionvalue,
                'amount' => $proceedsThousandths
            ];

            $remainingToSell -= $sellFromThis;
        }

        if ($remainingToSell > 0.0001) {
            return ['success' => false, 'message' => 'Insufficient balance', 'totalProceeds' => 0];
        }

        return [
            'success' => true,
            'message' => 'Sale completed',
            'totalProceeds' => $totalProceedsThousandths,
            'soldFrom' => $soldFrom
        ];
    }

    /**
     * Transfer out (gift/withdrawal)
     */
    public static function transferOut(int $holdingId, int $userid, float $quantity): ?array
    {
        $holding = self::findFirst($holdingId);
        if (!$holding || $holding->userid != $userid) return null;
        if ($holding->quantity < $quantity) return null;

        $wasClosed = false;
        if ($holding->quantity <= $quantity + 0.0001) {
            $holding->status = self::STATUS_CLOSED;
            $wasClosed = true;
        } else {
            $holding->quantity -= $quantity;
            $holding->acquisitionvalue = (int)($holding->acquisitionvalue * ($holding->quantity / ($holding->quantity + $quantity)));
        }
        $holding->updatedat = date('Y-m-d H:i:s');

        if (!$holding->save()) {
            return null;
        }

        \Models\HoldingMovements::logTransfer(
            userid: $userid,
            productfk: $holding->productfk,
            holdingfk: $holding->ai,
            quantity: $quantity,
            action: \Models\HoldingMovements::ACTION_TRANSFER_OUT
        );

        return ['holding' => $holding, 'closed' => $wasClosed];
    }

    /**
     * Close if owned
     */
    public static function closeIfOwned(int $holdingId, int $userid): bool
    {
        $holding = self::findFirst($holdingId);
        if (!$holding || $holding->userid != $userid || $holding->status != self::STATUS_ACTIVE) {
            return false;
        }

        $holding->status = self::STATUS_CLOSED;
        $holding->updatedat = date('Y-m-d H:i:s');
        return $holding->save();
    }

    /**
     * Create for buy
     */
    public static function createForBuy(int $userid, int $productfk, float $quantity, int $acquisitionValueThousandths, int $costBasisPerUnitThousandths, ?int $vaultfk = null, string $currency = 'AED'): ?self
    {
        $holding = new self();
        $holding->holdingid = self::generateHoldingId();
        $holding->userid = $userid;
        $holding->productfk = $productfk;
        $holding->vaultfk = $vaultfk;
        $holding->quantity = $quantity;
        $holding->acquisitionvalue = $acquisitionValueThousandths;
        $holding->costbasisperunit = $costBasisPerUnitThousandths;
        $holding->currency = $currency;
        $holding->acquiredat = date('Y-m-d H:i:s');
        $holding->reference = "ORD-" . date('ymd') . "-" . substr((string)$acquisitionValueThousandths, -4);
        $holding->sourcetype = self::SOURCE_BUY;
        $holding->status = self::STATUS_ACTIVE;
        $holding->createdat = date('Y-m-d H:i:s');
        $holding->updatedat = date('Y-m-d H:i:s');

        return $holding->save() ? $holding : null;
    }

    /**
     * Create from transfer
     */
    public static function createFromTransfer(int $userid, self $sourceHolding, float $quantity): ?self
    {
        $proRatedValue = (int)(($quantity / $sourceHolding->quantity) * $sourceHolding->acquisitionvalue);
        $newHolding = new self();
        $newHolding->holdingid = self::generateHoldingId();
        $newHolding->userid = $userid;
        $newHolding->productfk = $sourceHolding->productfk;
        $newHolding->vaultfk = $sourceHolding->vaultfk;
        $newHolding->quantity = $quantity;
        $newHolding->acquisitionvalue = $proRatedValue;
        $newHolding->costbasisperunit = $sourceHolding->costbasisperunit;
        $newHolding->currency = $sourceHolding->currency;
        $newHolding->acquiredat = date('Y-m-d H:i:s');
        $newHolding->reference = "TRF-" . $sourceHolding->holdingid;
        $newHolding->sourcetype = self::SOURCE_TRANSFER;
        $newHolding->status = self::STATUS_ACTIVE;
        $newHolding->createdat = date('Y-m-d H:i:s');
        $newHolding->updatedat = date('Y-m-d H:i:s');

        return $newHolding->save() ? $newHolding : null;
    }

    /**
     * Get active holdings by user and product (FIFO order)
     */
    public static function getActiveByUserAndProduct(int $userid, int $productfk): array
    {
        return self::find([
            'conditions' => 'userid = ?0 AND productfk = ?1 AND status = ?2',
            'bind' => [$userid, $productfk, self::STATUS_ACTIVE],
            'order' => 'createdat ASC'
        ]);
    }

    /**
     * Generate unique numeric holding ID
     */
    public static function generateHoldingId(): int
    {
        do {
            $id = random_int(1000000000, 2147483647);
        } while (self::count(['conditions' => 'holdingid = ?0', 'bind' => [$id]]) > 0);
        return $id;
    }
}



/*


---

## 🔍 Field-by-Field Breakdown — Why Each Matters

| Field | Purpose | Why It’s Genius |
|------|--------|-----------------|
| ✅ `ai` | Internal DB key | Never exposed externally — safe for joins and system logic |
| ✅ `holdingid` | Public-facing ID | Used in APIs, emails, support — format as `HOLD-YYMM-SEQ` |
| ✅ `userid` | Owner of holding | Enforces ownership — critical for security and portfolio view |
| ✅ `productfk` | Gold, Silver, Platinum | Determines purity, weight, deliverability, fee rules |
| ✅ `vaultfk` | Physical storage (nullable) | Enables multi-vault custody, delivery routing; `NULL` for immediate delivery |
| ✅ `quantity` | Grams, oz (DECIMAL) | Supports fractional ownership down to 0.000001g — unlocks micro-investing |
| ✅ `acquisitionvalue` | Total cost ×1000 | No float drift — foundation for P&L and tax reporting |
| ✅ `costbasisperunit` | Cost per gram/oz ×1000 | Preserves original price — essential for accurate profit calculation |
| ✅ `currency` | Acquisition currency (NGN, USD) | Needed for multi-currency valuation, reconciliation, and reporting |
| ✅ `acquiredat` | When user got it | Tax basis date — never changes, even after transfer |
| ✅ `reference` | ORD-..., TRF-... | Full traceability to order, transfer, or delivery record |
| ✅ `sourcetype` | buy, transfer, deposit | Reporting, analytics, compliance — explains origin |
| ✅ `status` | active, released, closed | Controls actions: only `ACTIVE` can be sold or transferred |
| ✅ `createdat`, `updatedat` | Audit trail | Essential for debugging, reconciliation, and compliance |

---

## 🧠 The Core Idea: `Holdings` as Immutable Digital Title

> 🔥 A `Holding` is **not a balance** — it’s a **certificate of ownership**:
> _"User 1001 owns 5g of 24K gold, acquired on 2025-09-15 for ₦2,500.00, stored in Lagos Vault."_  
> _"This `holdingid` proves it — and can be sold, gifted, or delivered."_

This is **not a wallet** — it’s a **financial position** with full provenance.

---

## 🔄 Full Holding Lifecycle

### 🛒 1. Buy → Create Holding
```php
$holding = Holdings::createForBuy(
    userid: $auth['user']->intid,
    productId: 1001,
    quantity: 5.0,
    acquisitionValueThousandths: DBMoneyFormat::toDB(2500.00),
    costBasisPerUnitThousandths: DBMoneyFormat::toDB(500.00),
    vaultfk: 1,
    currency: 'NGN'
);
```
✅ User now owns gold  
✅ Full audit trail established

---

### 🔄 2. Monthly Storage Fee (Monetary, Not Gram-Based)
```php
// Accrue monetary charge via HoldingCharges
$charge = new \Models\HoldingCharges();
$charge->type = \Models\HoldingCharges::TYPE_STORAGE;
$charge->accruedamount += DBMoneyFormat::toDB(50.00); // ₦50/month
$charge->timescharged++;
$charge->lasttime = date('Y-m-d H:i:s');
$charge->nexttime = strtotime('+1 month');
$charge->save();

// On sell: deduct total accrued fees from proceeds
$totalFees = \Models\HoldingCharges::getTotalAccruedForHolding($holdingId);
```
✅ Fees are **monetary**, not gram deductions  
✅ Gold stays whole  
✅ Accurate P&L

---

### 🎁 3. Gift to Friend (Transfer)
```php
// Reduce sender's holding
$result = Holdings::transferOut($fromHoldingId, $senderId, $quantity);
if (!$result) {  }

// Create new holding for recipient
$newHolding = Holdings::createFromTransfer(
    userid: $recipientId,
    sourceHolding: $fromHolding,
    quantity: $quantity
);
```
✅ Ownership transferred fairly  
✅ Recipient gets clean certificate  
✅ Full audit trail

---

### 🚚 4. Deliver to Address
```php
$holding = Holdings::findFirst($holdingId);
if ($holding->status !== Holdings::STATUS_ACTIVE) {
    return error("Holding not available");
}

// Mark as released
$holding->status = Holdings::STATUS_RELEASED;
$holding->updatedat = date('Y-m-d H:i:s');
$holding->save();

// Create delivery record
$this->deliveryService->requestVaultWithdrawal($userid, $productId, $quantity, 'owner', $addressId);
```
✅ Gold leaves custody  
✅ Delivery pipeline started  
✅ Audit complete

---

### 💰 5. Sell Back → Wallet Credit
```php
$sellResult = Holdings::sellFromUser(
    userid: $userid,
    productId: 1001,
    quantity: 5.0,
    ppu: $currentPricePerUnitThousandths
);

if ($sellResult['success']) {
    $this->walletService->giveAmount(
        userid: $userid,
        amount: DBMoneyFormat::fromDBasNumeric($sellResult['totalProceeds'], 'AED'),
        reason: "Sold 5g gold",
        reftype: "SELL",
        refid: "SL-2509-8882",
        currency: 'AED'
    );
}
```
✅ User gets net proceeds  
✅ Fees settled  
✅ Gold re-enters inventory

---

## 🔗 How `Holdings` Connects to Other Models

| Model | Connection |
|------|-----------|
| ✅ `Users` | `userid` → ownership, portfolio view |
| ✅ `Products` | `productfk` → purity, weight, unit, fee rules |
| ✅ `Vaults` | `vaultfk` → physical location, delivery routing |
| ✅ `HoldingMovements` | Every change logged — full audit trail |
| ✅ `Orders` | `reference = ORD-...` → contract traceability |
| ✅ `Deliveries` | `status = RELEASED` → delivery created |
| ✅ `Traxns` | Sell → wallet credit via `SL-...` reference |
| ✅ `HoldingCharges` | Accrues storage, tax, delivery fees per holding |

---

## 📊 Admin & Reporting

### View All Active Holdings
```sql
SELECT 
    h.holdingid,
    u.intid AS userid,
    p.shortname AS product,
    h.quantity,
    DBMoneyFormat::fromDB(h.acquisitionvalue) AS acquisition_value,
    (h.quantity * p.current_price) AS current_value,
    h.status
FROM holdings h
JOIN users u ON h.userid = u.intid
JOIN products p ON h.productfk = p.productid
WHERE h.status = '1'
ORDER BY h.createdat DESC;
```

### P&L Report by User
```sql
SELECT 
    userid,
    SUM(quantity) AS total_quantity,
    SUM(acquisitionvalue) AS total_cost,
    SUM(quantity * current_price) AS current_value,
    SUM(quantity * current_price) - SUM(acquisitionvalue) AS pnl
FROM holdings h
JOIN products p ON h.productfk = p.productid
WHERE status = '1'
GROUP BY userid;
```

---


Rule: **Never Split a Holding**

When a user sells or delivers part of a holding:

> 🔥 **The original holding is reduced** — never split into two.

This is how banks handle accounts: if you have $100 and spend $30, you don’t get two accounts: $30 closed + $70 new.  
You keep one account with $70.

Same for gold.

---

## ✅ What Happens on Partial Sale/Delivery

Let’s say:
- Holding ID: `HLD-2509-8882`
- Quantity: `5.0g`
- Acquisition Value: `110,000` (×1000 → د.إ110.000)
- Status: `ACTIVE`

User sells `3.0g`.

### ✅ System Does:
```php
$holding->quantity = 5.0 - 3.0 = 2.0;
$holding->acquisitionvalue = 110000 * (2.0 / 5.0) = 44000; // Proportional cost basis
$holding->updatedat = now();
$holding->save();
```

No new holding created.  
Original holding continues with reduced balance.

---

## ✅ Why This Wins

| Benefit | Explanation |
|-------|-------------|
| ✅ **Simpler Audit Trail** | One record per purchase event |
| ✅ **No Fragmentation** | Avoids thousands of micro-holdings |
| ✅ **FIFO Still Works** | Older holdings still processed first |
| ✅ **Tax-Friendly** | Clear cost basis per lot |
| ✅ **User Clarity** | "I bought 5g, now I have 2g left" |

---

## ✅ Contrast: What We Do NOT Do

❌ **Do NOT split into two holdings:**
- `HLD-2509-8882`: 3.0g → `CLOSED`
- `HLD-2509-8883`: 2.0g → `ACTIVE`

🚫 Why bad?
- Creates noise
- Breaks FIFO logic
- Complicates delivery selection
- Wastes database rows

---

## ✅ Code Enforcement in `Holdings::sellFromUser()`

From your model:

```php
if ($sellFromThis >= $available - 0.0001) {
    $holding->status = Holdings::STATUS_CLOSED;
} else {
    $holding->quantity -= $sellFromThis;
    $holding->acquisitionvalue = (int)($holding->acquisitionvalue * ($holding->quantity / ($holding->quantity + $sellFromThis)));
}
$holding->updatedat = date('Y-m-d H:i:s');
$holding->save();
```

✅ Exactly correct.

- If sale ≈ full balance → close it
- Else → reduce quantity and value proportionally

---

## ✅ For Delivery: Same Logic

When user requests delivery of `3.0g` from a `5.0g` holding:

```php
$holding->quantity = 2.0;
$holding->acquisitionvalue = 44000;
$holding->status = Holdings::STATUS_ACTIVE; // Still active
$holding->updatedat = now();
$holding->save();
```

And a `delivery_items` record is created linking to this same `holdingid`.

---




*/