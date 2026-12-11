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

    // =========================================================
    // Corbeille : règle appliquée aux prêts de l'utilisateur
    //   - mise en corbeille refusée s'il a un prêt en cours ;
    //   - mise en corbeille : pret.id_utilisateur = NULL (l'email reste dans
    //     pret.email_emprunteur) ;
    //   - restauration : les prêts sont rattachés grâce à cet email.
    // Utilisateur et prêts changent ensemble (transaction).
    // =========================================================

    /**
     * Met un utilisateur dans la corbeille (suppression logique).
     *
     * @return array{succes: bool, message: string, prets: int} prets : prêts détachés
     */
    public function mettreEnCorbeille(int $id): array
    {
        try {
            $this->db->beginTransaction();

            // 1. Refus s'il reste des prêts en cours
            $stmt = $this->db->prepare(
                "SELECT COUNT(*)
                FROM pret p
                INNER JOIN statut_pret sp ON sp.id = p.id_statut
                WHERE p.id_utilisateur = :id
                AND REPLACE(LOWER(TRIM(sp.nom)), ' ', '_') = 'en_cours'"
            );
            $stmt->execute([':id' => $id]);
            $enCours = (int) $stmt->fetchColumn();

            if ($enCours > 0) {
                $this->db->rollBack();

                return [
                    'succes' => false,
                    'message' => 'Impossible de supprimer cet utilisateur : il a ' . $enCours
                        . ' prêt(s) en cours. Les livres doivent d\'abord être rendus.',
                    'prets' => 0,
                ];
            }

            // 2. Suppression logique
            $stmt = $this->db->prepare(
                'UPDATE utilisateur SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL'
            );
            $stmt->execute([':id' => $id]);

            if ($stmt->rowCount() === 0) {
                $this->db->rollBack();

                return ['succes' => false, 'message' => 'Utilisateur introuvable ou déjà supprimé.', 'prets' => 0];
            }

            // 3. Ses prêts ne pointent plus vers lui (l'email reste dans le prêt)
            $stmt = $this->db->prepare('UPDATE pret SET id_utilisateur = NULL WHERE id_utilisateur = :id');
            $stmt->execute([':id' => $id]);
            $prets = $stmt->rowCount();

            $this->db->commit();

            return ['succes' => true, 'message' => 'Utilisateur supprimé avec succès.', 'prets' => $prets];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            return ['succes' => false, 'message' => 'Une erreur est survenue lors de la suppression.', 'prets' => 0];
        }
    }

    /**
     * Restaure un utilisateur de la corbeille et lui rattache ses prêts.
     *
     * @return array{succes: bool, message: string, prets: int} prets : prêts rattachés
     */
    public function restaurer(int $id): array
    {
        try {
            $this->db->beginTransaction();

            // 1. L'utilisateur doit être dans la corbeille
            $stmt = $this->db->prepare('SELECT email FROM utilisateur WHERE id = :id AND deleted_at IS NOT NULL');
            $stmt->execute([':id' => $id]);
            $email = $stmt->fetchColumn();

            if ($email === false) {
                $this->db->rollBack();

                return ['succes' => false, 'message' => 'Utilisateur introuvable ou déjà restauré.', 'prets' => 0];
            }

            // 2. Restauration
            $stmt = $this->db->prepare('UPDATE utilisateur SET deleted_at = NULL WHERE id = :id');
            $stmt->execute([':id' => $id]);

            // 3. Ses prêts lui sont rattachés grâce à l'email copié dans chaque prêt
            $stmt = $this->db->prepare(
                'UPDATE pret SET id_utilisateur = :id WHERE id_utilisateur IS NULL AND email_emprunteur = :email'
            );
            $stmt->execute([':id' => $id, ':email' => (string) $email]);
            $prets = $stmt->rowCount();

            $this->db->commit();

            return [
                'succes' => true,
                'message' => 'Utilisateur restauré avec succès (' . $prets . ' prêt(s) rattaché(s)).',
                'prets' => $prets,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            return ['succes' => false, 'message' => 'Une erreur est survenue lors de la restauration.', 'prets' => 0];
        }
    }

    /**
     * Utilisateurs de la corbeille, les derniers supprimés en premier.
     * nb_prets : prêts détachés qui portent son email (rattachés à la restauration).
     *
     * @return list<array<string, mixed>>
     */
    public function listerCorbeille(): array
    {
        $sql = "SELECT
                u.id,
                u.nom,
                u.prenom,
                u.email,
                u.deleted_at,
                r.nom AS role,
                (SELECT COUNT(*) FROM pret p
                    WHERE p.id_utilisateur IS NULL AND p.email_emprunteur = u.email) AS nb_prets
            FROM utilisateur u
            LEFT JOIN role r ON r.id = u.id_role
            WHERE u.deleted_at IS NOT NULL
            ORDER BY u.deleted_at DESC, u.id DESC";

        $stmt = $this->db->query($sql);

        if ($stmt === false) {
            return [];
        }

        /** @var list<array<string, mixed>> $utilisateurs */
        $utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $utilisateurs;
    }

    /**
     * Utilisateur de la corbeille (null s'il n'existe pas ou n'est pas supprimé).
     *
     * @return array<string, mixed>|null
     */
    public function trouverDansCorbeille(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nom, u.prenom, u.email, r.nom AS role
            FROM utilisateur u
            LEFT JOIN role r ON r.id = u.id_role
            WHERE u.id = :id AND u.deleted_at IS NOT NULL"
        );
        $stmt->execute([':id' => $id]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($utilisateur) ? $utilisateur : null;
    }

    /**
     * Supprime définitivement un utilisateur de la corbeille.
     *   - ses prêts restent (id_utilisateur NULL, email conservé dans le prêt) ;
     *   - les prêts qu'il a enregistrés, l'historique et le journal gardent leurs
     *     lignes sans lui (NULL) ;
     *   - ses tokens et notifications sont supprimés.
     * Les clés étrangères ne sont pas activées dans l'application : ces règles
     * (ON DELETE SET NULL / CASCADE du schéma) sont appliquées ici.
     *
     * @return array{succes: bool, message: string, prets: int} prets : prêts conservés avec son email
     */
    public function supprimerDefinitivement(int $id): array
    {
        try {
            $this->db->beginTransaction();

            // 1. L'utilisateur doit être dans la corbeille
            $utilisateur = $this->trouverDansCorbeille($id);

            if ($utilisateur === null) {
                $this->db->rollBack();

                return ['succes' => false, 'message' => 'Utilisateur introuvable dans la corbeille.', 'prets' => 0];
            }

            // 2. Données liées : on garde les lignes, sans lui
            foreach ([
                'UPDATE pret SET id_utilisateur = NULL WHERE id_utilisateur = :id',
                'UPDATE pret SET id_bibliothecaire = NULL WHERE id_bibliothecaire = :id',
                'UPDATE historique_pret SET id_utilisateur = NULL WHERE id_utilisateur = :id',
                'UPDATE journal_action SET id_utilisateur = NULL WHERE id_utilisateur = :id',
                'DELETE FROM token WHERE id_utilisateur = :id',
                'DELETE FROM notification WHERE id_utilisateur = :id',
            ] as $sql) {
                $stmt = $this->db->prepare($sql);
                $stmt->execute([':id' => $id]);
            }

            // 3. Prêts conservés avec son email
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM pret WHERE id_utilisateur IS NULL AND email_emprunteur = :email'
            );
            $stmt->execute([':email' => (string) $utilisateur['email']]);
            $prets = (int) $stmt->fetchColumn();

            // 4. Suppression définitive
            $stmt = $this->db->prepare('DELETE FROM utilisateur WHERE id = :id AND deleted_at IS NOT NULL');
            $stmt->execute([':id' => $id]);

            $this->db->commit();

            return [
                'succes' => true,
                'message' => 'Utilisateur supprimé définitivement (' . $prets
                    . ' prêt(s) conservé(s) avec son email).',
                'prets' => $prets,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            return [
                'succes' => false,
                'message' => 'Une erreur est survenue lors de la suppression définitive.',
                'prets' => 0,
            ];
        }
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

        // Même règle que la corbeille (prêts en cours, prêts détachés)
        $resultat = $this->mettreEnCorbeille($id);

        return ['succes' => $resultat['succes'], 'message' => $resultat['message']];
    }
}
?>