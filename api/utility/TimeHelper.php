<?php

namespace Utils;

class TimeHelper
{
    
    public static function toIso8601Utc($datetimeString) {
        try {
            $date = new \DateTime($datetimeString, new \DateTimeZone('UTC'));
            return $date->format(\DateTime::ATOM);
        } catch (\Exception $e) {
            return null;
        }
    }

    public static function toApiDateTime(string $datetimeString): ?string {
        try {
                // Force input to be interpreted as Africa/Lagos
                //$lagosTz = new DateTimeZone('Africa/Lagos');
                $lagosTz = new \DateTimeZone('Asia/Dubai');
                $date = new \DateTime($datetimeString, $lagosTz);

                // Convert to UTC
                $date->setTimezone(new \DateTimeZone('UTC'));

                return $date->format('Y-m-d\TH:i:s\Z'); // e.g. 2025-08-27T04:49:48+00:00
            } catch (\Exception $e) {
                return null;
            }
    }

}