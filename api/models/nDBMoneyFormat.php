<?php

namespace Models;

class nDBMoneyFormat
{
    
    /**
     * Currency configuration: main symbol, subunit name, exponent
     */
    private static $config = [
        // Top 50 Most Popular Global Currencies
        'USD' => ['main' => '$', 'sub' => 'cent', 'exp' => 2], // United States Dollar
        'EUR' => ['main' => '€', 'sub' => 'cent', 'exp' => 2], // Euro
        'JPY' => ['main' => '¥', 'sub' => 'sen', 'exp' => 0],  // Japanese Yen
        'GBP' => ['main' => '£', 'sub' => 'penny', 'exp' => 2], // British Pound Sterling
        'CNY' => ['main' => '¥', 'sub' => 'fen', 'exp' => 2],  // Chinese Yuan
        'AUD' => ['main' => 'A$', 'sub' => 'cent', 'exp' => 2], // Australian Dollar
        'CAD' => ['main' => 'C$', 'sub' => 'cent', 'exp' => 2], // Canadian Dollar
        'CHF' => ['main' => 'Fr', 'sub' => 'rappen', 'exp' => 2], // Swiss Franc
        'HKD' => ['main' => 'HK$', 'sub' => 'cent', 'exp' => 2], // Hong Kong Dollar
        'NZD' => ['main' => 'NZ$', 'sub' => 'cent', 'exp' => 2], // New Zealand Dollar
        'SEK' => ['main' => 'kr', 'sub' => 'öre', 'exp' => 2],  // Swedish Krona
        'KRW' => ['main' => '₩', 'sub' => 'jeon', 'exp' => 0],  // South Korean Won
        'SGD' => ['main' => 'S$', 'sub' => 'cent', 'exp' => 2], // Singapore Dollar
        'NOK' => ['main' => 'kr', 'sub' => 'øre', 'exp' => 2],  // Norwegian Krone
        'MXN' => ['main' => '$', 'sub' => 'centavo', 'exp' => 2], // Mexican Peso
        'INR' => ['main' => '₹', 'sub' => 'paisa', 'exp' => 2], // Indian Rupee
        'RUB' => ['main' => '₽', 'sub' => 'kopeck', 'exp' => 2], // Russian Ruble
        'ZAR' => ['main' => 'R', 'sub' => 'cent', 'exp' => 2],  // South African Rand
        'TRY' => ['main' => '₺', 'sub' => 'kuruş', 'exp' => 2], // Turkish Lira
        'BRL' => ['main' => 'R$', 'sub' => 'centavo', 'exp' => 2], // Brazilian Real
        'DKK' => ['main' => 'kr', 'sub' => 'øre', 'exp' => 2],  // Danish Krone
        'PLN' => ['main' => 'zł', 'sub' => 'grosz', 'exp' => 2], // Polish Złoty
        'TWD' => ['main' => 'NT$', 'sub' => 'cent', 'exp' => 2], // New Taiwan Dollar
        'THB' => ['main' => '฿', 'sub' => 'satang', 'exp' => 2], // Thai Baht
        'IDR' => ['main' => 'Rp', 'sub' => 'sen', 'exp' => 2],  // Indonesian Rupiah
        'HUF' => ['main' => 'Ft', 'sub' => 'fillér', 'exp' => 2], // Hungarian Forint
        'CZK' => ['main' => 'Kč', 'sub' => 'haléř', 'exp' => 2], // Czech Koruna
        'ILS' => ['main' => '₪', 'sub' => 'agora', 'exp' => 2], // Israeli New Shekel
        'CLP' => ['main' => '$', 'sub' => 'centavo', 'exp' => 0], // Chilean Peso
        'PHP' => ['main' => '₱', 'sub' => 'sentimo', 'exp' => 2], // Philippine Peso
        'AED' => ['main' => 'د.إ', 'sub' => 'fils', 'exp' => 2], // UAE Dirham
        'COP' => ['main' => '$', 'sub' => 'centavo', 'exp' => 2], // Colombian Peso
        'SAR' => ['main' => 'ر.س', 'sub' => 'halala', 'exp' => 2], // Saudi Riyal
        'MYR' => ['main' => 'RM', 'sub' => 'sen', 'exp' => 2],  // Malaysian Ringgit
        'RON' => ['main' => 'lei', 'sub' => 'bani', 'exp' => 2], // Romanian Leu
        'PEN' => ['main' => 'S/', 'sub' => 'céntimo', 'exp' => 2], // Peruvian Sol
        'VND' => ['main' => '₫', 'sub' => 'hào', 'exp' => 0],   // Vietnamese Đồng
        'KWD' => ['main' => 'د.ك', 'sub' => 'fils', 'exp' => 3], // Kuwaiti Dinar
        'BGN' => ['main' => 'лв', 'sub' => 'stotinka', 'exp' => 2], // Bulgarian Lev
        'ARS' => ['main' => '$', 'sub' => 'centavo', 'exp' => 2], // Argentine Peso
        'HRK' => ['main' => 'kn', 'sub' => 'lipa', 'exp' => 2],  // Croatian Kuna
        'QAR' => ['main' => 'ر.ق', 'sub' => 'dirham', 'exp' => 2], // Qatari Riyal
        'IQD' => ['main' => 'ع.د', 'sub' => 'fils', 'exp' => 3], // Iraqi Dinar
        'EGP' => ['main' => 'ج.م', 'sub' => 'piastre', 'exp' => 2], // Egyptian Pound
        'MAD' => ['main' => 'د.م.', 'sub' => 'centime', 'exp' => 2], // Moroccan Dirham
        'DZD' => ['main' => 'د.ج', 'sub' => 'santeem', 'exp' => 2], // Algerian Dinar
        'NGN' => ['main' => '₦', 'sub' => 'kobo', 'exp' => 2],  // Nigerian Naira
        'UAH' => ['main' => '₴', 'sub' => 'kopiyka', 'exp' => 2], // Ukrainian Hryvnia

        // Additional Top 20 Most Popular Currencies in Africa
        'XOF' => ['main' => 'CFA', 'sub' => 'centime', 'exp' => 2], // West African CFA Franc
        'XAF' => ['main' => 'FCFA', 'sub' => 'centime', 'exp' => 2], // Central African CFA Franc
        'GHS' => ['main' => 'GH₵', 'sub' => 'pesewa', 'exp' => 2], // Ghanaian Cedi
        'KES' => ['main' => 'KSh', 'sub' => 'cent', 'exp' => 2],   // Kenyan Shilling
        'ETB' => ['main' => 'Br', 'sub' => 'santim', 'exp' => 2],  // Ethiopian Birr
        'TZS' => ['main' => 'TSh', 'sub' => 'senti', 'exp' => 2],  // Tanzanian Shilling
        'UGX' => ['main' => 'USh', 'sub' => 'cent', 'exp' => 0],   // Ugandan Shilling
        'MZN' => ['main' => 'MT', 'sub' => 'centavo', 'exp' => 2], // Mozambican Metical
        'MWK' => ['main' => 'MK', 'sub' => 'tambala', 'exp' => 2], // Malawian Kwacha
        'ZMW' => ['main' => 'ZK', 'sub' => 'ngwee', 'exp' => 2],   // Zambian Kwacha
        'RWF' => ['main' => 'FRw', 'sub' => 'centime', 'exp' => 0], // Rwandan Franc
        'BIF' => ['main' => 'FBu', 'sub' => 'centime', 'exp' => 0], // Burundian Franc
        'XPF' => ['main' => '₣', 'sub' => 'centime', 'exp' => 0],  // CFP Franc
        'SDG' => ['main' => 'ج.س.', 'sub' => 'piastre', 'exp' => 2], // Sudanese Pound
        'LYD' => ['main' => 'ل.د', 'sub' => 'dirham', 'exp' => 3], // Libyan Dinar
        'TND' => ['main' => 'د.ت', 'sub' => 'millime', 'exp' => 3], // Tunisian Dinar
        'MUR' => ['main' => '₨', 'sub' => 'cent', 'exp' => 2],     // Mauritian Rupee
        'SCR' => ['main' => '₨', 'sub' => 'cent', 'exp' => 2],     // Seychellois Rupee
        'GMD' => ['main' => 'D', 'sub' => 'butut', 'exp' => 2],    // Gambian Dalasi
        'SLL' => ['main' => 'Le', 'sub' => 'cent', 'exp' => 2],    // Sierra Leonean Leone

        // Top 10 Most Popular Currencies in the Middle East
        // (Some like AED, SAR, KWD, QAR, IQD, ILS, EGP are already in top 50, so not repeated here)
        'OMR' => ['main' => 'ر.ع.', 'sub' => 'baisa', 'exp' => 3], // Omani Rial
        'BHD' => ['main' => 'د.ب', 'sub' => 'fils', 'exp' => 3],   // Bahraini Dinar
        'JOD' => ['main' => 'د.أ', 'sub' => 'piastre', 'exp' => 3], // Jordanian Dinar
        'LBP' => ['main' => 'ل.ل', 'sub' => 'piastre', 'exp' => 2], // Lebanese Pound
        'YER' => ['main' => '﷼', 'sub' => 'fils', 'exp' => 2],     // Yemeni Rial
        'SYP' => ['main' => '£S', 'sub' => 'piastre', 'exp' => 2],  // Syrian Pound
        'IRR' => ['main' => '﷼', 'sub' => '', 'exp' => 0],    // Iranian Rial (typically used without subunits)
        'AFN' => ['main' => '؋', 'sub' => 'pul', 'exp' => 2],       // Afghan Afghani
    ];

