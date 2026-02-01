<?php

namespace Services;

class Validator
{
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
     * Validate mobile number for Middle East (min 7 digits, numeric)
     * @param mixed $mobileNumber
     * @return array [bool success, string message]
     */
    public static function validateMobileMiddleEast($mobileNumber): array
    {
        if (empty($mobileNumber)) {
            return [false, 'mobileNumber field is required'];
        }

        $number = preg_replace('/[^0-9]/', '', $mobileNumber); // Strip non-digits

        if (!is_numeric($number) || strlen($number) < 7) {
            return [false, 'mobileNumber must be at least 7 digits'];
        }

        return [true, ''];
    }
}