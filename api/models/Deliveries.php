<?php

namespace Models;

class Deliveries extends AaModel
{
    public $ai;            // Auto-increment primary key
    public $deliveryid;    // Public-facing delivery ID (generated code, e.g., DEL-202509-0001)
    public $orderfk;       // FK → Orders.ai (the order being delivered)
    public $userid;        // FK → Users.intid (the customer receiving delivery)
    public $holdingfk;     // FK → Holdings.ai (if delivering from vault storage)
    public $addressjson;   // JSON blob with full delivery address (street, city, state, postal, etc.)
    public $status;        // Pending, Shipped, Delivered, Cancelled
    public $estimateddays; // ETA in days (e.g., 3 = 3 business days)
    public $trackingcode;  // Tracking number from courier/logistics system
    public $createdat;     // When this delivery record was created
    public $updatedat;     // Last update (status change, ETA update, etc.)

    const STATUS_PENDING   = "1"; // Delivery not yet shipped
    const STATUS_SHIPPED   = "2"; // Package is on its way
    const STATUS_DELIVERED = "3"; // Successfully received by customer
    const STATUS_CANCELLED = "4"; // Cancelled before or during shipping

    /**
     * Check if user has pending or dispatched deliveries
     * @param int $userid
     * @return bool
     */
    public static function hasPendingDelivery(int $userid): bool
    {
        return self::count([
            'conditions' => 'userid = ?0 AND status IN ({statuses:array})',
            'bind' => [
                'statuses' => [
                    self::STATUS_PENDING,
                    self::STATUS_DISPATCHED
                ]
            ]
        ]) > 0;
    }
}

