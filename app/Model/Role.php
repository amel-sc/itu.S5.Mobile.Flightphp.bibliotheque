<?php 

namespace App\Model;

use PDO;

class Role {
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // function to find role by nom
    function findByNom($nom) {
        $sql = "SELECT * FROM role WHERE nom = ?";
        $stmt = $this->db->prepare($sql);

        $stmt->execute([$nom]);

        // récupère UNE seule ligne
        $role = $stmt->fetch(PDO::FETCH_ASSOC);

        return $role; // false si aucun résultat
    }
}
?>