<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;
use PDO;

/**
 * Indicateurs du tableau de bord.
 *
 * Les requêtes reprennent les mêmes vues SQL (v_prets, v_livres) et les mêmes
 * conditions que les listes (Pret::compter, Livre::compter,
 * Utilisateur::listerAdherents) : le chiffre d'une carte est toujours égal au
 * nombre de lignes de la liste filtrée vers laquelle elle renvoie.
 */
class Statistique
{
    private const MOIS_COURTS = [
        1 => 'janv.', 2 => 'févr.', 3 => 'mars', 4 => 'avr.', 5 => 'mai', 6 => 'juin',
        7 => 'juil.', 8 => 'août', 9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.',
    ];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return array{prets_en_cours: int, prets_en_retard: int, livres_catalogue: int, adherents_actifs: int}
     */
    public function indicateurs(): array
    {
        return [
            // = /prets?statut=en cours
            'prets_en_cours' => $this->compter(
                "SELECT COUNT(*) FROM v_prets
                WHERE REPLACE(LOWER(statut), '_', ' ') = 'en cours'"
            ),
            // = /prets?statut=en retard
            'prets_en_retard' => $this->compter(
                "SELECT COUNT(*) FROM v_prets
                WHERE LOWER(statut) IN ('en cours', 'en_cours')
                AND date_retour_prevue < DATE('now')"
            ),
            // = /livres
            'livres_catalogue' => $this->compter(
                "SELECT COUNT(*) FROM v_livres WHERE deleted_at IS NULL"
            ),
            // = liste des adhérents (comptes non supprimés)
            'adherents_actifs' => $this->compter(
                "SELECT COUNT(*)
                FROM utilisateur u
                INNER JOIN role r ON r.id = u.id_role
                WHERE LOWER(r.nom) = 'adherent'
                AND u.deleted_at IS NULL"
            ),
        ];
    }

    /**
     * Nombre de prêts par mois sur les $nombreMois derniers mois (mois courant
     * inclus), y compris les mois sans prêt (total 0), du plus ancien au plus récent.
     *
     * @return list<array{mois: string, libelle: string, total: int}>
     */
    public function pretsParMois(int $nombreMois = 12, ?DateTimeImmutable $reference = null): array
    {
        $nombreMois = max(1, $nombreMois);
        $reference = ($reference ?? new DateTimeImmutable())->modify('first day of this month');
        $debut = $reference->modify('-' . ($nombreMois - 1) . ' months');

        $sql = "SELECT strftime('%Y-%m', date_pret) AS mois, COUNT(*) AS total
            FROM v_prets
            WHERE date_pret >= :debut
            GROUP BY mois";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':debut' => $debut->format('Y-m-d')]);

        $totaux = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $totaux[(string) $ligne['mois']] = (int) $ligne['total'];
        }

        $resultat = [];
        for ($i = 0; $i < $nombreMois; $i++) {
            $mois = $debut->modify('+' . $i . ' months');
            $cle = $mois->format('Y-m');

            $resultat[] = [
                'mois' => $cle,
                'libelle' => self::MOIS_COURTS[(int) $mois->format('n')] . ' ' . $mois->format('Y'),
                'total' => $totaux[$cle] ?? 0,
            ];
        }

        return $resultat;
    }

    private function compter(string $sql): int
    {
        $stmt = $this->db->query($sql);

        return $stmt === false ? 0 : (int) $stmt->fetchColumn();
    }
}