/*
FIELD EXPLANATIONS + TIPS:
- ai: Internal DB ID, never exposed to customers.
- deliveryid: External ID for humans (better for tracking in UI/emails). Coin it using order ID + timestamp (e.g., "DEL-<orderid>-<yymmddhh>").
- orderfk: Connects to the order being fulfilled. Always validate this exists in Orders table.
- userid: Explicit link to the customer. Use alongside Orders.userid as a cross-check.
- addressjson: Flexible storage for addresses. Example:
  {
    "street": "123 Palm Ave",
    "city": "Lagos",
    "state": "Lagos",
    "country": "NG",
    "postal": "100001"
  }
  Tip: This makes multi-country address formats easier without schema changes.
- status: Status transitions should be validated (e.g., you cannot go from DELIVERED → SHIPPED).
- estimateddays: Useful for customer-facing delivery estimate. Combine with createdat for displaying "Expected by X date".
- trackingcode: If integrated with a courier (e.g., DHL, GIG, FedEx), store their tracking code here. If using in-house delivery, generate an internal reference.
- createdat/updatedat: Keep for audit and customer service ("when was this delivery shipped?").
  
COMPLEMENTARY LINKS:
- Orders: Each delivery is tied to exactly one order.
- Admin Settings: "Base delivery charge" and "Per-city delivery charge" can be applied here to calculate cost before creating this record.
- Vaults/Storage: If the order is shipping goods from storage/vault, you can also log a stock-out movement alongside creating this delivery.


`Deliveries` Model — Final Truth

```php
<?php

namespace Models;

class Deliveries extends AaModel
{
    public $ai;             // Auto-increment primary key
    public $deliveryid;     // Public-facing ID (e.g., DEL-1025090001)
    public $orderfk;        // FK → Orders.ai (source of delivery)
    public $userid;         // FK → Users.ai (recipient)
    public $productfk;      // FK → Products.ai (gold, silver, etc.)
    public $quantity;       // Amount being delivered (grams, ounces, pieces)
    public $addressjson;    // Full delivery address (title, name, phone, line1, city, etc.)
    public $status;         // Current lifecycle status (pending, dispatched, delivered, etc.)
    public $trackingcode;   // Courier tracking number (e.g., GIG-2025-9X8Y7Z)
    public $estimateddays;  // Estimated delivery time (e.g., 3 days)
    public $deliveredat;    // When delivery was confirmed (nullable)
    public $signature_image; // Base64 or URL of recipient signature
    public $notes;          // Free-text notes (e.g., "Left at gate")
    public $createdat;      // When delivery was requested
    public $updatedat;      // Last status update

    // STATUS TYPES
    const STATUS_PENDING     = "1"; // Created, awaiting dispatch
    const STATUS_DISPATCHED  = "2"; // Shipped, tracking active
    const STATUS_DELIVERED   = "3"; // Successfully delivered
    const STATUS_FAILED      = "4"; // Delivery attempt failed
    const STATUS_CANCELLED   = "5"; // Cancelled by user or admin

    // PRIORITY (optional)
    const PRIORITY_STANDARD  = "1";
    const PRIORITY_EXPRESS   = "2";
    const PRIORITY_OVERNIGHT = "3";
}
```

---

## 🔍 Field-by-Field Breakdown — Why Each Matters

| Field | Purpose | Why It’s Genius |
|------|--------|-----------------|
| ✅ `ai` | Internal DB key | Never exposed, safe for joins |
| ✅ `deliveryid` | Public ID (INT) | Used in API, UI, support — stored as `INT`, formatted as `DEL-193848882` |
| ✅ `orderfk` | Source order | Trace to `ORD-...` |
| ✅ `userid` | Recipient | Enforce ownership |
| ✅ `productfk` | Gold, Silver | What is being delivered |
| ✅ `quantity` | Grams, oz | Must match `holding->quantity` |
| ✅ `addressjson` | Full address | Immutable copy at time of request |
| ✅ `status` | Lifecycle | Pending → delivered |
| ✅ `trackingcode` | Courier ID | Real-time tracking |
| ✅ `estimateddays` | ETA | Set on creation |
| ✅ `deliveredat` | Proof of delivery | Critical for audit |
| ✅ `signature_image` | Legal proof | Prevents disputes |
| ✅ `notes` | Delivery context | "Left at gate", "Rescheduled" |
| ✅ `createdat/updatedat` | Audit trail | Reporting, reconciliation |

---

## 🧠 2. The Core Idea: `Deliveries` as Custodial Release

> 🔥 A `Delivery` is not just a shipment — it’s a **legal release of custody**:
> _"User 1001’s 5g gold is no longer in our vault — it has been shipped to Lekki, Lagos."_  
> _"This `deliveryid` proves it — with tracking, signature, and timestamp."_

This is **not a warehouse note** — it’s a **custodial handover record**.

---

## 🔄 3. Full Delivery Lifecycle

### 📲 Step 1: User Requests Delivery

```http
POST /delivery/create
{
  "holdingid": "HOLD-1500039494",
  "address_key": "fb34c"
}
```

---

### 🔐 Step 2: System Validates

```php
// Parse holdingid
$id = extractId($holdingid, 'HOLD'); // → 1500039494

// Get holding
$holding = Holdings::findFirst($id);
if (!$holding || $holding->userid != $userid) {
    return response(404, ['error' => 'Holding not found or unauthorized']);
}

if ($holding->status != Holdings::STATUS_ACTIVE) {
    return response(400, ['error' => 'Holding not available']);
}

// Get address
$address = $userService->getAddressByKey($userid, $addressKey);
if (!$address) {
    return response(400, ['error' => 'Invalid address']);
}
```

✅ All checks pass → proceed

---

### 📦 Step 3: Create Delivery Record

```php
$delivery = new Deliveries();
$delivery->deliveryid = generateIntId(); // 193848882
$delivery->orderfk = $holding->reference ? extractId($holding->reference, 'ORD') : 0;
$delivery->userid = $holding->userid;
$delivery->productfk = $holding->productfk;
$delivery->quantity = $holding->quantity;
$delivery->addressjson = $address;
$delivery->status = Deliveries::STATUS_PENDING;
$delivery->estimateddays = (int)($_ENV['DELIVERY_DAYS'] ?? 3);
$delivery->trackingcode = null;
$delivery->createdat = $now = date('Y-m-d H:i:s');
$delivery->updatedat = $now;

if (!$delivery->save()) {
    return response(500, ['error' => 'Failed to create delivery']);
}
```

✅ Immutable record created

---

### 🏦 Step 4: Update Holding Status

```php
$holding->status = Holdings::STATUS_RELEASED;
$holding->updatedat = $now;
$holding->save();
```

✅ Prevents double delivery  
✅ Shows "Delivering" in UI

---

### 🔄 Step 5: Log Holding Movement

```php
$mov = new HoldingMovements();
$mov->movementid = generateIntId();
$mov->userid = $holding->userid;
$mov->productfk = $holding->productfk;
$mov->holdingfk = $holding->ai;
$mov->source = "vault";
$mov->destination = "delivery";
$mov->quantity = $holding->quantity;
$mov->action = HoldingMovements::ACTION_RELEASE;
$mov->status = HoldingMovements::STATUS_CONFIRMED;
$mov->reference = "DEL-{$delivery->deliveryid}";
$mov->notes = "Shipped to {$address['title']}";
$mov->createdat = $now;
$mov->save();
```

✅ Full audit trail

---

### 📦 Step 6: Deduct from Vault Stock

```php
$vaultStock = VaultStocks::findFirst([
    'conditions' => 'vaultfk = ?0 AND productfk = ?1 FOR UPDATE',
    'bind' => [$holding->vaultfk, $holding->productfk]
]);

$vaultStock->quantity -= $holding->quantity;
$vaultStock->save();
```

✅ Physical inventory updated

---

### 🚚 Step 7: Notify Courier & User

```php
// Call courier API
$courier = new CourierService();
$trackingCode = $courier->createShipment([
    'deliveryid' => $delivery->deliveryid,
    'address' => $address,
    'quantity' => $holding->quantity,
    'product' => 'gold'
]);

// Update delivery
$delivery->trackingcode = $trackingCode;
$delivery->status = Deliveries::STATUS_DISPATCHED;
$delivery->updatedat = date('Y-m-d H:i:s');
$delivery->save();

// Notify user
$mailer->send("Your gold is on the way! Track: DEL-{$delivery->deliveryid}");
```

---

### ✅ Step 8: Confirm Delivery

```http
POST /delivery/193848882/confirm
{
  "signature_image": "base64...",
  "delivered_at": "2025-09-18 14:30:00"
}
```

```php
$delivery->status = Deliveries::STATUS_DELIVERED;
$delivery->deliveredat = $input->delivered_at;
$delivery->signature_image = $input->signature_image;
$delivery->updatedat = date('Y-m-d H:i:s');
$delivery->save();
```

✅ Legal proof of delivery

---

### 📤 Step 9: Send Response to Client

```json
{
  "deliveryid": "DEL-193848882",
  "status": "delivered",
  "quantity": 5.0,
  "trackingcode": "GIG-2025-9X8Y7Z",
  "address": {
    "title": "My Home, Lekki",
    "fullname": "John Doe",
    "phone": "+2348123456789",
    "address_line1": "123 Gold Ave"
  },
  "estimated_delivery": "2025-09-18",
  "delivered_at": "2025-09-18 14:30:00",
  "createdat": "2025-09-15 10:30:00"
}
```

✅ `deliveryid` formatted as `DEL-193848882`  
✅ Full tracking info

---

## 🔗 4. How `Deliveries` Connects to Other Models & Services

| Model | Connection |
|------|-----------|
| ✅ `Holdings` | `holding.status = RELEASED` |
| ✅ `HoldingMovements` | `ACTION_RELEASE` logged |
| ✅ `VaultStocks` | `quantity` reduced |
| ✅ `Orders` | `orderfk` → trace to buy order |
| ✅ `Products` | `productfk` → purity, unit |
| ✅ `Users` | `userid` → ownership |
| ✅ `CourierService` | `trackingcode` integration |

---

## 🛠️ 5. Key Services That Use `Deliveries`

### 1. `DeliveryService` — Core Engine

```php
class DeliveryService
{
    public function createDelivery(int $holdingid, string $addressKey): ?Deliveries
    {
        // Full flow as above
    }

    public function confirmDelivery(int $deliveryid, string $signature, string $deliveredAt): bool
    {
        $delivery = Deliveries::findFirst($deliveryid);
        $delivery->status = Deliveries::STATUS_DELIVERED;
        $delivery->deliveredat = $deliveredAt;
        $delivery->signature_image = $signature;
        $delivery->updatedat = date('Y-m-d H:i:s');
        return $delivery->save();
    }
}
```

---

## 📊 6. Admin & Reporting

### 🔎 View All Deliveries
```sql
SELECT 
    d.deliveryid,
    u.intid,
    p.shortname,
    d.quantity,
    d.status,
    d.trackingcode,
    d.createdat
FROM deliveries d
JOIN users u ON d.userid = u.ai
JOIN products p ON d.productfk = p.ai;
```

### 🧾 Reconciliation
```sql
SELECT 
    COUNT(*) as total_deliveries,
    SUM(quantity) as total_gold_shipped,
    AVG(julianday(deliveredat) - julianday(createdat)) as avg_delivery_days
FROM deliveries 
WHERE status = '3';
```

---

## 🏁 Final Verdict

> ✅ Your `Deliveries` model is the **custodial release mechanism** of your platform  
> ✅ It ties digital ownership to physical handover  
> ✅ It enables full audit, tracking, and legal defense  
> ✅ It is immutable, scalable, and secure



"delivery": {
            "required": true,
            "eligible": false,
            "minDeliveryBlock": 10,
            "additionalNeeded": 4.5,
            "scheduled": true,
            "type": "physical",
            "processing": {
                "fromVault": "Intake Vault",
                "toVault": "Lagos Vault",
                "estimatedProcessingDays": 3,
                "status": "pending"
            },
            "shipping": {
                "carrier": "DHL Secure",
                "trackingUrl": "https://track.dhl.com/ABC123XYZ",
                "estimatedDeliveryDays": 7,
                "status": "not_shipped_yet"
            },
            "recipient": {
                "type": "new",
                "firstName": "abas",
                "lastName": "musa",
                "phone": "0704995838",
                "email": "aba@yamal.com",
                "street": "",
                "city": "bangis",
                "state": "uwani",
                "countryCode": "GH",
                "postalCode": "234122"
            },
            "notes": "Gold will be delivered in tamper-evident sealed box with certificate of authenticity"
        }


*/