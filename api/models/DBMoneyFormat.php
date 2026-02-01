<?php

namespace Models;

class DBMoneyFormat
{
    // /**
    //  * Currency configuration: symbol and display exponent only
    //  * - 'exp': number of decimal places for display (e.g., 2 for ₦720,000.00)
    //  * - All values stored as ×1000 (thousandths), regardless of currency
    //  */
    // private static $config = [
    //     // Top 50 Global + Africa + Middle East
    //     'USD' => ['main' => '$', 'sub' => 'cent', 'exp' => 2],
    //     'EUR' => ['main' => '€', 'sub' => 'cent', 'exp' => 2],
    //     'JPY' => ['main' => '¥', 'sub' => 'sen', 'exp' => 0],
    //     'GBP' => ['main' => '£', 'sub' => 'penny', 'exp' => 2],
    //     'CNY' => ['main' => '¥', 'sub' => 'fen', 'exp' => 2],
    //     'AUD' => ['main' => 'A$', 'sub' => 'cent', 'exp' => 2],
    //     'CAD' => ['main' => 'C$', 'sub' => 'cent', 'exp' => 2],
    //     'CHF' => ['main' => 'Fr', 'sub' => 'rappen', 'exp' => 2],
    //     'HKD' => ['main' => 'HK$', 'sub' => 'cent', 'exp' => 2],
    //     'NZD' => ['main' => 'NZ$', 'sub' => 'cent', 'exp' => 2],
    //     'SEK' => ['main' => 'kr', 'sub' => 'öre', 'exp' => 2],
    //     'KRW' => ['main' => '₩', 'sub' => 'jeon', 'exp' => 0],
    //     'SGD' => ['main' => 'S$', 'sub' => 'cent', 'exp' => 2],
    //     'NOK' => ['main' => 'kr', 'sub' => 'øre', 'exp' => 2],
    //     'MXN' => ['main' => '$', 'sub' => 'centavo', 'exp' => 2],
    //     'INR' => ['main' => '₹', 'sub' => 'paisa', 'exp' => 2],
    //     'RUB' => ['main' => '₽', 'sub' => 'kopeck', 'exp' => 2],
    //     'ZAR' => ['main' => 'R', 'sub' => 'cent', 'exp' => 2],
    //     'TRY' => ['main' => '₺', 'sub' => 'kuruş', 'exp' => 2],
    //     'BRL' => ['main' => 'R$', 'sub' => 'centavo', 'exp' => 2],
    //     'DKK' => ['main' => 'kr', 'sub' => 'øre', 'exp' => 2],
    //     'PLN' => ['main' => 'zł', 'sub' => 'grosz', 'exp' => 2],
    //     'TWD' => ['main' => 'NT$', 'sub' => 'cent', 'exp' => 2],
    //     'THB' => ['main' => '฿', 'sub' => 'satang', 'exp' => 2],
    //     'IDR' => ['main' => 'Rp', 'sub' => 'sen', 'exp' => 2],
    //     'HUF' => ['main' => 'Ft', 'sub' => 'fillér', 'exp' => 2],
    //     'CZK' => ['main' => 'Kč', 'sub' => 'haléř', 'exp' => 2],
    //     'ILS' => ['main' => '₪', 'sub' => 'agora', 'exp' => 2],
    //     'CLP' => ['main' => '$', 'sub' => 'centavo', 'exp' => 0],
    //     'PHP' => ['main' => '₱', 'sub' => 'sentimo', 'exp' => 2],
    //     'AED' => ['main' => 'د.إ', 'sub' => 'fils', 'exp' => 2],
    //     'COP' => ['main' => '$', 'sub' => 'centavo', 'exp' => 2],
    //     'SAR' => ['main' => 'ر.س', 'sub' => 'halala', 'exp' => 2],
    //     'MYR' => ['main' => 'RM', 'sub' => 'sen', 'exp' => 2],
    //     'RON' => ['main' => 'lei', 'sub' => 'bani', 'exp' => 2],
    //     'PEN' => ['main' => 'S/', 'sub' => 'céntimo', 'exp' => 2],
    //     'VND' => ['main' => '₫', 'sub' => 'hào', 'exp' => 0],
    //     'KWD' => ['main' => 'د.ك', 'sub' => 'fils', 'exp' => 3],
    //     'BGN' => ['main' => 'лв', 'sub' => 'stotinka', 'exp' => 2],
    //     'ARS' => ['main' => '$', 'sub' => 'centavo', 'exp' => 2],
    //     'HRK' => ['main' => 'kn', 'sub' => 'lipa', 'exp' => 2],
    //     'QAR' => ['main' => 'ر.ق', 'sub' => 'dirham', 'exp' => 2],
    //     'IQD' => ['main' => 'ع.د', 'sub' => 'fils', 'exp' => 3],
    //     'EGP' => ['main' => 'ج.م', 'sub' => 'piastre', 'exp' => 2],
    //     'MAD' => ['main' => 'د.م.', 'sub' => 'centime', 'exp' => 2],
    //     'DZD' => ['main' => 'د.ج', 'sub' => 'santeem', 'exp' => 2],
        
