<?php

declare(strict_types=1);

namespace App\Utils;

use PDO;

class Database
{
    private PDO $connection;

    public function __construct()
    {
        $databasePath = dirname(__DIR__, 2)
            . '/bibliotheque.sqlite';

        $this->connection = new PDO(
            'sqlite:' . $databasePath
        );

        $this->connection->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $this->connection->setAttribute(
            PDO::ATTR_DEFAULT_FETCH_MODE,
            PDO::FETCH_ASSOC
        );
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }
}