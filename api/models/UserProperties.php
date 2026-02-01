<?php

namespace Models;


class UserProperties extends AaModel
{
    public $ai; 
    public $userid;
    public $status;
    public $dob;	
    public $gender;
    public $otherpropertiesjson; //locations, preferences
    public $createdat;
    public $updatedat;

    const STATUS_ACTIVE = "1";
    const STATUS_INACTIVE = "2";
      
    const GENDER_MALE = "1";
    const GENDER_FEMALE = "2";
    const GENDER_OTHER = "3";

    /**
     * Get or create UserProperties for a user
     */
    public static function getOrCreate(int $userid): self
    {
        $properties = self::findFirst([
            'conditions' => 'userid = ?0',
            'bind' => [$userid]
        ]);

        if (!$properties) {
            $properties = new self();
            $properties->userid = $userid;
            $properties->status = self::STATUS_ACTIVE;
            $properties->otherpropertiesjson = '{}';
            $properties->createdat = date('Y-m-d H:i:s');
            $properties->updatedat = date('Y-m-d H:i:s');
            
            if (!$properties->save()) {
                throw new \Exception("Failed to create user properties");
            }
        }

        return $properties;
    }

    /**
     * Get wallet transaction counter for today with automatic cleanup of all non-today counters
     */
    public function getWalletCounter(string $currency, string $today): int
    {
        $properties = json_decode($this->otherpropertiesjson, true) ?: [];
        
        // Clean up ALL non-today counters before returning the value
        $properties = $this->cleanupNonTodayCounters($properties, $today);
        
        $counterKey = "wallet_counter_{$currency}_{$today}";
        
        return isset($properties[$counterKey]) ? (int)$properties[$counterKey] : 0;
    }

    /**
     * Update wallet transaction counter for today with automatic cleanup of all non-today counters
     */
    public function updateWalletCounter(string $currency, string $today, int $counter): bool
    {
        $properties = json_decode($this->otherpropertiesjson, true) ?: [];
        
        // Clean up ALL non-today counters before updating
        $properties = $this->cleanupNonTodayCounters($properties, $today);
        
        $counterKey = "wallet_counter_{$currency}_{$today}";
        $properties[$counterKey] = $counter;
        
        $this->otherpropertiesjson = json_encode($properties);
        $this->updatedat = date('Y-m-d H:i:s');
        
        return $this->save();
    }

    /**
     * Clean up ALL counter entries that are not from today
     */
    private function cleanupNonTodayCounters(array $properties, string $today): array
    {
        $hasChanges = false;
        
        foreach ($properties as $key => $value) {
            if (strpos($key, 'wallet_counter_') === 0) {
                $parts = explode('_', $key);
                if (count($parts) >= 4) {
                    $datePart = $parts[3];
                    if ($datePart !== $today) {
                        unset($properties[$key]);
                        $hasChanges = true;
                    }
                }
            }
        }
        
        if ($hasChanges) {
            $this->otherpropertiesjson = json_encode($properties);
            $this->updatedat = date('Y-m-d H:i:s');
            $this->save();
        }
        
        return $properties;
    }

    /**
     * Get all wallet counters (for debugging)
     */
    public function getAllWalletCounters(): array
    {
        $properties = json_decode($this->otherpropertiesjson, true) ?: [];
        $counters = [];
        
        foreach ($properties as $key => $value) {
            if (strpos($key, 'wallet_counter_') === 0) {
                $counters[$key] = $value;
            }
        }
        
        return $counters;
    }

    /**
     * Convert gender text to integer constant
     */
    public static function genderTextToInt(string $genderText): string
    {
        $genderMap = [
            'male' => self::GENDER_MALE,
            'female' => self::GENDER_FEMALE,
            'other' => self::GENDER_OTHER
        ];
        
        $normalizedText = strtolower(trim($genderText));
        
        if (!array_key_exists($normalizedText, $genderMap)) {
            throw new \InvalidArgumentException("Invalid gender text: {$genderText}. Must be 'male', 'female', or 'other'");
        }
        
        return $genderMap[$normalizedText];
    }
    
    /**
     * Convert gender integer constant to text
     */
    public static function genderIntToText(string $genderInt): string
    {
        $genderMap = [
            self::GENDER_MALE => 'male',
            self::GENDER_FEMALE => 'female',
            self::GENDER_OTHER => 'other'
        ];
        
        if (!array_key_exists($genderInt, $genderMap)) {
            throw new \InvalidArgumentException("Invalid gender integer: {$genderInt}. Must be " . 
                self::GENDER_MALE . ", " . self::GENDER_FEMALE . ", or " . self::GENDER_OTHER);
        }
        
        return $genderMap[$genderInt];
    }
    
    /**
     * Validate if a gender text is valid
     */
    public static function isValidGenderText(string $genderText): bool
    {
        $validGenders = ['male', 'female', 'other'];
        return in_array(strtolower(trim($genderText)), $validGenders);
    }
    
    /**
     * Validate if a gender integer is valid
     */
    public static function isValidGenderInt(string $genderInt): bool
    {
        $validIntegers = [self::GENDER_MALE, self::GENDER_FEMALE, self::GENDER_OTHER];
        return in_array($genderInt, $validIntegers);
    }

    // /**
    //  * Get or create UserProperties for a user
    //  */
    // public static function getOrCreate(int $userid): self
    // {
    //     $properties = self::findFirst([
    //         'conditions' => 'userid = ?0',
    //         'bind' => [$userid]
    //     ]);

