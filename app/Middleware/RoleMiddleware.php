<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * Base des middlewares de rôle : connexion obligatoire, puis rôle autorisé.
 * - visiteur      -> redirection vers /connexion (hérité de AuthMiddleware)
 * - mauvais rôle  -> page 403
 *
 * Les sous-classes ne définissent que $rolesAutorises.
 */
abstract class RoleMiddleware extends AuthMiddleware
{
    /** @var list<string> */
    protected array $rolesAutorises = [];

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        if (!$this->auth->estConnecte()) {
            parent::before($params);
            return;
        }

        if ($this->auth->aUnRole($this->rolesAutorises)) {
            return;
        }

        $page = $this->app->view()->fetch('erreurs/403', [
            'titre' => 'Accès interdit',
        ]);

        $this->app->halt(403, $page);
    }
}
