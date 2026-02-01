<?php

namespace Services;

use Models\UserProperties;
use Exception;

class AddressService
{
    private $chars = 'abcdefghijkmnopqrstuvwxyz'; // 25 safe chars

    public function __construct()
    {
        // Inject dependencies if needed later
    }

    /**
     * Generate a 5-character random key
     * @return string e.g. 'fb3k9', 'x9kcj'
     */
    public function generateAddressKey(): string
    {
        return 
            $this->chars[random_int(0, 24)] .
            $this->chars[random_int(0, 24)] .
            $this->chars[random_int(0, 24)] .
            $this->chars[random_int(0, 24)] .
            $this->chars[random_int(0, 24)];
    }

    /**
     * Get all addresses for a user
     * @param int $userfk
     * @return array ['success' => bool, 'addresses' => [...]]
     */
    public function getAddresses(int $userfk): array
    {
        $props = UserProperties::findFirst(['ai' => $userfk]);
        if (!$props) {
            return ['success' => false, 'message' => 'User not found', 'addresses' => []];
        }

        $json = $this->getOtherProperties($props);
        $addresses = $json['addresses'] ?? [];

        return [
            'success' => true,
            'addresses' => array_values($addresses)
        ];
    }

    /**
     * Get a single address by key
     * @param int $userfk
     * @param string $key
     * @return array ['success' => bool, 'address' => [...]]
     */
    public function getAddressByKey(int $userfk, string $key): array
    {
        $props = UserProperties::findFirst(['ai' => $userfk]);
        if (!$props) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $json = $this->getOtherProperties($props);
        $addresses = $json['addresses'] ?? [];

        if (!isset($addresses[$key])) {
            return ['success' => false, 'message' => 'Address not found'];
        }

        return [
            'success' => true,
            'address' => $addresses[$key]
        ];
    }

    /**
     * Add a new address
     * @param int $userfk
     * @param array $data [title, fullname, phone, address_line1, city, state, country, is_default]
     * @return array ['success' => bool, 'key' => 'fb3k9', 'message' => '...']
     */
    public function addAddress(int $userfk, array $data): array
    {
        $props = UserProperties::findFirst(['ai' => $userfk]);
        if (!$props) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $required = ['title', 'fullname', 'phone', 'address_line1', 'city', 'state'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'message' => ucfirst($field) . ' is required'];
            }
        }

        $json = $this->getOtherProperties($props);
        $json['addresses'] = $json['addresses'] ?? [];

        // Generate unique 5-char key
        $key = $this->generateAddressKey();
        $attempts = 0;
        while (isset($json['addresses'][$key])) {
            $key = $this->generateAddressKey();
            $attempts++;
            if ($attempts > 10) {
                return ['success' => false, 'message' => 'Could not generate unique key'];
            }
        }

        $address = [
            'key' => $key,
            'title' => trim($data['title']),
            'fullname' => trim($data['fullname']),
            'phone' => trim($data['phone']),
            'address_line1' => trim($data['address_line1']),
            'address_line2' => trim($data['address_line2'] ?? ''),
            'city' => trim($data['city']),
            'state' => trim($data['state']),
            'country' => $data['country'] ?? 'NG',
            'is_default' => !empty($data['is_default']),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $json['addresses'][$key] = $address;

        // If default, unset others
        if ($address['is_default']) {
            foreach ($json['addresses'] as $k => $addr) {
                if ($k !== $key) {
                    $json['addresses'][$k]['is_default'] = false;
                }
            }
        }

        return $this->saveAddresses($props, $json);
    }

    /**
     * Update an existing address
     * @param int $userfk
     * @param string $key
     * @param array $data
     * @return array
     */
    public function updateAddress(int $userfk, string $key, array $data): array
    {
        $props = UserProperties::findFirst(['ai' => $userfk]);
        if (!$props) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $json = $this->getOtherProperties($props);
        if (!isset($json['addresses'][$key])) {
            return ['success' => false, 'message' => 'Address not found'];
        }

        $address = $json['addresses'][$key];
        $updated = false;

        $fields = ['title', 'fullname', 'phone', 'address_line1', 'address_line2', 'city', 'state', 'country'];
        foreach ($fields as $field) {
            if (isset($data[$field])) {
                $address[$field] = trim($data[$field]);
                $updated = true;
            }
        }

        if (isset($data['is_default'])) {
            $isDefault = !empty($data['is_default']);
            if ($isDefault !== $address['is_default']) {
                $address['is_default'] = $isDefault;
                $updated = true;

                if ($isDefault) {
                    foreach ($json['addresses'] as $k => $addr) {
                        if ($k !== $key) {
                            $json['addresses'][$k]['is_default'] = false;
                        }
                    }
                }
            }
        }

        if (!$updated) {
            return ['success' => true, 'message' => 'No changes made'];
        }

        $address['updated_at'] = date('Y-m-d H:i:s');
        $json['addresses'][$key] = $address;

        return $this->saveAddresses($props, $json);
    }

    /**
     * Delete an address
     * @param int $userfk
     * @param string $key
     * @return array
     */
    public function deleteAddress(int $userfk, string $key): array
    {
        $props = UserProperties::findFirst(['ai' => $userfk]);
        if (!$props) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $json = $this->getOtherProperties($props);
        if (!isset($json['addresses'][$key])) {
            return ['success' => false, 'message' => 'Address not found'];
        }

        unset($json['addresses'][$key]);
        return $this->saveAddresses($props, $json);
    }

    /**
     * Set address as default
     * @param int $userfk
     * @param string $key
     * @return array
     */
    public function setDefaultAddress(int $userfk, string $key): array
    {
        $props = UserProperties::findFirst(['ai' => $userfk]);
        if (!$props) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $json = $this->getOtherProperties($props);
        if (!isset($json['addresses'][$key])) {
            return ['success' => false, 'message' => 'Address not found'];
        }

        foreach ($json['addresses'] as $k => &$addr) {
            $addr['is_default'] = ($k === $key);
        }

        return $this->saveAddresses($props, $json);
    }

    /**
     * Get default address
     * @param int $userfk
     * @return array
     */
    public function getDefaultAddress(int $userfk): array
    {
        $result = $this->getAddresses($userfk);
        if (!$result['success']) {
            return $result;
        }

        foreach ($result['addresses'] as $addr) {
            if (!empty($addr['is_default'])) {
                return ['success' => true, 'address' => $addr];
            }
        }

        if (!empty($result['addresses'])) {
            return ['success' => true, 'address' => $result['addresses'][0]];
        }

        return ['success' => false, 'message' => 'No address found'];
    }

    // ─────────────────────────────────────
    // PRIVATE HELPERS
    // ─────────────────────────────────────

    private function getOtherProperties(UserProperties $props): array
    {
        return $props->otherpropertiesjson
            ? json_decode($props->otherpropertiesjson, true)
            : [];
    }

    private function saveAddresses(UserProperties $props, array $json): array
    {
        $props->otherpropertiesjson = json_encode($json);
        if ($props->save()) {
            return ['success' => true, 'message' => 'Address saved'];
        }
        return ['success' => false, 'message' => 'Failed to save'];
    }
}