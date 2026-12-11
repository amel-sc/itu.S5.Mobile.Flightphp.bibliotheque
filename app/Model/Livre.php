<?php

namespace App\Model;

use PDO;

class Livre
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Rechercher les livres avec filtres et pagination
    public function rechercher(
        string $recherche = '',
        int $genre = 0,
        bool $disponible = false,
        string $tri = 'titre',
        string $ordre = 'ASC',
        int $limite = 10,
        int $offset = 0
    ): array {

        $colonnesTri = [
            'titre' => 'titre',
            'auteur' => 'nom_auteur',
            'annee' => 'annee',
            'genre' => 'nom_genre'
        ];

        if (!isset($colonnesTri[$tri])) {
            $tri = 'titre';
        }

        $ordre = strtoupper($ordre);
        if ($ordre !== 'ASC' && $ordre !== 'DESC') {
            $ordre = 'ASC';
        }

        $sql = "SELECT * FROM v_livres WHERE deleted_at IS NULL";
        $params = [];

        if ($recherche !== '') {
            $sql .= " AND (
                titre LIKE :recherche
                OR nom_auteur LIKE :recherche
                OR prenom_auteur LIKE :recherche
                OR isbn LIKE :recherche
            )";

            $params[':recherche'] = '%' . $recherche . '%';
        }

        if ($genre > 0) {
            $sql .= " AND id_genre = :genre";
            $params[':genre'] = $genre;
        }

        if ($disponible) {
            $sql .= " AND exemplaires_disponibles > 0";
        }

        $sql .= " ORDER BY " . $colonnesTri[$tri] . " " . $ordre;
        $sql .= " LIMIT :limite OFFSET :offset";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur);
        }

        $stmt->bindValue(':limite', max(1, $limite), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Compter les livres correspondant aux filtres
    public function compter(
        string $recherche = '',
        int $genre = 0,
        bool $disponible = false
    ): int {

        $sql = "SELECT COUNT(*) FROM v_livres WHERE deleted_at IS NULL";
        $params = [];

        if ($recherche !== '') {
            $sql .= " AND (
                titre LIKE :recherche
                OR nom_auteur LIKE :recherche
                OR prenom_auteur LIKE :recherche
                OR isbn LIKE :recherche
            )";

            $params[':recherche'] = '%' . $recherche . '%';
        }

        if ($genre > 0) {
            $sql .= " AND id_genre = :genre";
            $params[':genre'] = $genre;
        }

        if ($disponible) {
            $sql .= " AND exemplaires_disponibles > 0";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    // Trouver un livre par son identifiant
    public function trouver(int $id): ?array
    {
        $sql = "SELECT *
            FROM v_livres
            WHERE id = :id
            AND deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $livre = $stmt->fetch(PDO::FETCH_ASSOC);

        return $livre !== false ? $livre : null;
    }

    // Récupérer l'historique des prêts d'un livre
    public function historiquePrets(int $idLivre): array
    {
        $sql = "SELECT
            p.id,
            p.date_pret AS date_emprunt,
            p.date_retour_prevue,
            sp.nom AS statut,
            u.nom AS nom_adherent,
            u.prenom AS prenom_adherent,
            p.email_emprunteur
        FROM pret p
        INNER JOIN statut_pret sp ON sp.id = p.id_statut
        -- LEFT JOIN : un prêt dont l'emprunteur est dans la corbeille reste dans l'historique
        LEFT JOIN utilisateur u ON u.id = p.id_utilisateur
        WHERE p.id_livre = :idLivre
        ORDER BY p.date_pret DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':idLivre' => $idLivre]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    // Vérifier si un ISBN existe déjà
    public function isbnExiste(string $isbn, int $idExclu = 0): bool
    {
        $sql = "SELECT COUNT(*) FROM livre
            WHERE isbn = :isbn
            AND deleted_at IS NULL";

        if ($idExclu > 0) {
            $sql .= " AND id != :id";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':isbn', $isbn);

        if ($idExclu > 0) {
            $stmt->bindValue(':id', $idExclu, PDO::PARAM_INT);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }

    // Créer un livre : renvoie l'identifiant du nouveau livre (0 en cas d'échec)
    public function creer(array $donnees): int
    {
        $sql = "INSERT INTO livre (
                isbn, titre, annee, resume,
                id_auteur, id_genre, nombre_exemplaires
            ) VALUES (
                :isbn, :titre, :annee, :resume,
                :id_auteur, :id_genre, :nombre_exemplaires
            )";

        $stmt = $this->db->prepare($sql);

        $ok = $stmt->execute([
            ':isbn' => $donnees['isbn'],
            ':titre' => $donnees['titre'],
            ':annee' => $donnees['annee'],
            ':resume' => $donnees['resume'],
            ':id_auteur' => $donnees['id_auteur'],
            ':id_genre' => $donnees['id_genre'],
            ':nombre_exemplaires' => $donnees['nombre_exemplaires']
        ]);

        return $ok ? (int) $this->db->lastInsertId() : 0;
    }

    // Modifier un livre
    public function modifier(int $id, array $donnees): bool
    {
        $sql = "UPDATE livre SET
                isbn = :isbn,
                titre = :titre,
                annee = :annee,
                resume = :resume,
                id_auteur = :id_auteur,
                id_genre = :id_genre,
                nombre_exemplaires = :nombre_exemplaires
            WHERE id = :id
            AND deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':isbn' => $donnees['isbn'],
            ':titre' => $donnees['titre'],
            ':annee' => $donnees['annee'],
            ':resume' => $donnees['resume'],
            ':id_auteur' => $donnees['id_auteur'],
            ':id_genre' => $donnees['id_genre'],
            ':nombre_exemplaires' => $donnees['nombre_exemplaires'],
            ':id' => $id
        ]);
    }
    // Supprimer logiquement un livre
    public function supprimer(int $id): array
    {
        // Vérifier si le livre possède un prêt en cours
        $sql = "SELECT COUNT(*)
            FROM pret p
            INNER JOIN statut_pret sp ON sp.id = p.id_statut
            WHERE p.id_livre = :id
            AND LOWER(TRIM(sp.nom)) IN ('en_cours', 'en cours')";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $nombrePrets = (int) $stmt->fetchColumn();

        if ($nombrePrets > 0) {
            return [
                'succes' => false,
                'message' => 'Impossible de supprimer ce livre : il possède un prêt en cours.'
            ];
        }

        // Effectuer la suppression logique
        $sql = "UPDATE livre
            SET deleted_at = CURRENT_TIMESTAMP
            WHERE id = :id
            AND deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() > 0) {
            return [
                'succes' => true,
                'message' => 'Le livre a été supprimé avec succès.'
            ];
        }

        return [
            'succes' => false,
            'message' => 'Livre introuvable ou déjà supprimé.'
        ];
    }

    // =========================================================
    // Corbeille : livres dont deleted_at est rempli
    // =========================================================

    /**
     * Livres de la corbeille, les derniers supprimés en premier.
     * nb_prets : prêts qui le citent (suppression définitive refusée si > 0).
     *
     * @return list<array<string, mixed>>
     */
    public function listerCorbeille(): array
    {
        $sql = "SELECT
                l.id,
                l.isbn,
                l.titre,
                l.deleted_at,
                a.nom AS nom_auteur,
                a.prenom AS prenom_auteur,
                (SELECT COUNT(*) FROM pret p WHERE p.id_livre = l.id) AS nb_prets
            FROM livre l
            LEFT JOIN auteur a ON a.id = l.id_auteur
            WHERE l.deleted_at IS NOT NULL
            ORDER BY l.deleted_at DESC, l.id DESC";

        $stmt = $this->db->query($sql);

        if ($stmt === false) {
            return [];
        }

        /** @var list<array<string, mixed>> $livres */
        $livres = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $livres;
    }

    /**
     * Livre de la corbeille (null s'il n'existe pas ou n'est pas supprimé).
     *
     * @return array<string, mixed>|null
     */
    public function trouverDansCorbeille(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, isbn, titre FROM livre WHERE id = :id AND deleted_at IS NOT NULL'
        );
        $stmt->execute([':id' => $id]);
        $livre = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($livre) ? $livre : null;
    }

    /**
     * Restaure un livre de la corbeille.
     * Rien à rattacher : ses prêts pointent toujours vers lui (id_livre).
     *
     * @return array{succes: bool, message: string}
     */
    public function restaurer(int $id): array
    {
        $stmt = $this->db->prepare(
            'UPDATE livre SET deleted_at = NULL WHERE id = :id AND deleted_at IS NOT NULL'
        );
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() === 0) {
            return ['succes' => false, 'message' => 'Livre introuvable ou déjà restauré.'];
        }

        return ['succes' => true, 'message' => 'Le livre a été restauré avec succès.'];
    }

    /**
     * Supprime définitivement un livre de la corbeille.
     * Refusé si un prêt le cite : l'historique des prêts doit rester complet.
     *
     * @return array{succes: bool, message: string}
     */
    public function supprimerDefinitivement(int $id): array
    {
        try {
            $this->db->beginTransaction();

            // 1. Le livre doit être dans la corbeille
            if ($this->trouverDansCorbeille($id) === null) {
                $this->db->rollBack();

                return ['succes' => false, 'message' => 'Livre introuvable dans la corbeille.'];
            }

            // 2. Refus si des prêts le citent
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM pret WHERE id_livre = :id');
            $stmt->execute([':id' => $id]);
            $prets = (int) $stmt->fetchColumn();

            if ($prets > 0) {
                $this->db->rollBack();

                return [
                    'succes' => false,
                    'message' => 'Impossible de supprimer définitivement ce livre : il apparaît dans '
                        . $prets . ' prêt(s). Il reste dans la corbeille pour garder l\'historique des prêts.',
                ];
            }

            // 3. Suppression définitive
            $stmt = $this->db->prepare('DELETE FROM livre WHERE id = :id AND deleted_at IS NOT NULL');
            $stmt->execute([':id' => $id]);

            $this->db->commit();

            return ['succes' => true, 'message' => 'Le livre a été supprimé définitivement.'];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            return ['succes' => false, 'message' => 'Une erreur est survenue lors de la suppression définitive.'];
        }
    }
}