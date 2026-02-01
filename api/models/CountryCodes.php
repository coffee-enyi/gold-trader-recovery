<?php

namespace Models;

class CountryCodes
{
    private static array $countries = [
        // Africa (All 54 countries)
        'DZ' => ['alpha3' => 'DZA', 'name' => 'Algeria'],
        'AO' => ['alpha3' => 'AGO', 'name' => 'Angola'],
        'BJ' => ['alpha3' => 'BEN', 'name' => 'Benin'],
        'BW' => ['alpha3' => 'BWA', 'name' => 'Botswana'],
        'BF' => ['alpha3' => 'BFA', 'name' => 'Burkina Faso'],
        'BI' => ['alpha3' => 'BDI', 'name' => 'Burundi'],
        'CV' => ['alpha3' => 'CPV', 'name' => 'Cabo Verde'],
        'CM' => ['alpha3' => 'CMR', 'name' => 'Cameroon'],
        'CF' => ['alpha3' => 'CAF', 'name' => 'Central African Republic'],
        'TD' => ['alpha3' => 'TCD', 'name' => 'Chad'],
        'KM' => ['alpha3' => 'COM', 'name' => 'Comoros'],
        'CG' => ['alpha3' => 'COG', 'name' => 'Congo'],
        'CD' => ['alpha3' => 'COD', 'name' => 'Democratic Republic of the Congo'],
        'CI' => ['alpha3' => 'CIV', 'name' => 'Côte d\'Ivoire'],
        'DJ' => ['alpha3' => 'DJI', 'name' => 'Djibouti'],
        'EG' => ['alpha3' => 'EGY', 'name' => 'Egypt'],
        'GQ' => ['alpha3' => 'GNQ', 'name' => 'Equatorial Guinea'],
        'ER' => ['alpha3' => 'ERI', 'name' => 'Eritrea'],
        'SZ' => ['alpha3' => 'SWZ', 'name' => 'Eswatini'],
        'ET' => ['alpha3' => 'ETH', 'name' => 'Ethiopia'],
        'GA' => ['alpha3' => 'GAB', 'name' => 'Gabon'],
        'GM' => ['alpha3' => 'GMB', 'name' => 'Gambia'],
        'GH' => ['alpha3' => 'GHA', 'name' => 'Ghana'],
        'GN' => ['alpha3' => 'GIN', 'name' => 'Guinea'],
        'GW' => ['alpha3' => 'GNB', 'name' => 'Guinea-Bissau'],
        'KE' => ['alpha3' => 'KEN', 'name' => 'Kenya'],
        'LS' => ['alpha3' => 'LSO', 'name' => 'Lesotho'],
        'LR' => ['alpha3' => 'LBR', 'name' => 'Liberia'],
        'LY' => ['alpha3' => 'LBY', 'name' => 'Libya'],
        'MG' => ['alpha3' => 'MDG', 'name' => 'Madagascar'],
        'MW' => ['alpha3' => 'MWI', 'name' => 'Malawi'],
        'ML' => ['alpha3' => 'MLI', 'name' => 'Mali'],
        'MR' => ['alpha3' => 'MRT', 'name' => 'Mauritania'],
        'MU' => ['alpha3' => 'MUS', 'name' => 'Mauritius'],
        'MA' => ['alpha3' => 'MAR', 'name' => 'Morocco'],
        'MZ' => ['alpha3' => 'MOZ', 'name' => 'Mozambique'],
        'NA' => ['alpha3' => 'NAM', 'name' => 'Namibia'],
        'NE' => ['alpha3' => 'NER', 'name' => 'Niger'],
        'NG' => ['alpha3' => 'NGA', 'name' => 'Nigeria'],
        'RW' => ['alpha3' => 'RWA', 'name' => 'Rwanda'],
        'ST' => ['alpha3' => 'STP', 'name' => 'São Tomé and Príncipe'],
        'SN' => ['alpha3' => 'SEN', 'name' => 'Senegal'],
        'SC' => ['alpha3' => 'SYC', 'name' => 'Seychelles'],
        'SL' => ['alpha3' => 'SLE', 'name' => 'Sierra Leone'],
        'SO' => ['alpha3' => 'SOM', 'name' => 'Somalia'],
        'ZA' => ['alpha3' => 'ZAF', 'name' => 'South Africa'],
        'SS' => ['alpha3' => 'SSD', 'name' => 'South Sudan'],
        'SD' => ['alpha3' => 'SDN', 'name' => 'Sudan'],
        'TZ' => ['alpha3' => 'TZA', 'name' => 'Tanzania'],
        'TG' => ['alpha3' => 'TGO', 'name' => 'Togo'],
        'TN' => ['alpha3' => 'TUN', 'name' => 'Tunisia'],
        'UG' => ['alpha3' => 'UGA', 'name' => 'Uganda'],
        'ZM' => ['alpha3' => 'ZMB', 'name' => 'Zambia'],
        'ZW' => ['alpha3' => 'ZWE', 'name' => 'Zimbabwe'],

        // Asia (48 countries)
        'AF' => ['alpha3' => 'AFG', 'name' => 'Afghanistan'],
        'AM' => ['alpha3' => 'ARM', 'name' => 'Armenia'],
        'AZ' => ['alpha3' => 'AZE', 'name' => 'Azerbaijan'],
        'BH' => ['alpha3' => 'BHR', 'name' => 'Bahrain'],
        'BD' => ['alpha3' => 'BGD', 'name' => 'Bangladesh'],
        'BT' => ['alpha3' => 'BTN', 'name' => 'Bhutan'],
        'BN' => ['alpha3' => 'BRN', 'name' => 'Brunei Darussalam'],
        'KH' => ['alpha3' => 'KHM', 'name' => 'Cambodia'],
        'CN' => ['alpha3' => 'CHN', 'name' => 'China'],
        'CY' => ['alpha3' => 'CYP', 'name' => 'Cyprus'],
        'GE' => ['alpha3' => 'GEO', 'name' => 'Georgia'],
        'IN' => ['alpha3' => 'IND', 'name' => 'India'],
        'ID' => ['alpha3' => 'IDN', 'name' => 'Indonesia'],
        'IR' => ['alpha3' => 'IRN', 'name' => 'Iran'],
        'IQ' => ['alpha3' => 'IRQ', 'name' => 'Iraq'],
        'IL' => ['alpha3' => 'ISR', 'name' => 'Israel'],
        'JP' => ['alpha3' => 'JPN', 'name' => 'Japan'],
        'JO' => ['alpha3' => 'JOR', 'name' => 'Jordan'],
        'KZ' => ['alpha3' => 'KAZ', 'name' => 'Kazakhstan'],
        'KW' => ['alpha3' => 'KWT', 'name' => 'Kuwait'],
        'KG' => ['alpha3' => 'KGZ', 'name' => 'Kyrgyzstan'],
        'LA' => ['alpha3' => 'LAO', 'name' => 'Laos'],
        'LB' => ['alpha3' => 'LBN', 'name' => 'Lebanon'],
        'MY' => ['alpha3' => 'MYS', 'name' => 'Malaysia'],
        'MV' => ['alpha3' => 'MDV', 'name' => 'Maldives'],
        'MN' => ['alpha3' => 'MNG', 'name' => 'Mongolia'],
        'MM' => ['alpha3' => 'MMR', 'name' => 'Myanmar'],
        'NP' => ['alpha3' => 'NPL', 'name' => 'Nepal'],
        'KP' => ['alpha3' => 'PRK', 'name' => 'North Korea'],
        'OM' => ['alpha3' => 'OMN', 'name' => 'Oman'],
        'PK' => ['alpha3' => 'PAK', 'name' => 'Pakistan'],
        'PH' => ['alpha3' => 'PHL', 'name' => 'Philippines'],
        'QA' => ['alpha3' => 'QAT', 'name' => 'Qatar'],
        'SA' => ['alpha3' => 'SAU', 'name' => 'Saudi Arabia'],
        'SG' => ['alpha3' => 'SGP', 'name' => 'Singapore'],
        'KR' => ['alpha3' => 'KOR', 'name' => 'South Korea'],
        'LK' => ['alpha3' => 'LKA', 'name' => 'Sri Lanka'],
        'SY' => ['alpha3' => 'SYR', 'name' => 'Syria'],
        'TW' => ['alpha3' => 'TWN', 'name' => 'Taiwan'],
        'TJ' => ['alpha3' => 'TJK', 'name' => 'Tajikistan'],
        'TH' => ['alpha3' => 'THA', 'name' => 'Thailand'],
        'TL' => ['alpha3' => 'TLS', 'name' => 'Timor-Leste'],
        'TR' => ['alpha3' => 'TUR', 'name' => 'Turkey'],
        'TM' => ['alpha3' => 'TKM', 'name' => 'Turkmenistan'],
        'AE' => ['alpha3' => 'ARE', 'name' => 'United Arab Emirates'],
        'UZ' => ['alpha3' => 'UZB', 'name' => 'Uzbekistan'],
        'VN' => ['alpha3' => 'VNM', 'name' => 'Vietnam'],
        'YE' => ['alpha3' => 'YEM', 'name' => 'Yemen'],

        // Europe (44 countries)
        'AL' => ['alpha3' => 'ALB', 'name' => 'Albania'],
        'AD' => ['alpha3' => 'AND', 'name' => 'Andorra'],
        'AT' => ['alpha3' => 'AUT', 'name' => 'Austria'],
        'BY' => ['alpha3' => 'BLR', 'name' => 'Belarus'],
        'BE' => ['alpha3' => 'BEL', 'name' => 'Belgium'],
        'BA' => ['alpha3' => 'BIH', 'name' => 'Bosnia and Herzegovina'],
        'BG' => ['alpha3' => 'BGR', 'name' => 'Bulgaria'],
        'HR' => ['alpha3' => 'HRV', 'name' => 'Croatia'],
        'CZ' => ['alpha3' => 'CZE', 'name' => 'Czech Republic'],
        'DK' => ['alpha3' => 'DNK', 'name' => 'Denmark'],
        'EE' => ['alpha3' => 'EST', 'name' => 'Estonia'],
        'FI' => ['alpha3' => 'FIN', 'name' => 'Finland'],
        'FR' => ['alpha3' => 'FRA', 'name' => 'France'],
        'DE' => ['alpha3' => 'DEU', 'name' => 'Germany'],
        'GR' => ['alpha3' => 'GRC', 'name' => 'Greece'],
        'HU' => ['alpha3' => 'HUN', 'name' => 'Hungary'],
        'IS' => ['alpha3' => 'ISL', 'name' => 'Iceland'],
        'IE' => ['alpha3' => 'IRL', 'name' => 'Ireland'],
        'IT' => ['alpha3' => 'ITA', 'name' => 'Italy'],
        'LV' => ['alpha3' => 'LVA', 'name' => 'Latvia'],
        'LI' => ['alpha3' => 'LIE', 'name' => 'Liechtenstein'],
        'LT' => ['alpha3' => 'LTU', 'name' => 'Lithuania'],
        'LU' => ['alpha3' => 'LUX', 'name' => 'Luxembourg'],
        'MT' => ['alpha3' => 'MLT', 'name' => 'Malta'],
        'MD' => ['alpha3' => 'MDA', 'name' => 'Moldova'],
        'MC' => ['alpha3' => 'MCO', 'name' => 'Monaco'],
        'ME' => ['alpha3' => 'MNE', 'name' => 'Montenegro'],
        'NL' => ['alpha3' => 'NLD', 'name' => 'Netherlands'],
        'MK' => ['alpha3' => 'MKD', 'name' => 'North Macedonia'],
        'NO' => ['alpha3' => 'NOR', 'name' => 'Norway'],
        'PS' => ['alpha3' => 'PSE', 'name' => 'Palestine'],
        'PL' => ['alpha3' => 'POL', 'name' => 'Poland'],
        'PT' => ['alpha3' => 'PRT', 'name' => 'Portugal'],
        'RO' => ['alpha3' => 'ROU', 'name' => 'Romania'],
        'RU' => ['alpha3' => 'RUS', 'name' => 'Russia'],
        'SM' => ['alpha3' => 'SMR', 'name' => 'San Marino'],
        'RS' => ['alpha3' => 'SRB', 'name' => 'Serbia'],
        'SK' => ['alpha3' => 'SVK', 'name' => 'Slovakia'],
        'SI' => ['alpha3' => 'SVN', 'name' => 'Slovenia'],
        'ES' => ['alpha3' => 'ESP', 'name' => 'Spain'],
        'SE' => ['alpha3' => 'SWE', 'name' => 'Sweden'],
        'CH' => ['alpha3' => 'CHE', 'name' => 'Switzerland'],
        'UA' => ['alpha3' => 'UKR', 'name' => 'Ukraine'],
        'GB' => ['alpha3' => 'GBR', 'name' => 'United Kingdom'],
        'VA' => ['alpha3' => 'VAT', 'name' => 'Vatican City'],

        // North America (23 countries)
        'AG' => ['alpha3' => 'ATG', 'name' => 'Antigua and Barbuda'],
        'BS' => ['alpha3' => 'BHS', 'name' => 'Bahamas'],
        'BB' => ['alpha3' => 'BRB', 'name' => 'Barbados'],
        'BZ' => ['alpha3' => 'BLZ', 'name' => 'Belize'],
        'CA' => ['alpha3' => 'CAN', 'name' => 'Canada'],
        'CR' => ['alpha3' => 'CRI', 'name' => 'Costa Rica'],
        'CU' => ['alpha3' => 'CUB', 'name' => 'Cuba'],
        'DM' => ['alpha3' => 'DMA', 'name' => 'Dominica'],
        'DO' => ['alpha3' => 'DOM', 'name' => 'Dominican Republic'],
        'SV' => ['alpha3' => 'SLV', 'name' => 'El Salvador'],
        'GD' => ['alpha3' => 'GRD', 'name' => 'Grenada'],
        'GT' => ['alpha3' => 'GTM', 'name' => 'Guatemala'],
        'HT' => ['alpha3' => 'HTI', 'name' => 'Haiti'],
        'HN' => ['alpha3' => 'HND', 'name' => 'Honduras'],
        'JM' => ['alpha3' => 'JAM', 'name' => 'Jamaica'],
        'MX' => ['alpha3' => 'MEX', 'name' => 'Mexico'],
        'NI' => ['alpha3' => 'NIC', 'name' => 'Nicaragua'],
        'PA' => ['alpha3' => 'PAN', 'name' => 'Panama'],
        'KN' => ['alpha3' => 'KNA', 'name' => 'Saint Kitts and Nevis'],
        'LC' => ['alpha3' => 'LCA', 'name' => 'Saint Lucia'],
        'VC' => ['alpha3' => 'VCT', 'name' => 'Saint Vincent and the Grenadines'],
        'TT' => ['alpha3' => 'TTO', 'name' => 'Trinidad and Tobago'],
        'US' => ['alpha3' => 'USA', 'name' => 'United States'],

        // South America (12 countries)
        'AR' => ['alpha3' => 'ARG', 'name' => 'Argentina'],
        'BO' => ['alpha3' => 'BOL', 'name' => 'Bolivia'],
        'BR' => ['alpha3' => 'BRA', 'name' => 'Brazil'],
        'CL' => ['alpha3' => 'CHL', 'name' => 'Chile'],
        'CO' => ['alpha3' => 'COL', 'name' => 'Colombia'],
        'EC' => ['alpha3' => 'ECU', 'name' => 'Ecuador'],
        'GY' => ['alpha3' => 'GUY', 'name' => 'Guyana'],
        'PY' => ['alpha3' => 'PRY', 'name' => 'Paraguay'],
        'PE' => ['alpha3' => 'PER', 'name' => 'Peru'],
        'SR' => ['alpha3' => 'SUR', 'name' => 'Suriname'],
        'UY' => ['alpha3' => 'URY', 'name' => 'Uruguay'],
        'VE' => ['alpha3' => 'VEN', 'name' => 'Venezuela'],

        // Oceania (14 countries)
        'AU' => ['alpha3' => 'AUS', 'name' => 'Australia'],
        'FJ' => ['alpha3' => 'FJI', 'name' => 'Fiji'],
        'KI' => ['alpha3' => 'KIR', 'name' => 'Kiribati'],
        'MH' => ['alpha3' => 'MHL', 'name' => 'Marshall Islands'],
        'FM' => ['alpha3' => 'FSM', 'name' => 'Micronesia'],
        'NR' => ['alpha3' => 'NRU', 'name' => 'Nauru'],
        'NZ' => ['alpha3' => 'NZL', 'name' => 'New Zealand'],
        'PW' => ['alpha3' => 'PLW', 'name' => 'Palau'],
        'PG' => ['alpha3' => 'PNG', 'name' => 'Papua New Guinea'],
        'WS' => ['alpha3' => 'WSM', 'name' => 'Samoa'],
        'SB' => ['alpha3' => 'SLB', 'name' => 'Solomon Islands'],
        'TO' => ['alpha3' => 'TON', 'name' => 'Tonga'],
        'TV' => ['alpha3' => 'TUV', 'name' => 'Tuvalu'],
        'VU' => ['alpha3' => 'VUT', 'name' => 'Vanuatu'],
    ];

