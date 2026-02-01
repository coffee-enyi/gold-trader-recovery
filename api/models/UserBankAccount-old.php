<?php

namespace Models;


class UserBankAccount extends AaModel
{
    public $ai;
    public $userid;
    public $accounttoken;
    public $accountnumberlast4;
    public $accountnumberhash;
    public $accountnameencrypted;
    
    public $primarycurrency;
    public $supportedcurrencies; // JSON string
    public $countrycode;
    public $bankcode;
    public $bankname;
    
    public $ismulticurrency;
    public $isverified;
    public $isactive;
    
    public $detailsjson; // New account notifications, blocking status, etc.
    
    public $createdat;
    public $updatedat;
    
    const STATUS_ACTIVE = "1";
    const STATUS_INACTIVE = "0";
    
    const MULTICURRENCY_YES = "1";
    const MULTICURRENCY_NO = "0";
    
    const VERIFIED_YES = "1";
    const VERIFIED_NO = "0";
    
    // Notification statuses for detailsjson
    const NOTIFICATION_STATUS_PENDING = "pending";
    const NOTIFICATION_STATUS_BLOCKED = "blocked";
    const NOTIFICATION_STATUS_EXPIRED_ALLOWED = "expired_allowed";
    
    const BLOCKED_BY_USER = "user";
    const BLOCKED_BY_THIRD_PARTY = "third_party";
    
    // Helper methods
    public function getDetailsJson()
    {
        // return json_decode($this->detailsjson ?? '{}', true);
        return $this->jd($this->detailsjson ?? '{}');
    }
    
    public function setDetailsJson($data)
    {
        // $this->detailsjson = json_encode($data);
        $this->detailsjson = $this->je($data);
    }
    
    public function getSupportedCurrenciesArray()
    {
        // return json_decode($this->supportedcurrencies ?? '[]', true);
        return $this->jd($this->supportedcurrencies ?? '[]');
    }
    
    public function setSupportedCurrencies($currencies)
    {
        // $this->supportedcurrencies = json_encode($currencies);
        $this->supportedcurrencies = $this->je($currencies);
    }
    
    public function isNewAccount($days = 7)
    {
        return strtotime($this->createdat) > strtotime("-{$days} days");
    }
    
    public function canReceiveTransfer()
    {
        if (!$this->isNewAccount()) {
            return ['can_transfer' => true, 'reason' => 'established_account'];
        }
        
        $details = $this->getDetailsJson();
        $notification = $details['new_account_notification'] ?? null;
        
        if (!$notification) {
            return ['can_transfer' => false, 'reason' => 'notification_required'];
        }
        
        if ($notification['status'] === self::NOTIFICATION_STATUS_BLOCKED) {
            return [
                'can_transfer' => false,
                'reason' => 'account_blocked',
                'blocked_by' => $notification['blocked_by'] ?? 'unknown'
            ];
        }
        
        if ($notification['status'] === self::NOTIFICATION_STATUS_PENDING) {
            $expiresAt = strtotime($notification['expires_at'] ?? '');
            if ($expiresAt > time()) {
                return [
                    'can_transfer' => false,
                    'reason' => 'notification_window_active',
                    'expires_at' => date('Y-m-d H:i:s', $expiresAt),
                    'hours_remaining' => ceil(($expiresAt - time()) / 3600)
                ];
            } else {
                // Auto-expire
                $this->expireNotificationWindow();
                return ['can_transfer' => true, 'reason' => 'notification_window_expired'];
            }
        }
        
        return ['can_transfer' => true];
    }
    
    public function expireNotificationWindow()
    {
        $details = $this->getDetailsJson();
        if (isset($details['new_account_notification'])) {
            $details['new_account_notification']['status'] = self::NOTIFICATION_STATUS_EXPIRED_ALLOWED;
            $details['new_account_notification']['expired_at'] = date('Y-m-d H:i:s');
            $this->setDetailsJson($details);
            $this->save();
        }
    }
}