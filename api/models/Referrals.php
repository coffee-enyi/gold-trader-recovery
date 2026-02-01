<?php

namespace Models;

class Referrals extends AaModel
{
    public $ai;           // Auto-increment primary key
    public $referrerfk;    // FK → Users.ai (the user who referred another user)
    public $refereefk;     // FK → Users.ai (the new user being referred)
    public $status;        // Referral status: pending, approved, or paid
    public $rewardamount;  // Amount to reward the referrer (currency fixed by system)
    public $payoutdate;    // Timestamp when reward was paid out (null if not paid)
    public $createdat;     // Timestamp when referral record was created
    public $updatedat;     // Timestamp when referral record was last updated

    const STATUS_PENDING  = "1"; // Referral created but not yet qualified
    const STATUS_APPROVED = "2"; // Referral qualified but reward not yet paid
    const STATUS_PAID     = "3"; // Reward has been paid to the referrer
}

/*
FIELD EXPLANATIONS + TIPS:
- ai: Internal DB key. Do not expose externally.
- referrerfk: Must point to an existing, active user in Users table.
- refereefk: Must point to the referred user. Ensure uniqueness with referrerfk to prevent duplicate referral entries.
- status:
  • STATUS_PENDING = referral exists, but conditions not met (e.g., referee hasn’t made first purchase).  
  • STATUS_APPROVED = conditions met, reward amount set, waiting for payout.  
  • STATUS_PAID = reward disbursed to referrer.
- rewardamount: Store as DECIMAL(12,2) to avoid rounding errors. Can later add rewardcurrency if multi-currency support needed.
- payoutdate: Set only when status = STATUS_PAID. UTC timestamp recommended.
- createdat/updatedat: Use UTC. Updated automatically on every lifecycle change.

COMPLEMENTARY LINKS:
- Users: Both referrerfk and refereefk link to Users table.
- Deposits/Wallet: When STATUS_PAID, trigger wallet deposit or transaction to credit reward.
- AdminSettings: Reward amounts and payout dates may be governed by configurable admin settings.

PRO TIP:
- Enforce a unique index on (referrerfk, refereefk) to prevent duplicate referrals.
- Always validate that referee hasn’t been referred by the same referrer before inserting a new row.
- Keep historical logs if reward amounts change over time for auditing purposes.
*/