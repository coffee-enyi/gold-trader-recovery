<?php

namespace Services;

use Models\CountryCodes;

class ValidationService
{
    // -----------------------------
    // 🔹 EMAIL & MOBILE
    // -----------------------------

    public static function validateEmail($email): array
    {
        if (empty($email)) {
            return [false, 'email field is required'];
        }

        $email = trim((string)$email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [false, 'email must be a valid email address'];
        }

        return [true, ''];
    }

    public static function validateMobileMiddleEast($mobileNumber): array
    {
        if (empty($mobileNumber)) {
            return [false, 'mobileNumber field is required'];
        }

        $value = (string)$mobileNumber;

        if (!preg_match('/^\+?[0-9\-]+$/', $value)) {
            return [false, 'mobileNumber must contain only digits, hyphens, and an optional leading +'];
        }

        if (strpos($value, '+') !== false && strpos($value, '+') !== 0) {
            return [false, 'mobileNumber: + must appear only at the beginning'];
        }

        $digitCount = preg_match_all('/[0-9]/', $value);
        if ($digitCount < 7) {
            return [false, 'mobileNumber must have at least 7 digits'];
        }

        return [true, ''];
    }

    public static function cleanMobileForSystem(string $mobileNumber): string
    {
        $value = (string)$mobileNumber;
        $hasPlus = str_starts_with($value, '+');
        $digitsOnly = preg_replace('/[^0-9]/', '', $value);
        return $hasPlus ? '+' . $digitsOnly : $digitsOnly;
    }


    // -----------------------------
    // 🔹 NAME VALIDATION (Now supports non-Latin!)
    // -----------------------------

    /**
     * Validate person's name — now supports Arabic, Cyrillic, Chinese, Japanese, etc.
     *
     * Allows:
     * - Latin (a-z, À-ÿ)
     * - Arabic (ُالعربية)
     * - Cyrillic (Привет)
     * - CJK (汉字, ハンズ, 한글)
     * - Spaces, hyphens, apostrophes
     *
     * @param mixed $name
     * @return array [bool, message]
     */
    public static function validateName($name): array
    {
        if ($name === null || $name === '') {
            return [false, 'Name is required'];
        }

        $name = trim((string)$name);
        if ($name === '') {
            return [false, 'Name cannot be empty'];
        }

        // Unicode normalization (if available)
        if (function_exists('normalizer_normalize')) {
            $name = normalizer_normalize($name, \Normalizer::FORM_C);
            if ($name === false) {
                return [false, 'Invalid name encoding'];
            }
        }

        // Extended regex supporting:
        // - Latin (including accents)
        // - Arabic
        // - Hebrew
        // - Cyrillic
        // - Devanagari (Hindi)
        // - Greek
        // - Hangul (Korean), Hiragana, Katakana
        // - Han (Chinese, Japanese Kanji)
        // - Spaces, hyphens, apostrophes
        $pattern = '/^[\p{L}\p{M}\s\'’\-]+$/u';

        if (!preg_match($pattern, $name)) {
            return [false, 'Name contains invalid characters'];
        }

        // Prevent pure symbols or whitespace
        if (preg_match('/^[\'’\- ]+$/', $name)) {
            return [false, 'Name must contain letters'];
        }

        // Prevent repeated separators
        if (preg_match('/[\s\'’\-]{2,}/u', $name)) {
            return [false, 'Name contains repeated separators'];
        }

        $length = mb_strlen($name, 'UTF-8');
        if ($length < 2) {
            return [false, 'Name must be at least 2 characters'];
        }

        if ($length > 150) {
            return [false, 'Name cannot exceed 150 characters'];
        }

        return [true, ''];
    }

    /**
     * Clean name capitalization safely, preserving non-Latin scripts.
     * Only applies title-case logic to Latin-based names.
     */
    public static function cleanNameCase($name): ?string
    {
        if (!$name || !is_string($name)) return $name;

        $name = trim($name);
        if ($name === '') return $name;

        // Normalize curly quotes
        $name = str_replace(['’', '‘'], "'", $name);

        // Detect if it’s a non-Latin script (Arabic, Chinese, etc.)
        if (preg_match('/[\p{Arabic}\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}\p{Cyrillic}]/u', $name)) {
            return $name; // Do not modify case of non-Latin names
        }

        // For Latin-only names: fix accidental ALL CAPS or lowercase
        if (strtoupper($name) === $name && preg_match('/[A-Z]/', $name)) {
            return self::toTitleCase($name);
        }

        if (strtolower($name) === $name && strlen($name) > 1) {
            return self::toTitleCase($name);
        }

        return $name;
    }

