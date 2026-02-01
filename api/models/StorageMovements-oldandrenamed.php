<?php

namespace Models;

class StorageMovements extends AaModel
{
    public $ai;           // Auto-increment primary key
    public $movementid;    // Public-facing movement ID (e.g., MOV-202509-0001)
    public $userfk;        // FK → Users.ai (owner of the product being moved)
    public $productfk;     // FK → Products.ai (what is being moved)
    public $storagefk;     // FK → Storages.ai (optional, which storage/vault this movement touches)
    public $source;        // Where the product came from (house, vault, delivery, etc.)
    public $destination;   // Where the product is going (vault, house, market, etc.)
    public $quantity;      // Amount being moved (grams, ounces, pieces)
    public $action;        // Type of movement (deposit, withdraw, transfer, release, etc.)
    public $status;        // Current lifecycle status (pending, confirmed, cancelled, etc.)
    public $reference;     // Optional external reference (orderid, deliveryid, etc.)
    public $notes;         // Optional free-text notes for audit/tracking
    public $createdat;     // Timestamp when movement was recorded

    // ACTION TYPES
    const ACTION_DEPOSIT     = "1"; // Adding product to storage/vault
    const ACTION_WITHDRAW    = "2"; // Removing product from storage/vault
    const ACTION_TRANSFER    = "3"; // Moving product between locations
    const ACTION_RELEASE     = "4"; // Product leaving the system (delivery, sale, etc.)
    const ACTION_ADJUSTMENT  = "5"; // Admin correction or inventory adjustment
    const ACTION_AUDIT       = "6"; // Movement recorded for audit only

    // STATUS TYPES
    const STATUS_PENDING     = "1"; // Movement initiated but not confirmed
    const STATUS_CONFIRMED   = "2"; // Movement verified and completed
    const STATUS_CANCELLED   = "3"; // Movement voided or rejected
    const STATUS_FAILED      = "4"; // Movement attempted but failed
    const STATUS_REVERSED    = "5"; // Movement reversed after being completed

    // OPTIONAL FLAGS
    const FLAG_EXTERNAL      = "1"; // Movement involving external entities (delivery, shipment)
    const FLAG_INTERNAL      = "2"; // Movement fully internal (vault-to-vault, house-to-vault)
}

/*
FIELD EXPLANATIONS + TIPS:
- ai: Internal DB key; never expose externally.
- movementid: Human-friendly ID for audit/logging (e.g., "MOV-<YYYYMM>-<seq>").
- userfk: The user whose product is being moved. Validate existence & ownership.
- productfk: Must link to Products table; used for tracking stock.
- storagefk: Optional. Use if movement involves a specific storage or vault.
- source/destination: Describe the from/to locations. Standardize values for reporting consistency.
- quantity: Base units (grams, ounces, pieces). Always positive.
- action:
  • DEPOSIT = adding to storage/vault  
  • WITHDRAW = removing from storage/vault  
  • TRANSFER = moving between locations  
  • RELEASE = leaving system (e.g., delivery)  
  • ADJUSTMENT = admin correction (lost/damaged/found stock)  
  • AUDIT = movement recorded only for logging purposes
- status:
  • PENDING = awaiting confirmation  
  • CONFIRMED = completed and reconciled  
  • CANCELLED = invalid or rejected movement  
  • FAILED = movement attempt failed due to validation/stock issues  
  • REVERSED = previously confirmed movement has been reversed
- reference: Links to related object (orderid, deliveryid, etc.) for traceability.
- notes: Optional. Store context like reason, approval notes, etc.
- createdat: UTC timestamp for audit and historical tracking.

COMPLEMENTARY LINKS:
- Users: userfk identifies the owner.
- Products: productfk links movement to product type.
- Storages: storagefk (if used) links movement to a vault/storage location.
- Orders/Deliveries: reference field can store related order/delivery IDs for tracking.

PRO TIPS:
- Never delete movements; use REVERSED or ADJUSTMENT actions for corrections.
- Index userfk, productfk, storagefk, and createdat for fast reporting.
- Use movementid externally; ai stays internal for DB integrity.
- Use flags (INTERNAL/EXTERNAL) in reporting and audit queries.
*/