<?php

namespace Services;

use Models\UserProperties;
use ValidationService;
//use AaService;

class AddressService extends AaService
{
    private $chars = 'abcdefghijkmnopqrstuvwxyz';

    public function onConstruct()
    {
        // Ready
    }

    private function buildTitle(array $data): string
    {
        $prefix = '';
        if (!empty($data['apartmentNo'])) {
            $prefix = 'Apt ' . preg_replace('/\D+/', '', $data['apartmentNo']);
        } elseif (!empty($data['blockNo'])) {
            $prefix = 'Block ' . preg_replace('/\D+/', '', $data['blockNo']);
        } elseif (!empty($data['plotNo'])) {
            $prefix = 'Plot ' . preg_replace('/\D+/', '', $data['plotNo']);
        }

        $line1 = trim($data['addressLine1'] ?? '');
        if ($prefix && $line1) {
            $title = "$prefix, $line1";
        } elseif ($prefix) {
            $title = $prefix;
        } elseif ($line1) {
            $title = $line1;
        } else {
            $title = 'Unnamed Address';
        }

        if (strlen($title) > 47) {
            $title = mb_substr($title, 0, 47) . '...';
        }

        return $title;
    }

    public function getAddresses(int $userid): array
    {
        $props = UserProperties::findFirst(['conditions' => 'userid = :userid:', 'bind' => ['userid' => $userid]]);
        if (!$props) {
            return ['success' => false, 'message' => 'User not found', 'hasAddress' => false, 'addresses' => []];
        }

        $json = $this->getOtherProperties($props);
        $rawAddresses = $json['addresses'] ?? [];
        $addresses = [];

        foreach ($rawAddresses as $id => $addr) {
            $addresses[] = $this->formatForFrontend($addr);
        }

        $hasAddress = !empty($addresses);
        return ['success' => true, 'hasAddress' => $hasAddress, 'addresses' => $addresses];
    }

    public function addAddress(int $userid, array $data): array
    {
        $props = UserProperties::findFirst(['conditions' => 'userid = :userid:', 'bind' => ['userid' => $userid]]);
        if (!$props) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $required = ['addressLine1', 'countryCode'];
        foreach ($required as $field) {
            if (empty(trim($data[$field] ?? ''))) {
                $label = ucfirst(str_replace('addressLine', 'Address line', $field));
                return ['success' => false, 'message' => "$label is required"];
            }
        }

        [$validName, $nameMsg] = ValidationService::validateName($data['fullName'] ?? '');
        if (!$validName) {
            return ['success' => false, 'message' => $nameMsg];
        }

        [$validCity, $cityMsg] = ValidationService::validateCity($data['city'] ?? '');
        if (!$validCity) {
            return ['success' => false, 'message' => $cityMsg];
        }

        [$validState, $stateMsg] = ValidationService::validateState($data['state'] ?? '');
        if (!$validState) {
            return ['success' => false, 'message' => $stateMsg];
        }

        [$validPostal, $postalMsg] = ValidationService::validatePostalCode($data['postalCode'] ?? '');
        if (!$validPostal) {
            return ['success' => false, 'message' => $postalMsg];
        }

        $countryCode = strtoupper(trim($data['countryCode']));
        $countryText = trim($data['countryText'] ?? '');

        if (empty($countryText)) {
            $resolved = ValidationService::resolveCountryText($countryCode);
            if (!$resolved) {
                return ['success' => false, 'message' => "Unsupported country code: $countryCode"];
            }
            $countryText = $resolved;
        } else {
            $result = \Models\CountryCodes::validateAndResolve($countryText, $countryCode, true);
            if (!$result['success']) {
                return ['success' => false, 'message' => $result['message']];
            }
            $countryText = $result['data']['name'];
            $countryCode = $result['data']['alpha2'];
        }

        $json = $this->getOtherProperties($props);
        $json['addresses'] = $json['addresses'] ?? [];

        if ($this->isDuplicate($data, $json['addresses'])) {
            return ['success' => false, 'message' => 'This address already exists. Duplicate entries are not allowed.'];
        }

        $id = $this->generateId();
        $attempts = 0;
        while (isset($json['addresses'][$id])) {
            $id = $this->generateId();
            $attempts++;
            if ($attempts > 10) {
                return ['success' => false, 'message' => 'Could not generate unique ID'];
            }
        }

        $now = $this->nowtime();
        $address = [
            'id' => $id,
            'title' => $this->buildTitle($data),
            'fullName' => trim($data['fullName']),
            'phone' => trim($data['phone'] ?? ''),
            'phoneCode' => trim($data['phoneCode'] ?? ''),
            'postalCode' => trim($data['postalCode'] ?? ''),
            'flatNo' => trim($data['flatNo'] ?? ''),
            'apartmentNo' => trim($data['apartmentNo'] ?? ''),
            'blockNo' => trim($data['blockNo'] ?? ''),
            'plotNo' => trim($data['plotNo'] ?? ''),
            'street' => trim($data['street'] ?? ''),
            'addressLine1' => trim($data['addressLine1']),
            'addressLine2' => trim($data['addressLine2'] ?? ''),
            'landmark' => trim($data['landmark'] ?? ''),
            'area' => trim($data['area'] ?? ''),
            'city' => trim($data['city'] ?? ''),
            'state' => trim($data['state'] ?? ''),
            'province' => trim($data['province'] ?? ''),
            'region' => trim($data['region'] ?? ''),
            'countryText' => $countryText,
            'countryCode' => $countryCode,
            'isDefault' => !empty($data['isDefault']),
            'createdAt' => $now,
            'updatedAt' => $now
        ];

        if ($address['isDefault']) {
            foreach ($json['addresses'] as &$existing) {
                $existing['isDefault'] = false;
            }
        }

        $json['addresses'][$id] = $address;
        return $this->saveAddresses($props, $json, $address);
    }