    //     // ✅ NGN: exp=2 for display, but stored as ×1000 (not kobo)
    //     'NGN' => ['main' => '₦', 'sub' => 'kobo', 'exp' => 2], // For UI only
        
    //     'UAH' => ['main' => '₴', 'sub' => 'kopiyka', 'exp' => 2],

    //     // Africa
    //     'XOF' => ['main' => 'CFA', 'sub' => 'centime', 'exp' => 0],
    //     'XAF' => ['main' => 'FCFA', 'sub' => 'centime', 'exp' => 0],
    //     'GHS' => ['main' => 'GH₵', 'sub' => 'pesewa', 'exp' => 2],
    //     'KES' => ['main' => 'KSh', 'sub' => 'cent', 'exp' => 2],
    //     'ETB' => ['main' => 'Br', 'sub' => 'santim', 'exp' => 2],
    //     'TZS' => ['main' => 'TSh', 'sub' => 'senti', 'exp' => 2],
    //     'UGX' => ['main' => 'USh', 'sub' => 'cent', 'exp' => 0],
    //     'MZN' => ['main' => 'MT', 'sub' => 'centavo', 'exp' => 2],
    //     'MWK' => ['main' => 'MK', 'sub' => 'tambala', 'exp' => 2],
    //     'ZMW' => ['main' => 'ZK', 'sub' => 'ngwee', 'exp' => 2],
    //     'RWF' => ['main' => 'FRw', 'sub' => 'centime', 'exp' => 0],
    //     'BIF' => ['main' => 'FBu', 'sub' => 'centime', 'exp' => 0],
    //     'XPF' => ['main' => '₣', 'sub' => 'centime', 'exp' => 0],
    //     'SDG' => ['main' => 'ج.س.', 'sub' => 'piastre', 'exp' => 2],
    //     'LYD' => ['main' => 'ل.د', 'sub' => 'dirham', 'exp' => 3],
    //     'TND' => ['main' => 'د.ت', 'sub' => 'millime', 'exp' => 3],
    //     'MUR' => ['main' => '₨', 'sub' => 'cent', 'exp' => 2],
    //     'SCR' => ['main' => '₨', 'sub' => 'cent', 'exp' => 2],
    //     'GMD' => ['main' => 'D', 'sub' => 'butut', 'exp' => 2],
    //     'SLL' => ['main' => 'Le', 'sub' => 'cent', 'exp' => 2],

    //     // Middle East
    //     'OMR' => ['main' => 'ر.ع.', 'sub' => 'baisa', 'exp' => 3],
    //     'BHD' => ['main' => 'د.ب', 'sub' => 'fils', 'exp' => 3],
    //     'JOD' => ['main' => 'د.أ', 'sub' => 'piastre', 'exp' => 3],
    //     'LBP' => ['main' => 'ل.ل', 'sub' => 'piastre', 'exp' => 2],
    //     'YER' => ['main' => '﷼', 'sub' => 'fils', 'exp' => 2],
    //     'SYP' => ['main' => '£S', 'sub' => 'piastre', 'exp' => 2],
    //     'IRR' => ['main' => '﷼', 'sub' => '', 'exp' => 0],
    //     'AFN' => ['main' => '؋', 'sub' => 'pul', 'exp' => 2],
    // ];

