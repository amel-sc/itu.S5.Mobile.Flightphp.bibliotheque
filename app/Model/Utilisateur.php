<?php 

namespace App\Model;

use PDO;

class Utilisateur {
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // function to find utilisateur by id with detail
    function findByIdDetail($id) {
        $sql = "
            SELECT u.*, r.nom AS role, l.nom AS langue FROM utilisateur u 
            LEFT JOIN role r ON r.id = u.id_role
            LEFT JOIN langue l ON l.id = u.id_langue
            WHERE u.id = ?
        ";
        $stmt = $this->db->prepare($sql);

        $stmt->execute([$id]);

        // récupère UNE seule ligne
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user; // false si aucun résultat
    }

    // function to find utilisateur by id
    function findById($id) {
        $sql = "SELECT * FROM utilisateur WHERE id = ?";
        $stmt = $this->db->prepare($sql);

        $stmt->execute([$id]);

        // récupère UNE seule ligne
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user; // false si aucun résultat
    }

    // function to create user
    function new($data) {
        $sql = "INSERT INTO utilisateur (nom, prenom, email, mdp, id_role, id_langue) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            $data['nom'],
            $data['prenom'],
            $data['email'],
            password_hash($data['mdp'], PASSWORD_DEFAULT),
            $data['id_role'],
            $data['id_langue']
        ]);

        return $stmt->rowCount();
    }

    // function to verify if utilisateur email exist
    function findByEmail($email) {
        $sql = "SELECT * FROM utilisateur WHERE email = ?";
        $stmt = $this->db->prepare($sql);

        $stmt->execute([$email]);

        // récupère UNE seule ligne
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user; // false si aucun résultat
    }
}
?>