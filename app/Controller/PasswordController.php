<?php

namespace App\Controller;

use App\Utils\Auth;
use App\Utils\FlashData;
use App\Model\Utilisateur;
use App\Model\Langue;
use App\Model\Role;
use flight\Engine;

class PasswordController
{
    private Engine $app;

    public function __construct(
        Engine $app,
    ) {
        $this->app = $app;
    }

    public function index(): void
    {
        $this->app->render('password/index', [
            'titre' => 'Réinitialiser Mot de passe - Bibliothèque',
        ]);
    }
}