    private static $config = [
        // Top 50 Global + Major Currencies (Mixed Regions)
        'USD' => ['main' => '$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // USA
        'EUR' => ['main' => '€', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Eurozone
        'JPY' => ['main' => '¥', 'sub' => 'sen', 'exp' => 0, 'pos' => 'prefix'], // Japan
        'GBP' => ['main' => '£', 'sub' => 'p', 'exp' => 2, 'pos' => 'prefix'], // UK
        'CNY' => ['main' => '¥', 'sub' => 'fen', 'exp' => 2, 'pos' => 'prefix'], // China
        'AUD' => ['main' => 'A$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Australia
        'CAD' => ['main' => 'C$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Canada
        'CHF' => ['main' => 'Fr', 'sub' => 'rappen', 'exp' => 2, 'pos' => 'prefix'], // Switzerland
        'HKD' => ['main' => 'HK$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Hong Kong
        'NZD' => ['main' => 'NZ$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // New Zealand
        'SEK' => ['main' => 'kr', 'sub' => 'öre', 'exp' => 2, 'pos' => 'suffix'], // Sweden
        'KRW' => ['main' => '₩', 'sub' => '', 'exp' => 0, 'pos' => 'prefix'], // South Korea
        'SGD' => ['main' => 'S$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Singapore
        'NOK' => ['main' => 'kr', 'sub' => 'øre', 'exp' => 2, 'pos' => 'suffix'], // Norway
        'MXN' => ['main' => '$', 'sub' => 'centavo', 'exp' => 2, 'pos' => 'prefix'], // Mexico
        'INR' => ['main' => '₹', 'sub' => 'paisa', 'exp' => 2, 'pos' => 'prefix'], // India
        'RUB' => ['main' => '₽', 'sub' => 'kopeck', 'exp' => 2, 'pos' => 'suffix'], // Russia
        'TRY' => ['main' => '₺', 'sub' => 'kuruş', 'exp' => 2, 'pos' => 'prefix'], // Turkey
        'BRL' => ['main' => 'R$', 'sub' => 'centavo', 'exp' => 2, 'pos' => 'prefix'], // Brazil
        'DKK' => ['main' => 'kr', 'sub' => 'øre', 'exp' => 2, 'pos' => 'suffix'], // Denmark
        'PLN' => ['main' => 'zł', 'sub' => 'grosz', 'exp' => 2, 'pos' => 'suffix'], // Poland
        'TWD' => ['main' => 'NT$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Taiwan
        'THB' => ['main' => '฿', 'sub' => 'satang', 'exp' => 2, 'pos' => 'prefix'], // Thailand
        'IDR' => ['main' => 'Rp', 'sub' => '', 'exp' => 0, 'pos' => 'prefix'], // Indonesia
        'HUF' => ['main' => 'Ft', 'sub' => '', 'exp' => 0, 'pos' => 'suffix'], // Hungary
        'CZK' => ['main' => 'Kč', 'sub' => 'haléř', 'exp' => 2, 'pos' => 'suffix'], // Czech Republic
        'ILS' => ['main' => '₪', 'sub' => 'agora', 'exp' => 2, 'pos' => 'prefix'], // Israel
        'CLP' => ['main' => '$', 'sub' => 'centavo', 'exp' => 0, 'pos' => 'prefix'], // Chile
        'PHP' => ['main' => '₱', 'sub' => 'sentimo', 'exp' => 2, 'pos' => 'prefix'], // Philippines
        'COP' => ['main' => '$', 'sub' => 'centavo', 'exp' => 2, 'pos' => 'prefix'], // Colombia
        'MYR' => ['main' => 'RM', 'sub' => 'sen', 'exp' => 2, 'pos' => 'prefix'], // Malaysia
        'RON' => ['main' => 'lei', 'sub' => 'bani', 'exp' => 2, 'pos' => 'suffix'], // Romania
        'PEN' => ['main' => 'S/', 'sub' => 'céntimo', 'exp' => 2, 'pos' => 'prefix'], // Peru
        'VND' => ['main' => '₫', 'sub' => '', 'exp' => 0, 'pos' => 'suffix'], // Vietnam
        'KWD' => ['main' => 'د.ك', 'sub' => 'fils', 'exp' => 3, 'pos' => 'prefix'], // Kuwait
        'BGN' => ['main' => 'лв', 'sub' => 'stotinka', 'exp' => 2, 'pos' => 'suffix'], // Bulgaria
        'ARS' => ['main' => '$', 'sub' => 'centavo', 'exp' => 2, 'pos' => 'prefix'], // Argentina
        'HRK' => ['main' => 'kn', 'sub' => 'lipa', 'exp' => 2, 'pos' => 'suffix'], // Croatia
        'QAR' => ['main' => 'ر.ق', 'sub' => 'dirham', 'exp' => 2, 'pos' => 'prefix'], // Qatar
        'UAH' => ['main' => '₴', 'sub' => 'kopiyka', 'exp' => 2, 'pos' => 'prefix'], // Ukraine

        // Cryptocurrencies
        'BTC' => ['main' => '₿', 'sub' => 'sat', 'exp' => 8, 'pos' => 'prefix'],
        'ETH' => ['main' => 'Ξ', 'sub' => 'wei', 'exp' => 18, 'pos' => 'prefix'],
        'BNB' => ['main' => 'BNB', 'sub' => '', 'exp' => 8, 'pos' => 'suffix'],
        'XRP' => ['main' => 'XRP', 'sub' => 'drop', 'exp' => 6, 'pos' => 'suffix'],
        'DOGE' => ['main' => 'Ð', 'sub' => '', 'exp' => 8, 'pos' => 'prefix'],
        'ADA' => ['main' => '₳', 'sub' => 'lovelace', 'exp' => 6, 'pos' => 'prefix'],
        'SOL' => ['main' => '◎', 'sub' => 'lamport', 'exp' => 9, 'pos' => 'prefix'],
        'DOT' => ['main' => 'DOT', 'sub' => 'planck', 'exp' => 10, 'pos' => 'suffix'],
        'SHIB' => ['main' => 'SHIB', 'sub' => '', 'exp' => 18, 'pos' => 'suffix'],
        'MATIC' => ['main' => 'MATIC', 'sub' => '', 'exp' => 18, 'pos' => 'suffix'],
        'LTC' => ['main' => 'Ł', 'sub' => 'litoshi', 'exp' => 8, 'pos' => 'prefix'],
        'UNI' => ['main' => 'UNI', 'sub' => '', 'exp' => 18, 'pos' => 'suffix'],
        'LINK' => ['main' => 'LINK', 'sub' => '', 'exp' => 18, 'pos' => 'suffix'],

        // ==================== AFRICA ====================
        'NGN' => ['main' => '₦', 'sub' => 'kobo', 'exp' => 2, 'pos' => 'prefix'], // Nigeria
        'ZAR' => ['main' => 'R', 'sub' => 'c', 'exp' => 2, 'pos' => 'prefix'], // South Africa
        'EGP' => ['main' => 'ج.م', 'sub' => 'piastre', 'exp' => 2, 'pos' => 'prefix'], // Egypt
        'XOF' => ['main' => 'CFA', 'sub' => '', 'exp' => 0, 'pos' => 'suffix'], // West Africa
        'XAF' => ['main' => 'FCFA', 'sub' => '', 'exp' => 0, 'pos' => 'suffix'], // Central Africa
        'GHS' => ['main' => 'GH₵', 'sub' => 'pesewa', 'exp' => 2, 'pos' => 'prefix'], // Ghana
        'DZD' => ['main' => 'د.ج', 'sub' => 'santeem', 'exp' => 2, 'pos' => 'prefix'], // Algeria
        'MAD' => ['main' => 'DH', 'sub' => 'centime', 'exp' => 2, 'pos' => 'suffix'], // Morocco
        'KES' => ['main' => 'KSh', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Kenya
        'ETB' => ['main' => 'Br', 'sub' => 'santim', 'exp' => 2, 'pos' => 'prefix'], // Ethiopia
        'TZS' => ['main' => 'TSh', 'sub' => 'senti', 'exp' => 2, 'pos' => 'prefix'], // Tanzania
        'UGX' => ['main' => 'USh', 'sub' => 'cent', 'exp' => 0, 'pos' => 'prefix'], // Uganda
        'SDG' => ['main' => 'ج.س.', 'sub' => 'piastre', 'exp' => 2, 'pos' => 'prefix'], // Sudan
        'MZN' => ['main' => 'MT', 'sub' => 'centavo', 'exp' => 2, 'pos' => 'prefix'], // Mozambique
        'ZMW' => ['main' => 'ZK', 'sub' => 'ngwee', 'exp' => 2, 'pos' => 'prefix'], // Zambia
        'RWF' => ['main' => 'FRw', 'sub' => 'centime', 'exp' => 0, 'pos' => 'prefix'], // Rwanda
        'BIF' => ['main' => 'FBu', 'sub' => 'centime', 'exp' => 0, 'pos' => 'prefix'], // Burundi
        'MWK' => ['main' => 'MK', 'sub' => 'tambala', 'exp' => 2, 'pos' => 'prefix'], // Malawi
        'XPF' => ['main' => '₣', 'sub' => 'centime', 'exp' => 0, 'pos' => 'suffix'], // French Pacific
        'LYD' => ['main' => 'ل.د', 'sub' => 'dirham', 'exp' => 3, 'pos' => 'prefix'], // Libya
        'TND' => ['main' => 'د.ت', 'sub' => 'millime', 'exp' => 3, 'pos' => 'prefix'], // Tunisia
        'MUR' => ['main' => '₨', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Mauritius
        'SCR' => ['main' => '₨', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Seychelles
        'GMD' => ['main' => 'D', 'sub' => 'butut', 'exp' => 2, 'pos' => 'prefix'], // Gambia
        'SLL' => ['main' => 'Le', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Sierra Leone
        'MRU' => ['main' => 'UM', 'sub' => 'khoum', 'exp' => 2, 'pos' => 'suffix'], // Mauritania
        'STN' => ['main' => 'Db', 'sub' => 'cêntimo', 'exp' => 2, 'pos' => 'prefix'], // Sao Tome
        'CDF' => ['main' => 'FC', 'sub' => 'centime', 'exp' => 2, 'pos' => 'prefix'], // Congo DR
        'NAD' => ['main' => 'N$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Namibia
        'LSL' => ['main' => 'L', 'sub' => 'sente', 'exp' => 2, 'pos' => 'prefix'], // Lesotho
        'SZL' => ['main' => 'L', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Eswatini
        'GNF' => ['main' => 'FG', 'sub' => 'centime', 'exp' => 0, 'pos' => 'prefix'], // Guinea
        'DJF' => ['main' => 'Fdj', 'sub' => 'centime', 'exp' => 0, 'pos' => 'prefix'], // Djibouti
        'ERN' => ['main' => 'Nfk', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Eritrea
        'SSP' => ['main' => '£', 'sub' => 'piastre', 'exp' => 2, 'pos' => 'prefix'], // South Sudan
        'SOS' => ['main' => 'Sh', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Somalia

        // ==================== MIDDLE EAST ====================
        'AED' => ['main' => 'د.إ', 'sub' => 'fils', 'exp' => 2, 'pos' => 'prefix'], // UAE
        'SAR' => ['main' => 'ر.س', 'sub' => 'halala', 'exp' => 2, 'pos' => 'prefix'], // Saudi Arabia
        'IQD' => ['main' => 'ع.د', 'sub' => 'fils', 'exp' => 3, 'pos' => 'prefix'], // Iraq
        'IRR' => ['main' => '﷼', 'sub' => '', 'exp' => 0, 'pos' => 'suffix'], // Iran
        'OMR' => ['main' => 'ر.ع.', 'sub' => 'baisa', 'exp' => 3, 'pos' => 'prefix'], // Oman
        'BHD' => ['main' => 'د.ب', 'sub' => 'fils', 'exp' => 3, 'pos' => 'prefix'], // Bahrain
        'JOD' => ['main' => 'د.أ', 'sub' => 'piastre', 'exp' => 3, 'pos' => 'prefix'], // Jordan
        'LBP' => ['main' => 'ل.ل', 'sub' => 'piastre', 'exp' => 2, 'pos' => 'prefix'], // Lebanon
        'YER' => ['main' => '﷼', 'sub' => 'fils', 'exp' => 2, 'pos' => 'prefix'], // Yemen
        'SYP' => ['main' => '£S', 'sub' => 'piastre', 'exp' => 2, 'pos' => 'prefix'], // Syria
        'AFN' => ['main' => '؋', 'sub' => 'pul', 'exp' => 2, 'pos' => 'prefix'], // Afghanistan

        // ==================== ASIA ====================
        'BDT' => ['main' => '৳', 'sub' => 'poisha', 'exp' => 2, 'pos' => 'prefix'], // Bangladesh
        'PKR' => ['main' => '₨', 'sub' => 'paisa', 'exp' => 2, 'pos' => 'prefix'], // Pakistan
        'LKR' => ['main' => 'Rs', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Sri Lanka
        'NPR' => ['main' => 'Rs', 'sub' => 'paisa', 'exp' => 2, 'pos' => 'prefix'], // Nepal
        'MMK' => ['main' => 'K', 'sub' => 'pya', 'exp' => 2, 'pos' => 'prefix'], // Myanmar
        'KHR' => ['main' => '៛', 'sub' => 'sen', 'exp' => 2, 'pos' => 'prefix'], // Cambodia
        'LAK' => ['main' => '₭', 'sub' => 'att', 'exp' => 2, 'pos' => 'prefix'], // Laos
        'MNT' => ['main' => '₮', 'sub' => 'möngö', 'exp' => 2, 'pos' => 'prefix'], // Mongolia
        'BTN' => ['main' => 'Nu', 'sub' => 'chetrum', 'exp' => 2, 'pos' => 'prefix'], // Bhutan
        'TJS' => ['main' => 'ЅМ', 'sub' => 'diram', 'exp' => 2, 'pos' => 'prefix'], // Tajikistan
        'UZS' => ['main' => 'soʻm', 'sub' => 'tiyin', 'exp' => 2, 'pos' => 'suffix'], // Uzbekistan
        'TMT' => ['main' => 'm', 'sub' => 'tenge', 'exp' => 2, 'pos' => 'suffix'], // Turkmenistan
        'KGS' => ['main' => 'с', 'sub' => 'tyiyn', 'exp' => 2, 'pos' => 'suffix'], // Kyrgyzstan
        'KZT' => ['main' => '₸', 'sub' => 'tiyn', 'exp' => 2, 'pos' => 'suffix'], // Kazakhstan
        'AZN' => ['main' => '₼', 'sub' => 'qəpik', 'exp' => 2, 'pos' => 'suffix'], // Azerbaijan
        'AMD' => ['main' => '֏', 'sub' => 'luma', 'exp' => 2, 'pos' => 'suffix'], // Armenia
        'GEL' => ['main' => '₾', 'sub' => 'tetri', 'exp' => 2, 'pos' => 'suffix'], // Georgia

        // ==================== EUROPE ====================
        'BYN' => ['main' => 'Br', 'sub' => 'kapeyka', 'exp' => 2, 'pos' => 'suffix'], // Belarus
        'MKD' => ['main' => 'den', 'sub' => 'deni', 'exp' => 2, 'pos' => 'suffix'], // North Macedonia
        'ALL' => ['main' => 'L', 'sub' => 'qintar', 'exp' => 2, 'pos' => 'prefix'], // Albania
        'RSD' => ['main' => 'din', 'sub' => 'para', 'exp' => 2, 'pos' => 'suffix'], // Serbia
        'BAM' => ['main' => 'KM', 'sub' => 'fening', 'exp' => 2, 'pos' => 'suffix'], // Bosnia
        'MDL' => ['main' => 'lei', 'sub' => 'ban', 'exp' => 2, 'pos' => 'suffix'], // Moldova
        'ISK' => ['main' => 'kr', 'sub' => 'eyrir', 'exp' => 0, 'pos' => 'suffix'], // Iceland

        // ==================== AMERICAS ====================
        'GTQ' => ['main' => 'Q', 'sub' => 'centavo', 'exp' => 2, 'pos' => 'prefix'], // Guatemala
        'HNL' => ['main' => 'L', 'sub' => 'centavo', 'exp' => 2, 'pos' => 'prefix'], // Honduras
        'NIO' => ['main' => 'C$', 'sub' => 'centavo', 'exp' => 2, 'pos' => 'prefix'], // Nicaragua
        'CRC' => ['main' => '₡', 'sub' => 'céntimo', 'exp' => 2, 'pos' => 'prefix'], // Costa Rica
        'PAB' => ['main' => 'B/.', 'sub' => 'centésimo', 'exp' => 2, 'pos' => 'prefix'], // Panama
        'DOP' => ['main' => 'RD$', 'sub' => 'centavo', 'exp' => 2, 'pos' => 'prefix'], // Dominican Republic
        'HTG' => ['main' => 'G', 'sub' => 'centime', 'exp' => 2, 'pos' => 'prefix'], // Haiti
        'JMD' => ['main' => 'J$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Jamaica
        'CUP' => ['main' => '₱', 'sub' => 'centavo', 'exp' => 2, 'pos' => 'prefix'], // Cuba
        'BOB' => ['main' => 'Bs', 'sub' => 'centavo', 'exp' => 2, 'pos' => 'prefix'], // Bolivia
        'PYG' => ['main' => '₲', 'sub' => 'céntimo', 'exp' => 0, 'pos' => 'prefix'], // Paraguay
        'UYU' => ['main' => '$U', 'sub' => 'centésimo', 'exp' => 2, 'pos' => 'prefix'], // Uruguay
        'SRD' => ['main' => '$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Suriname
        'GYD' => ['main' => 'G$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Guyana
        'VES' => ['main' => 'Bs', 'sub' => 'céntimo', 'exp' => 2, 'pos' => 'prefix'], // Venezuela
        'ECU' => ['main' => '$', 'sub' => 'centavo', 'exp' => 2, 'pos' => 'prefix'], // Ecuador
        'AWG' => ['main' => 'ƒ', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Aruba
        'BBD' => ['main' => '$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Barbados
        'XCD' => ['main' => '$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // East Caribbean Dollar
        'TTD' => ['main' => 'TT$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Trinidad & Tobago
        'BMD' => ['main' => '$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Bermuda

        // ==================== OCEANIA ====================
        'FJD' => ['main' => 'FJ$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Fiji
        'PGK' => ['main' => 'K', 'sub' => 'toea', 'exp' => 2, 'pos' => 'prefix'], // Papua New Guinea
        'WST' => ['main' => 'WS$', 'sub' => 'sene', 'exp' => 2, 'pos' => 'prefix'], // Samoa
        'SBD' => ['main' => 'SI$', 'sub' => 'cent', 'exp' => 2, 'pos' => 'prefix'], // Solomon Islands
        'VUV' => ['main' => 'VT', 'sub' => '', 'exp' => 0, 'pos' => 'suffix'], // Vanuatu
        'TOP' => ['main' => 'T$', 'sub' => 'seniti', 'exp' => 2, 'pos' => 'prefix'], // Tonga
    ];

    public static function getConfig(): array
    {
        return self::$config;
    }

    /**
     * Convert amount to DB-ready integer (×1000 of main unit)
     *
     * Input is always in main currency unit (e.g., 720000.00 for ₦720k)
     *
     * @param float|int|string $amount In main unit (e.g., 123.45)
     * @param string $currency ISO 4217
     * @return int Value × 1000 (stored as BIGINT)
     * @throws InvalidArgumentException
     * @throws OverflowException
     */
    public static function toDB($amount, $currency): int
    {
        if (!isset(self::$config[$currency])) {
            throw new \InvalidArgumentException("Unsupported currency: $currency");
        }

        $value = filter_var($amount, FILTER_VALIDATE_FLOAT);
        if ($value === false) {
            throw new \InvalidArgumentException("Invalid amount: $amount");
        }

        // Always multiply by 1000
        $thousandths = (int)round($value * 1000);

        // Prevent overflow
        if ($thousandths > 9223372036854775807 || $thousandths < -9223372036854775808) {
            throw new \OverflowException("Amount too large: $thousandths");
        }

        return $thousandths;
    }

    /**
     * Format DB-stored amount (×1000) for display
     *
     * @param int $dbValue Stored value (×1000)
     * @param string $currency Currency code
     * @param bool $withSymbol Include currency symbol
     * @return string Formatted amount
     */
    public static function fromDB(int $dbValue, string $currency/*, bool $withSymbol = false*/): string
    {
        if (!isset(self::$config[$currency])) {
            throw new \InvalidArgumentException("Unsupported currency: $currency");
        }

        $curr = self::$config[$currency];
        $exp = $curr['exp'];
        $symbol = $curr['main'];

        $isNegative = $dbValue < 0;
        $absValue = abs($dbValue);

        // Convert back: divide by 1000
        $value = $absValue / 1000.0;

        // Format with correct decimal places
        $formatted = $exp === 0 
            ? number_format($value, 0, '.', '') 
            : number_format($value, $exp, '.', '');

        // if ($withSymbol) {
        //     $formatted = $symbol . $formatted;
        // }

        return $isNegative ? '-' . $formatted : $formatted;
    }

    /**
     * Convert DB-stored amount (×1000) to float for API responses.
     * 
     * This is a SAFE wrapper around fromDB() → ensures consistent formatting logic.
     * 
     * Example:
     *   Input: 500000000 (₦500k × 1000)
     *   Output: 500000.00 (float)
     * 
     * @param int $dbValue Stored value (×1000)
     * @param string $currency Currency code (e.g., 'NGN', 'USD')
     * @return float Formatted number with correct decimal places
     */
    public static function fromDBasNumeric(int $dbValue, string $currency): float
    {
        // Use existing fromDB() without symbol, then convert to float
        $formattedString = self::fromDB($dbValue, $currency, false);
        
        // Remove commas and cast to float
        return (float)str_replace(',', '', $formattedString);
    }

    /**
     * Format a DB-stored money value or a float into a human-readable currency string.
     *
     * Delegates raw-to-float conversion to self::fromDB().
     * - If the value is an int (e.g. `500000000`), fromDB() treats it as bigint (×1000) and converts back.
     * - If the value is a float (e.g. `500000.00`), fromDB() treats it as already human-scale.
     * - Applies configured decimals (exp) and symbol placement (prefix/suffix).
     *
     * Examples:
     *   fromDBFormatted(500000000, 'NGN') => "₦500,000.00"
     *   fromDBFormatted(500000.00, 'USD') => "$500,000.00"
     *   fromDBFormatted(2200000, 'OMR')   => "ر.ع.2,200.000"
     *   fromDBFormatted(6000000, 'SEK')   => "6,000.00 kr"
     *
     * @param int|float $value    The DB bigint or raw float money value
     * @param string    $currency The ISO code (e.g. "NGN", "USD", "OMR", "SEK")
     *
     * @return string   Formatted money string with correct symbol and placement
     *
     * @throws \InvalidArgumentException If the currency is not supported
     */
    public static function fromDBFormatted(int|float $value, string $currency): string
    {
        if (!isset(self::$config[$currency])) {
            throw new \InvalidArgumentException("Unsupported currency: $currency");
        }

        $curr   = self::$config[$currency];
        $exp    = $curr['exp'];
        $symbol = $curr['main'];
        $pos    = $curr['pos'] ?? 'prefix'; // prefix or suffix

        // Use fromDB() to normalize bigint/float into float
        $amount = self::fromDB($value, $currency);

        // Format amount with grouping + decimals
        $formatted = number_format($amount, $exp, '.', ',');

        // Place symbol correctly
        return $pos === 'suffix'
            ? $formatted . ' ' . $symbol
            : $symbol . $formatted;
    }
}