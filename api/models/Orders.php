<?php

namespace Models;

class Orders extends AaModel
{
    public $ai;               // Auto-increment primary key
    public $orderid;          // Public-facing ID (e.g., ORD-202509-0001)
    public $userfk;           // FK → Users.ai (customer placing the order)
    public $productfk;        // FK → Products.ai (gold, silver, etc.)
    public $type;             // Buy or Sell
    public $quantity;         // Amount bought/sold (grams, oz, pieces)
    public $priceid;          // FK → Prices.priceid (snapshot of price at order time)
    public $totalamount;      // Total value in ×1000 (e.g., $45.00 = 45000) – stored as BIGINT
    public $currency;         // Currency code (USD, NGN, etc.)
    public $paymentmethod;    // 1=wallet, 2=card, 3=bank
    public $deliveryrequired; // Boolean: 1 = deliver to address, 0 = store in vault
    public $status;           // Current order state (pending, completed, etc.)
    public $createdat;        // When order was placed
    public $updatedat;        // Last update (e.g., status change)

    // Order types
    const TYPE_BUY  = "1"; // Customer buys from platform
    const TYPE_SELL = "2"; // Customer sells back to platform

    // Payment methods
    const PAYMENT_WALLET = "1"; // Paid from internal wallet
    const PAYMENT_CARD   = "2"; // Paid via card (external processor)
    const PAYMENT_BANK   = "3"; // Paid via bank transfer or direct debit

    // Order status
    const STATUS_PENDING   = "1"; // Created, not yet paid/processed
    const STATUS_COMPLETED = "2"; // Paid, stock allocated or delivered
    const STATUS_CANCELLED = "3"; // Cancelled by user or admin
    const STATUS_FAILED    = "4"; // Payment failed or rejected
}


/*
FIELD EXPLANATIONS + TIPS:
- ai: Internal DB key; never expose externally. Use INT(10) UNSIGNED.
- orderid: Human-readable ID (e.g., "ORD-<YYYYMM>-<seq>"). Use in APIs, emails, support.
- userfk: Links to the customer. Validate user exists and is active.
- productfk: Specifies the product (gold, silver). Use with Products.unit, purity, weight.
- type: 
  • TYPE_BUY = user pays money, receives product  
  • TYPE_SELL = user gives product, receives money
- quantity: Always in base unit (grams, oz, pieces). Use same unit as Products.unit.
- priceid: Public ID from Prices table. Locks in rate, markup, source. Never change after order.
- totalamount: Total value in smallest currency unit ×1000 (e.g., $120.50 = 120500). Stored as BIGINT for safety.
- currency: ISO 4217 (USD, NGN, EUR). Needed for multi-currency display and wallet updates.
- paymentmethod: 
  • PAYMENT_WALLET = funds from internal wallet  
  • PAYMENT_CARD   = external card (non-withdrawable)  
  • PAYMENT_BANK   = bank transfer or direct debit
- deliveryrequired: 
  • 1 = product will be shipped to user's address  
  • 0 = stored in company vault under user's name
- status: 
  • PENDING = order created, awaiting payment  
  • COMPLETED = payment confirmed, stock allocated  
  • CANCELLED = voided before completion  
  • FAILED = payment or validation failed
- createdat/updatedat: Essential for reporting, audit, and customer service.

COMPLEMENTARY LINKS:
- Prices: priceid links to a specific price snapshot (never recompute).
- Wallets: totalamount deducted from or credited to wallet.
- Holdings: if deliveryrequired=0, a holding is created after completion.
- Deliveries: if deliveryrequired=1, delivery is initiated after payment.
- VaultStocks: stock reserved or released based on order type and status.
- Users: userfk ensures ownership and enables order history.

PRO TIPS:
- Never update priceid after order creation — it's a contract.
- Use totalamount ×1000 to avoid float errors in money.
- Keep orderid human-friendly for customer communication.
- On STATUS_COMPLETED, trigger vault allocation or delivery.
- Use orderid in logs and error messages — never ai.
- For sell orders: validate user owns enough in Holdings before proceeding.
- Use paymentmethod constants in logic, not raw numbers.
*/


// class Orders extends AaModel
// {
//     public $ai;               // Auto-increment primary key
//     public $orderid;          // Public-facing order ID (e.g., ORD-202509-0001)
//     public $userfk;           // FK → Users.ai (the customer making the order)
//     public $productfk;        // FK → Products.ai (what is being bought/sold)
//     public $type;             // Buy (1) or Sell (2)
//     public $quantity;         // Number of units (weight, grams, pieces) requested
//     public $priceid;          // FK → Prices.ai (snapshot of price at order time)
//     public $status;           // Pending, Completed, Cancelled
//     public $deliveryrequired; // Boolean flag (1 = needs delivery, 0 = pickup/storage only)
//     public $createdat;        // When the order was placed
//     public $updatedat;        // Last update (status, delivery link, etc.)

//     const TYPE_BUY  = "1"; // Customer is buying product from platform
//     const TYPE_SELL = "2"; // Customer is selling product back to platform

//     const STATUS_PENDING   = "1"; // Order created but not yet processed
//     const STATUS_COMPLETED = "2"; // Order executed successfully
//     const STATUS_CANCELLED = "3"; // Order cancelled by user or admin
// }

/*
FIELD EXPLANATIONS + TIPS:
- ai: Internal DB key. Don’t expose it to API clients.
- orderid: Human-friendly identifier for receipts, emails, support. Generate with prefix + date + sequence (e.g., "ORD-<yymmdd>-<seq>").
- userfk: Links directly to Users table. Validate the user exists and is verified before creating an order.
- productfk: Ties order to the specific product (gold, silver, etc.).
- type: 
  • TYPE_BUY means customer → platform (they pay money, receive product).
  • TYPE_SELL means customer → platform (they give product, receive money).
- quantity: Always store in a **base unit** (e.g., grams, ounces, pieces) so conversions are consistent.
- priceid: Links to Prices table. Locks in the rate & markup used at the time of order so history is never affected by later price changes.
- status: 
  • PENDING = order created, waiting for payment/approval.  
  • COMPLETED = transaction done, funds & goods reconciled.  
  • CANCELLED = voided order, no stock movement or refunds handled.
- deliveryrequired: If =1, you must create a Delivery record after payment. If =0, store in Vaults/Storages instead (e.g., digital storage of gold).
- createdat/updatedat: Useful for reporting (e.g., "orders today", "average completion time").

COMPLEMENTARY LINKS:
- Deliveries: Only created if `deliveryrequired = 1`.
- Vaults/VaultStocks: For completed BUY orders (without delivery), allocate stock into Vaults for the customer. For SELL orders, deduct stock from Vaults.
- Wallet/CardBalance: When order is completed, trigger debit/credit of funds.
- Prices: Snapshot used for reconciliation — you always know *exactly* what rate applied.

PRO TIP:
Never update `priceid` after order creation. That’s the customer’s contract. If the market moves, new orders pick up new prices, old orders remain locked.
*/