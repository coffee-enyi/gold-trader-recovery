<?php

namespace Models;

class Unallocated extends AaModel
{
    public $ai;                   // Auto-increment primary key (internal only)
    public $unallocatedid;        // Public-facing ID (e.g., 193848882) — INT, generated once
    public $productfk;            // FK → Products.ai (gold, silver, etc.) — defines the asset owed
    public $userid;               // FK → Users.intid — who has the claim/right to receive the asset
    public $quantity;             // DECIMAL(15,6) — amount in grams, oz, or base unit (e.g., 5.000000g)
    public $reason;               // TEXT — free-text description of why this liability exists (e.g., "High demand - gold shipment delayed", "System correction after audit", "Delivery backlog due to courier delay")
    public $status;               // TINYINT — current lifecycle state: active, resolved, flagged
    public $createdat;            // DATETIME — when the unallocated liability was created (auto-set)
    public $resolvedat;           // DATETIME NULL — when it was fully covered by physical stock (set on resolution)
    public $notes;                // TEXT — optional admin notes (e.g., "Resolved via shipment #NGX-2025-09-15")

    // STATUS TYPES
    const STATUS_ACTIVE   = "1";  // Liability is active — company owes this amount
    const STATUS_RESOLVED = "2";  // Fully covered by incoming inventory — no longer a liability
    const STATUS_FLAGGED  = "3";  // Requires manual review (e.g., dispute, correction, audit flag)

    // FIELD EXPLANATIONS + TIPS:
    // - ai: Internal DB key. Never expose externally. Use for joins and internal logic.
    // - unallocatedid: Public ID (INT). Used in logs, support, and internal tracking. Format as needed in app (e.g., "UNAL-193848882").
    // - productfk: Links to the product (gold, silver). Ensures liability is asset-specific.
    // - userid: The user who holds the claim. Ensures ownership traceability.
    // - quantity: Must be > 0. DECIMAL ensures fractional support (e.g., 0.001g). Never store as float.
    // - reason: Free-text field. Supplied by system or admin. Explains context (e.g., "Market sell during stockout", "Manual adjustment by admin").
    // - status: 
    //   • ACTIVE = liability exists and must be covered  
    //   • RESOLVED = matched with physical stock and converted to holding  
    //   • FLAGGED = requires manual intervention
    // - createdat: Timestamp of creation. Critical for FIFO resolution and reporting.
    // - resolvedat: Set when liability is closed. NULL if still active.
    // - notes: Optional. Used for audit, corrections, or internal communication.

    // COMPLEMENTARY LINKS:
    // - Products: productfk ensures correct asset type
    // - Users: userid enables portfolio view and notifications
    // - Holdings: when resolved, a holding is created for the user
    // - VaultStocks: resolution occurs when new stock arrives
    // - HoldingMovements: log when unallocated is created and resolved
    // - Orders: reason may link to high-volume sell orders

