<?php

namespace App\Controller;

use App\Model\Utilisateur;
use flight\Engine;
use PDO;

class AuthController
{
    private Engine $app;
    private Utilisateur $utilisateur;

    public function __construct(Engine $app, Utilisateur $utilisateur)
    {
        $this->app = $app;
        $this->utilisateur = $utilisateur;
    }

    // function to ccontrol connexion
    public function connexion() {
        // get data from post
        $data = $this->app->data->getData();

        $this->app->redirect('auth/connexion', [
            'email' => $data['email'],
            'mdp' => $data['mdp'],
        ]);
    }

    // function to show page connexion
    public function afficherConnexion()
    {
        $this->app->render('auth/connexion', [
            'titre' => 'Connexion',
        ]);
    }
}