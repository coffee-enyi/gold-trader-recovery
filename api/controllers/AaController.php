<?php

namespace Controllers;

class AaController extends \Phalcon\Mvc\Controller
{
    
    protected $responseService;
    protected $jwtService;
    protected $request;
    protected $priceService;
    protected $assetService;
    protected $deliveryService;
    protected $holdingService;
    protected $addressService;
    protected $userService;
    protected $walletService;
    

    public function onConstruct()
    {
        $this->responseService = $this->di->getShared('responseService');
        $this->jwtService      = $this->di->getShared('jwtService');
        $this->request         = $this->di->getShared('request');
        $this->priceService    = $this->di->getShared('priceService');
        $this->assetService    = $this->di->getShared('assetService');
        $this->deliveryService = $this->di->getShared('deliveryService');
        $this->holdingService  = $this->di->getShared('holdingService');
        $this->addressService  = $this->di->getShared('addressService');
        $this->userService     = $this->di->getShared('userService');
        //$this->fundingService  = $this->di->getShared('fundingService');
        $this->walletService   = $this->di->getShared('walletService');
    }
	
	public function je($val){ return json_encode($val); }
	 
	public function jd($val){ return json_decode($val, true); }

    public function nowtime()
	{
		return date('Y-m-d H:i:s');
	}

    public function randno($digits = 4) {
        $digits = empty($digits) ? 4 : (int)$digits;
        if ($digits <= 0) return '';
        if ($digits == 1) return strval(random_int(0, 9));
        $min = (int)str_pad('1', $digits, '0', STR_PAD_RIGHT);
        $max = (int)str_pad('9', $digits, '9', STR_PAD_RIGHT);
        return strval(random_int($min, $max));
    }

    /**
     * Validate a person's name with security and usability in mind.
     *
     * Checks that the name:
     * - Is provided and not empty (after trimming)
     * - Contains only allowed characters: ASCII and common Latin-1 letters (a-z, A-Z, À-ÿ),
     *   spaces, hyphens, and apostrophes (including curly ’)
     * - Is between 2 and 100 characters long
     * - Does not consist only of symbols (e.g. "---" or "''")
     * - Does not contain repeated separators (e.g. "  ", "--", "' '")
     *
     * Designed for international usability while blocking non-name input.
     * Supports common accented names like "José", "Müller", "O’Connor", "Søren", etc.
     *
     * Does NOT support non-Latin scripts (e.g. Arabic, Cyrillic, Chinese) — these will fail validation.
     * Consider relaxing rules if global name support is required.
     *
     * @param mixed $name The input to validate (usually string, but any type accepted)
     *
     * @return array [bool $isValid, string $message]
     *               - `true, ''` if valid
     *               - `false, 'reason'` if invalid
     *
     * @example
     *   validateName("John Doe")    → [true, ""]
     *   validateName("José María")  → [true, ""]
     *   validateName("O’Connor")    → [true, ""]
     *   validateName("Müller")      → [true, ""]
     *   validateName("123")         → [false, "Name can only contain letters..."]
     *   validateName("A")           → [false, "Name must be at least 2 characters"]
     *   validateName("")            → [false, "Name is required"]
     *
     * @note This validator uses UTF-8 mode (/u) and allows extended Latin characters (À-ÿ).
     *       It assumes basic normalization (e.g., via Normalizer::normalize) has been applied
     *       if dealing with complex Unicode compositions.
     *
     * @since 1.0
     */
    protected function validateName($name)
    {
        if ($name === null || $name === '') {
            return [false, 'Name is required'];
        }

        $name = trim($name);
        if ($name === '') {
            return [false, 'Name cannot be empty'];
        }

        // Optional: Unicode normalization (if ext/intl installed)
        if (function_exists('normalizer_normalize')) {
            $name = normalizer_normalize($name, \Normalizer::FORM_C);
            if ($name === false) {
                return [false, 'Invalid name encoding'];
            }
        }

        // Allow: English letters, common accents, spaces, hyphens, apostrophes
        // Covers: José, Müller, O’Connor, François, Søren, etc.
        if (!preg_match('/^[a-zA-ZÀ-ÿ\s\-\'’]+$/u', $name)) {
            return [false, 'Name can only contain letters, spaces, hyphens, and apostrophes'];
        }

        // Prevent excessive whitespace or separators
        if (preg_match('/[\s\-\'’]{2,}/', $name)) {
            return [false, 'Name contains invalid repeated spaces or symbols'];
        }

        $length = strlen($name);
        if ($length < 2) {
            return [false, 'Name must be at least 2 characters'];
        }

        if ($length > 100) {
            return [false, 'Name cannot exceed 100 characters'];
        }

        // Prevent pure separators
        if (preg_match('/^[\'’\-]+$/u', $name)) {
            return [false, 'Name must contain letters'];
        }

        return [true, ''];
    }

