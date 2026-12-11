<?php

declare(strict_types=1);

namespace App\Model;

use DateTime;
use DateTimeZone;
use PDO;
use PDOException;

/**
 * Journal des actions (audit) : table journal_action.
 *
 * Point d'entrée unique pour écrire dans le journal. Les contrôleurs appellent
 * enregistrer() et n'écrivent jamais eux-mêmes dans journal_action.
 *
 * Données sensibles : toute clé de $details dont le nom contient mdp, password,
 * jeton, token, secret… est retirée avant l'écriture (même dans un sous-tableau).
 */
class AuditLog
{
    // Actions enregistrées (colonne "action")
    public const CONNEXION = 'connexion';
    public const CONNEXION_ECHEC = 'connexion_echec';
    public const DECONNEXION = 'deconnexion';
    public const CREATION = 'creation';
    public const MODIFICATION = 'modification';
    public const SUPPRESSION = 'suppression';
    public const RESTAURATION = 'restauration';
    public const CHANGEMENT_ROLE = 'changement_role';

    // Type de suppression (dans les détails)
    public const SUPPRESSION_LOGIQUE = 'logique';
    public const SUPPRESSION_DEFINITIVE = 'definitive';

    /** Morceaux de noms de clés jamais écrits dans le journal. */
    private const CLES_SENSIBLES = ['mdp', 'password', 'passwd', 'pwd', 'jeton', 'token', 'secret', 'csrf', 'hash'];