    private static array $byName = [];
    private static array $byAlpha3 = [];

    /**
     * Build lookup maps for name and alpha-3 codes
     */
    private static function buildMaps(): void
    {
        if (!empty(self::$byName)) {
            return;
        }

        foreach (self::$countries as $alpha2 => $data) {
            self::$byName[strtolower($data['name'])] = [
                'alpha2' => $alpha2,
                'alpha3' => $data['alpha3']
            ];

            self::$byAlpha3[$data['alpha3']] = [
                'alpha2' => $alpha2,
                'name'   => $data['name']
            ];
        }
    }

    /**
     * Get country data from alpha-2 code
     */
    public static function fromAlpha2(string $alpha2): ?array
    {
        $alpha2 = strtoupper($alpha2);
        $data = self::$countries[$alpha2] ?? null;

        if ($data === null) {
            return null;
        }

        return [
            'alpha2' => $alpha2,
            'alpha3' => $data['alpha3'],
            'name'   => $data['name']
        ];
    }

    /**
     * Get country data from alpha-3 code
     */
    public static function fromAlpha3(string $alpha3): ?array
    {
        self::buildMaps();
        $alpha3 = strtoupper($alpha3);
        $data = self::$byAlpha3[$alpha3] ?? null;

        if ($data === null) {
            return null;
        }

        return [
            'alpha2' => $data['alpha2'],
            'alpha3' => $alpha3,
            'name'   => $data['name']
        ];
    }

