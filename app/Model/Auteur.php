<?php

namespace App\Model;

use PDO;

class Auteur
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Récupérer tous les auteurs triés par nom
    public function getAll(): array
    {
        $sql = "SELECT * FROM auteur ORDER BY nom ASC, prenom ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}