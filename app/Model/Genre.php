<?php

namespace App\Model;

use PDO;

class Genre
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Récupérer tous les genres triés par nom
    public function getAll()
    {
        $sql = "SELECT * FROM genre ORDER BY nom ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}