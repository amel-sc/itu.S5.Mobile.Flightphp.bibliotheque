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
        int $offset = 0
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
        )";
            $params[':recherche'] = '%' . $recherche . '%';
        }

        if ($statut !== '') {
            if ($statut === 'en retard') {
                $sql .= " AND LOWER(statut) IN ('en cours', 'en_cours')
                      AND date_retour_prevue < DATE('now')";
            } else {
                $sql .= " AND LOWER(statut) = LOWER(:statut)";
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

        $colonnesAutorisees = ['date_pret', 'date_retour_prevue', 'titre_livre', 'nom_adherent', 'statut'];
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
        string $dateFin = ''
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
        )";
            $params[':recherche'] = '%' . $recherche . '%';
        }

        if ($statut !== '') {
            if ($statut === 'en retard') {
                $sql .= " AND LOWER(statut) IN ('en cours', 'en_cours')
                      AND date_retour_prevue < DATE('now')";
            } else {
                $sql .= " AND LOWER(statut) = LOWER(:statut)";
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

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }
}