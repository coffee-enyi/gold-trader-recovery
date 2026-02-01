<?php

namespace Services;

use Models\UserProperties;
use Models\Users;
use Utils\NameHelper;
use Utils\TimeHelper;
//use AaService;

class UserService extends AaService
{
    public function onConstruct()
    {
        // Ready for DI
    }

    public function getProfile(int $userid): array
    {
        $user = Users::findFirst(['intid = :uid:', 'bind' => ['uid' => $userid]]);
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $props = UserProperties::findFirst(['userid = :uid:', 'bind' => ['uid' => $userid]]);
        $json = $props ? $this->getOtherProperties($props) : [];

        $firstName = NameHelper::cleanNameCase($user->firstname);
        $surname = NameHelper::cleanNameCase($json['surname'] ?? '');
        $otherNames = NameHelper::cleanNameCase($json['otherNames'] ?? '');
        $fullName = NameHelper::cleanNameCase($json['fullName'] ?? '');

        $genderText = '';
        if ($props && $props->gender) {
            try {
                $genderText = UserProperties::genderIntToText($props->gender);
            } catch (\InvalidArgumentException $e) {
                error_log("Invalid gender value for user {$userid}: " . $props->gender);
            }
        }

        $profile = [
            'userId' => $user->intid,
            'referralCode' => $user->referralcode ?? '',
            'firstName' => $firstName,
            'surname' => $surname,
            'otherNames' => $otherNames,
            'fullName' => $fullName,
            'dateOfBirth' => $json['dateOfBirth'] ?? '',
            'gender' => $genderText,
            'phoneNumber' => $user->phone,
            'phoneCode' => $user->phonecode ?? '',
            'countryName' => $json['countryName'] ?? '',
            'countryCode' => $json['countryCode'] ?? '',
            'createdAt' => TimeHelper::toApiDateTime($user->createdat),
            'verified' => $user->verified == Users::VERIFIED_YES,
            'others' => $json['others'] ?? []
        ];

        return ['success' => true, 'data' => $profile];
    }

    public function updateProfile(int $userid, array $data): array
    {
        $db = $this->db;
        $db->begin();

        try {
            $user = Users::findFirst(['intid = :uid:', 'bind' => ['uid' => $userid]]);
            if (!$user) {
                return ['success' => false, 'message' => 'User not found'];
            }

            $props = UserProperties::findFirst(['userid = :uid:', 'bind' => ['uid' => $userid]]);
            if (!$props) {
                $props = new UserProperties();
                $props->userid = $userid;
                $props->status = UserProperties::STATUS_ACTIVE;
                $props->createdat = $this->nowtime();
            }

            $json = $this->getOtherProperties($props);
            $userUpdated = false;
            $profileUpdated = false;

            if (isset($data['firstName'])) {
                $value = trim($data['firstName']);
                if (!empty($value) && $user->firstname !== $value) {
                    $user->firstname = $value;
                    $userUpdated = true;
                }
            }

            if (isset($data['surname'])) {
                $value = trim($data['surname']);
                $current = $json['surname'] ?? '';
                if ($current !== $value) {
                    $json['surname'] = $value;
                    $profileUpdated = true;
                }
            }

            if (isset($data['otherNames'])) {
                $value = trim($data['otherNames']);
                $current = $json['otherNames'] ?? '';
                if ($current !== $value) {
                    $json['otherNames'] = $value;
                    $profileUpdated = true;
                }
            }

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

            $countryResult = \Models\CountryCodes::processCountryData($data, $json, true);
            if (!$countryResult['success']) {
                return $countryResult;
            }
            if ($countryResult['updated']) {
                $json = $countryResult['data'];
                $profileUpdated = true;
            }

            if (isset($data['others']) && is_array($data['others'])) {
                $currentOthers = $json['others'] ?? [];
                $changed = false;
                foreach ($data['others'] as $key => $value) {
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

            if (isset($data['deleteOtherFields']) && is_array($data['deleteOtherFields'])) {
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

            if (isset($data['fullName'])) {
                $value = trim($data['fullName']);
                $current = $json['fullName'] ?? '';
                if ($current !== $value) {
                    $json['fullName'] = $value;
                    $profileUpdated = true;
                }
            }

            if (!$userUpdated && !$profileUpdated) {
                return ['success' => true, 'message' => 'No changes made'];
            }

            $props->otherpropertiesjson = json_encode($json);
            $props->updatedat = $this->nowtime();

            if (!$props->save()) {
                throw new \Exception("Failed to save user properties: " . implode(', ', $props->getMessages()));
            }

            if ($userUpdated) {
                $user->lastupdate = $this->nowtime();
                if (!$user->save()) {
                    throw new \Exception("Failed to save user: " . implode(', ', $user->getMessages()));
                }
            }

            $db->commit();
            return ['success' => true, 'message' => 'Profile updated successfully'];
        } catch (\Exception $e) {
            $db->rollback();
            error_log("Profile update failed: " . $e->getMessage());
            return ['success' => false, 'message' => 'Update failed'];
        }
    }

    private function getOtherProperties(UserProperties $props): array
    {
        return $props->otherpropertiesjson ? json_decode($props->otherpropertiesjson, true) : [];
    }

    public function getAddresses(int $userid): array
    {
        return $this->addressService->getAddresses($userid);
    }

    public function addAddress(int $userid, array $data): array
    {
        return $this->addressService->addAddress($userid, $data);
    }

    public function updateAddress(int $userid, string $id, array $data): array
    {
        return $this->addressService->updateAddress($userid, $id, $data);
    }

    public function deleteAddress(int $userid, string $id): array
    {
        return $this->addressService->deleteAddress($userid, $id);
    }

    public function setDefaultAddress(int $userid, string $id): array
    {
        return $this->addressService->setDefaultAddress($userid, $id);
    }

    public function getDefaultAddress(int $userid): array
    {
        return $this->addressService->getDefaultAddress($userid);
    }
}