<?php

namespace Services;

use DateTime;
use DateTimeZone;
use Exception;

class TimeService
{
    private string $appCountryCode;

    // Fixed Montenegro timezone (was missing 'Europe/')
    private array $countryToTimezone = [
        // Africa
        'DZ' => 'Africa/Algiers',
        'AO' => 'Africa/Luanda',
        'BJ' => 'Africa/Porto-Novo',
        'BW' => 'Africa/Gaborone',
        'BF' => 'Africa/Ouagadougou',
        'BI' => 'Africa/Bujumbura',
        'CV' => 'Atlantic/Cape_Verde',
        'CM' => 'Africa/Douala',
        'CF' => 'Africa/Bangui',
        'TD' => 'Africa/Ndjamena',
        'KM' => 'Indian/Comoro',
        'CG' => 'Africa/Brazzaville',
        'CD' => 'Africa/Kinshasa',
        'CI' => 'Africa/Abidjan',
        'DJ' => 'Africa/Djibouti',
        'EG' => 'Africa/Cairo',
        'GQ' => 'Africa/Malabo',
        'ER' => 'Africa/Asmara',
        'SZ' => 'Africa/Mbabane',
        'ET' => 'Africa/Addis_Ababa',
        'GA' => 'Africa/Libreville',
        'GM' => 'Africa/Banjul',
        'GH' => 'Africa/Accra',
        'GN' => 'Africa/Conakry',
        'GW' => 'Africa/Bissau',
        'KE' => 'Africa/Nairobi',
        'LS' => 'Africa/Maseru',
        'LR' => 'Africa/Monrovia',
        'LY' => 'Africa/Tripoli',
        'MG' => 'Indian/Antananarivo',
        'MW' => 'Africa/Blantyre',
        'ML' => 'Africa/Bamako',
        'MR' => 'Africa/Nouakchott',
        'MU' => 'Indian/Mauritius',
        'MA' => 'Africa/Casablanca',
        'MZ' => 'Africa/Maputo',
        'NA' => 'Africa/Windhoek',
        'NE' => 'Africa/Niamey',
        'NG' => 'Africa/Lagos',
        'RW' => 'Africa/Kigali',
        'ST' => 'Africa/Sao_Tome',
        'SN' => 'Africa/Dakar',
        'SC' => 'Indian/Mahe',
        'SL' => 'Africa/Freetown',
        'SO' => 'Africa/Mogadishu',
        'ZA' => 'Africa/Johannesburg',
        'SS' => 'Africa/Juba',
        'SD' => 'Africa/Khartoum',
        'TZ' => 'Africa/Dar_es_Salaam',
        'TG' => 'Africa/Lome',
        'TN' => 'Africa/Tunis',
        'UG' => 'Africa/Kampala',
        'ZM' => 'Africa/Lusaka',
        'ZW' => 'Africa/Harare',

        // Asia
        'AF' => 'Asia/Kabul',
        'AM' => 'Asia/Yerevan',
        'AZ' => 'Asia/Baku',
        'BH' => 'Asia/Bahrain',
        'BD' => 'Asia/Dhaka',
        'BT' => 'Asia/Thimphu',
        'BN' => 'Asia/Brunei',
        'KH' => 'Asia/Phnom_Penh',
        'CN' => 'Asia/Shanghai',
        'CY' => 'Asia/Nicosia',
        'GE' => 'Asia/Tbilisi',
        'IN' => 'Asia/Kolkata',
        'ID' => 'Asia/Jakarta',
        'IR' => 'Asia/Tehran',
        'IQ' => 'Asia/Baghdad',
        'IL' => 'Asia/Jerusalem',
        'JP' => 'Asia/Tokyo',
        'JO' => 'Asia/Amman',
        'KZ' => 'Asia/Almaty',
        'KW' => 'Asia/Kuwait',
        'KG' => 'Asia/Bishkek',
        'LA' => 'Asia/Vientiane',
        'LB' => 'Asia/Beirut',
        'MY' => 'Asia/Kuala_Lumpur',
        'MV' => 'Indian/Maldives',
        'MN' => 'Asia/Ulaanbaatar',
        'MM' => 'Asia/Yangon',
        'NP' => 'Asia/Kathmandu',
        'KP' => 'Asia/Pyongyang',
        'OM' => 'Asia/Muscat',
        'PK' => 'Asia/Karachi',
        'PH' => 'Asia/Manila',
        'QA' => 'Asia/Qatar',
        'SA' => 'Asia/Riyadh',
        'SG' => 'Asia/Singapore',
        'KR' => 'Asia/Seoul',
        'LK' => 'Asia/Colombo',
        'SY' => 'Asia/Damascus',
        'TW' => 'Asia/Taipei',
        'TJ' => 'Asia/Dushanbe',
        'TH' => 'Asia/Bangkok',
        'TL' => 'Asia/Dili',
        'TR' => 'Europe/Istanbul',
        'TM' => 'Asia/Ashgabat',
        'AE' => 'Asia/Dubai',
        'UZ' => 'Asia/Tashkent',
        'VN' => 'Asia/Ho_Chi_Minh',
        'YE' => 'Asia/Aden',

        // Europe
        'AL' => 'Europe/Tirane',
        'AD' => 'Europe/Andorra',
        'AT' => 'Europe/Vienna',
        'BY' => 'Europe/Minsk',
        'BE' => 'Europe/Brussels',
        'BA' => 'Europe/Sarajevo',
        'BG' => 'Europe/Sofia',
        'HR' => 'Europe/Zagreb',
        'CZ' => 'Europe/Prague',
        'DK' => 'Europe/Copenhagen',
        'EE' => 'Europe/Tallinn',
        'FI' => 'Europe/Helsinki',
        'FR' => 'Europe/Paris',
        'DE' => 'Europe/Berlin',
        'GR' => 'Europe/Athens',
        'HU' => 'Europe/Budapest',
        'IS' => 'Atlantic/Reykjavik',
        'IE' => 'Europe/Dublin',
        'IT' => 'Europe/Rome',
        'LV' => 'Europe/Riga',
        'LI' => 'Europe/Vaduz',
        'LT' => 'Europe/Vilnius',
        'LU' => 'Europe/Luxembourg',
        'MT' => 'Europe/Malta',
        'MD' => 'Europe/Chisinau',
        'MC' => 'Europe/Monaco',
        'ME' => 'Europe/Podgorica',
        'NL' => 'Europe/Amsterdam',
        'MK' => 'Europe/Skopje',
        'NO' => 'Europe/Oslo',
        'PS' => 'Asia/Gaza',
        'PL' => 'Europe/Warsaw',
        'PT' => 'Europe/Lisbon',
        'RO' => 'Europe/Bucharest',
        'RU' => 'Europe/Moscow',
        'SM' => 'Europe/San_Marino',
        'RS' => 'Europe/Belgrade',
        'SK' => 'Europe/Bratislava',
        'SI' => 'Europe/Ljubljana',
        'ES' => 'Europe/Madrid',
        'SE' => 'Europe/Stockholm',
        'CH' => 'Europe/Zurich',
        'UA' => 'Europe/Kiev',
        'GB' => 'Europe/London',
        'VA' => 'Europe/Vatican',

        // North America
        'AG' => 'America/Antigua',
        'BS' => 'America/Nassau',
        'BB' => 'America/Barbados',
        'BZ' => 'America/Belize',
        'CA' => 'America/Toronto',
        'CR' => 'America/Costa_Rica',
        'CU' => 'America/Havana',
        'DM' => 'America/Dominica',
        'DO' => 'America/Santo_Domingo',
        'SV' => 'America/El_Salvador',
        'GD' => 'America/Grenada',
        'GT' => 'America/Guatemala',
        'HT' => 'America/Port-au-Prince',
        'HN' => 'America/Tegucigalpa',
        'JM' => 'America/Jamaica',
        'MX' => 'America/Mexico_City',
        'NI' => 'America/Managua',
        'PA' => 'America/Panama',
        'KN' => 'America/St_Kitts',
        'LC' => 'America/St_Lucia',
        'VC' => 'America/St_Vincent',
        'TT' => 'America/Port_of_Spain',
        'US' => 'America/New_York',

        // South America
        'AR' => 'America/Argentina/Buenos_Aires',
        'BO' => 'America/La_Paz',
        'BR' => 'America/Sao_Paulo',
        'CL' => 'America/Santiago',
        'CO' => 'America/Bogota',
        'EC' => 'America/Guayaquil',
        'GY' => 'America/Guyana',
        'PY' => 'America/Asuncion',
        'PE' => 'America/Lima',
        'SR' => 'America/Paramaribo',
        'UY' => 'America/Montevideo',
        'VE' => 'America/Caracas',

        // Oceania
        'AU' => 'Australia/Sydney',
        'FJ' => 'Pacific/Fiji',
        'KI' => 'Pacific/Tarawa',
        'MH' => 'Pacific/Majuro',
        'FM' => 'Pacific/Pohnpei',
        'NR' => 'Pacific/Nauru',
        'NZ' => 'Pacific/Auckland',
        'PW' => 'Pacific/Palau',
        'PG' => 'Pacific/Port_Moresby',
        'WS' => 'Pacific/Apia',
        'SB' => 'Pacific/Guadalcanal',
        'TO' => 'Pacific/Tongatapu',
        'TV' => 'Pacific/Funafuti',
        'VU' => 'Pacific/Efate',
    ];

