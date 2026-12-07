<?php

namespace App\Controller;

use App\Model\Formation;
use flight\Engine;
use PDO;

class FormationController
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        $this->app->render('auth/connexion', [
            'titre' => 'Connexion',
        ]);
    }
}