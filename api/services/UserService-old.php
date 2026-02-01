<?php

namespace Services;

use Phalcon\Di\Di;
use Models\UserProperties;
use Models\Users;
use Models\CountryCodes;
use Utils\NameHelper;
use Utils\TimeHelper;

class UserService
{
    // /**
    //  * Get full user profile including personal details and custom fields
    //  */
    // public function getProfile(int $userid): array
    // {
    //     $di = Di::getDefault();
    //     $db = $di->get('db');
    //     var_dump(NameHelper::validateName('$name 909'));exit;

    //     // Get core user data
    //     // $user = Users::findFirst($userid);
    //     $user = Users::findFirst(['intid = :uid:', 'bind' => ['uid' => $userid]]);
    //     if (!$user) {
    //         return ['success' => false, 'message' => 'User not found'];
    //     }

    //     // Get extended properties
    //     $props = UserProperties::findFirst(['userid = :uid:', 'bind' => ['uid' => $userid]]);
    //     $json = $props ? $this->getOtherProperties($props) : [];

    //     $profile = [
    //         'userId'         => $user->intid,
    //         'firstName'      => $json['firstName'] ?? '',
    //         'surname'        => $json['surname'] ?? '',
    //         'otherNames'     => $json['otherNames'] ?? '',
    //         'dateOfBirth'    => $json['dateOfBirth'] ?? '',
    //         'gender'         => $json['gender'] ?? '',
    //         'email'          => $user->email,
    //         'phone'          => $user->phone,
    //         'createdAt'      => $user->createdat,
    //         'others'         => $json['others'] ?? []
    //     ];

    //     return [
    //         'success' => true,
    //         'data' => $profile
    //     ];
    // }

    // /**
    //  * Get full user profile including personal details and custom fields
    //  */
    // public function getProfile(int $userid): array
    // {
    //     $di = Di::getDefault();

    //     // Get core user data
    //     $user = Users::findFirst(['intid = :uid:', 'bind' => ['uid' => $userid]]);
    //     if (!$user) {
    //         return ['success' => false, 'message' => 'User not found'];
    //     }

    //     // Get extended properties
    //     $props = UserProperties::findFirst(['userid = :uid:', 'bind' => ['uid' => $userid]]);
    //     $json = $props ? $this->getOtherProperties($props) : [];

    //     // Direct assignment — no parsing, no fallback
    //     $firstName  = $user->firstname;           // From Users.firstname → first name only
    //     $surname    = $json['surname'] ?? '';     // From UserProperties
    //     $otherNames = $json['otherNames'] ?? '';  // From UserProperties
    //     $fullName   = $json['fullName'] ?? '';    // From UserProperties

    //     // Clean casing only if needed (fix ALL CAPS, lowercase)
    //     $firstName  = NameHelper::cleanNameCase($firstName);
    //     $surname    = NameHelper::cleanNameCase($surname);
    //     $otherNames = NameHelper::cleanNameCase($otherNames);

    //     // Build profile
    //     $profile = [
    //         'userId'         => $user->intid,
    //         'referralCode'   => $user->referralcode ?? '',
    //         'firstName'      => $firstName,
    //         'surname'        => $surname,
    //         'otherNames'     => $otherNames,
    //         'fullName'       => $fullName,
    //         'dateOfBirth'    => $json['dateOfBirth'] ?? '',
    //         'gender'         => $json['gender'] ?? '',
    //         'phoneNumber'    => $user->phone,
    //         'phoneCode'      => $user->phonecode ?? '',
    //         'countryName'    => $json['countryName'] ?? '',     // Editable later
    //         'countryCode'    => $json['countryCode'] ?? '',     // e.g., NG, AE
    //         'createdAt'      => TimeHelper::toApiDateTime($user->createdat),
    //         'verified'       => $user->verified == Users::VERIFIED_YES,
    //         'others'         => $json['others'] ?? []
    //     ];

    //     return [
    //         'success' => true,
    //         'data' => $profile
    //     ];
    // }

    /**
     * Get full user profile including personal details and custom fields
     */
    public function getProfile(int $userid): array
    {
        $di = Di::getDefault();

        // Get core user data
        $user = Users::findFirst(['intid = :uid:', 'bind' => ['uid' => $userid]]);
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }

        // Get extended properties
        $props = UserProperties::findFirst(['userid = :uid:', 'bind' => ['uid' => $userid]]);
        $json = $props ? $this->getOtherProperties($props) : [];

        // Direct assignment — no parsing, no fallback
        $firstName  = $user->firstname;           // From Users.firstname → first name only
        $surname    = $json['surname'] ?? '';     // From UserProperties
        $otherNames = $json['otherNames'] ?? '';  // From UserProperties
        $fullName   = $json['fullName'] ?? '';    // From UserProperties

