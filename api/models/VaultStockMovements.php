<?php

namespace Models;

class VaultStockMovements extends AaModel
{
    public $ai;           // Auto-increment primary key (internal only)
    public $vaultfk;      
    public $vaultstockfk; // vaultstock that owns this movement
    public $productid;    // Only here for a quick search
    public $quantity;     // Amount of stock moved
    public $sourcetype;     
    public $sourceref;     
    public $desttype;     
    public $destref;     
    public $movementtype;    
    public $movementref;    
    public $createdat;  
    
    // SOURCE/DESTINATION TYPES
    const TYPE_SYSTEM       = "1";  // Platform-owned stock (restocking, admin adjustments)
    const TYPE_USER         = "2";  // Customer (when creating holdings from vault stock)
    const TYPE_VAULT        = "3";  // Another vault (vault-to-vault transfers)
    const TYPE_DELIVERY     = "4";  // Delivery/shipment (stock leaving custody)
    const TYPE_SUPPLIER     = "5";  // External supplier/refinery (incoming stock)
    const TYPE_WRITEOFF     = "6";  // Loss/damage/audit adjustment
    const TYPE_HOLDING      = "7";  // Specific holding (when tracking holding-level movements)

    const MOVEMENTTYPE_RESTOCK         = "1"; // To add gold for sale
    const MOVEMENTTYPE_VAULTCHANGE     = "2"; // Moves from one vault to another
    const MOVEMENTTYPE_DELIVERY        = "3"; // To or from delivery
    const MOVEMENTTYPE_CHANGEOWNERSHIP = "4"; // When ownership transfers in the same vault
    const MOVEMENTTYPE_DESTOCK         = "5"; // To retrieve gold for sale

    /*



## Usage Examples

### 1. Admin Restocks Vault (Gold from Supplier)
```php
VaultStockMovements::create([
    'vaultfk' => 1001,
    'productid' => 1,
    'quantity' => 1000.0,
    'sourcetype' => self::TYPE_SUPPLIER,
    'sourceref' => 'SUPPLIER-001',
    'desttype' => self::TYPE_VAULT,
    'destref' => 1001,
    'movementtype' => self::MOVEMENTTYPE_RESTOCK,
    'movementref' => 'RESTOCK-2025-001'
]);
```

### 2. User Buys Gold (Vault → Holding)
```php
VaultStockMovements::create([
    'vaultfk' => 1001,
    'productid' => 1,
    'quantity' => 5.5,
    'sourcetype' => self::TYPE_VAULT,
    'sourceref' => 1001,
    'desttype' => self::TYPE_HOLDING,
    'destref' => $holdingId,
    'movementtype' => self::MOVEMENTTYPE_HOLDING_CREATE,
    'movementref' => 'ORD-1500039494'
]);
```

### 3. Vault Transfer (Intake → Permanent)
```php
VaultStockMovements::create([
    'vaultfk' => 999, // From intake
    'productid' => 1,
    'quantity' => 15.5,
    'sourcetype' => self::TYPE_VAULT,
    'sourceref' => 999,
    'desttype' => self::TYPE_VAULT,
    'destref' => 1001, // To Lagos
    'movementtype' => self::MOVEMENTTYPE_VAULTCHANGE,
    'movementref' => 'TRANSFER-2025-045'
]);
```

### 4. Delivery Shipped
```php
VaultStockMovements::create([
    'vaultfk' => 1001,
    'productid' => 1,
    'quantity' => 10.0,
    'sourcetype' => self::TYPE_VAULT,
    'sourceref' => 1001,
    'desttype' => self::TYPE_DELIVERY,
    'destref' => $deliveryId,
    'movementtype' => self::MOVEMENTTYPE_DELIVERY,
    'movementref' => 'DEL-193848886'
]);
```

### 5. User Sells Back to Platform
```php
VaultStockMovements::create([
    'vaultfk' => 1001,
    'productid' => 1,
    'quantity' => 7.0,
    'sourcetype' => self::TYPE_HOLDING,
    'sourceref' => $holdingId,
    'desttype' => self::TYPE_VAULT,
    'destref' => 1001,
    'movementtype' => self::MOVEMENTTYPE_HOLDING_RELEASE,
    'movementref' => 'SALE-TRX-364704'
]);
```

### 6. Inventory Adjustment
```php
VaultStockMovements::create([
    'vaultfk' => 1001,
    'productid' => 1,
    'quantity' => 0.05,
    'sourcetype' => self::TYPE_SYSTEM,
    'sourceref' => 0,
    'desttype' => self::TYPE_VAULT,
    'destref' => 1001,
    'movementtype' => self::MOVEMENTTYPE_ADJUSTMENT,
    'movementref' => 'ADJ-2025-001'
]);
```

This gives you complete tracking of vault stock movements with clear source/destination typing and proper audit trails.






     * Optional: Add status if you want to soft-delete or deactivate a stock line
     * public $status;    // 1=active, 2=closed (no more movement expected)
     * 
     * 
    const RESTOCK           = "restock";           // Gold added from refinery/supplier
    const DE_STOCK          = "destock";           // Gold removed from inventory (e.g., sold unallocated)
    const VAULT_TRANSFER    = "vault_transfer";    // From one vault to another
    const DELIVERY_OUT      = "delivery_out";      // Sent to delivery
    const DELIVERY_RETURN   = "delivery_return";   // Undelivered, returned to vault
    const HOLDING_CREATE    = "holding_create";    // Allocated to user holding
    const HOLDING_RELEASE   = "holding_release";   // Released from holding (sale/delivery)
    const OWNERSHIP_CHANGE  = "ownership_change";  // Transfer between users in same vault
    const WRITE_OFF         = "write_off";         // Lost/damaged gold
    const AUDIT_ADJUSTMENT  = "audit_adjustment";  // Inventory correction after audit










     */
}