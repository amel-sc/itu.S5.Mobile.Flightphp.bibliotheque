<?php

namespace App\Model;

use PDO;

class Utilisateur
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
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
    function findByEmail($email)
    {
        $sql = "SELECT * FROM utilisateur WHERE email = ?";
        $stmt = $this->db->prepare($sql);

        $stmt->execute([$email]);

        // récupère UNE seule ligne
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user; // false si aucun résultat
    }
    // Récupérer la liste des adhérents
    public function listerAdherents(): array
    {
        $sql = "SELECT u.id, u.nom, u.prenom, u.email
        FROM utilisateur u
        INNER JOIN role r ON r.id = u.id_role
        WHERE LOWER(r.nom) = 'adherent'
        ORDER BY u.nom ASC, u.prenom ASC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>