    /**
     * Get country data from full name
     */
    public static function fromName(string $name): ?array
    {
        self::buildMaps();
        $key = strtolower(trim($name));
        $lookup = self::$byName[$key] ?? null;

        if (!$lookup) {
            return null;
        }

        $data = self::$countries[$lookup['alpha2']] ?? null;
        if (!$data) {
            return null;
        }

        return [
            'alpha2' => $lookup['alpha2'],
            'alpha3' => $lookup['alpha3'],
            'name'   => $data['name']
        ];
    }

    /**
     * Fuzzy match country by name string
     */
    public static function bestMatch(string $input, float $threshold = 60.0): ?array
    {
        $input = strtolower(trim($input));
        $best = [];
        $maxScore = 0;

        foreach (self::$countries as $alpha2 => $data) {
            $countryName = strtolower($data['name']);
            similar_text($input, $countryName, $percent);

            if ($percent > $maxScore && $percent >= $threshold) {
                $maxScore = $percent;
                $best = [$alpha2 => $data + ['alpha2' => $alpha2]];
            } elseif ($percent === $maxScore && $percent >= $threshold) {
                $best[$alpha2] = $data + ['alpha2' => $alpha2];
            }
        }

        if (empty($best)) {
            return null;
        }

        if (count($best) > 1) {
            throw new \Exception("Ambiguous match: " . implode(", ", array_column($best, 'name')));
        }

        return reset($best);
    }