        // Clean casing only if needed (fix ALL CAPS, lowercase)
        $firstName  = NameHelper::cleanNameCase($firstName);
        $surname    = NameHelper::cleanNameCase($surname);
        $otherNames = NameHelper::cleanNameCase($otherNames);

        // Convert gender from int to text if available
        $genderText = '';
        if ($props && $props->gender) {
            try {
                $genderText = UserProperties::genderIntToText($props->gender);
            } catch (\InvalidArgumentException $e) {
                // Log error but don't break the profile
                error_log("Invalid gender value for user {$userid}: " . $props->gender);
                $genderText = '';
            }
        }

        // Build profile
        $profile = [
            'userId'         => $user->intid,
            'referralCode'   => $user->referralcode ?? '',
            'firstName'      => $firstName,
            'surname'        => $surname,
            'otherNames'     => $otherNames,
            'fullName'       => $fullName,
            'dateOfBirth'    => $json['dateOfBirth'] ?? '',
            'gender'         => $genderText, // Now using converted text value
            'phoneNumber'    => $user->phone,
            'phoneCode'      => $user->phonecode ?? '',
            'countryName'    => $json['countryName'] ?? '',     // Editable later
            'countryCode'    => $json['countryCode'] ?? '',     // e.g., NG, AE
            'createdAt'      => TimeHelper::toApiDateTime($user->createdat),
            'verified'       => $user->verified == Users::VERIFIED_YES,
            'others'         => $json['others'] ?? []
        ];