    public function updateAddress(int $userid, string $id, array $data): array
    {
        $props = UserProperties::findFirst(['conditions' => 'userid = :userid:', 'bind' => ['userid' => $userid]]);
        if (!$props) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $json = $this->getOtherProperties($props);
        if (!isset($json['addresses'][$id])) {
            return ['success' => false, 'message' => 'Address not found'];
        }

        $original = $json['addresses'][$id];
        $address = $original;
        $now = $this->nowtime();
        $updated = false;

        // Validate fields
        if (isset($data['fullName'])) {
            [$valid, $msg] = ValidationService::validateName($data['fullName']);
            if (!$valid) return ['success' => false, 'message' => $msg];
        }
        if (isset($data['city'])) {
            [$valid, $msg] = ValidationService::validateCity($data['city']);
            if (!$valid) return ['success' => false, 'message' => $msg];
        }
        if (isset($data['state'])) {
            [$valid, $msg] = ValidationService::validateState($data['state']);
            if (!$valid) return ['success' => false, 'message' => $msg];
        }
        if (isset($data['postalCode'])) {
            [$valid, $msg] = ValidationService::validatePostalCode($data['postalCode']);
            if (!$valid) return ['success' => false, 'message' => $msg];
        }

        // Country logic
        $newCode = $data['countryCode'] ?? $address['countryCode'];
        $newText = $data['countryText'] ?? $address['countryText'];
        $newCode = strtoupper(trim($newCode));
        $newText = trim($newText);

        if ((isset($data['countryCode']) && $data['countryCode'] !== $original['countryCode']) ||
            (isset($data['countryText']) && empty($original['countryText']))) {

            if (empty($newText)) {
                $resolved = ValidationService::resolveCountryText($newCode);
                if (!$resolved) {
                    return ['success' => false, 'message' => "Unsupported country code: $newCode"];
                }
                $newText = $resolved;
                $updated = true;
            } else {
                $result = \Models\CountryCodes::validateAndResolve($newText, $newCode, true);
                if (!$result['success']) {
                    return ['success' => false, 'message' => $result['message']];
                }
                $newText = $result['data']['name'];
                $newCode = $result['data']['alpha2'];
                $updated = true;
            }

            $address['countryCode'] = $newCode;
            $address['countryText'] = $newText;
        }

        $fields = ['fullName', 'phone', 'phoneCode', 'flatNo', 'apartmentNo', 'blockNo', 'plotNo', 'street', 'addressLine1', 'addressLine2', 'landmark', 'area', 'city', 'state', 'province', 'region', 'postalCode'];
        foreach ($fields as $field) {
            if (isset($data[$field]) && trim($data[$field]) !== ($original[$field] ?? '')) {
                $address[$field] = trim($data[$field]);
                $updated = true;
            }
        }

        if ($updated) {
            $rebuildKeys = ['flatNo', 'apartmentNo', 'blockNo', 'plotNo', 'street', 'addressLine1'];
            $needsRebuild = false;
            foreach ($rebuildKeys as $key) {
                if (isset($data[$key]) && ($data[$key] ?? '') !== ($original[$key] ?? '')) {
                    $needsRebuild = true;
                    break;
                }
            }
            if ($needsRebuild) {
                $address['title'] = $this->buildTitle(array_merge($original, $data));
            }
            $address['updatedAt'] = $now;
        }

        if (isset($data['isDefault'])) {
            $isDefault = !empty($data['isDefault']);
            if ($isDefault !== ($original['isDefault'] ?? false)) {
                $address['isDefault'] = $isDefault;
                $updated = true;
                if ($isDefault) {
                    foreach ($json['addresses'] as $key => &$addr) {
                        if ($key !== $id) {
                            $addr['isDefault'] = false;
                        }
                    }
                }
            }
        }

        if (!$updated) {
            return ['success' => true, 'message' => 'No changes made'];
        }

        $json['addresses'][$id] = $address;
        return $this->saveAddresses($props, $json, $address);
    }