    //     if (!$properties) {
    //         $properties = new self();
    //         $properties->userid = $userid;
    //         $properties->status = self::STATUS_ACTIVE;
    //         $properties->otherpropertiesjson = '{}';
    //         $properties->createdat = date('Y-m-d H:i:s');
    //         $properties->updatedat = date('Y-m-d H:i:s');
            
    //         if (!$properties->save()) {
    //             throw new \Exception("Failed to create user properties");
    //         }
    //     }

    //     return $properties;
    // }

    // /**
    //  * Get wallet transaction counter for today
    //  */
    // public function getWalletCounter(string $currency, string $today): int
    // {
    //     $properties = json_decode($this->otherpropertiesjson, true) ?: [];
        
    //     $counterKey = "wallet_counter_{$currency}_{$today}";
        
    //     return isset($properties[$counterKey]) ? (int)$properties[$counterKey] : 0;
    // }

    // /**
    //  * Update wallet transaction counter for today
    //  */
    // public function updateWalletCounter(string $currency, string $today, int $counter): bool
    // {
    //     $properties = json_decode($this->otherpropertiesjson, true) ?: [];
        
    //     $counterKey = "wallet_counter_{$currency}_{$today}";
    //     $properties[$counterKey] = $counter;
        
    //     $this->otherpropertiesjson = json_encode($properties);
    //     $this->updatedat = date('Y-m-d H:i:s');
        
    //     return $this->save();
    // }

    // /**
    //  * Clean up old counter entries from UserProperties
    //  * Run this daily via cron job
    //  */
    // public function cleanupOldCounters(int $daysToKeep = 30): void
    // {
    //     $cutoffDate = date('ymd', strtotime("-$daysToKeep days"));
        
    //     $allProperties = UserProperties::find();
        
    //     foreach ($allProperties as $properties) {
    //         $data = json_decode($properties->otherpropertiesjson, true) ?: [];
    //         $updated = false;
            
    //         foreach ($data as $key => $value) {
    //             if (strpos($key, 'wallet_counter_') === 0) {
    //                 // Extract date from key: wallet_counter_USD_250918
    //                 $parts = explode('_', $key);
    //                 if (count($parts) >= 4) {
    //                     $datePart = $parts[3];
    //                     if ($datePart < $cutoffDate) {
    //                         unset($data[$key]);
    //                         $updated = true;
    //                     }
    //                 }
    //             }
    //         }
            
    //         if ($updated) {
    //             $properties->otherpropertiesjson = json_encode($data);
    //             $properties->save();
    //         }
    //     }
    // }

}

/*

sample for the content of the otherpropertiesjson
{
  "addresses": {
    "fb3k9": {
      "key": "fb3k9",
      "title": "Home",
      "fullname": "John Oluwafemi Doe",
      "phone": "+2348123456789",
      "address_line1": "123 Gold Avenue",
      "address_line2": "Off Diamond Street",
      "city": "Lekki",
      "state": "Lagos",
      "country": "NG",
      "is_default": true,
      "created_at": "2025-09-15 10:30:00",
      "updated_at": "2025-09-15 10:30:00"
    },
    "x9kcj": {
      "key": "x9kcj",
      "title": "Office",
      "fullname": "John Doe",
      "phone": "+2349098765432",
      "address_line1": "456 Business Rd",
      "city": "Ikeja",
      "state": "Lagos",
      "country": "NG",
      "is_default": false,
      "created_at": "2025-09-16 09:15:00"
    }
  },
  "preferences": {
    "theme": "dark",
    "lang": "en",
    "delivery_notifications": true,
    "price_alerts": false,
    "email_notifications": true,
    "sms_notifications": false
  },
  "signup_upload_images": {
    "portrait": "https://cdn.yourapp.com/users/1001/portrait.jpg?token=abc123",
    "idFront": "https://cdn.yourapp.com/users/1001/idfront.jpg?token=xyz789",
    "idBack": "https://cdn.yourapp.com/users/1001/idback.jpg?token=def456"
  },
  "banks": [
    {
      "bankaccountid": 193848882,
      "country": "NG",
      "bank_name": "GTBank",
      "bank_code": "058",
      "account_number": "1234567890",
      "beneficiary_name": "JOHN DOE",
      "status": "verified",
      "added_at": "2025-09-15 11:00:00",
      "confirmed_at": "2025-09-15 11:00:00"
    },
    {
      "bankaccountid": 193848883,
      "country": "NG",
      "bank_name": "Access Bank",
      "bank_code": "044",
      "account_number": "0987654321",
      "beneficiary_name": "JOHN O. DOE",
      "status": "pending_verification",
      "added_at": "2025-09-17 14:20:00"
    }
  ],
  "archived": {
    "original_email": "john.doe@oldmail.com",
    "deleted_at": "2025-09-18 16:00:00",
    "deleted_by": "user_request",
    "reason": "Account consolidation"
  },
  "onboarding": {
    "stage": "completed",
    "completed_at": "2025-09-15 12:00:00",
    "kyc_status": "approved",
    "kyc_submitted_at": "2025-09-15 10:45:00",
    "kyc_approved_at": "2025-09-15 11:30:00"
  },
  "security": {
    "last_password_change": "2025-09-15 09:00:00",
    "two_factor_enabled": true,
    "two_factor_method": "email",
    "trusted_devices_count": 2
  },
  "activity": {
    "last_login_ip": "192.168.1.100",
    "last_login_location": "Lagos, NG",
    "app_open_count": 42,
    "buy_count": 3,
    "sell_count": 1
  },
  "surname": "Doe",
  "otherNames": "Oluwafemi",
  "fullName": "John Oluwafemi Doe"
}

*/