    /** Longueur maximale d'une valeur texte dans les détails. */
    private const LONGUEUR_MAX = 255;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }
    /** @param array<string, mixed> $details */

    public function enregistrer(
        string $action,
        ?int $idUtilisateur = null,
        ?string $tableCible = null,
        ?int $idCible = null,
        array $details = []
    ): bool {
        $details = $this->nettoyer($details);

        $json = null;
        if (count($details) > 0) {
            $encode = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $json = $encode === false ? null : $encode;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO journal_action (id_utilisateur, action, table_cible, id_cible, details)
                VALUES (?, ?, ?, ?, ?)'
            );

            return $stmt->execute([
                $idUtilisateur !== null && $idUtilisateur > 0 ? $idUtilisateur : null,
                $action,
                $tableCible,
                $idCible,
                $json,
            ]);
        } catch (PDOException $e) {
            error_log('Journal des actions : écriture impossible (' . $e->getMessage() . ')');

            return false;
        }
    }

    /**
     * Retire les données sensibles et raccourcit les textes trop longs.
     *
     * @param array<mixed> $details
     * @return array<mixed>
     */
    public function nettoyer(array $details): array
    {
        $propre = [];

        foreach ($details as $cle => $valeur) {
            if (is_string($cle) && $this->estSensible($cle)) {
                continue;
            }

            if (is_array($valeur)) {
                $valeur = $this->nettoyer($valeur);
            } elseif (is_string($valeur) && mb_strlen($valeur) > self::LONGUEUR_MAX) {
                $valeur = mb_substr($valeur, 0, self::LONGUEUR_MAX) . '…';
            } elseif (is_object($valeur)) {
                // Pas d'objet dans le journal (il pourrait contenir n'importe quoi)
                continue;
            }

            $propre[$cle] = $valeur;
        }

        return $propre;
    }

    // =========================================================
    // Lecture : écran /admin/journal
    // =========================================================

    /**
     * Toutes les actions connues (filtre de l'écran du journal).
     *
     * @return list<string>
     */
    public static function actions(): array
    {
        return [
            self::CONNEXION,
            self::CONNEXION_ECHEC,
            self::DECONNEXION,
            self::CREATION,
            self::MODIFICATION,
            self::SUPPRESSION,
            self::RESTAURATION,
            self::CHANGEMENT_ROLE,
        ];
    }

    /**
     * Nombre de lignes du journal qui correspondent aux filtres.
     *
     * @param array{action?: string, id_utilisateur?: int, date_debut?: string, date_fin?: string} $filtres
     */
    public function compter(array $filtres = []): int
    {
        [$where, $params] = $this->conditions($filtres);

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM journal_action j' . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Lignes du journal, les plus récentes d'abord, avec l'auteur de l'action.
     *
     * @param array{action?: string, id_utilisateur?: int, date_debut?: string, date_fin?: string} $filtres
     * @return list<array<string, mixed>>
     */
    public function rechercher(array $filtres = [], int $limite = 20, int $offset = 0): array
    {
        [$where, $params] = $this->conditions($filtres);

        $sql = 'SELECT j.*, u.nom AS nom_utilisateur, u.prenom AS prenom_utilisateur, u.email AS email_utilisateur
            FROM journal_action j
            LEFT JOIN utilisateur u ON u.id = j.id_utilisateur'
            . $where
            . ' ORDER BY j.date_action DESC, j.id DESC
            LIMIT ' . max(1, $limite) . ' OFFSET ' . max(0, $offset);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        /** @var list<array<string, mixed>> $lignes */
        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $lignes;
    }

    /**
     * Utilisateurs qui apparaissent dans le journal (filtre "utilisateur").
     *
     * @return list<array<string, mixed>>
     */
    public function utilisateurs(): array
    {
        $stmt = $this->db->query(
            'SELECT DISTINCT u.id, u.nom, u.prenom, u.email
            FROM journal_action j
            INNER JOIN utilisateur u ON u.id = j.id_utilisateur
            ORDER BY u.nom, u.prenom'
        );

        if ($stmt === false) {
            return [];
        }

        /** @var list<array<string, mixed>> $lignes */
        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $lignes;
    }

    /**
     * Clause WHERE et paramètres à partir des filtres.
     * Les dates du filtre sont des jours (Y-m-d) dans le fuseau de l'application ;
     * date_action est en UTC (CURRENT_TIMESTAMP de SQLite).
     *
     * @param array{action?: string, id_utilisateur?: int, date_debut?: string, date_fin?: string} $filtres
     * @return array{0: string, 1: array<string, int|string>}
     */
    private function conditions(array $filtres): array
    {
        $conditions = [];
        $params = [];

        if (($filtres['action'] ?? '') !== '') {
            $conditions[] = 'j.action = :action';
            $params[':action'] = $filtres['action'];
        }

        if (($filtres['id_utilisateur'] ?? 0) > 0) {
            $conditions[] = 'j.id_utilisateur = :id_utilisateur';
            $params[':id_utilisateur'] = $filtres['id_utilisateur'];
        }

        $debut = $this->debutDuJourEnUtc($filtres['date_debut'] ?? '');
        if ($debut !== null) {
            $conditions[] = 'j.date_action >= :date_debut';
            $params[':date_debut'] = $debut;
        }

        // Date de fin incluse : jusqu'au début du jour suivant (exclu)
        $fin = $this->debutDuJourEnUtc($filtres['date_fin'] ?? '', '+1 day');
        if ($fin !== null) {
            $conditions[] = 'j.date_action < :date_fin';
            $params[':date_fin'] = $fin;
        }

        $where = count($conditions) > 0 ? ' WHERE ' . implode(' AND ', $conditions) : '';

        return [$where, $params];
    }

    /**
     * "2026-12-11" (fuseau de l'application) -> "2026-12-11 00:00:00" en UTC.
     * Null si la date est vide ou invalide.
     */
    private function debutDuJourEnUtc(string $jour, string $decalage = ''): ?string
    {
        $date = DateTime::createFromFormat('!Y-m-d', $jour);

        if ($date === false || $date->format('Y-m-d') !== $jour) {
            return null;
        }

        if ($decalage !== '') {
            $date->modify($decalage);
        }

        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private function estSensible(string $cle): bool
    {
        $cle = strtolower($cle);

        foreach (self::CLES_SENSIBLES as $morceau) {
            if (strpos($cle, $morceau) !== false) {
                return true;
            }
        }

        return false;
    }
}
