<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\Engine;
use App\Model\Utilisateur;

/**
 * Welcome page controller — canonical controller example for the skeleton.
 *
 * No Flight:: facade. No $_ENV. Inject what you need.
 */
class AdherentController
{
    private Engine $app;
    private Utilisateur $utilisateur;

    public function __construct(Engine $app, Utilisateur $utilisateur)
    {
        $this->app = $app;
        $this->utilisateur = $utilisateur;
    }

    public function index(): void
    {
        $this->app->render('adherent/index', [
            'nonce' => $this->app->get('csp_nonce')
        ]);
    }
    public function destroy(string $id): void
    {
        $id = (int) $id;

        if ($id <= 0) {
            $this->app->halt(400, 'Identifiant invalide.');
            return;
        }

        $resultat = $this->utilisateur->supprimer($id);

        if (!$resultat['succes']) {
            $this->app->halt(400, $resultat['message']);
            return;
        }

        $this->app->redirect('/adherents');
    }
}
