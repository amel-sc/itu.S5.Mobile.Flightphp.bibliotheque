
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

            return $dateTime->format('d/m/Y H:i:s');
        } catch (\Exception $e) {
            return '';
        }
    }
}
