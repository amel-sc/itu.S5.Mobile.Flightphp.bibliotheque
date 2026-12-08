<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Statistique;
use DateTimeImmutable;
use flight\Engine;

/**
 * Tableau de bord (bibliothécaire / admin) : 4 indicateurs + prêts par mois.
 * Accès contrôlé par GestionMiddleware dans routes.php.
 */
class DashboardController
{
    /** @var Engine */
    private Engine $app;

    private Statistique $statistique;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, Statistique $statistique)
    {
        $this->app = $app;
        $this->statistique = $statistique;
    }

    public function index(): void
    {
        $indicateurs = $this->statistique->indicateurs();

        // Chaque carte renvoie vers la liste filtrée qui affiche le même nombre
        $cartes = [
            [
                'libelle' => 'Prêts en cours',
                'valeur' => $indicateurs['prets_en_cours'],
                'lien' => '/prets?statut=' . rawurlencode('en cours'),
                'couleur' => 'primary',
                'aide' => 'Livres actuellement empruntés (retards compris)',
            ],
            [
                'libelle' => 'Prêts en retard',
                'valeur' => $indicateurs['prets_en_retard'],
                'lien' => '/prets?statut=' . rawurlencode('en retard'),
                'couleur' => 'danger',
                'aide' => 'Date de retour dépassée, à relancer',
            ],
            [
                'libelle' => 'Livres au catalogue',
                'valeur' => $indicateurs['livres_catalogue'],
                'lien' => '/livres',
                'couleur' => 'success',
                'aide' => 'Titres disponibles dans le catalogue',
            ],
            [
                'libelle' => 'Adhérents actifs',
                'valeur' => $indicateurs['adherents_actifs'],
                'lien' => '/adherent',
                'couleur' => 'info',
                'aide' => 'Comptes adhérents non supprimés',
            ],
        ];

        $this->app->render('dashboard', [
            'titre' => 'Tableau de bord',
            'cartes' => $cartes,
            'pretsParMois' => $this->statistique->pretsParMois(12),
            'dateDonnees' => (new DateTimeImmutable())->format('d/m/Y à H:i'),
        ]);
    }
}