    /**
     * Split a full name into firstname, otherNames, and surname using strict positional rules.
     *
     * Rules:
     * - First part  → firstname
     * - Last part   → surname
     * - All middle parts → otherNames (joined by space)
     *
     * Safe for 1 to N name parts. Designed for fallback parsing when structured input is missing.
     *
     * @param string|null $fullName The full name to split (e.g., "Umar James Bana Musa")
     *
     * @return array{
     *   firstname: string|null,
     *   otherNames: string|null,
     *   surname: string|null
     * }
     *         Returns array with cleaned firstname, otherNames, and surname (any can be null)
     *
     * @example
     *   parseNameParts("Umar") → ['firstname'=>'Umar', 'otherNames'=>null, 'surname'=>null]
     *   parseNameParts("Umar Musa") → ['firstname'=>'Umar', 'otherNames'=>null, 'surname'=>'Musa']
     *   parseNameParts("Umar James Bana Musa") → ['firstname'=>'Umar', 'otherNames'=>'James Bana', 'surname'=>'Musa']
     *   parseNameParts("A B C D E F") → first='A', other='B C D E', last='F'
     */
    protected function parseNameParts($fullName)
    {
        // Normalize input
        if (!$fullName || !is_string($fullName)) {
            return [
                'firstname'  => null,
                'otherNames' => null,
                'surname'    => null
            ];
        }

        // Split and clean
        $parts = array_map('trim', array_filter(explode(' ', trim($fullName))));
        $count = count($parts);

        if ($count === 0) {
            return [
                'firstname'  => null,
                'otherNames' => null,
                'surname'    => null
            ];
        }

        $firstname  = $parts[0];
        $surname    = $count >= 2 ? $parts[$count - 1] : null;
        $otherNames = $count > 2 ? implode(' ', array_slice($parts, 1, $count - 2)) : null;

        return [
            'firstname'  => $firstname,
            'otherNames' => $otherNames,
            'surname'    => $surname
        ];
    }

    /**
     * Validate password: length, complexity, no common passwords
     * @param mixed $password
     * @return array [bool $isValid, string $message]
     */
    protected function validatePassword($password)
    {
        if ($password === null || $password === '') {
            return [false, 'Password is required'];
        }

        $password = (string)$password;

        $length = strlen($password);
        if ($length < 8) {
            return [false, 'Password must be at least 8 characters long'];
        }

        if ($length > 256) {
            return [false, 'Password is too long'];
        }

        // At least one lowercase letter
        if (!preg_match('/[a-z]/', $password)) {
            return [false, 'Password must contain at least one lowercase letter'];
        }

        // At least one uppercase letter
        if (!preg_match('/[A-Z]/', $password)) {
            return [false, 'Password must contain at least one uppercase letter'];
        }

        // At least one digit
        if (!preg_match('/\d/', $password)) {
            return [false, 'Password must contain at least one number'];
        }

        // At least one special character
        if (!preg_match('/[@$!%*#?&\-\_=+\.\^`~()]/', $password)) {
            return [false, 'Password must contain at least one special character (@, !, #, etc.)'];
        }

        // Optional: block common passwords (simple list)
        $commonPasswords = [
            'password', '12345678', 'qwerty', 'abc123', 'password123', 'letmein'
        ];
        if (in_array(strtolower($password), $commonPasswords)) {
            return [false, 'Password is too common or weak'];
        }

        return [true, ''];
    }

