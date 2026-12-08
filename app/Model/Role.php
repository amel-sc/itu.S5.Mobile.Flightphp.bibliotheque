<?php 

namespace App\Model;

use PDO;

class Role {
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // function to find all role
    function findAll() {
        $sql = "SELECT * FROM role";
        $stmt = $this->db->prepare($sql);

        $stmt->execute();

        $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $roles;
    }

    // function to find role by id
    function findById($id) {
        $sql = "SELECT * FROM role WHERE id = ?";
        $stmt = $this->db->prepare($sql);

        $stmt->execute([$id]);

        // récupère UNE seule ligne
        $role = $stmt->fetch(PDO::FETCH_ASSOC);

        return $role; // false si aucun résultat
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