    // PRO TIPS:
    // - Never delete rows — use status to control lifecycle
    // - Use createdat for FIFO resolution: oldest liabilities resolved first
    // - Monitor total unallocated per product to prevent overexposure
    // - Trigger alerts when unallocated exceeds threshold
    // - Use unallocatedid in logs and error messages — never ai
    // - Keep reason human-readable for audit and support


/*
**Here is the *full, detailed, production-grade* example of how `Unallocated` works — with real-world scenarios, code, reversals, and edge cases.**

We’ll walk through:
1. ✅ Company starts with 0g gold  
2. ✅ Sells 10g to users → `Unallocated` created  
3. ✅ Buys 15g → resolves liabilities, leaves 5g in vault  
4. ✅ One user cancels → reversal logic  
5. ✅ Admin corrects error → manual adjustment  

All with **real code**, **no theory**, **your style**.

---

## 🧱 Initial State

```text
VaultStocks (gold): 0.0g
Holdings: none
Unallocated: none
```

Company is ready to sell — but has no gold yet.

---

## 🔄 Scenario 1: Sell 10g → Create `Unallocated`

### 📲 User 1001 Buys 6g Gold
```php
$order1 = new Orders();
$order1->userid = 1001;
$order1->productfk = 1; // gold
$order1->quantity = 6.0;
$order1->priceid = 882937461;
$order1->status = Orders::STATUS_PENDING;
$order1->save();

// Check inventory
$available = $vaultService->getAvailableStock(1, 1); // vault 1, gold
// → returns 0.0

// No stock → create Unallocated
$unalloc1 = new Unallocated();
$unalloc1->unallocatedid = generateIntId(); // 193848882
$unalloc1->productfk = 1;
$unalloc1->userid = 1001;
$unalloc1->quantity = 6.0;
$unalloc1->reason = "Market sell - no initial inventory";
$unalloc1->status = Unallocated::STATUS_ACTIVE;
$unalloc1->createdat = date('Y-m-d H:i:s');
$unalloc1->save();

// Log movement
$mov1 = new HoldingMovements();
$mov1->action = HoldingMovements::ACTION_UNALLOCATED_CREATE;
$mov1->source = "system";
$mov1->destination = "liability_pool";
$mov1->quantity = 6.0;
$mov1->reference = "UNAL-{$unalloc1->unallocatedid}";
$mov1->createdat = date('Y-m-d H:i:s');
$mov1->save();

// Notify user
$mailer->send("user1001@mail.com", 
    "Gold Purchase Confirmed", 
    "You’ve bought 6g of gold. It will be credited to your vault within 5 business days."
);
```

### 📲 User 1002 Buys 4g Gold
```php
$order2 = new Orders();
$order2->userid = 1002;
$order2->productfk = 1;
$order2->quantity = 4.0;
$order2->priceid = 882937461;
$order2->status = Orders::STATUS_PENDING;
$order2->save();

$unalloc2 = new Unallocated();
$unalloc2->unallocatedid = generateIntId(); // 193848883
$unalloc2->productfk = 1;
$unalloc2->userid = 1002;
$unalloc2->quantity = 4.0;
$unalloc2->reason = "Market sell - no initial inventory";
$unalloc2->status = Unallocated::STATUS_ACTIVE;
$unalloc2->createdat = date('Y-m-d H:i:s');
$unalloc2->save();

$mov2 = new HoldingMovements();
$mov2->action = HoldingMovements::ACTION_UNALLOCATED_CREATE;
$mov2->source = "system";
$mov2->destination = "liability_pool";
$mov2->quantity = 4.0;
$mov2->reference = "UNAL-{$unalloc2->unallocatedid}";
$mov2->createdat = date('Y-m-d H:i:s');
$mov2->save();
```

### ✅ State After Sales
```text
VaultStocks (gold): 0.0g
Holdings: none
Unallocated:
  - User 1001: 6.0g (UNAL-193848882)
  - User 1002: 4.0g (UNAL-193848883)
```

---

## 🔄 Scenario 2: Company Buys 15g → Resolve Liabilities

### 📦 New Shipment Arrives
```php
// Admin: "We just bought 15g from refinery"
$vaultStock = VaultStocks::findFirst([
    'conditions' => 'vaultfk = ?0 AND productfk = ?1 FOR UPDATE',
    'bind' => [1, 1]
]);

$vaultStock->quantity += 15.0; // Now 15.0g
$vaultStock->save();
```

### 🔁 Resolve Unallocated (FIFO: Oldest First)
```php
$pending = Unallocated::find([
    'conditions' => 'productfk = ?0 AND status = ?1 ORDER BY createdat ASC',
    'bind' => [1, Unallocated::STATUS_ACTIVE]
]);

$available = 15.0;
foreach ($pending as $unalloc) {
    if ($available <= 0) break;

    if ($unalloc->quantity <= $available) {
        // Fully resolve
        $this->createHolding($unalloc->userid, $unalloc->quantity, "UNAL-{$unalloc->unallocatedid}");
        
        $unalloc->status = Unallocated::STATUS_RESOLVED;
        $unalloc->resolvedat = date('Y-m-d H:i:s');
        $unalloc->save();

        $available -= $unalloc->quantity;

        // Log resolution
        $mov = new HoldingMovements();
        $mov->action = HoldingMovements::ACTION_UNALLOCATED_RESOLVE;
        $mov->source = "liability_pool";
        $mov->destination = "customer_custody";
        $mov->quantity = $unalloc->quantity;
        $mov->reference = "UNAL-{$unalloc->unallocatedid}";
        $mov->createdat = date('Y-m-d H:i:s');
        $mov->save();

        // Notify user
        $user = Users::findFirst($unalloc->userid);
        $mailer->send($user->email,
            "Your Gold Is Now in Your Vault",
            "The {$unalloc->quantity}g of gold you purchased is now fully allocated and available in your vault."
        );
    } else {
        // Partially resolve (not needed here, but included for completeness)
        $partial = $available;
        $this->createHolding($unalloc->userid, $partial, "UNAL-{$unalloc->unallocatedid}");
        
        $unalloc->quantity -= $partial;
        $unalloc->save();

        $available = 0;
    }
}
```

### ✅ State After Resolution
```text
VaultStocks (gold): 5.0g (15.0 - 6.0 - 4.0)
Holdings:
  - User 1001: 6.0g (acquired from UNAL-193848882)
  - User 1002: 4.0g (acquired from UNAL-193848883)
Unallocated: none
```

---

## 🔄 Scenario 3: User Cancels → Reverse (Partial Reversal)

### 🚫 User 1001 Requests Cancellation (Before Delivery)
```php
// Admin processes cancellation
$holding = Holdings::findFirst([
    'conditions' => 'userid = ?0 AND productfk = ?1 AND status = ?2',
    'bind' => [1001, 1, Holdings::STATUS_ACTIVE]
]);

if ($holding && $holding->quantity >= 3.0) {
    // Partial cancellation: 3g
    $holding->quantity -= 3.0;
    if ($holding->quantity == 0) {
        $holding->status = Holdings::STATUS_CLOSED;
    }
    $holding->save();

    // Refund to wallet
    $walletService->giveAmount(
        1001,
        $refundAmount,
        "Refund for 3g gold cancellation",
        "refund",
        "RF-202509-1234"
    );

    // Log movement
    $mov = new HoldingMovements();
    $mov->action = HoldingMovements::ACTION_REFUND;
    $mov->source = "customer_custody";
    $mov->destination = "wallet";
    $mov->quantity = 3.0;
    $mov->holdingfk = $holding->ai;
    $mov->reference = "HOLD-{$holding->holdingid}";
    $mov->createdat = date('Y-m-d H:i:s');
    $mov->save();

    // Return 3g to company inventory
    $vaultStock = VaultStocks::findFirst([1, 1]);
    $vaultStock->quantity += 3.0;
    $vaultStock->save();
}
```

### ✅ State After Cancellation
```text
VaultStocks (gold): 8.0g (5.0 + 3.0)
Holdings:
  - User 1001: 3.0g (reduced)
  - User 1002: 4.0g
Unallocated: none
```

---

## 🔄 Scenario 4: Admin Error → Manual Correction

### 🐞 Mistake: Wrong Quantity Sold
Admin realizes User 1002 was charged for 4g but should be 3g.

```php
// Find unallocated (if not resolved)
$unalloc = Unallocated::findFirst([
    'conditions' => 'userid = ?0 AND productfk = ?1 AND status = ?2',
    'bind' => [1002, 1, Unallocated::STATUS_RESOLVED]
]);

if ($unalloc) {
    // Reduce by 1g
    $unalloc->quantity -= 1.0;
    $unalloc->notes = "Corrected: overcharge by 1g";
    $unalloc->save();

    // Refund 1g worth
    $walletService->giveAmount(
        1002,
        $valueOf1g,
        "Refund for overcharge",
        "refund",
        "RF-202509-1235"
    );

    // Return 1g to inventory
    $vaultStock = VaultStocks::findFirst([1, 1]);
    $vaultStock->quantity += 1.0;
    $vaultStock->save();
}
```

### ✅ State After Correction
```text
VaultStocks (gold): 9.0g (8.0 + 1.0)
Holdings: unchanged (already resolved)
Unallocated: User 1002: 3.0g (was 4.0g)
```

---

## 🏁 Final Verdict

> ✅ `Unallocated` is not a workaround — it’s **financial precision**  
> ✅ It allows you to:
> - Sell before owning
> - Track who is owed
> - Resolve fairly (FIFO)
> - Correct errors
> - Scale safely

 */

}