<?php

namespace Models;

class UserBank extends AaModel
{
    public $ai;             // Auto-increment primary key
    public $userid;         // FK → Users.intid (the owner of this bank account)
    public $bankname;       // Name of the bank (e.g., "GTBank", "Zenith Bank")
    public $accountnumber;  // Bank account number (string — don’t force int; may start with zero)
    public $accountname;    // Name on the account (should match KYC records)
    public $status;         // Whether the account is active/usable or inactive
    public $createdat;      // When this bank record was created
    public $updatedat;      // Last update timestamp

    const STATUS_ACTIVE   = "1"; // Verified & usable for payouts/withdrawals
    const STATUS_INACTIVE = "2"; // Disabled (failed verification, closed, or blocked)
}

/*
FIELD EXPLANATIONS + TIPS:
- ai: Internal DB key; never expose externally.
- userid: Links this bank record to a specific user. A user may have multiple bank accounts.
- bankname: Store the full bank name; consider normalizing against a `Banks` reference table to avoid typos.
- accountnumber: Always store as string/varchar. Do **not** use int — leading zeros matter and some accounts may contain non-numeric codes in other countries.
- accountname: The account holder’s name; ensure it matches KYC details for compliance and fraud prevention.
- status: 
  • ACTIVE = bank account verified and usable  
  • INACTIVE = blocked, failed verification, or manually disabled by admin
- createdat/updatedat: Useful for auditing changes and detecting outdated accounts.

COMPLEMENTARY LINKS:
- Users: Ensures account belongs to the right user.
- Withdrawals/Payouts: Always check `status = ACTIVE` before allowing funds to be sent.
- KYC/Verification API: External service may validate accountnumber + bankname + accountname combination.

PRO TIPS:
- Validate account numbers against bank APIs when possible before marking ACTIVE.
- If supporting multiple countries, consider adding `countrycode` or `currency` field in future.
- Always store audit logs when status changes (e.g., ACTIVE → INACTIVE).
*/