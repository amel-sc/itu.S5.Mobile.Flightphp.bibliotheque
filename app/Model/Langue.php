<?php 

namespace App\Model;

use PDO;

class Langue {
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // function to find all langue
    function findAll() {
        $sql = "SELECT * FROM langue";
        $stmt = $this->db->prepare($sql);

        $stmt->execute();

        $langues = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $langues;
    }

    // function to find langue by id
    function findById($id) {
        $sql = "SELECT * FROM langue WHERE id = ?";
        $stmt = $this->db->prepare($sql);

        $stmt->execute([$id]);

        // récupère UNE seule ligne
        $langue = $stmt->fetch(PDO::FETCH_ASSOC);

        return $langue; // false si aucun résultat
    }
}
?>