<?php

namespace App\Controller;

use App\Model\Formation;
use flight\Engine;
use PDO;

class AuthController
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function connexion()
    {
        $this->app->render('auth/connexion', [
            'titre' => 'Connexion',
        ]);
    }
}