    /**
     * Validate and resolve country name/code combination
     */
    public static function validateAndResolve(
        string $countryName,
        string $countryCode,
        bool $strictMode = true
    ): array {
        $countryName = trim($countryName);
        $countryCode = trim($countryCode);

        // Both empty → treat as valid blank
        if (empty($countryName) && empty($countryCode)) {
            return ['success' => true, 'data' => ['name' => '', 'alpha2' => '']];
        }

        // Only code given
        if (!empty($countryCode) && empty($countryName)) {
            return self::resolveFromCode($countryCode);
        }

        // Only name given
        if (!empty($countryName) && empty($countryCode)) {
            return self::resolveFromName($countryName);
        }

        // Both provided → resolve accordingly
        return self::resolveBoth($countryName, $countryCode, $strictMode);
    }

    /**
     * Resolve from code only
     */
    private static function resolveFromCode(string $countryCode): array
    {
        $result = self::lookupCountryByCode($countryCode);
        if (!$result) {
            return ['success' => false, 'message' => 'Invalid country code: ' . $countryCode];
        }

        return [
            'success' => true,
            'data' => [
                'name' => $result['name'],
                'alpha2' => $result['alpha2']
            ]
        ];
    }

    /**
     * Resolve from name only
     */
    private static function resolveFromName(string $countryName): array
    {
        try {
            $result = self::bestMatch($countryName);
            if (!$result) {
                return ['success' => false, 'message' => 'Country not found: ' . $countryName];
            }

            return [
                'success' => true,
                'data' => [
                    'name' => $result['name'],
                    'alpha2' => $result['alpha2']
                ]
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Resolve when both name and code are provided
     */
    private static function resolveBoth(string $countryName, string $countryCode, bool $strictMode): array
    {
        // Step 1: Try to resolve from code (preferred in loose mode)
        $codeData = self::lookupCountryByCode($countryCode);
        if (!$codeData) {
            if ($strictMode) {
                return ['success' => false, 'message' => 'Invalid country code: ' . $countryCode];
            }
        }

        // Step 2: Try to resolve from name
        $nameData = null;
        try {
            $nameData = self::bestMatch($countryName);
        } catch (\Exception $e) {
            if ($strictMode) {
                return ['success' => false, 'message' => $e->getMessage()];
            }
        }

        // STRICT MODE: Must have both and they must match
        if ($strictMode) {
            if (!$codeData) {
                return ['success' => false, 'message' => 'Invalid country code: ' . $countryCode];
            }
            if (!$nameData) {
                return ['success' => false, 'message' => 'Invalid country name: ' . $countryName];
            }
            if ($codeData['name'] !== $nameData['name']) {
                return [
                    'success' => false,
                    'message' => "Country code and name do not match. Code refers to '{$codeData['name']}', but name refers to '{$nameData['name']}'"
                ];
            }

            return [
                'success' => true,
                'data' => [
                    'name' => $codeData['name'],
                    'alpha2' => $codeData['alpha2']
                ]
            ];
        }

        // LOOSE MODE
        if ($codeData) {
            $note = '';
            if ($nameData && $codeData['name'] !== $nameData['name']) {
                $note = "Mismatched name ignored. Using country from code: {$codeData['name']}";
            }

            return [
                'success' => true,
                'data' => [
                    'name' => $codeData['name'],
                    'alpha2' => $codeData['alpha2']
                ],
                'note' => $note
            ];
        }

        if ($nameData) {
            return [
                'success' => true,
                'data' => [
                    'name' => $nameData['name'],
                    'alpha2' => $nameData['alpha2']
                ],
                'note' => 'Used name country (code was invalid)'
            ];
        }

        return [
            'success' => false,
            'message' => 'Invalid country code and name'
        ];
    }

    /**
     * Helper: Lookup country from alpha-2 or alpha-3 code
     */
    private static function lookupCountryByCode(string $code): ?array
    {
        $code = strtoupper(trim($code));

        // Try alpha-2 first
        $result = self::fromAlpha2($code);
        if ($result) {
            return $result;
        }

        // Try alpha-3
        if (strlen($code) === 3) {
            $result = self::fromAlpha3($code);
            if ($result) {
                return $result;
            }
        }

        return null;
    }

    /**
     * Get all available countries sorted by name
     */
    public static function getAllCountries(): array
    {
        $countries = [];
        foreach (self::$countries as $alpha2 => $data) {
            $countries[] = [
                'alpha2' => $alpha2,
                'alpha3' => $data['alpha3'],
                'name' => $data['name']
            ];
        }

        usort($countries, fn($a, $b) => strcmp($a['name'], $b['name']));
        return $countries;
    }

    /**
     * Check if a country code is valid
     */
    public static function isValidCode(string $code): bool
    {
        return self::lookupCountryByCode($code) !== null;
    }

    /**
     * Check if a country name is valid
     */
    public static function isValidName(string $name): bool
    {
        return self::fromName($name) !== null || self::bestMatch($name) !== null;
    }

    /**
     * Universal country validation and resolution
     * 
     * @param array $inputData Input containing countryName and/or countryCode
     * @param array $existingData Existing profile data (for updates) or empty array (for signup)
     * @param bool $strictMode Strict validation (true) or loose (false)
     * @return array ['success' => bool, 'message' => string, 'data' => array, 'updated' => bool]
     */
    public static function processCountryData(array $inputData, array $existingData = [], bool $strictMode = false): array
    {
        // Check if country data is provided in input
        $hasCountryInput = isset($inputData['countryName']) || isset($inputData['countryCode']);
        
        if (!$hasCountryInput) {
            return [
                'success' => true, 
                'data' => $existingData,
                'updated' => false,
                'note' => 'No country data provided'
            ];
        }

        $countryName = trim($inputData['countryName'] ?? '');
        $countryCode = trim($inputData['countryCode'] ?? '');

        // Validate and resolve country
        $countryResult = self::validateAndResolve($countryName, $countryCode, $strictMode);
        if (!$countryResult['success']) {
            return $countryResult;
        }

        $resolvedCountry = $countryResult['data'];
        $updatedData = $existingData;
        $updated = false;

        // Update country name if changed or if it's new data
        if (!empty($resolvedCountry['name'])) {
            $currentName = $existingData['countryName'] ?? '';
            if ($currentName !== $resolvedCountry['name']) {
                $updatedData['countryName'] = $resolvedCountry['name'];
                $updated = true;
            }
        }

        // Update country code if changed or if it's new data
        if (!empty($resolvedCountry['alpha2'])) {
            $currentCode = $existingData['countryCode'] ?? '';
            if ($currentCode !== $resolvedCountry['alpha2']) {
                $updatedData['countryCode'] = $resolvedCountry['alpha2'];
                $updated = true;
            }
        }

        return [
            'success' => true,
            'data' => $updatedData,
            'updated' => $updated,
            'note' => $countryResult['note'] ?? null
        ];
    }
}