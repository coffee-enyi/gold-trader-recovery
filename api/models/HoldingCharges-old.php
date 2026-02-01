<?php

namespace Models;

class HoldingCharges extends AaModel
{
    public $ai;
    public $holdingfk;
    public $holdingid;
    public $userfk;
    public $productid;
    public $vaultid;
    public $totalcharge;
    public $timescharged;
    public $startdate;
    public $enddate;
    public $starttime;
    public $lasttime;
    public $nexttime;
    public $status;
    public $activekey; 
    public $detailsjson; //
    public $batchid;           // Which fee processing batch handled this
    public $processinglock;    // When locked for processing (prevents race)
    public $createdat;
    public $updatedat;

    // STATUS
    const STATUS_ACTIVE  = 1;
    const STATUS_FROZEN  = 2;
    const STATUS_PAID    = 3;
    const STATUS_WAIVED  = 4;
    const STATUS_ERROR   = 2;   // Reused FROZEN or use new? Your call

    // FIELD EXPLANATIONS
    /*
     * - batch_id: e.g., BATCH-202509181000-abcd1234 → traceable to cron run
     * - processing_lock: When record was locked for processing → prevents duplicates
     *
     * WHY THIS WINS:
     * - Idempotent: can re-run without overcharging
     * - Auditable: know which batch did what
     * - Safe: no two processes touch same record
     * - Debuggable: testAction shows real data
     *
     * PRO TIPS:
     * - Use FeesTask::statusAction for monitoring
     * - cleanupAction for stuck locks
     * - testAction for debugging user complaints
     * 
     * for the details.json: // Government compliance fee (annual)
   
    {
    "currency": "NGN",
    "breakdown": [{
            "type": "compliance",
            "frequency": "annually",
            "nexttime": "2025-01-01 00:00:00",
            "rate": 50000,  // ₦50 fixed
            "calculation": "flat"
            "description": "Monthly storage fee"
            }
            {
            "type": "maintenance",
            "frequency": "quarterly", 
            "nexttime": "2024-04-01 10:30:00",
            "rate": 0.02,  // 0.02% of holding value
            "calculation": "percentage"
            "description": "Guarterly maintenance fee for all vaults in the UAE"
            }
            {
            "type": "welcome_bonus",
            "frequency": "one-time",
            "nexttime": "2024-01-01 10:30:00",
            "rate": -25000,  // ₦25 credit (negative fee)
            "calculation": "flat"
            "description": "Welcome bonus fee"
        }]
    }
*/
}

// class HoldingCharges extends AaModel
// {
//     public $ai;
//     public $holdingfk;
//     public $holdingid;
//     public $userfk;
//     public $productid;
//     public $vaultid;
//     public $totalcharge;
//     public $timescharged;
//     public $startdate;
//     public $nextdate;
//     public $lastdate;
//     public $status;
//     public $activekey;
//     public $detailsjson;
//     public $createdat;
//     public $updatedat;

//     // STATUS CODES
//     const STATUS_ACTIVE  = 1;  // Accruing charges
//     const STATUS_FROZEN  = 2;  // Paused (e.g., user disabled auto-pay)
//     const STATUS_PAID    = 3;  // Settled at sale/delivery
//     const STATUS_WAIVED  = 4;  // Manually waived by admin

