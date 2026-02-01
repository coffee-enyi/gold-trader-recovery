<?php

namespace Services;

use Phalcon\Di\Injectable;

/**
 * AaService - Base service with lazy-loaded dependencies and shared utilities
 *
 * Features:
 * - No __construct() → Phalcon DI handles lifecycle
 * - Direct $this->emailService->send()
 * - Lazy-loaded via __get()
 * - Shared helpers: je(), jd(), nowtime(), randno()
 */
abstract class AaService extends Injectable
{
    // Will be populated via __get()
    private $services = [];

    /**
     * Magic getter for lazy-loading services
     *
     * Usage: $this->emailService->send()
     */
    public function __get($name)
    {
        if (isset($this->services[$name])) {
            return $this->services[$name];
        }

        $di = $this->getDI();

        // Map property name to DI service
        switch ($name) {
            case 'db';
            case 'encryptionService':
            case 'bankConfigurationService':
            case 'emailService':
            case 'userService':
            case 'responseService':
            case 'walletService':
            case 'holdingService':
            case 'assetService':
            case 'deliveryService':
            case 'addressService':
            case 'timeService':
            case 'priceService':
                return $this->services[$name] = $di->getShared($name);

            default:
                throw new \Exception("Service not found: {$name}");
        }
    }

    /**
     * Set a service (for testing)
     */
    public function setService($name, $service): self
    {
        $this->services[$name] = $service;
        return $this;
    }

    // ─────────────────────────────────────
    // SHARED UTILITIES (available in all services)
    // ─────────────────────────────────────

    public function je($val)
    {
        return json_encode($val);
    }

    public function jd($val)
    {
        return json_decode($val, true);
    }

    public function nowtime()
    {
        return date('Y-m-d H:i:s');
    }

    public function randno($digits = 4)
    {
        $digits = empty($digits) ? 4 : (int)$digits;
        if ($digits <= 0) return '';
        if ($digits == 1) return strval(random_int(0, 9));
        $min = (int)str_pad('1', $digits, '0', STR_PAD_RIGHT);
        $max = (int)str_pad('9', $digits, '9', STR_PAD_RIGHT);
        return strval(random_int($min, $max));
    }
}




// // Services/AaService.php
// namespace Services;

// use Phalcon\Di\Injectable;

// class AaService extends Injectable
// {
//     public function onConstruct()
//     {
//         // Base initialization if needed
//     }
    
//     // Service getters - lazy loading from DI
//     protected function getEncryptionService()
//     {
//         return $this->getDI()->getShared('encryptionService');
//     }
    
//     protected function getBankConfigurationService()
//     {
//         return $this->getDI()->getShared('bankConfigurationService');
//     }
    
//     protected function getEmailService()
//     {
//         return $this->getDI()->getShared('emailService');
//     }
    
//     protected function getUserService()
//     {
//         return $this->getDI()->getShared('userService');
//     }
    
//     // Utility methods
//     public function je($val) { return json_encode($val); }
//     public function jd($val) { return json_decode($val, true); }
//     public function nowtime() { return date('Y-m-d H:i:s'); }
//     public function randno($digits = 4) 
//     {
//         $digits = empty($digits) ? 4 : (int)$digits;
//         if ($digits <= 0) return '';
//         if ($digits == 1) return strval(random_int(0, 9));
//         $min = (int)str_pad('1', $digits, '0', STR_PAD_RIGHT);
//         $max = (int)str_pad('9', $digits, '9', STR_PAD_RIGHT);
//         return strval(random_int($min, $max));
//     }
// }