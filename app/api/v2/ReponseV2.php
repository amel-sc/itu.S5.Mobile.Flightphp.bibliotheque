<?php

namespace App\api\v2;

use Flight;

class ReponseV2
{
    public static function ok($data, int $code = 200): void
    {
        Flight::json([
            'data' => $data
        ], $code);
    }

    public static function erreur(
        string $code,
        string $message,
        array $champs = [],
        int $httpCode = 400
    ): void {
        Flight::json([
            'erreur' => [
                'code' => $code,
                'message' => $message,
                'champs' => $champs
            ]
        ], $httpCode);
    }
}