    public static function toTitleCase($name): string
    {
        $exceptions = ['of', 'de', 'da', 'do', 'di', 'van', 'von', 'der', 'den', 'le', 'la', 'du', 'el', 'al', 'bin'];

        $parts = preg_split('/([- ])/u', $name, -1, PREG_SPLIT_DELIM_CAPTURE);
        $result = '';
        $capitalizeNext = true;

        foreach ($parts as $part) {
            if ($part === ' ' || $part === '-') {
                $result .= $part;
                $capitalizeNext = true;
                continue;
            }

            if ($capitalizeNext && !in_array(strtolower($part), $exceptions)) {
                $result .= ucfirst(strtolower($part));
            } else {
                $result .= strtolower($part);
            }

            $capitalizeNext = false;
        }

        return $result;
    }

    public static function parseNameParts($fullName): array
    {
        if (!$fullName || !is_string($fullName)) {
            return ['firstname' => null, 'otherNames' => null, 'surname' => null];
        }

        $parts = array_map('trim', array_filter(explode(' ', trim($fullName))));
        $count = count($parts);

        if ($count === 0) {
            return ['firstname' => null, 'otherNames' => null, 'surname' => null];
        }

        return [
            'firstname'  => $parts[0],
            'surname'    => $count >= 2 ? $parts[$count - 1] : null,
            'otherNames' => $count > 2 ? implode(' ', array_slice($parts, 1, $count - 2)) : null
        ];
    }


    // -----------------------------
    // 🔹 PASSWORD & COUNTRY CODE
    // -----------------------------

    public static function validatePassword($password): array
    {
        if ($password === null || $password === '') {
            return [false, 'Password is required'];
        }

        $password = (string)$password;
        $len = strlen($password);

        if ($len < 8) return [false, 'Password must be at least 8 characters long'];
        if ($len > 256) return [false, 'Password is too long'];
        if (!preg_match('/[a-z]/', $password)) return [false, 'Password must contain a lowercase letter'];
        if (!preg_match('/[A-Z]/', $password)) return [false, 'Password must contain an uppercase letter'];
        if (!preg_match('/\d/', $password)) return [false, 'Password must contain a number'];
        if (!preg_match('/[@$!%*#?&\-\_=+\.\^`~()]/', $password)) return [false, 'Password must contain a special character'];

        $common = ['password', '12345678', 'qwerty', 'abc123', 'letmein'];
        if (in_array(strtolower($password), $common, true)) {
            return [false, 'Password is too common or weak'];
        }

        return [true, ''];
    }

    public static function validateCountryCode($code): array
    {
        if (empty(trim($code))) {
            return [false, 'Country code is required'];
        }

        $clean = ltrim((string)$code, '+');
        if (!preg_match('/^\d+$/', $clean)) {
            return [false, 'Country code must contain only digits'];
        }

        $len = strlen($clean);
        if ($len < 1 || $len > 4) {
            return [false, 'Country code must be 1 to 4 digits'];
        }

        return [true, ''];
    }


    // -----------------------------
    // 🔹 ADDRESS FIELD VALIDATION
    // -----------------------------

    /**
     * Validate city name
     * @param mixed $city
     * @return array [bool, message]
     */
    public static function validateCity($city): array
    {
        if (empty($city)) {
            return [true, '']; // Optional field
        }

        $city = trim((string)$city);
        if ($city === '') {
            return [false, 'City cannot be empty'];
        }

        if (mb_strlen($city, 'UTF-8') < 2) {
            return [false, 'City name must be at least 2 characters'];
        }

        if (mb_strlen($city, 'UTF-8') > 100) {
            return [false, 'City name too long'];
        }

        return [true, ''];
    }

    /**
     * Validate state/province
     * @param mixed $state
     * @return array [bool, message]
     */
    public static function validateState($state): array
    {
        if (empty($state)) {
            return [true, '']; // Optional
        }

        $state = trim((string)$state);
        if ($state === '') {
            return [false, 'State cannot be empty'];
        }

        if (mb_strlen($state, 'UTF-8') < 2) {
            return [false, 'State name must be at least 2 characters'];
        }

        return [true, ''];
    }

    /**
     * Validate postal/zip code
     * @param mixed $postalCode
     * @return array [bool, message]
     */
    public static function validatePostalCode($postalCode): array
    {
        if (empty($postalCode)) {
            return [true, '']; // Optional
        }

        $code = trim((string)$postalCode);
        if ($code === '') {
            return [false, 'Postal code cannot be empty'];
        }

        // Allow alphanumeric, spaces, hyphens (e.g., "SW1A 1AA", "90210", "K09 4P5")
        if (!preg_match('/^[a-zA-Z0-9\s\-]+$/', $code)) {
            return [false, 'Postal code can only contain letters, numbers, spaces, and hyphens'];
        }

        if (strlen($code) < 3 || strlen($code) > 12) {
            return [false, 'Postal code must be between 3 and 12 characters'];
        }

        return [true, ''];
    }

    /**
     * Auto-resolve country text from code
     * @param string $code
     * @return string|null Resolved country name or null
     */
    public static function resolveCountryText(string $code): ?string
    {
        $result = CountryCodes::validateAndResolve('', $code, false);
        return $result['success'] ? ($result['data']['name'] ?? null) : null;
    }
}