    public function deleteAddress(int $userid, string $id): array
    {
        $props = UserProperties::findFirst(['conditions' => 'userid = :userid:', 'bind' => ['userid' => $userid]]);
        if (!$props) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $json = $this->getOtherProperties($props);
        if (!isset($json['addresses'][$id])) {
            return ['success' => false, 'message' => 'Address not found'];
        }

        unset($json['addresses'][$id]);
        return $this->saveAddresses($props, $json);
    }

    public function setDefaultAddress(int $userid, string $id): array
    {
        $props = UserProperties::findFirst(['conditions' => 'userid = :userid:', 'bind' => ['userid' => $userid]]);
        if (!$props) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $json = $this->getOtherProperties($props);
        if (!isset($json['addresses'][$id])) {
            return ['success' => false, 'message' => 'Address not found'];
        }

        foreach ($json['addresses'] as $key => &$addr) {
            $addr['isDefault'] = ($key === $id);
        }

        return $this->saveAddresses($props, $json);
    }

    public function getDefaultAddress(int $userid): array
    {
        $result = $this->getAddresses($userid);
        if (!$result['success']) {
            return $result;
        }

        foreach ($result['addresses'] as $addr) {
            if (!empty($addr['isDefault'])) {
                return ['success' => true, 'address' => $addr];
            }
        }

        if (!empty($result['addresses'])) {
            return ['success' => true, 'address' => $result['addresses'][count($result['addresses']) - 1]];
        }

        return ['success' => false, 'message' => 'No address found'];
    }

    private function getOtherProperties(UserProperties $props): array
    {
        return $props->otherpropertiesjson ? json_decode($props->otherpropertiesjson, true) : [];
    }

    private function saveAddresses(UserProperties $props, array $json, $singleAddress = null): array
    {
        $props->otherpropertiesjson = json_encode($json);
        if ($props->save()) {
            $formatted = $singleAddress ? $this->formatForFrontend($singleAddress) : null;
            return ['success' => true, 'message' => 'Address saved', 'address' => $formatted];
        }
        return ['success' => false, 'message' => 'Failed to save'];
    }

    private function formatForFrontend(array $addr): array
    {
        return [
            'id' => $addr['id'] ?? '',
            'title' => $addr['title'] ?? '',
            'fullName' => $addr['fullName'] ?? '',
            'phone' => $addr['phone'] ?? '',
            'phoneCode' => $addr['phoneCode'] ?? '',
            'postalCode' => $addr['postalCode'] ?? '',
            'flatNo' => $addr['flatNo'] ?? '',
            'apartmentNo' => $addr['apartmentNo'] ?? '',
            'blockNo' => $addr['blockNo'] ?? '',
            'plotNo' => $addr['plotNo'] ?? '',
            'street' => $addr['street'] ?? '',
            'addressLine1' => $addr['addressLine1'] ?? '',
            'addressLine2' => $addr['addressLine2'] ?? '',
            'landmark' => $addr['landmark'] ?? '',
            'area' => $addr['area'] ?? '',
            'city' => $addr['city'] ?? '',
            'state' => $addr['state'] ?? '',
            'province' => $addr['province'] ?? '',
            'region' => $addr['region'] ?? '',
            'countryText' => $addr['countryText'] ?? '',
            'countryCode' => $addr['countryCode'] ?? '',
            'isDefault' => !empty($addr['isDefault']),
            'createdAt' => $this->timeService->formatUtcForApi($addr['createdAt']) ?? '',
            'updatedAt' => $this->timeService->formatUtcForApi($addr['updatedAt']) ?? ''
        ];
    }

    private function isDuplicate(array $newData, array $existingAddresses): bool
    {
        $fields = ['postalCode', 'plotNo', 'street', 'addressLine1', 'addressLine2', 'city', 'state', 'province', 'region', 'countryCode'];
        $parts = [];
        foreach ($fields as $field) {
            $value = trim($newData[$field] ?? '');
            $value = strtolower(preg_replace('/\s+/', ' ', $value));
            $parts[] = $value ?: '_';
        }
        $fingerprint = implode('||', $parts);

        foreach ($existingAddresses as $addr) {
            $existingParts = [];
            foreach ($fields as $field) {
                $value = trim($addr[$field] ?? '');
                $value = strtolower(preg_replace('/\s+/', ' ', $value));
                $existingParts[] = $value ?: '_';
            }
            $existingFingerprint = implode('||', $existingParts);
            if ($fingerprint === $existingFingerprint) {
                return true;
            }
        }

        return false;
    }
}