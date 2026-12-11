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

    // function to reset deleted user
    function restoreById($id) {
        $sql = "UPDATE utilisateur SET deleted_at = ? WHERE id = ?";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([null, $id]);

        return $stmt->rowCount();
    }

    // function to delete user (update deleted_at to date)
    function deleteById($id) {
        $sql = "UPDATE utilisateur SET deleted_at = ? WHERE id = ?";

        $maintenant = date('Y-m-d H:i:s'); // ex. 2026-12-08 14:30:00

        $stmt = $this->db->prepare($sql);

        $stmt->execute([$maintenant, $id]);

        return $stmt->rowCount();
    }

    // function to findAll with detail
    function findAllDetail() {
        $sql = "
            SELECT 
                u.*,
                r.nom AS role,
                l.nom AS langue
            FROM utilisateur u 
            LEFT JOIN role r ON r.id = u.id_role
            LEFT JOIN langue l ON l.id = u.id_langue
        ";
        $stmt = $this->db->prepare($sql);

        $stmt->execute();

        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $users; 
    }

    // function to findAll utilisateur
    function findAll() {
        $sql = "SELECT * FROM utilisateur";
        $stmt = $this->db->prepare($sql);

        $stmt->execute();

        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $users; 
    }

    // function to update utilisateur pass<ord
    function updateMdp($data) {
        $sql = "
            UPDATE utilisateur SET mdp = ? WHERE id = ?
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([$data['mdp'], $data['id']]);

        return $stmt->rowCount();
    }

    // function to update profil user info
    function updateProfil($data) {
        $sql = "
            UPDATE utilisateur SET nom = ?, prenom = ?, id_langue = ? WHERE id = ?
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([$data['nom'], $data['prenom'], $data['id_langue'], $data['id']]);

        return $stmt->rowCount();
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
    function findById($id)
    {
        $sql = "SELECT * FROM utilisateur WHERE id = ?";
        $stmt = $this->db->prepare($sql);

        $stmt->execute([$id]);

        // récupère UNE seule ligne
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user; // false si aucun résultat
    }

    /**
     * Utilisateur actif (non supprimé) avec le nom de son rôle.
     *
     * @return array<string, mixed>|null
     */
    public function trouverAvecRole(int $id): ?array
    {
        $sql = "SELECT u.id, u.nom, u.prenom, u.email, u.id_role, r.nom AS role
            FROM utilisateur u
            INNER JOIN role r ON r.id = u.id_role
            WHERE u.id = :id
            AND u.deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($utilisateur) ? $utilisateur : null;
    }

    // function to create user
    function new($data)
    {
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

        // Identifiant du nouvel utilisateur (0 si rien n'a été inséré)
        return $stmt->rowCount() > 0 ? (int) $this->db->lastInsertId() : 0;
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
            AND u.deleted_at IS NULL
            ORDER BY u.nom ASC, u.prenom ASC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    // Supprimer logiquement un adhérent
    public function supprimer(int $id): array
    {
        // Vérifier que l'utilisateur est bien un adhérent
        $sql = "SELECT COUNT(*)
            FROM utilisateur u
            INNER JOIN role r ON r.id = u.id_role
            WHERE u.id = :id
            AND LOWER(r.nom) = 'adherent'
            AND u.deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        if ((int) $stmt->fetchColumn() === 0) {
            return [
                'succes' => false,
                'message' => 'Adhérent introuvable.'
            ];
        }

        // Vérifier si l'adhérent possède des prêts en cours
        $sql = "SELECT COUNT(*)
            FROM pret p
            INNER JOIN statut_pret sp ON sp.id = p.id_statut
            WHERE p.id_utilisateur = :id
            AND LOWER(TRIM(sp.nom)) IN ('en_cours', 'en cours')";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        if ((int) $stmt->fetchColumn() > 0) {
            return [
                'succes' => false,
                'message' => 'Impossible de supprimer cet adhérent : il possède des prêts en cours.'
            ];
        }

        // Effectuer la suppression logique
        $sql = "UPDATE utilisateur
            SET deleted_at = CURRENT_TIMESTAMP
            WHERE id = :id
            AND deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() > 0) {
            return [
                'succes' => true,
                'message' => 'L’adhérent a été supprimé avec succès.'
            ];
        }

        return [
            'succes' => false,
            'message' => 'La suppression de l’adhérent a échoué.'
        ];
    }
}
?>