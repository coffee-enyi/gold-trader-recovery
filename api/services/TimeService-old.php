<?php

namespace Services;

use DateTime;
use DateTimeZone;
use Exception;

class TimeService
{
    private string $appCountryCode;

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
        $this->appCountryCode = $_ENV['APP_COUNTRY_CODE'] ?? 'NG';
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
     * Safely create UTC DateTime object
     */
    private function createUtcDateTime(mixed $input): ?DateTime
    {
        if ($input instanceof DateTime) {
            $dt = clone $input;
            $dt->setTimezone(new DateTimeZone('UTC'));
            return $dt;
        }

        if (is_string($input) && !empty(trim($input))) {
            try {
                $dt = new DateTime(trim($input), new DateTimeZone('UTC'));
                return $dt;
            } catch (Exception $e) {
                // Try parsing as local time then force UTC
                try {
                    $dt = new DateTime(trim($input)); // interpret as UTC anyway
                    $dt->setTimezone(new DateTimeZone('UTC'));
                    return $dt;
                } catch (Exception $e) {
                    return null;
                }
            }
        }

        return null;
    }

    /**
     * Convert to target timezone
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
                'formatted'   => $localTime->format('Y-m-d H:i:s'), // 2025-09-28 03:34:31
                'timezone'    => $targetTimezone,
                'iso'         => $localTime->format(DateTime::ISO8601),
                'utc_offset'  => $targetTz->getOffset($localTime) / 3600
            ];
        } catch (Exception $e) {
            return null;
        }
    }

    // ─────────────────────────────────────
    // 🔹 PUBLIC METHODS
    // ─────────────────────────────────────

    /**
     * Convert UTC time to user's local time
     *
     * @param mixed $utcDateTime Any valid datetime (string, DateTime)
     * @param array $userOtherProperties User data with addresses/country
     * @return array|null ['formatted' => '2025-09-28 03:34:31', 'timezone' => 'Africa/Lagos', ...]
     */
    public function toUserLocalTime($utcDateTime, array $userOtherProperties): ?array
    {
        $countryCode = $this->extractCountryCode($userOtherProperties);
        if (!$countryCode) {
            return null;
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
     * Format UTC time for API response: 2025-09-28T03:34:31Z
     */
    public function formatUtcForApi($dateTime): ?string
    {
        $dt = $this->createUtcDateTime($dateTime);
        if (!$dt) {
            return null;
        }

        return $dt->format('Y-m-d\TH:i:s\Z'); // e.g., 2025-09-28T03:34:31Z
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
     * Get current UTC in DB/storage format
     */
    public function nowUtcDb(): string
    {
        $utc = new DateTime('now', new DateTimeZone('UTC'));
        return $utc->format('Y-m-d H:i:s');
    }

    // ─────────────────────────────────────
    // 🔧 HELPERS
    // ─────────────────────────────────────

    /**
     * Extract country code from user's otherproperties
     */
    private function extractCountryCode(array $data): ?string
    {
        // Check default or first address
        if (!empty($data['addresses']) && is_array($data['addresses'])) {
            foreach ($data['addresses'] as $addr) {
                if (!empty($addr['countryCode'])) {
                    return $addr['countryCode'];
                }
            }
        }

        // Fallback: top-level countryCode
        return $data['countryCode'] ?? null;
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