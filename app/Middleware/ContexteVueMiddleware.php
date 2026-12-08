<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Auth;
use flight\Engine;

/**
 * Partage avec toutes les vues l'utilisateur connecté, son rôle et la page
 * courante (menu actif). Les contrôleurs n'ont plus à passer 'role' à render().
 *
 * Attaché au groupe racine dans routes.php : s'exécute pour toutes les routes.
 */
class ContexteVueMiddleware
{
    /** @var Engine */
    private Engine $app;

    private Auth $auth;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, Auth $auth)
    {
        $this->app = $app;
        $this->auth = $auth;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        $chemin = parse_url((string) $this->app->request()->url, PHP_URL_PATH);

        $this->app->view()->set([
            'utilisateurConnecte' => $this->auth->utilisateur(),
            'role' => $this->auth->role(),
            'cheminActuel' => is_string($chemin) ? $chemin : '/',
        ]);
    }
}