    /**
     * Validate email format
     * @param mixed $email
     * @return array [bool success, string message]
     */
    public static function validateEmail($email): array
    {
        if (empty($email)) {
            return [false, 'email field is required'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [false, 'email must be a valid email address'];
        }

        return [true, ''];
    }

    /**
     * Validate country code: E.164 format, starts with + or number, valid length
     * @param mixed $countryCode
     * @return array [bool $isValid, string $message]
     */
    protected function validateCountryCode($countryCode)
    {
        // if ($countryCode === null || $countryCode === '') {
        //     return [false, 'Country code is required'];
        // }
        if (empty(trim($countryCode))) {
            return [false, 'Country code is required'];
        }

        $countryCode = trim((string)$countryCode);

        if ($countryCode === '') {
            return [false, 'Country code cannot be empty'];
        }

        // Remove '+' if present
        $clean = ltrim($countryCode, '+');

        // Must be digits only
        if (!preg_match('/^\d+$/', $clean)) {
            return [false, 'Country code must contain only digits'];
        }

        // Length: 1 to 4 digits (most are 1-3, but some special like 249 exist)
        $len = strlen($clean);
        if ($len < 1 || $len > 4) {
            return [false, 'Country code must be 1 to 4 digits long'];
        }

        // Optional: allowlist known codes (e.g., Middle East +971, +974, etc.)
        $allowedPrefixes = ['971', '974', '973', '966', '965', '968', '961', '962']; // GCC + Levant
        if (substr($clean, 0, 3) === '971' || in_array(substr($clean, 0, 3), $allowedPrefixes)) {
            // Pass
        } else {
            // Optional: if you want to restrict to region
            // return [false, 'Country code not supported'];
        }

        return [true, ''];
    }

    /**
     * Validate mobile number for Middle East (min 7 digits, numeric)
     * @param mixed $mobileNumber
     * @return array [bool success, string message]
     */
    public static function validateMobileMiddleEast($mobileNumber): array
    {
        if (empty($mobileNumber)) {
            return [false, 'mobileNumber field is required'];
        }

        $value = (string)$mobileNumber;

        // Must match: optional + at start, then digits and hyphens only
        if (!preg_match('/^\+?[0-9\-]+$/', $value)) {
            return [false, 'mobileNumber must contain only digits, hyphens, and an optional leading +'];
        }

        // If + is present, it must be at the beginning
        if (strpos($value, '+') !== false && strpos($value, '+') !== 0) {
            return [false, 'mobileNumber: + must appear only at the beginning'];
        }

        // At least 7 digits (after removing non-digit chars)
        $digitCount = preg_match_all('/[0-9]/', $value);
        if ($digitCount < 7) {
            return [false, 'mobileNumber must have at least 7 digits'];
        }

        return [true, ''];
    }

    /**
     * Clean and normalize mobile number to standard format
     * Removes hyphens, ensures + is at start if present, returns clean string
     * @param string $mobileNumber
     * @return string Cleaned number (e.g. +971501234567)
     */
    public static function cleanMobileForSystem(string $mobileNumber): string
    {
        $original = $mobileNumber;
        $value = (string)$mobileNumber;

        // Extract whether there was a leading +
        $hasPlus = str_starts_with($value, '+');

        // Remove all non-digit characters
        $digitsOnly = preg_replace('/[^0-9]/', '', $value);

        // Rebuild: add + at start if it was there originally
        $cleaned = $hasPlus ? '+' . $digitsOnly : $digitsOnly;

        return $cleaned;
    }

    /**
     * Convert a string to title case with smart handling of name particles.
     * Preserves lowercase for common prefixes like 'van', 'de', 'di', 'O', 'Mc', etc.
     * Handles spaces and hyphens correctly.
     *
     * Example:
     *   "van der berg" → "van der Berg"
     *   "mcconnor"     → "Mcconnor" (not perfect, but better than all caps)
     *   "al-farouq"    → "Al-farouq"
     *
     * Note: Not perfect for all global names, but improves common cases.
     * Does NOT handle compound surnames like "O'Connor" perfectly — use with care.
     *
     * @param string $name Input name string (assumed non-empty)
     * @return string Name converted to title case with particle awareness
     */
    public static function toTitleCase($name)
    {
        $exceptions = [
            'of', 'de', 'da', 'do', 'di', 'van', 'von', 'der', 'den', 'le', 'la', 'du', 'el', 'al', 'bin'
        ];

        // Split by spaces and hyphens (preserve delimiters)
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

    /**
     * Clean and standardize the capitalization of a person's name.
     * Automatically corrects common input issues like ALL CAPS or all lowercase,
     * while preserving intentional mixed-case formatting (e.g. "McDonald", "O'Conner").
     *
     * Applies smart title casing only when needed:
     * - Converts "JOHN DOE" → "John Doe"
     * - Converts "john doe" → "John Doe"
     * - Leaves "Mary GAYE" or "Jean-Luc" unchanged (assumes intentional formatting)
     *
     * Also normalizes curly quotes (’) to straight quotes (') for consistency,
     * improving handling of names like "O’Connor" → "O'Connor".
     *
     * Returns null if input is null, trimmed string otherwise.
     *
     * @param string|null $name The raw name input (e.g., from form submission)
     * @return string|null Cleaned name with standardized casing, or null if input was null
     *
     * @example
     *   cleanNameCase("ALI AHMED")     → "Ali Ahmed"
     *   cleanNameCase("ali ahmed")     → "Ali Ahmed"
     *   cleanNameCase("van der waal")  → "van der Waal"
     *   cleanNameCase("MCDOUGALL")     → "Mcdougall" (see note)
     *   cleanNameCase("O’CONNOR")      → "O'Connor"
     *   cleanNameCase("Mary GAYE")     → "Mary GAYE" (preserved)
     *
     * @note This function does not perfectly handle all name prefixes like "Mc", "Mac", or "O'"
     *       in complex cases. Consider enhancing with prefix-aware logic if needed.
     *       However, it prevents the most common UX issue: accidental all-caps typing.
     * 
     * @since 1.0
     */
    public static function cleanNameCase($name)
    {
        if (!$name || !is_string($name)) return $name;

        $name = trim($name);
        if ($name === '') return $name;

        // Normalize curly quotes to straight ones
        $name = str_replace(['’', '‘'], "'", $name);

        // If it's ALL UPPERCASE — very likely accidental (e.g. CapsLock)
        if (strtoupper($name) === $name) {
            return self::toTitleCase($name);
        }

        // If it's all lowercase AND longer than 1 letter, maybe they just typed fast
        if (strtolower($name) === $name && strlen($name) > 1) {
            return self::toTitleCase($name);
        }

        // Otherwise, trust the user's input — they tried to format it
        return $name;
    }

    // protected function validatePassword(string $password): array
    // {
    //     if (strlen($password) < 8) {
    //         return [false, 'Password must be at least 8 characters'];
    //     }
    //     if (!preg_match('/[A-Z]/', $password)) {
    //         return [false, 'Password must contain an uppercase letter'];
    //     }
    //     if (!preg_match('/[a-z]/', $password)) {
    //         return [false, 'Password must contain a lowercase letter'];
    //     }
    //     if (!preg_match('/[0-9]/', $password)) {
    //         return [false, 'Password must contain a number'];
    //     }
    //     if (!preg_match('/[^A-Za-z0-9]/', $password)) {
    //         return [false, 'Password must contain a special character'];
    //     }
    //     return [true, ''];
    // }
}