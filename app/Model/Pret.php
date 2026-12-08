<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Pret
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function rechercher(
        string $recherche = '',
        string $statut = '',
        string $dateDebut = '',
        string $dateFin = '',
        string $tri = 'date_pret',
        string $ordre = 'DESC',
        int $limite = 10,
        int $offset = 0,
        int $idAdherent = 0
    ): array {
        $sql = "SELECT *
            FROM v_prets
            WHERE 1 = 1";

        $params = [];

        if ($recherche !== '') {
            $sql .= " AND (
                titre_livre LIKE :recherche
                OR nom_adherent LIKE :recherche
                OR prenom_adherent LIKE :recherche
                OR (prenom_adherent || ' ' || nom_adherent) LIKE :recherche
            )";

            $params[':recherche'] = '%' . $recherche . '%';
        }

        if ($statut !== '') {
            if ($statut === 'en retard') {
                $sql .= " AND LOWER(statut) IN ('en cours', 'en_cours')
                    AND date_retour_prevue < DATE('now')";
            } else {
                $sql .= " AND REPLACE(LOWER(statut), '_', ' ') = LOWER(:statut)";
                $params[':statut'] = $statut;
            }
        }

        if ($dateDebut !== '') {
            $sql .= " AND date_pret >= :dateDebut";
            $params[':dateDebut'] = $dateDebut;
        }

        if ($dateFin !== '') {
            $sql .= " AND date_pret <= :dateFin";
            $params[':dateFin'] = $dateFin . ' 23:59:59';
        }

        // Un adhérent ne voit que ses propres prêts
        if ($idAdherent > 0) {
            $sql .= " AND id_utilisateur = :idAdherent";
            $params[':idAdherent'] = $idAdherent;
        }

        $colonnesAutorisees = [
            'date_pret',
            'date_retour_prevue',
            'titre_livre',
            'nom_adherent',
            'statut'
        ];

        if (!in_array($tri, $colonnesAutorisees, true)) {
            $tri = 'date_pret';
        }

        $ordre = strtoupper($ordre);

        if ($ordre !== 'ASC' && $ordre !== 'DESC') {
            $ordre = 'DESC';
        }

        $sql .= " ORDER BY $tri $ordre LIMIT :limite OFFSET :offset";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur);
        }

        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function compter(
        string $recherche = '',
        string $statut = '',
        string $dateDebut = '',
        string $dateFin = '',
        int $idAdherent = 0
    ): int {
        $sql = "SELECT COUNT(*)
            FROM v_prets
            WHERE 1 = 1";

        $params = [];

        if ($recherche !== '') {
            $sql .= " AND (
                titre_livre LIKE :recherche
                OR nom_adherent LIKE :recherche
                OR prenom_adherent LIKE :recherche
                OR (prenom_adherent || ' ' || nom_adherent) LIKE :recherche
            )";

            $params[':recherche'] = '%' . $recherche . '%';
        }

        if ($statut !== '') {
            if ($statut === 'en retard') {
                $sql .= " AND LOWER(statut) IN ('en cours', 'en_cours')
                    AND date_retour_prevue < DATE('now')";
            } else {
                $sql .= " AND REPLACE(LOWER(statut), '_', ' ') = LOWER(:statut)";
                $params[':statut'] = $statut;
            }
        }

        if ($dateDebut !== '') {
            $sql .= " AND date_pret >= :dateDebut";
            $params[':dateDebut'] = $dateDebut;
        }

        if ($dateFin !== '') {
            $sql .= " AND date_pret <= :dateFin";
            $params[':dateFin'] = $dateFin . ' 23:59:59';
        }

        // Un adhérent ne voit que ses propres prêts
        if ($idAdherent > 0) {
            $sql .= " AND id_utilisateur = :idAdherent";
            $params[':idAdherent'] = $idAdherent;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Suggestions pour la recherche de la liste des prêts :
     * titres des livres et noms complets des adhérents ayant des prêts.
     *
     * @return list<string>
     */
    public function suggestionsRecherche(int $idAdherent = 0): array
    {
        $filtre = $idAdherent > 0 ? ' AND id_utilisateur = :idAdherent' : '';

        $sql = "SELECT titre_livre AS libelle
                FROM v_prets
                WHERE titre_livre IS NOT NULL" . $filtre . "
            UNION
            SELECT prenom_adherent || ' ' || nom_adherent
                FROM v_prets
                WHERE prenom_adherent IS NOT NULL
                AND nom_adherent IS NOT NULL" . $filtre . "
            ORDER BY libelle";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($idAdherent > 0 ? [':idAdherent' => $idAdherent] : []);

        return array_values(array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN)));
    }

    public function trouver(int $id): ?array
    {
        $sql = "SELECT *
            FROM v_prets
            WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $pret = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($pret === false) {
            return null;
        }

        return $pret;
    }

    /**
     * Enregistrer un prêt effectué par un bibliothécaire
     * au nom d'un adhérent.
     */
    public function creer(
        int $idLivre,
        int $idUtilisateur,
        int $idBibliothecaire
    ): array {
        try {
            $this->db->beginTransaction();

            // 1. Vérifier que le livre existe et n'est pas supprimé
            $sql = "SELECT nombre_exemplaires
                FROM livre
                WHERE id = :id
                AND deleted_at IS NULL";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $idLivre]);

            $livre = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($livre === false) {
                $this->db->rollBack();

                return [
                    'succes' => false,
                    'message' => 'Livre introuvable.'
                ];
            }

            // 2. Vérifier le nombre d'exemplaires disponibles
            $sql = "SELECT COUNT(*)
                FROM pret p
                INNER JOIN statut_pret s ON s.id = p.id_statut
                WHERE p.id_livre = :id_livre
                AND LOWER(s.nom) IN ('en cours', 'en_cours')";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_livre' => $idLivre]);

            $empruntes = (int) $stmt->fetchColumn();

            if ($empruntes >= (int) $livre['nombre_exemplaires']) {
                $this->db->rollBack();

                return [
                    'succes' => false,
                    'message' => 'Aucun exemplaire disponible.'
                ];
            }

            // 3. Vérifier que l'adhérent n'a pas déjà 3 prêts en cours
            $sql = "SELECT COUNT(*)
                FROM pret p
                INNER JOIN statut_pret s ON s.id = p.id_statut
                WHERE p.id_utilisateur = :id_utilisateur
                AND LOWER(s.nom) IN ('en cours', 'en_cours')";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_utilisateur' => $idUtilisateur
            ]);

            $nombrePrets = (int) $stmt->fetchColumn();

            if ($nombrePrets >= 3) {
                $this->db->rollBack();

                return [
                    'succes' => false,
                    'message' => 'Cet adhérent a déjà atteint la limite de 3 prêts.'
                ];
            }

            // 4. Récupérer le statut initial
            $sql = "SELECT id
                FROM statut_pret
                WHERE LOWER(nom) IN ('en cours', 'en_cours')
                LIMIT 1";

            $stmt = $this->db->query($sql);
            $idStatut = $stmt->fetchColumn();

            if ($idStatut === false) {
                $this->db->rollBack();

                return [
                    'succes' => false,
                    'message' => 'Statut en cours introuvable.'
                ];
            }

            // 5. Enregistrer le prêt avec le bibliothécaire
            $sql = "INSERT INTO pret (
                    id_livre,
                    id_utilisateur,
                    id_bibliothecaire,
                    date_retour_prevue,
                    id_statut
                )
                VALUES (
                    :id_livre,
                    :id_utilisateur,
                    :id_bibliothecaire,
                    DATE('now', '+14 days'),
                    :id_statut
                )";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':id_livre' => $idLivre,
                ':id_utilisateur' => $idUtilisateur,
                ':id_bibliothecaire' => $idBibliothecaire,
                ':id_statut' => $idStatut
            ]);

            $this->db->commit();

            return [
                'succes' => true,
                'message' => 'Prêt enregistré avec succès.'
            ];

        } catch (\Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            return [
                'succes' => false,
                'message' => 'Une erreur est survenue lors de l’enregistrement du prêt.'
            ];
        }
    }

    /**
     * Enregistrer le retour d'un livre.
     */
    public function retourner(int $id): bool
    {
        $sql = "UPDATE pret
            SET id_statut = (
                SELECT id
                FROM statut_pret
                WHERE LOWER(nom) = 'rendu'
                LIMIT 1
            )
            WHERE id = :id
            AND id_statut IN (
                SELECT id
                FROM statut_pret
                WHERE LOWER(nom) IN ('en cours', 'en_cours')
            )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function aDejaEmprunte(
        int $idLivre,
        int $idUtilisateur
    ): bool {
        $sql = "SELECT COUNT(*)
            FROM pret p
            INNER JOIN statut_pret s ON s.id = p.id_statut
            WHERE p.id_livre = :id_livre
            AND p.id_utilisateur = :id_utilisateur
            AND LOWER(s.nom) IN ('en cours', 'en_cours')";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':id_livre' => $idLivre,
            ':id_utilisateur' => $idUtilisateur
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }
}