<?php

namespace Models;

class CardBalance extends AaModel
{
    public $ai;          // Auto-increment primary key
    public $userid;      // FK → Users.ai (owner of the card)
    public $cardnumber;  // Masked card number (e.g., "**** **** **** 1234"), never store full PAN in DB
    public $cardtoken;   // Tokenized reference from payment provider
    public $balance;     // Current balance recorded in your system
    public $status;      // Active or Inactive
    public $createdat;   // Timestamp of record creation
    public $updatedat;   // Timestamp of last update

    const STATUS_ACTIVE = "1";   // Card usable for buys/sells
    const STATUS_INACTIVE = "2"; // Card deactivated or removed
}

/*
FIELD EXPLANATIONS + TIPS:
- ai: Internal DB key. Use for relations; never expose externally.
- userid: Always validate that user exists and is verified before associating a card.
- cardnumber: Store only masked numbers. Use tokenization to remain PCI-compliant.
- cardtoken: Provided by 3rd-party payment processor (e.g., Stripe, Paystack). This is the actual reference for transactions.
- balance: Tracks value in your system; actual funds may reside with processor.
- status: Only active cards can be used in payments. Deactivate cards when removed or expired.
- createdat / updatedat: Useful for auditing card link events and reconciliations.

PRO TIP:
- Never store raw card PAN in your DB.
- For multiple cards per user, just insert additional rows with same userid.
- Consider caching card balance if read-heavy, but always reconcile with order transactions for accuracy.


FIELD EXPLANATIONS:
- ai: Unique ID for this balance record.
- userid: Links the balance record to the owning user.
- cardnumber: Human-readable identifier (never full PAN, just last 4 digits or masked).
- cardtoken: Secure token provided by payment processor; used instead of raw card number.
- balance: Current stored value on this card (if prepaid/virtual) or system-tracked balance.
- status: Current state of the card (ACTIVE or INACTIVE).
- createdat: When this row was first created in the system.
- updatedat: Last modification timestamp (balance change, status update, etc.).
*/