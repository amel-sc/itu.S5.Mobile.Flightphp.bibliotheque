<?php

namespace App\Middleware;

use flight\Engine;

class AuthMiddleware
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): void
    {
        if (empty($_SESSION['user_id'])) {
            $this->app->redirect('/connexion');
            exit;
        }
    }
}