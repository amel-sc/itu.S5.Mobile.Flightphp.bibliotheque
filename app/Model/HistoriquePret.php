<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

/**
 * Historique des statuts de prêt : table historique_pret.
 *
 * Une ligne par changement de statut (ancien statut NULL à la création du prêt).
 *
 * Contrairement au journal des actions, une erreur d'écriture n'est PAS ignorée :
 * l'historique fait partie du prêt. enregistrer() est appelé dans la même
 * transaction que le changement de statut ; si l'écriture échoue, l'exception
 * PDO annule tout (le statut ne change pas sans son historique).
 */
class HistoriquePret
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Enregistre un changement de statut et renvoie l'identifiant de la ligne.
     *
     * @param int $idPret prêt concerné
     * @param int|null $idAncienStatut null à la création du prêt
     * @param int $idNouveauStatut statut après le changement
     * @param int|null $idUtilisateur auteur du changement (null / 0 : inconnu)
     *
     * @throws \PDOException si l'écriture échoue (la transaction appelante est annulée)
     */
    public function enregistrer(
        int $idPret,
        ?int $idAncienStatut,
        int $idNouveauStatut,
        ?int $idUtilisateur
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO historique_pret (id_pret, id_ancien_statut, id_nouveau_statut, id_utilisateur)
            VALUES (:id_pret, :ancien, :nouveau, :utilisateur)'
        );

        $stmt->execute([
            ':id_pret' => $idPret,
            ':ancien' => $idAncienStatut,
            ':nouveau' => $idNouveauStatut,
            ':utilisateur' => $idUtilisateur !== null && $idUtilisateur > 0 ? $idUtilisateur : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Historique d'un prêt, du plus ancien au plus récent,
     * avec le nom des statuts et de l'auteur de chaque changement.
     *
     * @return list<array<string, mixed>>
     */
    public function listerParPret(int $idPret): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                h.id,
                h.id_pret,
                h.id_ancien_statut,
                h.id_nouveau_statut,
                h.id_utilisateur,
                h.date_changement,
                ancien.nom AS ancien_statut,
                nouveau.nom AS nouveau_statut,
                u.nom AS nom_utilisateur,
                u.prenom AS prenom_utilisateur
            FROM historique_pret h
            LEFT JOIN statut_pret ancien ON ancien.id = h.id_ancien_statut
            INNER JOIN statut_pret nouveau ON nouveau.id = h.id_nouveau_statut
            LEFT JOIN utilisateur u ON u.id = h.id_utilisateur
            WHERE h.id_pret = :id_pret
            ORDER BY h.date_changement ASC, h.id ASC'
        );

        $stmt->execute([':id_pret' => $idPret]);

        /** @var list<array<string, mixed>> $lignes */
        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $lignes;
    }
}
