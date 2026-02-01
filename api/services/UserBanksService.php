<?php

namespace Services;

use Models\Users;
use Models\UserProperties;
use Exception;

class BankAccountVerificationService
{
    private $mailer;
    private $di;

    public function __construct()
    {
        $this->di = \Phalcon\Di::getDefault();
        $this->mailer = $this->di->get('mailer');
    }

    /**
     * Add a new bank account – manual field entry
     *
     * @param int    $userid
     * @param string $country
     * @param string $bankName         // Your naming: camelCase or PascalCase? We use camel here
     * @param string $bankCode
     * @param string $accountNumber
     * @param string $beneficiaryName
     * @return array ['success' => bool, 'message' => string]
     */
    public function addBankAccount(
        int $userid,
        string $country,
        string $bankName,
        string $bankCode,
        string $accountNumber,
        string $beneficiaryName
    ): array {
        $db = $this->di->get('db');
        $db->begin();

        try {
            // 1. Get user
            $user = Users::findFirst($userid);
            if (!$user) {
                return ['success' => false, 'message' => 'User not found'];
            }

            // 2. Get user properties
            $props = UserProperties::findFirst(['ai' => $userid]);
            if (!$props) {
                return ['success' => false, 'message' => 'User properties not found'];
            }

            // 3. Validate required fields (manual, not array)
            if (empty($country)) {
                return ['success' => false, 'message' => 'Country is required.'];
            }
            if (empty($bankName)) {
                return ['success' => false, 'message' => 'Bank name is required.'];
            }
            if (empty($bankCode)) {
                return ['success' => false, 'message' => 'Bank code is required.'];
            }
            if (empty($accountNumber)) {
                return ['success' => false, 'message' => 'Account number is required.'];
            }
            if (empty($beneficiaryName)) {
                return ['success' => false, 'message' => 'Beneficiary name is required.'];
            }

            // 4. Load JSON from otherpropertiesjson
            $json = $props->otherpropertiesjson ? json_decode($props->otherpropertiesjson, true) : [];
            $json['banks'] = $json['banks'] ?? [];

            // 5. Prevent duplicate account numbers
            foreach ($json['banks'] as $b) {
                if ($b['account_number'] === $accountNumber) {
                    return ['success' => false, 'message' => 'This account number is already added.'];
                }
            }

            // 6. Create new bank entry
            $bankAccountId = $this->generateIntId();
            $now = date('Y-m-d H:i:s');

            $newBank = [
                'bankaccountid' => $bankAccountId,
                'country' => $country,
                'bank_name' => $bankName,           // Stored as snake_case in JSON
                'bank_code' => $bankCode,
                'account_number' => $accountNumber,
                'beneficiary_name' => $beneficiaryName,
                'status' => 'pending_verification',
                'added_at' => $now,
                'confirmed_at' => null
            ];

            $json['banks'][] = $newBank;

            // 7. Save back to otherpropertiesjson
            $props->otherpropertiesjson = json_encode($json);
            if (!$props->save()) {
                throw new Exception("Failed to save user properties");
            }

            // 8. Send veto email to user
            $this->sendBlockEntryEmail($user, $newBank);

            // 9. Log audit
            $this->logEvent($userid, 'bank_add_initiated', [
                'bankaccountid' => $bankAccountId,
                'account_number' => $this->mask($accountNumber),
                'bank_name' => $bankName
            ]);

            $db->commit();
            return [
                'success' => true,
                'message' => 'Bank account added. Check your email to cancel if needed. Will be active in 24 hours.',
                'bankaccountid' => $bankAccountId
            ];

        } catch (Exception $e) {
            $db->rollback();
            error_log("Bank add failed: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error'];
        }
    }

    /**
     * Handle "Block Entry" link click
     */
    public function blockBankAdd(int $bankAccountId, int $userIntId): array
    {
        $db = $this->di->get('db');
        $db->begin();

        try {
            $user = Users::findFirst(['conditions' => 'intid = ?0', 'bind' => [$userIntId]]);
            if (!$user) {
                return ['success' => false, 'message' => 'User not found'];
            }

            $props = UserProperties::findFirst(['conditions' => 'ai = ?0', 'bind' => [$user->ai]]);
            if (!$props) {
                return ['success' => false, 'message' => 'Properties not found'];
            }

            $json = json_decode($props->otherpropertiesjson, true);
            $found = false;

            foreach ($json['banks'] ?? [] as $i => $bank) {
                if ($bank['bankaccountid'] == $bankAccountId && $bank['status'] === 'pending_verification') {
                    // Log veto
                    $this->logEvent($user->ai, 'bank_add_blocked', [
                        'bankaccountid' => $bankAccountId,
                        'ip' => $_SERVER['REMOTE_ADDR']
                    ]);

                    // Notify user
                    $this->mailer->send(
                        $user->email,
                        "Bank Addition Canceled",
                        "The addition of {$bank['bank_name']} ****" . substr($bank['account_number'], -4) . " was canceled."
                    );

                    // Remove from list
                    unset($json['banks'][$i]);
                    $json['banks'] = array_values($json['banks']);

                    $props->otherpropertiesjson = json_encode($json);
                    $props->save();

                    $found = true;
                    break;
                }
            }

            $db->commit();
            if ($found) {
                return ['success' => true, 'message' => 'Bank addition canceled.'];
            } else {
                return ['success' => false, 'message' => 'Bank not found or already verified.'];
            }

        } catch (Exception $e) {
            $db->rollback();
            return ['success' => false, 'message' => 'System error'];
        }
    }

    /**
     * Auto-verify pending banks after 24 hours
     * Call via cron every 30 mins
     */
    public function processPendingBanks(): void
    {
        $propsList = UserProperties::find();

        $now = new \DateTime();
        $cutOff = new \DateTime('-24 hours');

        foreach ($propsList as $props) {
            $json = json_decode($props->otherpropertiesjson, true);
            $changed = false;

            foreach ($json['banks'] ?? [] as &$bank) {
                if ($bank['status'] === 'pending_verification') {
                    $addedAt = new \DateTime($bank['added_at']);
                    if ($addedAt <= $cutOff) {
                        $bank['status'] = 'verified';
                        $bank['confirmed_at'] = date('Y-m-d H:i:s');
                        $changed = true;

                        // Notify user
                        $user = Users::findFirst($props->ai);
                        if ($user) {
                            $this->mailer->send(
                                $user->email,
                                "Bank Account Verified",
                                "Your bank account ({$bank['bank_name']} ****" . substr($bank['account_number'], -4) . ") is now active for withdrawals."
                            );
                        }
                    }
                }
            }

            if ($changed) {
                $props->otherpropertiesjson = json_encode($json);
                $props->save();
            }
        }
    }

    // ─────────────────────────────────────
    // PRIVATE HELPERS
    // ─────────────────────────────────────

    private function generateIntId(): int
    {
        do {
            $id = random_int(1000000000, 2147483647);
        } while ($this->isIdInUse($id));
        return $id;
    }

    private function isIdInUse(int $id): bool
    {
        $propsList = UserProperties::find();
        foreach ($propsList as $props) {
            $json = json_decode($props->otherpropertiesjson, true);
            foreach ($json['banks'] ?? [] as $b) {
                if ($b['bankaccountid'] == $id) {
                    return true;
                }
            }
        }
        return false;
    }

    private function sendBlockEntryEmail(array $user, array $bank): void
    {
        $baseLink = $this->di->get('config')->app->url;
        $link = "$baseLink/api/bank/block/{$bank['bankaccountid']}/{$user['intid']}";

        $this->mailer->send(
            $user['email'],
            "Confirm New Bank Account",
            "You added {$bank['bank_name']} ending in " . substr($bank['account_number'], -4) . ".\n\n" .
            "If this was NOT you, click to CANCEL:\n$link\n\n" .
            "No action in 24 hours = automatic approval."
        );
    }

    private function logEvent(int $userid, string $action, array $data): void
    {
        error_log("BANK_EVENT: user=$userid, action=$action, data=" . json_encode($data));
    }

    private function mask(string $account): string
    {
        return substr($account, 0, 2) . '****' . substr($account, -2);
    }
}


/*

> ✅ **Manual, direct parameter entry**  
> ✅ **Each field passed explicitly**  
> ✅ Including `bankName` (not `bank_name`) — your naming, your style  
> ✅ All stored in `otherpropertiesjson`  
> ✅ One veto email to user only  
> ✅ 24-hour silent approval

How to Call It

```php
$service = new \Services\BankAccountVerificationService();

$result = $service->addBankAccount(
    $userid,
    'NG',                           // country
    'GTBank',                       // bankName (your parameter name)
    '058',                          // bankCode
    '1234567890',                   // accountNumber
    'JOHN DOE'                      // beneficiaryName
);
```

✅ No array  
✅ Each field passed directly  
✅ `bankName` used as parameter  
✅ Stored as `bank_name` in JSON (consistent with snake_case)

---

## ✅ Stored in `otherpropertiesjson`

```json
{
  "banks": [
    {
      "bankaccountid": 193848882,
      "country": "NG",
      "bank_name": "GTBank",
      "bank_code": "058",
      "account_number": "1234567890",
      "beneficiary_name": "JOHN DOE",
      "status": "pending_verification",
      "added_at": "2025-09-15 10:30:00",
      "confirmed_at": null
    }
  ]
}
```

---

## ✅ Flow Summary

1. User enters bank details in app  
2. App calls `addBankAccount(...)` with 6 params  
3. System saves to `otherpropertiesjson`  
4. Sends veto link to **user’s email only**  
5. 24-hour window to cancel  
6. If no action → auto-verify  
7. Ready for withdrawals

---

## 🏁 Final Verdict

> ✅ **No arrays.**  
> ✅ **No third party.**  
> ✅ **Manual parameters.**  
> ✅ **`bankName` as input, `bank_name` in storage.**  
> ✅ **Simple. Secure. Your way.**

*/