<?php

declare(strict_types=1);

namespace App\Controller;

use App\Helpers\Pagination;
use App\Model\AuditLog;
use DateTime;
use DateTimeZone;
use Exception;
use flight\Engine;

/**
 * Écran /admin/journal : journal des actions, réservé à l'administrateur
 * (AdminMiddleware dans routes.php).
 */
class AuditLogController
{
    /** Lignes par page. */
    private const PAR_PAGE = 20;

    /** Libellé et couleur (badge Bootstrap) de chaque action. */
    private const ACTIONS = [
        AuditLog::CONNEXION => ['Connexion', 'text-bg-success'],
        AuditLog::CONNEXION_ECHEC => ['Connexion échouée', 'text-bg-danger'],
        AuditLog::DECONNEXION => ['Déconnexion', 'text-bg-secondary'],
        AuditLog::CREATION => ['Création', 'text-bg-primary'],
        AuditLog::MODIFICATION => ['Modification', 'text-bg-info'],
        AuditLog::SUPPRESSION => ['Suppression', 'text-bg-warning'],
        AuditLog::RESTAURATION => ['Restauration', 'text-bg-success'],
        AuditLog::CHANGEMENT_ROLE => ['Changement de rôle', 'text-bg-dark'],
    ];

    /** Libellés des clés de "details". */
    private const LIBELLES_DETAILS = [
        'email' => 'Email',
        'motif' => 'Motif',
        'ip' => 'IP',
        'type' => 'Type',
        'titre' => 'Titre',
        'isbn' => 'ISBN',
        'nom' => 'Nom',
        'prenom' => 'Prénom',
        'role' => 'Rôle',
        'origine' => 'Origine',
        'nombre_exemplaires' => 'Exemplaires',
        'changements' => 'Changements',
    ];

    private Engine $app;
    private AuditLog $journal;

    public function __construct(Engine $app, AuditLog $journal)
    {
        $this->app = $app;
        $this->journal = $journal;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;

        // Filtres : toute valeur inconnue ou mal formée est ignorée
        $action = (string) ($query['action'] ?? '');
        if (!in_array($action, AuditLog::actions(), true)) {
            $action = '';
        }

        $idUtilisateur = max(0, (int) ($query['utilisateur'] ?? 0));
        $dateDebut = $this->jourValide((string) ($query['date_debut'] ?? ''));
        $dateFin = $this->jourValide((string) ($query['date_fin'] ?? ''));

        $filtres = [
            'action' => $action,
            'id_utilisateur' => $idUtilisateur,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
        ];

        $pagination = new Pagination(
            $this->journal->compter($filtres),
            self::PAR_PAGE,
            (int) ($query['page'] ?? 1),
            [
                'action' => $action,
                'utilisateur' => $idUtilisateur > 0 ? $idUtilisateur : '',
                'date_debut' => $dateDebut,
                'date_fin' => $dateFin,
            ],
            '/admin/journal'
        );

        $lignes = $this->journal->rechercher($filtres, $pagination->getPerPage(), $pagination->getOffset());

        $this->app->render('admin/journal', [
            'titre' => 'Journal des actions',
            'lignes' => array_map([$this, 'preparerLigne'], $lignes),
            'pagination' => $pagination,
            'actions' => array_map(static fn (array $a): string => $a[0], self::ACTIONS),
            'utilisateurs' => $this->journal->utilisateurs(),
            'action' => $action,
            'idUtilisateur' => $idUtilisateur,
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
            'fuseau' => date_default_timezone_get(),
        ]);
    }

    /**
     * Ligne du journal prête à afficher (textes bruts : la vue échappe).
     *
     * @param array<string, mixed> $ligne
     * @return array{date: string, action: string, badge: string, auteur: string, cible: string, details: list<string>}
     */
    public function preparerLigne(array $ligne): array
    {
        $action = (string) $ligne['action'];
        [$libelle, $badge] = self::ACTIONS[$action] ?? [$action, 'text-bg-secondary'];

        $auteur = '—';
        if (!empty($ligne['email_utilisateur'])) {
            $auteur = trim($ligne['prenom_utilisateur'] . ' ' . $ligne['nom_utilisateur'])
                . ' (' . $ligne['email_utilisateur'] . ')';
        } elseif (!empty($ligne['id_utilisateur'])) {
            $auteur = 'Utilisateur #' . $ligne['id_utilisateur'];
        }

        $cible = '';
        if (!empty($ligne['table_cible'])) {
            $cible = $ligne['table_cible'] . (!empty($ligne['id_cible']) ? ' #' . $ligne['id_cible'] : '');
        }

        $details = json_decode((string) ($ligne['details'] ?? ''), true);

        return [
            'date' => $this->dateLocale((string) $ligne['date_action']),
            'action' => $libelle,
            'badge' => $badge,
            'auteur' => $auteur,
            'cible' => $cible,
            'details' => is_array($details) ? $this->detailsLisibles($details) : [],
        ];
    }

    /**
     * {"titre":"A","changements":{"annee":{"avant":"1","apres":"2"}}}
     * -> ["Titre : A", "Changements : annee : 1 → 2"]
     *
     * @param array<mixed> $details
     * @return list<string>
     */
    private function detailsLisibles(array $details): array
    {
        $lignes = [];

        foreach ($details as $cle => $valeur) {
            $libelle = self::LIBELLES_DETAILS[$cle] ?? (string) $cle;

            if ($cle === 'changements' && is_array($valeur)) {
                $morceaux = [];
                foreach ($valeur as $champ => $changement) {
                    $avant = is_array($changement) ? (string) ($changement['avant'] ?? '') : '';
                    $apres = is_array($changement) ? (string) ($changement['apres'] ?? '') : '';
                    $morceaux[] = $champ . ' : ' . $avant . ' → ' . $apres;
                }
                $valeur = count($morceaux) > 0 ? implode(' ; ', $morceaux) : 'aucun';
            } elseif (is_array($valeur)) {
                $valeur = (string) json_encode($valeur, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } elseif (is_bool($valeur)) {
                $valeur = $valeur ? 'oui' : 'non';
            }

            $lignes[] = $libelle . ' : ' . (is_scalar($valeur) ? (string) $valeur : '');
        }

        return $lignes;
    }

    /** "2026-12-11 06:24:17" (UTC en base) -> "11/12/2026 06:24:17" dans le fuseau de l'application. */
    private function dateLocale(string $dateUtc): string
    {
        try {
            $date = new DateTime($dateUtc, new DateTimeZone('UTC'));
        } catch (Exception $e) {
            return $dateUtc;
        }

        return $date->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('d/m/Y H:i:s');
    }

    /** Garde "2026-12-11" seulement si c'est une vraie date, sinon "". */
    private function jourValide(string $jour): string
    {
        $date = DateTime::createFromFormat('!Y-m-d', $jour);

        return $date !== false && $date->format('Y-m-d') === $jour ? $jour : '';
    }
}
