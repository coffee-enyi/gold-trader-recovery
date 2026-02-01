<?php

namespace Models;

class AdminSettings extends AaModel
{
    public $ai;           // Auto-increment primary key
    public $settingkey;   // Unique identifier for the setting (e.g., "transactionfee", "markuppercent")
    public $settingvalue; // Value of the setting (string, number, JSON, depending on key)
    public $createdat;    // Timestamp when this setting was created
    public $updatedat;    // Timestamp of last update

}

/*
FIELD EXPLANATIONS + TIPS:
- ai: Internal DB key. Never expose externally; use it only for relational integrity if needed.
- settingkey: Acts as a constant reference for the admin setting. Use meaningful names like:
    • "transactionfee" → fee applied on buys/sells
    • "storagecharges" → fee per storage type
    • "markuppercentbuy" → % markup for buying product
    • "markuppercentsell" → % markup for selling product
    • "nextpayoutdate" → admin can manually trigger payouts
  Using descriptive keys avoids hardcoding values in your codebase.
- settingvalue: Flexible field to store the value. Can be numeric, string, or JSON (for complex configs like city-specific delivery charges). Parse appropriately in your code.
- createdat / updatedat: Useful for audit/history. When updated, `updatedat` should reflect change to track configuration history.

PRO TIP:
- Never use ENUMs here; constants in PHP code plus `settingkey` strings are far more flexible.
- When adding new settings, just insert a new row — no schema changes needed.
- Consider caching frequently-read settings in memory (Redis, APCu) for high-performance access rather than querying this table on every request.
*/