        return [
            'success' => true,
            'data' => $profile
        ];
    }

    /**
     * Update editable user profile fields
     *
     * Editable:
     * - firstname (Users table)
     * - surname, dob, gender (UserProperties)
     * - others (JSON bag)
     * - fullname (legacy support)
     *
     * Deletable: keys in 'others' via deleteOtherFields[]
     *
     * Immutable: email, phone, phonecode
     * Forbidden: referralcode, verified, status, tierid
     */
    public function updateProfile(int $userid, array $data): array
    {
        $di = Di::getDefault();
        $db = $di->get('db');
        $db->begin();

        try {
            // Fetch core user and properties
            $user = Users::findFirst(['intid = :uid:', 'bind' => ['uid' => $userid]]);
            if (!$user) {
                return ['success' => false, 'message' => 'User not found'];
            }

            $props = UserProperties::findFirst(['userid = :uid:', 'bind' => ['uid' => $userid]]);
            if (!$props) {
                $props = new UserProperties();
                $props->userid = $userid;
                $props->status = UserProperties::STATUS_ACTIVE;
                $props->createdat = date('Y-m-d H:i:s');
            }

            $json = $this->getOtherProperties($props);
            $userUpdated = false;
            $profileUpdated = false;

            // --- 1. Update firstname in Users table ---
            if (isset($data['firstName'])) {
                $value = trim($data['firstName']);
                if (!empty($value) && $user->firstname !== $value) {
                    $user->firstname = $value;
                    $userUpdated = true;
                }
            }

            // --- 2. Update surname in otherpropertiesjson ---
            if (isset($data['surname'])) {
                $value = trim($data['surname']);
                $current = $json['surname'] ?? '';
                if ($current !== $value) {
                    $json['surname'] = $value;
                    $profileUpdated = true;
                }
            }

            // --- 3. Update otherNames in otherpropertiesjson ---
            if (isset($data['otherNames'])) {
                $value = trim($data['otherNames']);
                $current = $json['otherNames'] ?? '';
                if ($current !== $value) {
                    $json['otherNames'] = $value;
                    $profileUpdated = true;
                }
            }

            // --- 4. Update DOB in UserProperties.dob (YYYY-MM-DD) ---
            if (isset($data['dateOfBirth'])) {
                $value = trim($data['dateOfBirth']);
                if (!empty($value)) {
                    $dt = \DateTime::createFromFormat('Y-m-d', $value);
                    if (!$dt || $dt->format('Y-m-d') !== $value) {
                        return ['success' => false, 'message' => 'Invalid date format. Use YYYY-MM-DD'];
                    }
                    if ($props->dob !== $value) {
                        $props->dob = $value;
                        $profileUpdated = true;
                    }
                } else {
                    if ($props->dob !== null) {
                        $props->dob = null;
                        $profileUpdated = true;
                    }
                }
            }

            // --- 5. Update gender in UserProperties.gender (using new conversion function) ---
            if (isset($data['gender'])) {
                $value = trim($data['gender']);
                
                if (!UserProperties::isValidGenderText($value)) {
                    return ['success' => false, 'message' => 'Invalid gender. Use: male, female, other'];
                }

                $mapped = UserProperties::genderTextToInt($value);
                if ($props->gender !== $mapped) {
                    $props->gender = $mapped;
                    $profileUpdated = true;
                }
            }

            // --- 6. Update countryName and countryCode with validation ---
            $countryResult = CountryCodes::processCountryData($data, $json, true);

            if (!$countryResult['success']) {
                return $countryResult;
            }

            if ($countryResult['updated']) {
                $json = $countryResult['data'];
                $profileUpdated = true;
            }

            // --- 7. Update others in JSON ---
            if (isset($data['others']) && is_array($data['others'])) {
                $currentOthers = $json['others'] ?? [];
                $changed = false;

                foreach ($data['others'] as $key => $value) {
                    // Preserve the original data type - don't convert to string
                    if (($currentOthers[$key] ?? null) !== $value) {
                        $currentOthers[$key] = $value;
                        $changed = true;
                    }
                }

                if ($changed) {
                    $json['others'] = $currentOthers;
                    $profileUpdated = true;
                }
            }

            // --- 8. Delete keys from others ---
            if (!empty($data['deleteOtherFields']) && is_array($data['deleteOtherFields'])) {
                $currentOthers = $json['others'] ?? [];
                $deletedCount = 0;

                foreach ($data['deleteOtherFields'] as $key) {
                    if (is_string($key) && isset($currentOthers[$key])) {
                        unset($currentOthers[$key]);
                        $deletedCount++;
                        $profileUpdated = true;
                    }
                }

                if ($deletedCount > 0) {
                    $json['others'] = $currentOthers;
                    error_log("User {$userid}: deleted {$deletedCount} keys from others");
                }
            }

            // --- 9. Support legacy fullname (store as-is, no parsing) ---
            if (isset($data['fullName'])) {
                $value = trim($data['fullName']);
                $current = $json['fullName'] ?? '';
                if ($current !== $value) {
                    $json['fullName'] = $value;
                    $profileUpdated = true;
                }
            }

            // --- 10. Nothing changed? ---
            if (!$userUpdated && !$profileUpdated) {
                return ['success' => true, 'message' => 'No changes made'];
            }

            // --- Save Changes ---

            // Save UserProperties JSON
            $props->otherpropertiesjson = json_encode($json);
            $props->updatedat = date('Y-m-d H:i:s');

            if (!$props->save()) {
                throw new \Exception("Failed to save user properties: " . implode(', ', $props->getMessages()));
            }

            // Save Users (if firstname changed)
            if ($userUpdated) {
                $user->lastupdate = date('Y-m-d H:i:s');
                if (!$user->save()) {
                    throw new \Exception("Failed to save user: " . implode(', ', $user->getMessages()));
                }
            }

            $db->commit();

            return [
                'success' => true,
                'message' => 'Profile updated successfully'
            ];

        } catch (\Exception $e) {
            $db->rollback();
            error_log("Profile update failed: " . $e->getMessage());
            return ['success' => false, 'message' => 'Update failed'];
        }
    }

    /**
     * Update editable user profile fields
     *
     * Allowed: firstName, surname, otherNames, dateOfBirth, gender, others
     * Forbidden: email, phone
     */
    public function kupdateProfile(int $userid, array $data): array
    {
        $di = Di::getDefault();
        $db = $di->get('db');
        $db->begin();

        try {
            // Validate required fields
            $required = ['firstName', 'surname'];
            foreach ($required as $field) {
                if (empty(trim($data[$field] ?? ''))) {
                    return ['success' => false, 'message' => ucfirst($field) . ' is required'];
                }
            }

            // Fetch or create UserProperties
            $props = UserProperties::findFirst(['userid = :uid:', 'bind' => ['uid' => $userid]]);
            if (!$props) {
                $props = new UserProperties();
                $props->userid = $userid;
                $props->status = 1;
                $props->createdat = date('Y-m-d H:i:s');
            }

            $json = $this->getOtherProperties($props);

            // Update editable fields
            $editable = ['firstName', 'surname', 'otherNames', 'dateOfBirth', 'gender'];
            $updated = false;

            foreach ($editable as $field) {
                if (isset($data[$field])) {
                    $value = trim($data[$field]);
                    if (($json[$field] ?? '') !== $value) {
                        $json[$field] = $value;
                        $updated = true;
                    }
                }
            }

            // Handle 'others' separately
            if (isset($data['others']) && is_array($data['others'])) {
                $currentOthers = $json['others'] ?? [];
                $newOthers = $data['others'];

                foreach ($newOthers as $key => $value) {
                    if (($currentOthers[$key] ?? null) !== $value) {
                        $currentOthers[$key] = $value;
                        $updated = true;
                    }
                }

                $json['others'] = $currentOthers;
            }

            if (!$updated) {
                return ['success' => true, 'message' => 'No changes made'];
            }

            // Save
            $props->otherpropertiesjson = json_encode($json);
            $props->updatedat = date('Y-m-d H:i:s');

            if (!$props->save()) {
                throw new \Exception("Failed to save user properties");
            }

            $db->commit();

            return [
                'success' => true,
                'message' => 'Profile updated successfully'
            ];

        } catch (\Exception $e) {
            $db->rollback();
            error_log("Profile update failed: " . $e->getMessage());
            return ['success' => false, 'message' => 'Update failed'];
        }
    }

    /**
     * Get addresses (delegated to AddressService)
     */
    public function getAddresses(int $userid): array
    {
        $addressService = Di::getDefault()->getShared('addressService');
        return $addressService->getAddresses($userid);
    }

    /**
     * Add address (delegated)
     */
    public function addAddress(int $userid, array $data): array
    {
        $addressService = Di::getDefault()->getShared('addressService');
        return $addressService->addAddress($userid, $data);
    }

    /**
     * Update address (delegated)
     */
    public function updateAddress(int $userid, string $id, array $data): array
    {
        $addressService = Di::getDefault()->getShared('addressService');
        return $addressService->updateAddress($userid, $id, $data);
    }

    /**
     * Delete address (delegated)
     */
    public function deleteAddress(int $userid, string $id): array
    {
        $addressService = Di::getDefault()->getShared('addressService');
        return $addressService->deleteAddress($userid, $id);
    }

    /**
     * Set default address (delegated)
     */
    public function setDefaultAddress(int $userid, string $id): array
    {
        $addressService = Di::getDefault()->getShared('addressService');
        return $addressService->setDefaultAddress($userid, $id);
    }

    /**
     * Get default address (delegated)
     */
    public function getDefaultAddress(int $userid): array
    {
        $addressService = Di::getDefault()->getShared('addressService');
        return $addressService->getDefaultAddress($userid);
    }

    /**
     * Internal: decode otherpropertiesjson safely
     */
    private function getOtherProperties(UserProperties $props): array
    {
        return $props->otherpropertiesjson
            ? json_decode($props->otherpropertiesjson, true)
            : [];
    }

    /**
     * Get all addresses in display order for delivery selection:
     * 1. default
     * 2. "1", "2", "3" (sorted)
     * 3. gift (at bottom)
     *
     * Returns: [ key => {title,type,address}, ... ] or "" if none
     */
    public function getAddressesForDelivery(int $userid): array|string
    {
        $addresses = $this->getUserAddresses($userid);
        if (empty($addresses)) {
            return "";
        }

        uasort($addresses, function ($a, $b) {
            $typeA = $a['type'] ?? '9';
            $typeB = $b['type'] ?? '9';

            if ($typeA === 'default') return -1;
            if ($typeB === 'default') return 1;

            if ($typeA === 'gift' && $typeB !== 'gift') return 1;
            if ($typeB === 'gift' && $typeA !== 'gift') return -1;

            if (is_numeric($typeA) && is_numeric($typeB)) {
                return (int)$typeA <=> (int)$typeB;
            }

            return 0;
        });

        return $addresses;
    }

    /**
     * Get addresses for gift flow:
     * 1. All "gift" addresses (at top)
     * 2. Then: default → "1", "2", "3"
     *
     * Use when user is sending gold to someone
     */
    public function getAddressesForGift(int $userid): array|string
    {
        $addresses = $this->getUserAddresses($userid);
        if (empty($addresses)) {
            return "";
        }

        uasort($addresses, function ($a, $b) {
            $typeA = $a['type'] ?? '9';
            $typeB = $b['type'] ?? '9';

            // "gift" first
            if ($typeA === 'gift' && $typeB !== 'gift') return -1;
            if ($typeB === 'gift' && $typeA !== 'gift') return 1;

            // then default
            if ($typeA === 'default') return -1;
            if ($typeB === 'default') return 1;

            // then 1,2,3
            if (is_numeric($typeA) && is_numeric($typeB)) {
                return (int)$typeA <=> (int)$typeB;
            }

            return 0;
        });

        return $addresses;
    }

    /**
     * Get a specific address by its key (e.g., "fb34c")
     * Returns full {title,type,address} or "" if not found
     */
    public function getAddressByKey(int $userid, string $key): array|string
    {
        $addresses = $this->getUserAddresses($userid);
        return $addresses[$key] ?? "";
    }

    /**
     * Internal: fetch and decode addresses from UserProperties
     */
    private function getUserAddresses(int $userid): array
    {
        $props = UserProperties::findFirst("userid = $userid");
        if (!$props || empty($props->otherpropertiesjson)) {
            return [];
        }

        $json = json_decode($props->otherpropertiesjson, true);
        return $json['postal_addresses'] ?? [];
    }
}