    /**
     * Called by Phalcon after service instantiation
     */
    public function onConstruct()
    {
        // Read APP_COUNTRY_CODE from .env
        $this->appCountryCode = $_ENV['APP_COUNTRY_CODE'] ?? 'AE';
    }

    /**
     * Get timezone from country code
     */
    private function getTimezoneFromCountry(string $countryCode): ?string
    {
        $countryCode = strtoupper(trim($countryCode));
        return $this->countryToTimezone[$countryCode] ?? null;
    }

    /**
     * Safely create UTC DateTime object with better error handling
     */
    private function createUtcDateTime(mixed $input): ?DateTime
    {
        if ($input instanceof DateTime) {
            $dt = clone $input;
            $dt->setTimezone(new DateTimeZone('UTC'));
            return $dt;
        }

        if (is_string($input) && !empty(trim($input))) {
            $input = trim($input);
            
            try {
                // First attempt: assume input is already UTC
                $dt = new DateTime($input, new DateTimeZone('UTC'));
                return $dt;
            } catch (Exception $e) {
                try {
                    // Second attempt: parse without timezone then convert to UTC
                    $dt = new DateTime($input);
                    $dt->setTimezone(new DateTimeZone('UTC'));
                    return $dt;
                } catch (Exception $e) {
                    // Log the error for debugging
                    error_log("TimeService: Failed to parse datetime '$input': " . $e->getMessage());
                    return null;
                }
            }
        }

        if (is_int($input) || is_numeric($input)) {
            try {
                // Handle Unix timestamps
                $dt = new DateTime('@' . $input, new DateTimeZone('UTC'));
                return $dt;
            } catch (Exception $e) {
                return null;
            }
        }

        return null;
    }

