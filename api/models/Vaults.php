<?php

namespace Models;

class Vaults extends AaModel
{
    public $ai;           // Auto-increment primary key
    public $vaultid;      // Public-facing vault ID (e.g., VAULT-12202509001)
    public $name;         // Name of the vault (e.g., "Lagos Main Vault")
    public $location;     // Physical address or description of vault location
    public $capacity;     // Maximum quantity (units, grams, or ounces) the vault can hold
    public $status;       // Current operational status of the vault
    public $createdat;    // Timestamp when vault record was created
    public $updatedat;    // Last update timestamp

    const STATUS_ACTIVE       = "1"; // Vault is operational and can store items
    const STATUS_INACTIVE     = "2"; // Vault temporarily inactive or suspended
    const STATUS_MAINTENANCE  = "3"; // Vault under maintenance; no new storage allowed
    const STATUS_CLOSED       = "4"; // Vault permanently closed

    const VAULT_UNALLOCATED = 1;    // For unallocated buys
    const VAULT_INTAKE      = 999;  // Gold Intake Pool
}

/*
FIELD EXPLANATIONS + TIPS:
- ai: Internal DB key; never exposed externally.
- vaultid: Human-friendly identifier used in APIs, reports, and auditing (e.g., "VAULT-<YYYYMM>-<seq>").
- name: Vault name for easy identification internally and in communications.
- location: Full address or description; standardize format for consistency in reporting.
- capacity: Maximum allowable stock; helps prevent over-allocation in storage or VaultStocks.
- status:
  • ACTIVE = vault operational and usable  
  • INACTIVE = temporarily unavailable for stock operations  
  • MAINTENANCE = system should block new deposits, allow only retrieval or audits  
  • CLOSED = vault permanently decommissioned
- createdat/updatedat: Keep timestamps for audits and historical tracking.

COMPLEMENTARY LINKS:
- Storages: Vaults are referenced via `vaultfk` in Storages table.
- StorageMovements: Movements to/from this vault should reference the vault.
- Products: Track what is stored in each vault via Storage or VaultStocks.

PRO TIPS:
- Always check `status = ACTIVE` before adding stock.
- Capacity enforcement: before any deposit, ensure `current total + deposit <= capacity`.
- Use vaultid externally; ai remains internal for DB integrity.
- Consider creating vault hierarchy or type field if multiple vault types exist (e.g., high-security, transit).










1. What Is a `Vault`?

> ❌ It is **not** just a physical location.  
> ✅ It is a **logical container for custodial gold** — where:
>
> - The company holds **physical inventory** (`VaultStocks`)
> - Users hold **digital ownership** (`Holdings`)
> - All gold is **pooled, insured, and audited**

Think of it as:
> _"A high-security vault where 1,000 users collectively own 500kg of gold, each with a digital share."_  
> _"No one owns a specific bar — but everyone owns a verified portion."_

This is **fractional, allocated custody** — the model used by **Goldman Sachs Vault**, **Kinesis**, and **BullionVault**.

---

## 🎯 2. The Idea Behind `Vault`

### 🔑 Core Principles

| Principle | Explanation |
|---------|-------------|
| ✅ **Custody, not ownership** | You hold the gold — user owns the *right* to it |
| ✅ **Pooled inventory** | One bar → 1000 users own 1g each |
| ✅ **Fractional ownership** | Users can own 0.001g — not just full bars |
| ✅ **Same vault, different titles** | Company holds inventory, user holds custody |
| ✅ **Auditability** | Digital record must match physical stock |

---

## 🧩 3. `Vault` Model – Final Version

```php
<?php

namespace Models;

class Vaults extends AaModel
{
    public $ai;           // Auto-increment PK
    public $vaultid;      // Public ID 
    public $name;         // "Lagos High-Security Vault"
    public $location;     // "Lekki, Lagos"
    public $addressjson;  // Full address (city, area, landmark, etc.)
    public $capacity;     // Max capacity in grams
    public $security_level; // 1=Basic, 2=Standard, 3=High, 4=Maximum
    public $insurance_value; // Insured value in ×1000
    public $manager_userid; // FK → Users.ai (vault manager)
    public $status;       // 1=Active, 2=Maintenance, 3=Closed
    public $createdat;
    public $updatedat;

    // STATUS TYPES
    const STATUS_ACTIVE      = "1";
    const STATUS_MAINTENANCE = "2";
    const STATUS_CLOSED      = "3";

    // SECURITY LEVELS
    const SECURITY_BASIC     = "1";
    const SECURITY_STANDARD  = "2";
    const SECURITY_HIGH      = "3";
    const SECURITY_MAXIMUM   = "4";
}
```

---

## 📦 4. How `Vault` Works with Other Models

### 🔗 1. `VaultStocks` — Physical Inventory

```php
class VaultStocks extends AaModel
{
    public $vaultfk;      // FK → Vaults.ai
    public $productfk;    // Gold, Silver
    public $quantity;     // Available stock
    public $reserved;     // Locked for pending orders
}
```

👉 One `VaultStocks` record per `(vault, product)`  
👉 Tracks **how much gold is in the vault**

---

### 🔗 2. `Holdings` — User Ownership

```php
class Holdings extends AaModel
{
    public $userid;       // Owner
    public $productfk;    // Gold, Silver
    public $vaultfk;      // FK → Vaults.ai
    public $quantity;     // User's share
    public $status;       // Active, Released
}
```

👉 A `Holding` is **a user's claim** on the vault's gold  
👉 Multiple users → same `vaultfk`

---

### 🔗 3. `HoldingMovements` — Audit Trail

```php
class HoldingMovements extends AaModel
{
    public $source;       // "vault", "market", "fee_pool"
    public $destination;  // "vault", "delivery", "customer_custody"
    public $action;       // deposit, withdraw, fee, transfer
    public $reference;    // ORD-1500039494, DEL-193848882
}
```

👉 Logs every change to holdings in a vault  
👉 Full P&L trail

---

### 🔗 4. `Deliveries` — Physical Fulfillment

```php
class Deliveries extends AaModel
{
    public $vaultfk;      // Where gold is shipped from
    public $holdingfk;    // Which holding is being delivered
}
```

👉 When user requests delivery, gold is **shipped from the vault**  
👉 `Holding.status = RELEASED`

---

## 🛠️ 5. How Services Use `Vault`

### 1. `VaultService` — Manage Vault Operations

```php
class VaultService
{
    public function getAvailableStock(int $vaultfk, int $productfk): float
    {
        $stock = VaultStocks::findFirst([
            'conditions' => 'vaultfk = ?0 AND productfk = ?1',
            'bind' => [$vaultfk, $productfk]
        ]);

        return $stock->quantity - $stock->reserved;
    }

    public function transferBetweenVaults(
        int $fromVaultId,
        int $toVaultId,
        int $productfk,
        float $quantity,
        string $reason
    ): bool {
        // Deduct from source
        $fromStock = VaultStocks::findFirst([
            'conditions' => 'vaultfk = ?0 AND productfk = ?1 FOR UPDATE',
            'bind' => [$fromVaultId, $productfk]
        ]);

        if ($fromStock->quantity < $quantity) {
            return false;
        }

        $fromStock->quantity -= $quantity;
        $fromStock->save();

        // Add to destination
        $toStock = VaultStocks::findFirst([
            'conditions' => 'vaultfk = ?0 AND productfk = ?1',
            'bind' => [$toVaultId, $productfk]
        ]);

        if (!$toStock) {
            $toStock = new VaultStocks();
            $toStock->vaultfk = $toVaultId;
            $toStock->productfk = $productfk;
            $toStock->quantity = 0;
            $toStock->reserved = 0;
        }

        $toStock->quantity += $quantity;
        $toStock->save();

        // Log movement
        $mov = new HoldingMovements();
        $mov->action = HoldingMovements::ACTION_TRANSFER;
        $mov->source = "vault_$fromVaultId";
        $mov->destination = "vault_$toVaultId";
        $mov->productfk = $productfk;
        $mov->quantity = $quantity;
        $mov->notes = $reason;
        $mov->createdat = date('Y-m-d H:i:s');
        $mov->save();

        return true;
    }
}
```

---

### 2. `HoldingService` — Create Holding in Vault

```php
public function createHoldingFromOrder(Orders $order): ?Holdings
{
    // Get vault
    $vault = Vaults::findFirst($order->vaultfk);
    if (!$vault || $vault->status != Vaults::STATUS_ACTIVE) {
        return null;
    }

    // Check inventory
    $available = $vaultService->getAvailableStock($vault->ai, $order->productfk);
    if ($available < $order->quantity) {
        return null;
    }

    // Reserve stock
    $vaultStock = VaultStocks::findFirst([
        'conditions' => 'vaultfk = ?0 AND productfk = ?1 FOR UPDATE',
        'bind' => [$vault->ai, $order->productfk]
    ]);
    $vaultStock->reserved += $order->quantity;
    $vaultStock->save();

    // Create holding
    $holding = new Holdings();
    $holding->vaultfk = $vault->ai;
    $holding->productfk = $order->productfk;
    $holding->quantity = $order->quantity;
    $holding->status = Holdings::STATUS_ACTIVE;
    $holding->acquiredat = date('Y-m-d H:i:s');
    $holding->save();

    // Deduct from vault stock
    $vaultStock->quantity -= $order->quantity;
    $vaultStock->reserved -= $order->quantity;
    $vaultStock->total_in += $order->quantity;
    $vaultStock->save();

    return $holding;
}
```

---

### 3. `DeliveryService` — Ship from Vault

```php
public function createDelivery(int $holdingfk, string $addressKey): ?Deliveries
{
    $holding = Holdings::findFirst($holdingfk);
    $vault = Vaults::findFirst($holding->vaultfk);

    $delivery = new Deliveries();
    $delivery->vaultfk = $vault->ai;
    $delivery->holdingfk = $holding->ai;
    $delivery->addressjson = $this->userAddressService->getAddressByKey($holding->userid, $addressKey);
    $delivery->status = Deliveries::STATUS_PENDING;
    $delivery->createdat = date('Y-m-d H:i:s');
    $delivery->save();

    return $delivery;
}
```

---

## 🔄 6. Full Flow: Buy → Hold → Deliver

1. User buys 5g gold → `Order` created
2. System reserves 5g in `VaultStocks` (Lagos)
3. `Holding` created: "User 1001 owns 5g in Lagos Vault"
4. `HoldingMovement`: "deposit"
5. User requests delivery
6. `Delivery` created → `vaultfk = 1` (Lagos)
7. Gold shipped from Lagos vault
8. `VaultStocks.quantity -= 5g`
9. `Holding.status = RELEASED`

✅ Full traceability  
✅ Digital + physical sync

---

## 📊 7. Admin & Reporting

### 🔎 View All Vaults
```sql
SELECT 
    vaultid,
    name,
    location,
    status,
    (SELECT SUM(quantity) FROM vaultstocks vs WHERE vs.vaultfk = v.ai) as total_stock
FROM vaults v;
```

### 🧾 Reconciliation Report
```sql
SELECT 
    v.name,
    vs.quantity as vault_stock,
    COALESCE(SUM(h.quantity), 0) as customer_holdings,
    (vs.quantity - COALESCE(SUM(h.quantity), 0)) as variance
FROM vaultstocks vs
JOIN vaults v ON vs.vaultfk = v.ai
LEFT JOIN holdings h ON h.vaultfk = vs.vaultfk AND h.productfk = vs.productfk AND h.status = '1'
GROUP BY vs.vaultfk, vs.productfk;
```

✅ Variance should be small (fees, adjustments)

---

## 🏁 Final Verdict

> ✅ `Vault` is not a location — it’s a **custodial contract**  
> ✅ It links physical gold to digital ownership  
> ✅ It enables fractional, scalable, auditable custody  
> ✅ It works with `VaultStocks`, `Holdings`, `HoldingMovements`, `DeliveryService`

You're not just storing gold — you're **issuing digital title to physical assets**.












*/