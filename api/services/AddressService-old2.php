<?php

namespace Services;

use Services\ValidationService;
use Models\UserProperties;
use Exception;

class AddressService extends AaService
{
    private $chars = 'abcdefghijkmnopqrstuvwxyz'; // 25 chars

    public function onConstruct()
    {
        // Inject DI if needed
    }

    /**
     * Generate a 5-character random ID
     * @return string e.g. 'fb3k9', 'x9kcj'
     */
    public function generateId(): string
    {
        return 
            $this->chars[random_int(0, 24)] .
            $this->chars[random_int(0, 24)] .
            $this->chars[random_int(0, 24)] .
            $this->chars[random_int(0, 24)] .
            $this->chars[random_int(0, 24)];
    }

    /**
     * Build title from structured parts
     * Format: [Apartment/Block/Plot] + Address Line 1
     * e.g., "Apt 5B, 123 Main St" or "Plot 123, Gold Ave"
     * @param array $data
     * @return string
     */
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

        // Truncate to 47 characters and add ellipsis if needed
        if (strlen($title) > 47) {
            // Use mb_substr if dealing with multibyte characters (recommended for UTF-8)
            $title = mb_substr($title, 0, 47) . '...';
        }

        return $title;
    }

    /**
     * Get all addresses (frontend-ready format)
     * All keys use camelCase: addressLine1, addressLine2, etc.
     * @param int $userid
     * @return array ['success' => bool, 'hasAddress' => bool, 'addresses' => [...]]
     */
    public function getAddresses(int $userid): array
    {
        //$props = UserProperties::findFirst(['ai' => $userid]);
        $props = UserProperties::findFirst([
            'conditions' => 'userid = :userid:',
            'bind'       => [ 'userid' => $userid ]
        ]);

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

        return [
            'success' => true,
            'hasAddress' => $hasAddress,
            'addresses' => $addresses
        ];
    }

    /**
     * Add a new address — prevents duplicates
     * @param int $userid
     * @param array $data (camelCase keys)
     * @return array
     */
    public function addAddress(int $userid, array $data): array
    {
        $props = UserProperties::findFirst([
            'conditions' => 'userid = :userid:',
            'bind'       => ['userid' => $userid]
        ]);

        if (!$props) {
            return ['success' => false, 'message' => 'User not found'];
        }

        // === VALIDATION PHASE ===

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

        // Normalize country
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

        // === LOAD EXISTING ADDRESSES ===
        $json = $this->getOtherProperties($props);
        $json['addresses'] = $json['addresses'] ?? [];

        // === CHECK FOR DUPLICATES ===
        if ($this->isDuplicate($data, $json['addresses'])) {
            return [
                'success' => false,
                'message' => 'This address already exists. Duplicate entries are not allowed.'
            ];
        }

        // === GENERATE ID ===
        $id = $this->generateId();
        $attempts = 0;
        while (isset($json['addresses'][$id])) {
            $id = $this->generateId();
            $attempts++;
            if ($attempts > 10) {
                return ['success' => false, 'message' => 'Could not generate unique ID'];
            }
        }

        // === BUILD ADDRESS ===
        $now = date('Y-m-d H:i:s');

        $address = [
            'id'            => $id,
            'title'         => $this->buildTitle($data),
            'fullName'      => trim($data['fullName']),
            'phone'         => trim($data['phone'] ?? ''),
            'phoneCode'     => trim($data['phoneCode'] ?? ''),
            'postalCode'    => trim($data['postalCode'] ?? ''),
            'flatNo'        => trim($data['flatNo'] ?? ''),
            'apartmentNo'   => trim($data['apartmentNo'] ?? ''),
            'blockNo'       => trim($data['blockNo'] ?? ''),
            'plotNo'        => trim($data['plotNo'] ?? ''),
            'street'        => trim($data['street'] ?? ''),
            'addressLine1'  => trim($data['addressLine1']),
            'addressLine2'  => trim($data['addressLine2'] ?? ''),
            'landmark'      => trim($data['landmark'] ?? ''),
            'area'          => trim($data['area'] ?? ''),
            'city'          => trim($data['city'] ?? ''),
            'state'         => trim($data['state'] ?? ''),
            'province'      => trim($data['province'] ?? ''),
            'region'        => trim($data['region'] ?? ''),
            'countryText'   => $countryText,
            'countryCode'   => $countryCode,
            'isDefault'     => !empty($data['isDefault']),
            'createdAt'     => $now,
            'updatedAt'     => $now
        ];

        // Unset other defaults
        if ($address['isDefault']) {
            foreach ($json['addresses'] as &$existing) {
                $existing['isDefault'] = false;
            }
        }

        // Save
        $json['addresses'][$id] = $address;
        return $this->saveAddresses($props, $json, $address);
    }

    /**
     * Update an existing address
     * @param int $userid
     * @param string $id
     * @param array $data (camelCase)
     * @return array
     */
    public function updateAddress(int $userid, string $id, array $data): array
    {
        $props = UserProperties::findFirst([
            'conditions' => 'userid = :userid:',
            'bind'       => ['userid' => $userid]
        ]);

        if (!$props) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $json = $this->getOtherProperties($props);
        if (!isset($json['addresses'][$id])) {
            return ['success' => false, 'message' => 'Address not found'];
        }

        $original = $json['addresses'][$id];
        $address = $original;
        $now = date('Y-m-d H:i:s');
        $updated = false;

        // === VALIDATION & PRE-PROCESSING ===

        // Validate fullName if present
        if (isset($data['fullName'])) {
            [$valid, $msg] = ValidationService::validateName($data['fullName']);
            if (!$valid) {
                return ['success' => false, 'message' => $msg];
            }
        }

        // Validate city if present
        if (isset($data['city'])) {
            [$valid, $msg] = ValidationService::validateCity($data['city']);
            if (!$valid) {
                return ['success' => false, 'message' => $msg];
            }
        }

        // Validate state if present
        if (isset($data['state'])) {
            [$valid, $msg] = ValidationService::validateState($data['state']);
            if (!$valid) {
                return ['success' => false, 'message' => $msg];
            }
        }

        // Validate postal code if present
        if (isset($data['postalCode'])) {
            [$valid, $msg] = ValidationService::validatePostalCode($data['postalCode']);
            if (!$valid) {
                return ['success' => false, 'message' => $msg];
            }
        }

        // Handle country updates
        $newCode = $data['countryCode'] ?? $address['countryCode'];
        $newText = $data['countryText'] ?? $address['countryText'];

        $newCode = strtoupper(trim($newCode));
        $newText = trim($newText);

        // If countryCode changed or was empty before, re-resolve
        if (
            (isset($data['countryCode']) && $data['countryCode'] !== $original['countryCode']) ||
            (isset($data['countryText']) && empty($original['countryText']))
        ) {
            if (empty($newText)) {
                $resolved = ValidationService::resolveCountryText($newCode);
                if (!$resolved) {
                    return ['success' => false, 'message' => "Unsupported country code: $newCode"];
                }
                $newText = $resolved;
                $updated = true;
            } else {
                // Strict match required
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

        // Update other fields
        $fields = [
            'fullName', 'phone', 'phoneCode',
            'flatNo', 'apartmentNo', 'blockNo', 'plotNo',
            'street', 'addressLine1', 'addressLine2',
            'landmark', 'area', 'city', 'state',
            'province', 'region', 'postalCode'
        ];

        foreach ($fields as $field) {
            if (isset($data[$field]) && trim($data[$field]) !== ($original[$field] ?? '')) {
                $address[$field] = trim($data[$field]);
                $updated = true;
            }
        }

        // Rebuild title if key parts changed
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

        // Handle isDefault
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

    /**
     * Delete an address
     * @param int $userid
     * @param string $id
     * @return array
     */
    public function deleteAddress(int $userid, string $id): array
    {
        $props = UserProperties::findFirst([
            'conditions' => 'userid = :userid:',
            'bind'       => [ 'userid' => $userid ]
        ]);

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

    /**
     * Set default address
     * @param int $userid
     * @param string $id
     * @return array
     */
    public function setDefaultAddress(int $userid, string $id): array
    {
        //$props = UserProperties::findFirst(['ai' => $userid]);
        $props = UserProperties::findFirst([
            'conditions' => 'userid = :userid:',
            'bind'       => [ 'userid' => $userid ]
        ]);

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

    /**
     * Get default address
     * @param int $userid
     * @return array
     */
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
            return ['success' => true, 'address' => $result['addresses'][count($result['addresses'])-1]];
        }

        return ['success' => false, 'message' => 'No address found'];
    }

    // PRIVATE HELPERS

    private function getOtherProperties(UserProperties $props): array
    {
        return $props->otherpropertiesjson
            ? json_decode($props->otherpropertiesjson, true)
            : [];
    }

    private function saveAddresses(UserProperties $props, array $json, $singleAddress = null): array
    {
        $props->otherpropertiesjson = json_encode($json);
        if ($props->save()) {
            $formatted = $singleAddress ? $this->formatForFrontend($singleAddress) : null;
            return [
                'success' => true,
                'message' => 'Address saved',
                'address' => $formatted
            ];
        }
        return ['success' => false, 'message' => 'Failed to save'];
    }

    // /**
    //  * Format for frontend — already in camelCase
    //  * Just ensure all fields exist
    //  */
    // private function formatForFrontend(array $addr): array
    // {
    //     return [
    //         'id'            => $addr['id'] ?? '',
    //         'title'         => $addr['title'] ?? '',
    //         'fullName'      => $addr['fullName'] ?? '',
    //         'phone'         => $addr['phone'] ?? '',
    //         'phoneCode'     => $addr['phoneCode'] ?? '',
    //         'addressLine1'  => $addr['addressLine1'] ?? '',
    //         'addressLine2'  => $addr['addressLine2'] ?? '',
    //         'apartmentNo'   => $addr['apartmentNo'] ?? '',
    //         'blockNo'       => $addr['blockNo'] ?? '',
    //         'plotNo'        => $addr['plotNo'] ?? '',
    //         'city'          => $addr['city'] ?? '',
    //         'state'         => $addr['state'] ?? '',
    //         'province'      => $addr['province'] ?? '',
    //         'region'        => $addr['region'] ?? '',
    //         'postalCode'    => $addr['postalCode'] ?? '',
    //         'countryText'   => $addr['countryText'] ?? '',
    //         'countryCode'   => $addr['countryCode'] ?? '',
    //         'isDefault'     => !empty($addr['isDefault']),
    //         'createdAt'     => $addr['createdAt'] ?? '',
    //         'updatedAt'     => $addr['updatedAt'] ?? ''
    //     ];
    // }

    /**
     * Format address for frontend — uses full modern structure
     * Matches expected JSON shape with all new fields in logical order
     * @param array $addr Raw address from storage
     * @return array Clean, consistent camelCase array
     */
    private function formatForFrontend(array $addr): array
    {
        return [
            'id'            => $addr['id'] ?? '',
            'title'         => $addr['title'] ?? '',
            'fullName'      => $addr['fullName'] ?? '',
            'phone'         => $addr['phone'] ?? '',
            'phoneCode'     => $addr['phoneCode'] ?? '',
            'postalCode'    => $addr['postalCode'] ?? '',
            
            // Unit/Structure
            'flatNo'        => $addr['flatNo'] ?? '',
            'apartmentNo'   => $addr['apartmentNo'] ?? '',
            'blockNo'       => $addr['blockNo'] ?? '',
            'plotNo'        => $addr['plotNo'] ?? '',

            // Street & Location
            'street'        => $addr['street'] ?? '',
            'addressLine1'  => $addr['addressLine1'] ?? '',
            'addressLine2'  => $addr['addressLine2'] ?? '',
            'landmark'      => $addr['landmark'] ?? '',
            'area'          => $addr['area'] ?? '',

            // Geographic Hierarchy
            'city'          => $addr['city'] ?? '',
            'state'         => $addr['state'] ?? '',
            'province'      => $addr['province'] ?? '',
            'region'        => $addr['region'] ?? '',

            // Country (always present)
            'countryText'   => $addr['countryText'] ?? '',
            'countryCode'   => $addr['countryCode'] ?? '',

            // Metadata
            'isDefault'     => !empty($addr['isDefault']),
            'createdAt'     => $this->timeService->formatUtcForApi($addr['createdAt']) ?? '',
            'updatedAt'     => $this->timeService->formatUtcForApi($addr['updatedAt']) ?? ''
        ];
    }

    /**
     * Check if this PHYSICAL LOCATION already exists for the user
     * Uses normalized concatenation of key fields to detect duplicates
     *
     * @param array $newData New address data
     * @param array $existingAddresses Existing addresses
     * @return bool True if same location exists
     */
    private function isDuplicate(array $newData, array $existingAddresses): bool
    {
        // Core location fields — change any = new location
        $fields = [
            'postalCode',
            'plotNo',
            'street',
            'addressLine1',
            'addressLine2',
            'city',
            'state',
            'province',
            'region',
            'countryCode'
        ];

        // Build fingerprint from new data
        $parts = [];
        foreach ($fields as $field) {
            $value = trim($newData[$field] ?? '');
            // Normalize: lowercase + collapse whitespace
            $value = strtolower(preg_replace('/\s+/', ' ', $value));
            $parts[] = $value ?: '_'; // Use placeholder so missing != null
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
                return true; // Same location found
            }
        }

        return false;
    }
}



// Fields Supported

// | Field           | Description |
// |----------------|------------|
// | `fullName`     | Recipient name |
// | `phone`        | Phone number |
// | `phoneCode`    | Dial-in prefix (e.g. 234) |
// | `postalCode`   | ZIP/postal code |
// | `flatNo`       | Apartment/unit number |
// | `apartmentNo`  | Alternative to flat |
// | `blockNo`      | Housing block |
// | `plotNo`       | Plot number |
// | `street`       | Street name (preferred over `addressLine1`) |
// | `addressLine1` | Backup/main line |
// | `addressLine2` | Additional details |
// | `landmark`     | Nearby landmark |
// | `area`         | Neighborhood/district |
// | `city`         | City/town |
// | `state`        | State/province |
// | `province`     | Alternate state field |
// | `region`       | Larger region |
// | `countryText`  | Full country name |
// | `countryCode`  | ISO alpha-2 code |

// ---

// ### ✅ Example Input (Valid) the new:

// ```json
// {
//   "fullName": "Maliba three Angali",
//   "phone": "0304993992",
//   "phoneCode": "01",
//   "postalCode": "k09485",
//   "flatNo": "",
//   "apartmentNo": "",
//   "blockNo": "",
//   "plotNo": "1034 Main St",
//   "street": "1034 Main St",
//   "addressLine1": "Addr three, From may bus stop Uwani",
//   "addressLine2": "This is line 2 now abeg",
//   "landmark": "Near Uwani Market",
//   "area": "Uwani",
//   "city": "",
//   "state": "Bayelsa",
//   "province": "Wanamo",
//   "region": "",
//   "countryText": "Nigeria",
//   "countryCode": "NG"
// }
// ```

// this is the old:
// {
// "fullName":"Maliba three Angali",
// "phone":"0304993992",
// "phoneCode":"01",
// "addressLine1":"Addr three, From may bus stop Uwani",
// "addressLine2":"This is line 2 now abeg",
// "apartmentNo":"",
// "blockNo":"",
// "plotNo":"103 Main St",
// "city":"",
// "state":"Bayelsa",
// "province":"Wanamo",
// "region":"",
// "postalCode":"k09485",
// "countryText":"",
// "countryCode":"JP",
// "isDefault":true
// }

// → Will be validated and stored correctly.

// If someone passes `"countryText": "USA"` with `"countryCode": "NG"` → ❌ **Error in strict mode**

// But if `"countryText": ""`, it will auto-resolve to `"Nigeria"` 