//     // ACTIVEKEY
//     const ACTIVEKEY_ACTIVE   = 1;
//     const ACTIVEKEY_INACTIVE = 0;

    // FIELD EXPLANATIONS
    /*
     * - ai: Internal primary key
     * - holdingfk: Links to Holdings.ai (must be same as holdingid)
     * - holdingid: Public ID for fast lookup (no join needed)
     * - userfk: Owner — for reporting and notifications
     * - productid: To fetch fee rules from Products.propertiesjson
     * - vaultid: For vault-specific fees (e.g., Dubai vs Lagos)
     * - total_charge: Total accrued fee in ×1000 (e.g., ₦2,750.00 = 2750000)
     * - times_charged: How many periods charged (e.g., 3 months)
     * - startdate: When custody started (same as holding acquiredAt)
     * - nextdate: When next charge is due (NULL if frozen or paid)
     * - lastdate: When last charge was applied
     * - status: Lifecycle — active, frozen, paid, waived
     * - activekey: Soft delete flag (1 = active, 0 = inactive)
     * - detailsjson: Breakdown of charges: type, rate, amount, currency
     * - createdat: When record was created
     * - updatedat: Auto-updates on any change
     *
     * COMPLEMENTARY:
     * - Products: fee rules in propertiesjson
     * - Holdings: one-to-one with holding_charges
     * - HoldingMovements: log when charge is applied or settled
     * - Wallets: credit/debit when charge is settled at sale
     *
     * PRO TIPS:
     * - Use nextdate index for cron: "find all due today"
     * - Use detailsjson to show user: "You owe ₦8,250 for 3 months of storage"
     * - Never delete — use status and activekey
     * - total_charge is NOT deducted until sale/delivery
     * - Use holdingid for fast queries without joining Holdings
     */


    /*


    > **When a user sells or takes delivery of their gold, any accrued holding fees are deducted from the proceeds before the user is paid.**

This is **not a separate charge** — it’s the **final reconciliation** of storage, insurance, and other custody costs.

---

## 🧩 The Flow: Step by Step

### 1. ✅ User Holds Gold
- Buys 5g of gold → becomes a `Holding`
- System creates a `HoldingCharges` record
- Monthly, fees **accrue** into `totalcharge`
- User sees: _"You owe ₦8,250 in storage fees"_
- But **no money is taken yet**

---

### 2. ✅ User Sells 5g of Gold
- Market value: ₦2,750,000 (₦550,000/g)
- Accrued fees: ₦8,250
- **Net proceeds**: ₦2,741,750

👉 The **fees are settled from the sale proceeds** — not from the wallet.

---

### 3. ✅ System Executes: Holding Fee Settlement

```php
// 1. Get the holding and its charge
$holding = Holdings::findFirst(['holdingid' => 1500039494]);
$charge = HoldingCharges::findFirst(['holdingfk' => $holding->ai]);

// 2. If fees are owed, settle them
if ($charge->totalcharge > 0) {
    $currency = json_decode($charge->detailsjson, true)['currency'] ?? 'NGN';
    $feeAmount = \Models\DBMoneyFormat::fromDB($charge->totalcharge, $currency); // ₦8,250.00

    // 3. Deduct from sale proceeds
    $marketValue = $holding->quantity * $currentPrice; // ₦2,750,000.00
    $netProceeds = $marketValue - $feeAmount; // ₦2,741,750.00

    // 4. Credit user with net amount
    $walletService->credit(
        userfk: $holding->userfk,
        currency: $currency,
        amount: $netProceeds,
        reason: 'Sale of 5g gold after fee settlement',
        referenceType: 'sell',
        referenceId: 'SL-193848887'
    );

    // 5. Record: "Holding fee settled from proceeds"
    $walletService->debit(
        userfk: $holding->userfk,
        currency: $currency,
        amount: $feeAmount,
        reason: 'Holding fee settlement',
        referenceType: 'charge_settle',
        referenceId: 'CHG-' . $charge->ai
    );

    // 6. Mark charge as paid
    $charge->status = HoldingCharges::STATUS_PAID;
    $charge->nextdate = null;
    $charge->updatedat = date('Y-m-d H:i:s');
    $charge->save();

    // 7. Close holding
    $holding->status = Holdings::STATUS_CLOSED;
    $holding->save();
}
```

---

## 📦 What Gets Stored

### 1. ✅ `Wallets.flowjson` – Two Entries
```json
{
  "flow": {
    "abc123": {
      "rsn": "Sale of 5g gold after fee settlement",
      "ob": 0,
      "amt": 2741750000,
      "nb": 2741750000,
      "tm": "2025-09-18 11:15:00",
      "tpy": "credit",
      "reftype": "sell",
      "refid": "SL-193848887"
    },
    "def456": {
      "rsn": "Holding fee settlement",
      "ob": 2741750000,
      "amt": 8250000,
      "nb": 2733500000,
      "tm": "2025-09-18 11:15:00",
      "tpy": "debit",
      "reftype": "charge_settle",
      "refid": "CHG-193848882"
    }
  }
}
```

✅ Full audit trail  
✅ User sees both entries

---

### 2. ✅ `HoldingMovements` – Log the Settlement
```sql
INSERT INTO holding_movements (
    action, source, destination, holdingfk, quantity, 
    amount_currency, amount_value, reference, status, notes
) VALUES (
    'fee_settled',
    'proceeds',
    'revenue_pool',
    1500039494,
    0.0,
    'NGN',
    8250000,
    'CHG-193848882',
    'confirmed',
    'Settled from sale of 5g gold'
);
```

✅ No change to gold quantity  
✅ Only financial movement

---

### 3. ✅ `HoldingCharges` – Marked as Paid
```sql
UPDATE holding_charges 
SET 
    status = 3,
    nextdate = NULL,
    updatedat = '2025-09-18 11:15:00'
WHERE ai = 193848882;
```

✅ No future charges  
✅ Audit: "Paid on 2025-09-18"

---

## 🧾 Why This Wins

| Benefit | How |
|-------|-----|
| ✅ **No surprise deductions** | Fees accrue, but only taken at exit |
| ✅ **User always gets net value** | "I sold 5g → I get ₦2,741,750" |
| ✅ **Full transparency** | User sees: "You owe ₦8,250" before selling |
| ✅ **No wallet dependency** | Works even if wallet is empty |
| ✅ **Audit-ready** | Every fee, every settlement, logged |
| ✅ **Custodial integrity** | You never "own" the fees — they’re deducted at transfer |

---

## 📣 User Communication

### Email:
```text
Subject: Sale of 5g Gold Completed

Dear John,

You sold 5g of gold for ₦2,750,000.00.

We deducted ₦8,250.00 for 3 months of storage and insurance.

Your net proceeds: ₦2,741,750.00 has been credited to your wallet.

View details: app.link/sell/SL-193848887
```

### In-App:
```json
"settlement": {
  "grossProceeds": { "currency": "NGN", "amount": 2750000.00 },
  "fees": { "currency": "NGN", "amount": 8250.00 },
  "netProceeds": { "currency": "NGN", "amount": 2741750.00 }
}
```

---

## 🏁 Final Verdict

> ✅ **"Holding Fee Settlement" is not a fee — it’s a reconciliation**  
> ✅ It happens **once** — at sale or delivery  
> ✅ It uses **accrued fees** from `HoldingCharges.totalcharge`  
> ✅ It deducts from **proceeds**, not wallet  
> ✅ It’s **transparent, auditable, and fair**


    */