<?php

declare(strict_types=1);

namespace App\Model;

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
