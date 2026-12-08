<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Auth;
use App\Utils\FlashData;
use flight\Engine;

/**
 * Exige un utilisateur connecté (n'importe quel rôle).
 * Sinon : redirection vers /connexion avec un message.
 */
class AuthMiddleware
{
    /** @var Engine */
    protected Engine $app;

    protected Auth $auth;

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
        if ($this->auth->estConnecte()) {
            return;
        }

        FlashData::setFlash('connexion-error', 'Veuillez vous connecter pour accéder à cette page.');

        // halt() vide le corps, envoie les en-têtes (dont Location) et arrête la requête
        $this->app->response()->header('Location', '/connexion');
        $this->app->halt(303);
    }
}