    /**
     * Convert to target timezone with enhanced error handling
     */
    private function convertToTimezone($dateTime, string $targetTimezone): ?array
    {
        $dt = $this->createUtcDateTime($dateTime);
        if (!$dt) {
            return null;
        }

        try {
            $targetTz = new DateTimeZone($targetTimezone);
            $localTime = clone $dt;
            $localTime->setTimezone($targetTz);

            return [
                'formatted'     => $localTime->format('Y-m-d H:i:s'),
                'timezone'      => $targetTimezone,
                'timezone_abbr' => $localTime->format('T'), // Add timezone abbreviation
                'iso'           => $localTime->format(DateTime::ISO8601),
                'iso8601'       => $localTime->format('c'), // More standard ISO8601
                'utc_offset'    => $targetTz->getOffset($localTime) / 3600,
                'utc_offset_formatted' => $this->formatUtcOffset($targetTz->getOffset($localTime))
            ];
        } catch (Exception $e) {
            error_log("TimeService: Failed to convert to timezone '$targetTimezone': " . $e->getMessage());
            return null;
        }
    }

    /**
     * Format UTC offset as +/-HH:MM
     */
    private function formatUtcOffset(int $offsetSeconds): string
    {
        $hours = intval($offsetSeconds / 3600);
        $minutes = abs(intval(($offsetSeconds % 3600) / 60));
        $sign = $offsetSeconds >= 0 ? '+' : '-';
        
        return sprintf('%s%02d:%02d', $sign, abs($hours), $minutes);
    }

    // ─────────────────────────────────────
    // PUBLIC METHODS
    // ─────────────────────────────────────

    /**
     * Convert UTC time to user's local time
     *
     * @param mixed $utcDateTime Any valid datetime (string, DateTime, timestamp)
     * @param array|string $userOtherProperties User data (as array or JSON string)
     * @return array|null Enhanced result with timezone info
     */
    public function toUserLocalTime($utcDateTime, $userOtherProperties): ?array
    {
        $countryCode = $this->extractCountryCode($userOtherProperties);
        if (!$countryCode) {
            // Fallback to app country timezone
            $countryCode = $this->appCountryCode;
        }

        $timezone = $this->getTimezoneFromCountry($countryCode);
        if (!$timezone) {
            return null;
        }

        return $this->convertToTimezone($utcDateTime, $timezone);
    }

    /**
     * Convert UTC time to app country local time
     *
     * @param mixed $utcDateTime
     * @return array|null
     */
    public function toAppCountryTime($utcDateTime): ?array
    {
        $timezone = $this->getTimezoneFromCountry($this->appCountryCode);
        if (!$timezone) {
            // Fallback to UTC
            return $this->convertToTimezone($utcDateTime, 'UTC');
        }

        return $this->convertToTimezone($utcDateTime, $timezone);
    }

    /**
     * Convert to any timezone by country code
     *
     * @param mixed $utcDateTime
     * @param string $countryCode
     * @return array|null
     */
    public function toCountryTime($utcDateTime, string $countryCode): ?array
    {
        $timezone = $this->getTimezoneFromCountry($countryCode);
        if (!$timezone) {
            return null;
        }

        return $this->convertToTimezone($utcDateTime, $timezone);
    }