    public static function getConfig(): array
    {
        return self::$config;
    }

    /**
     * Convert an amount to DB-ready integer (×1000 of main unit)
     * 
     * Input can be:
     * - 'unit':   12.34 (main currency unit)
     * - 'subunit': 1234 (e.g., cents, kobo)
     * 
     * Internally rounds to nearest 0.001 (thousandth) to avoid floating bias.
     * Throws exceptions on invalid input.
     *
     * @param float|int|string $amount
     * @param string $currency ISO 4217 (e.g., 'USD', 'NGN')
     * @param string $inputFormat 'unit' or 'subunit'
     * @return int (value × 1000, stored as BIGINT)
     * @throws InvalidArgumentException
     * @throws OverflowException
     */
    public static function toDB($amount, $currency, $inputFormat = 'unit')
    {
        // Validate currency
        if (!isset(self::$config[$currency])) {
            throw new \InvalidArgumentException("Unsupported currency: $currency");
        }

        $exp = self::$config[$currency]['exp']; // e.g., 2 for USD

        $valueInMainUnit = 0.0;

        if ($inputFormat === 'unit') {
            // Input is like 12.345 (main unit)
            $str = trim((string)$amount);

            if (!preg_match('/^-?\d+(\.\d+)?$/', $str)) {
                throw new \InvalidArgumentException("Invalid amount format: $str");
            }

            $valueInMainUnit = (float)$str;

        } elseif ($inputFormat === 'subunit') {
            // Input is in subunits: 1234 cents = 12.34 USD
            if (!is_numeric($amount)) {
                throw new \InvalidArgumentException("Invalid subunit amount: $amount");
            }

            $subunitValue = (int)$amount;
            $valueInMainUnit = $subunitValue / (10 ** $exp);

        } else {
            throw new \InvalidArgumentException("Invalid inputFormat: $inputFormat. Use 'unit' or 'subunit'");
        }

        // Round to nearest 0.001 (thousandth) to avoid floating-point drift
        // This ensures we don't lose value via truncation
        $roundedToThousandth = round($valueInMainUnit, 3);

        // Convert to ×1000 (thousandths of main unit)
        $thousandths = (int)round($roundedToThousandth * 1000);

        // Prevent overflow for BIGINT SIGNED (max: 9,223,372,036,854,775,807)
        // But we're storing ×1000, so max meaningful value is ~9 trillion
        if ($thousandths > 9223372036854775807 || $thousandths < -9223372036854775808) {
            throw new \OverflowException("Amount too large to store in BIGINT: $thousandths");
        }

        return $thousandths;
    }

