<?php

namespace Services;

use Models\UserBankAccount;
use Models\UserProperties;

class BankAccountService extends AaService
{
    const NEW_ACCOUNT_DAYS = 7;
    const NOTIFICATION_WINDOW_HOURS = 24;
    const CIPHER = 'AES-256-CBC';

    // Encryption key and salt from env
    private $encryptionKey;
    private $hashSalt;

    /**
     * Add new bank account
     */
    public function addBankAccount($userid, $accountData)
    {
        $db = $this->getDI()->get('db');
        $db->begin();

        try {
            $bankAccount = new UserBankAccount();
            $bankAccount->userid = $userid;
            $bankAccount->accounttoken = $this->encryptAccountDetails($accountData);
            $bankAccount->accountnumberlast4 = substr($accountData['account_number'], -4);
            $bankAccount->accountnumberhash = $this->hashAccount($accountData['account_number'], $userid);
            $bankAccount->accountnameencrypted = $this->encrypt($accountData['account_name']);
            $bankAccount->primarycurrency = $accountData['primary_currency'];
            $bankAccount->setSupportedCurrencies($this->getSupportedCurrenciesForBank(
                $accountData['bank_code'],
                $accountData['country_code']
            ));
            $bankAccount->countrycode = strtoupper($accountData['country_code']);
            $bankAccount->bankcode = strtoupper($accountData['bank_code']);
            $bankAccount->bankname = $accountData['bank_name'];
            $bankAccount->ismulticurrency = $this->isMultiCurrencyBank($accountData['bank_code'])
                ? UserBankAccount::MULTICURRENCY_YES
                : UserBankAccount::MULTICURRENCY_NO;
            $bankAccount->isverified = UserBankAccount::VERIFIED_NO;
            $bankAccount->isactive = UserBankAccount::STATUS_ACTIVE;
            $bankAccount->createdat = $this->nowtime();
            $bankAccount->updatedat = $this->nowtime();

            // Store rich metadata in detailsjson for future routing
            $bankAccount->setDetailsJson([
                'notification' => null,
                'verification_attempts' => 0,
                'last_used' => null,
                'usage_count' => 0,
                'metadata' => [
                    'initial_currency' => $accountData['primary_currency'],
                    'added_via' => 'api',
                    'country_code' => $bankAccount->countrycode,
                    'bank_code' => $bankAccount->bankcode,
                    'bank_name' => $bankAccount->bankname,
                    'routing_priority' => $this->getRoutingPriority($bankAccount->countrycode, $bankAccount->bankcode),
                    'payout_network' => $this->getPayoutNetwork($bankAccount->countrycode, $bankAccount->bankcode)
                ]
            ]);

            if (!$bankAccount->save()) {
                throw new \Exception("Failed to save bank account");
            }

            $db->commit();
            return $bankAccount;

        } catch (\Exception $e) {
            $db->rollback();
            error_log("Add bank account failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send new account notification (user + third party)
     */
    public function sendNewAccountNotification($userid, $bankAccountId)
    {
        $bankAccount = UserBankAccount::findFirst([
            'conditions' => 'userid = ?0 AND ai = ?1',
            'bind' => [$userid, $bankAccountId]
        ]);

        if (!$bankAccount) {
            throw new \Exception('Bank account not found');
        }

        if (!$bankAccount->isNewAccount()) {
            throw new \Exception('Account is not new - no notification required');
        }

        $details = $bankAccount->getDetailsJson();
        $notification = $details['notification'] ?? null;

        if ($notification && $notification['status'] === UserBankAccount::NOTIFICATION_STATUS_PENDING) {
            $expiresAt = strtotime($notification['expires_at']);
            if ($expiresAt > time()) {
                return ['success' => false, 'reason' => 'already_active'];
            }
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime("+{self::NOTIFICATION_WINDOW_HOURS} hours"));

        $details['notification'] = [
            'token' => $token,
            'notified_at' => $this->nowtime(),
            'expires_at' => $expiresAt,
            'status' => UserBankAccount::NOTIFICATION_STATUS_PENDING,
            'user_email_sent' => false,
            'third_party_email_sent' => false,
            'blocked_at' => null,
            'blocked_by' => null
        ];

        $bankAccount->setDetailsJson($details);
        $bankAccount->save();

        $this->sendNotificationEmails($userid, $bankAccount, $token, $expiresAt);

        return ['success' => true, 'data' => compact('token', 'expiresAt')];
    }

    /**
     * Block transfer via token
     */
    public function blockNewAccountTransfer($token, $blockedBy = 'user')
    {
        $bankAccount = UserBankAccount::findFirst([
            'conditions' => 'JSON_EXTRACT(detailsjson, "$.notification.token") = ?0',
            'bind' => [$token]
        ]);

        if (!$bankAccount) {
            throw new \Exception('Invalid token');
        }

        $details = $bankAccount->getDetailsJson();
        $notification = $details['notification'] ?? null;

        if (!$notification || $notification['status'] !== UserBankAccount::NOTIFICATION_STATUS_PENDING) {
            throw new \Exception('Invalid notification status');
        }

        $details['notification']['status'] = UserBankAccount::NOTIFICATION_STATUS_BLOCKED;
        $details['notification']['blocked_at'] = $this->nowtime();
        $details['notification']['blocked_by'] = $blockedBy;

        $bankAccount->setDetailsJson($details);
        $bankAccount->save();

        $this->logAudit($bankAccount->userid, 'new_bank_account_blocked', [
            'bank_account_id' => $bankAccount->ai,
            'blocked_by' => $blockedBy,
            'token' => $token
        ]);

        return $bankAccount;
    }

    /**
     * Check if transfer is allowed
     */
    public function canTransferToBankAccount($userid, $bankAccountId)
    {
        $bankAccount = UserBankAccount::findFirst([
            'conditions' => 'userid = ?0 AND ai = ?1',
            'bind' => [$userid, $bankAccountId]
        ]);

        if (!$bankAccount) {
            return ['can_transfer' => false, 'reason' => 'not_found'];
        }

        if ($bankAccount->isactive != UserBankAccount::STATUS_ACTIVE) {
            return ['can_transfer' => false, 'reason' => 'inactive'];
        }

        // Established accounts bypass check
        if (!$bankAccount->isNewAccount()) {
            return ['can_transfer' => true, 'reason' => 'established_account'];
        }

        $details = $bankAccount->getDetailsJson();
        $notification = $details['notification'] ?? null;

        if (!$notification) {
            return [
                'can_transfer' => false,
                'reason' => 'notification_required',
                'requires_action' => 'send_notification'
            ];
        }

        if ($notification['status'] === UserBankAccount::NOTIFICATION_STATUS_BLOCKED) {
            return [
                'can_transfer' => false,
                'reason' => 'account_blocked',
                'blocked_by' => $notification['blocked_by'] ?? 'unknown'
            ];
        }

        $expiresAt = strtotime($notification['expires_at'] ?? '');
        if ($notification['status'] === UserBankAccount::NOTIFICATION_STATUS_PENDING && $expiresAt > time()) {
            return [
                'can_transfer' => false,
                'reason' => 'notification_window_active',
                'expires_at' => date('c', $expiresAt),
                'hours_remaining' => ceil(($expiresAt - time()) / 3600)
            ];
        }

        // Auto-expire window
        if ($expiresAt <= time()) {
            $details['notification']['status'] = UserBankAccount::NOTIFICATION_STATUS_EXPIRED_ALLOWED;
            $bankAccount->setDetailsJson($details);
            $bankAccount->save();

            return ['can_transfer' => true, 'reason' => 'notification_window_expired'];
        }

        return ['can_transfer' => true];
    }

    /**
     * Initiate transfer after policy check
     */
    public function initiateTransfer($userid, $bankAccountId, $amount, $currency)
    {
        $check = $this->canTransferToBankAccount($userid, $bankAccountId);

        if (!$check['can_transfer']) {
            switch ($check['reason']) {
                case 'notification_required':
                    $this->sendNewAccountNotification($userid, $bankAccountId);
                    return [
                        'success' => false,
                        'error' => 'pending_notification',
                        'message' => 'New account notification sent. Transfer will be available in 24 hours if not blocked.'
                    ];

                case 'account_blocked':
                    return [
                        'success' => false,
                        'error' => 'account_blocked',
                        'message' => 'Transfer to this account has been blocked by ' . ($check['blocked_by'] ?? 'system')
                    ];

                case 'notification_window_active':
                    return [
                        'success' => false,
                        'error' => 'window_active',
                        'message' => 'Transfer pending. Window expires in ' . abs($check['hours_remaining']) . ' hours.'
                    ];

                default:
                    return ['success' => false, 'error' => 'forbidden', 'message' => 'Transfer not allowed'];
            }
        }

        // Update usage
        $this->updateAccountUsage($bankAccountId);

        // Proceed with withdrawal
        // $this->walletService->takeAmount(...)

        return ['success' => true, 'message' => 'Transfer approved'];
    }

    // ─────────────────────────────────────
    // ENCRYPTION & HASHING
    // ─────────────────────────────────────

    private function encryptAccountDetails($accountData)
    {
        $this->initEncryptionKeys();

        $sensitive = [
            'account_number' => $accountData['account_number'],
            'account_name' => $accountData['account_name'],
            'encrypted_at' => $this->nowtime()
        ];

        $jsonData = json_encode($sensitive);
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length(self::CIPHER));
        $encrypted = openssl_encrypt($jsonData, self::CIPHER, $this->encryptionKey, 0, $iv);

        return base64_encode($iv . $encrypted);
    }

    private function encrypt($data)
    {
        $this->initEncryptionKeys();
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length(self::CIPHER));
        $encrypted = openssl_encrypt($data, self::CIPHER, $this->encryptionKey, 0, $iv);
        return base64_encode($iv . $encrypted);
    }

    private function hashAccount($accountNumber, $userId)
    {
        if (!$this->hashSalt) {
            $this->hashSalt = $_ENV['ACCOUNT_HASH_SALT'] ?? 'your-hash-salt';
        }
        $salt = hash('sha256', $userId . $this->hashSalt);
        return hash('sha256', $accountNumber . $salt);
    }

    private function initEncryptionKeys()
    {
        if (!$this->encryptionKey) {
            $key = $_ENV['BANK_ACCOUNT_ENCRYPTION_KEY'] ?? 'your-secret-key';
            $this->encryptionKey = hash('sha256', $key, true);
        }
    }

    // ─────────────────────────────────────
    // EMAIL & NOTIFICATION
    // ─────────────────────────────────────

    private function sendNotificationEmails($userid, $bankAccount, $token, $expiresAt)
    {
        $user = $this->userService->getUserById($userid); // Direct access!
        $thirdPartyEmail = $this->getThirdPartyEmail($userid);
        $blockUrl = $_ENV['APP_URL'] . "/bank-account/block-new/{$token}";

        $accountDetails = [
            'masked_number' => "**** **** **** {$bankAccount->accountnumberlast4}",
            'bank_name' => $bankAccount->bankname,
            'currency' => $bankAccount->primarycurrency,
            'expires_at' => $expiresAt
        ];

        // Send to user
        try {
            $this->emailService->send([
                'to' => $user->email,
                'subject' => "Confirm New Bank Account",
                'template' => 'new_bank_account_notification',
                'data' => [
                    'user_name' => $user->firstname,
                    'account_details' => $accountDetails,
                    'block_url' => $blockUrl,
                    'recipient_type' => 'primary'
                ]
            ]);
            $details = $bankAccount->getDetailsJson();
            $details['notification']['user_email_sent'] = true;
            $bankAccount->setDetailsJson($details);
            $bankAccount->save();
        } catch (\Exception $e) {
            error_log("User email failed: " . $e->getMessage());
        }

        // Send to third party
        if ($thirdPartyEmail) {
            try {
                $this->emailService->send([
                    'to' => $thirdPartyEmail,
                    'subject' => "New Bank Account for {$user->firstname}",
                    'template' => 'new_bank_account_notification',
                    'data' => [
                        'user_name' => $user->firstname,
                        'account_details' => $accountDetails,
                        'block_url' => $blockUrl . '?third_party=1',
                        'recipient_type' => 'third_party'
                    ]
                ]);
                $details = $bankAccount->getDetailsJson();
                $details['notification']['third_party_email_sent'] = true;
                $bankAccount->setDetailsJson($details);
                $bankAccount->save();
            } catch (\Exception $e) {
                error_log("Third party email failed: " . $e->getMessage());
            }
        }
    }

    // ─────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────

    private function getThirdPartyEmail($userid)
    {
        $props = UserProperties::findFirst(['userid = :uid:', 'bind' => ['uid' => $userid]]);
        if (!$props) return null;

        $json = $this->jd($props->otherpropertiesjson ?? '{}');
        return $json['emergency_contact_email'] ?? 
               $json['third_party_email'] ?? 
               $json['backup_email'] ?? null;
    }

    private function updateAccountUsage($bankAccountId)
    {
        $bankAccount = UserBankAccount::findFirst($bankAccountId);
        if (!$bankAccount) return;

        $details = $bankAccount->getDetailsJson();
        $details['last_used'] = $this->nowtime();
        $details['usage_count'] = ($details['usage_count'] ?? 0) + 1;
        $bankAccount->setDetailsJson($details);
        $bankAccount->save();
    }

    private function logAudit($userid, $action, $meta)
    {
        // Implement audit logging
    }

    // ─────────────────────────────────────
    // FUTURE-PROOF: GENERIC BANK/COUNTRY ROUTING
    // ─────────────────────────────────────

    private function getSupportedCurrenciesForBank($bankCode, $countryCode)
    {
        // Could call external API or config service
        return ['NGN']; // Stub
    }

    private function isMultiCurrencyBank($bankCode)
    {
        return false; // Stub
    }

    private function getRoutingPriority($countryCode, $bankCode)
    {
        // Future: rank banks by speed, cost, reliability
        return 5;
    }

    private function getPayoutNetwork($countryCode, $bankCode)
    {
        // Future: NIP, RTGS, SWIFT, etc.
        return 'nip';
    }
}