    /**
     * Convert to any timezone directly
     *
     * @param mixed $utcDateTime
     * @param string $timezone
     * @return array|null
     */
    public function toTimezone($utcDateTime, string $timezone): ?array
    {
        return $this->convertToTimezone($utcDateTime, $timezone);
    }

    /**
     * Format UTC time for API response: 2025-09-28T03:34:31Z
     * Ensures 'Z' suffix only when actually UTC
     */
    public function formatUtcForApi($dateTime): ?string
    {
        $dt = $this->createUtcDateTime($dateTime);
        if (!$dt) {
            return null;
        }

        // Force UTC zone and use Z suffix
        $utcTime = clone $dt;
        $utcTime->setTimezone(new DateTimeZone('UTC'));
        
        return $utcTime->format('Y-m-d\TH:i:s\Z'); // Guaranteed Z
    }

    /**
     * Get current time in user's timezone
     */
    public function nowInUserTime(array $userOtherProperties): ?array
    {
        return $this->toUserLocalTime(new DateTime('now', new DateTimeZone('UTC')), $userOtherProperties);
    }

    /**
     * Get current time in app country timezone
     */
    public function nowInAppCountryTime(): ?array
    {
        return $this->toAppCountryTime(new DateTime('now', new DateTimeZone('UTC')));
    }

    /**
     * Get current UTC in ISO Zulu format
     */
    public function nowUtcIso(): string
    {
        $utc = new DateTime('now', new DateTimeZone('UTC'));
        return $utc->format('Y-m-d\TH:i:s\Z');
    }

    /**
     * Get current UTC in database format
     */
    public function nowUtcDb(): string
    {
        $utc = new DateTime('now', new DateTimeZone('UTC'));
        return $utc->format('Y-m-d H:i:s');
    }

    /**
     * Check if a timezone is valid
     */
    public function isValidTimezone(string $timezone): bool
    {
        try {
            new DateTimeZone($timezone);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get all supported country codes
     */
    public function getSupportedCountryCodes(): array
    {
        return array_keys($this->countryToTimezone);
    }

    /**
     * Check if country code is supported
     */
    public function isCountrySupported(string $countryCode): bool
    {
        return isset($this->countryToTimezone[strtoupper(trim($countryCode))]);
    }

    // ─────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────

    /**
     * Extract country code from user's otherproperties
     * Handles both JSON string and PHP array input
     *
     * @param array|string|null $data The otherpropertiesjson field value
     * @return string|null ISO 2-letter country code (e.g., NG, US)
     */
    private function extractCountryCode($data): ?string
    {
        if (empty($data)) {
            return null;
        }

        // If it's a string, decode it
        if (is_string($data)) {
            $decoded = json_decode($data, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                error_log("TimeService: Failed to decode otherpropertiesjson: " . json_last_error_msg());
                return null;
            }
            $data = $decoded;
        }

        if (!is_array($data)) {
            return null;
        }

        // Priority 1: Default address
        if (!empty($data['addresses']) && is_array($data['addresses'])) {
            foreach ($data['addresses'] as $addr) {
                if (
                    (!empty($addr['isDefault']) || empty($defaultFound)) &&
                    !empty($addr['countryCode'])
                ) {
                    return strtoupper(trim($addr['countryCode']));
                }
            }
        }

        // Priority 2: Top-level countryCode (user profile default)
        if (!empty($data['countryCode'])) {
            return strtoupper(trim($data['countryCode']));
        }

        // Priority 3: Fallback to first address with any countryCode
        if (!empty($data['addresses']) && is_array($data['addresses'])) {
            foreach ($data['addresses'] as $addr) {
                if (!empty($addr['countryCode'])) {
                    return strtoupper(trim($addr['countryCode']));
                }
            }
        }

        // Priority 4: Try countryName → map via CountryCodes
        if (!empty($data['countryName'])) {
            $result = \Models\CountryCodes::fromName(trim($data['countryName']));
            if ($result && !empty($result['alpha2'])) {
                return $result['alpha2'];
            }
        }

        return null;
    }

    /**
     * Get user's timezone name (e.g., Africa/Lagos)
     * Useful for passing to frontend libraries like moment-timezone
     */
    public function getUserTimezone(array|string $userOtherProperties): ?string
    {
        $countryCode = $this->extractCountryCode($userOtherProperties);
        if (!$countryCode) {
            return null;
        }
        return $this->getTimezoneFromCountry($countryCode);
    }

    /**
     * Get app country code
     */
    public function getAppCountryCode(): string
    {
        return $this->appCountryCode;
    }

    /**
     * Get app timezone name
     */
    public function getAppTimezone(): ?string
    {
        return $this->countryToTimezone[$this->appCountryCode] ?? null;
    }
}