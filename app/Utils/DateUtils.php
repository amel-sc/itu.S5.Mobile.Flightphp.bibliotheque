<?php

namespace App\Utils;

class DateUtils
{
    /**
     * Formate une date selon le fuseau horaire configuré dans PHP.
     */
    public static function afficher(?string $date = null): string
    {
        if ($date === null || trim($date) === '') {
            return '';
        }

        try {
            $dateTime = new \DateTimeImmutable($date);

            return $dateTime
                ->setTimezone(new \DateTimeZone('Indian/Antananarivo'))
                ->format('d/m/Y H:i:s');
        } catch (\Exception $e) {
            return '';
        }
    }
}