    /**
     * Format DB-stored amount (×1000) for display
     * Uses currency's native exponent
     */
    public static function fromDB($dbValue, $currency, $format = 'unit', $withSymbol = false)
    {
        if (!isset(self::$config[$currency])) {
            throw new \InvalidArgumentException("Unsupported currency: $currency");
        }
                
        $curr = self::$config[$currency] ?? self::$config['NGN'];
        $exp  = $curr['exp'];
        $mainSymbol = $curr['main'];
        $subunitName = $curr['sub'];

        $isNegative = $dbValue < 0;
        $absValue = abs($dbValue);

        // Handle zero explicitly
        if ($absValue === 0) {
            if ($format === 'subunit') {
                $formatted = '0';
                if ($withSymbol && !empty($subunitName)) {
                    $formatted .= ' ' . $subunitName;
                }
                return $formatted;
            }
            
            // Format as main unit
            $formatted = $exp === 0 ? '0' : '0.' . str_repeat('0', $exp);
            if ($withSymbol) {
                $formatted = $mainSymbol . $formatted;
            }
            return $formatted;
        }

        if ($format === 'subunit') {
            $scaleDown = 3 - $exp;
            $value = $scaleDown > 0 
                ? (int)($absValue / (10 ** $scaleDown)) 
                : $absValue * (10 ** (-$scaleDown));

            $formatted = (string)$value;
            if ($withSymbol && $subunitName) {
                $formatted = $formatted . ' ' . $subunitName;
            }
            return $isNegative ? '-' . $formatted : $formatted;
        }

        // Convert to main unit with proper decimal handling
        $mainUnits = $absValue / 1000; // Convert from ×1000 to actual amount
        
        // Round to the currency's decimal places
        $rounded = round($mainUnits, $exp);
        
        // Format with proper decimal places
        if ($exp === 0) {
            $formatted = (string)(int)$rounded;
        } else {
            $formatted = number_format($rounded, $exp, '.', '');
        }

        if ($withSymbol) {
            $formatted = $mainSymbol . $formatted;
        }

        return $isNegative ? '-' . $formatted : $formatted;
    }
}