<?php

namespace Models;

class Storages extends AaModel
{
    public $ai;           // Auto-increment primary key
    public $storageid;    // Public-facing storage ID (e.g., STOR-202509-0001)
    public $userfk;       // FK → Users.ai (owner of the stored product; null if platform-owned stock)
    public $productfk;    // FK → Products.ai (type of product stored)
    public $vaultfk;      // FK → Vaults.ai (specific vault where stock is stored)
    public $quantity;     // Number of units stored (grams, ounces, pieces)
    public $status;       // Current lifecycle status (active, released, transferred, closed)
    public $createdat;    // Timestamp when storage entry was created
    public $updatedat;    // Timestamp of last update

    const STATUS_ACTIVE       = "1"; // Stock is currently held and available
    const STATUS_RELEASED     = "2"; // Stock released to user or delivery
    const STATUS_TRANSFERRED  = "3"; // Stock moved to another storage or vault
    const STATUS_CLOSED       = "4"; // Storage entry no longer active (archived or depleted)
}

/*
FIELD EXPLANATIONS + TIPS:
- ai: Internal DB key; never exposed externally.
- storageid: Human-friendly identifier for receipts, audits, and API responses (e.g., "STOR-<YYYYMM>-<seq>").
- userfk: Links to the owning user; if null, the stock belongs to platform inventory.
- productfk: Specifies the product type (gold, silver, etc.) stored.
- vaultfk: Identifies the exact vault; enables multi-vault management and reporting.
- quantity: Base units (grams, ounces, pieces). Always positive; use decimals if fractional amounts are possible.
- status:
  • ACTIVE = stock is available and accounted for  
  • RELEASED = stock given to user or delivery initiated  
  • TRANSFERRED = stock moved to another vault/storage  
  • CLOSED = record archived or stock fully depleted
- createdat/updatedat: Important for audit trails and calculating stock age.

COMPLEMENTARY LINKS:
- Users: userfk helps track ownership of stored items.
- Products: productfk indicates what is in storage.
- Vaults: vaultfk identifies physical location of stock.
- StorageMovements: Every change in quantity or location should be recorded in StorageMovements.

PRO TIPS:
- Never delete storage entries; update status to CLOSED when stock leaves system.
- Track quantity carefully to avoid discrepancies; always reconcile with StorageMovements.
- Use storageid externally in APIs and reporting; ai stays internal.
*/