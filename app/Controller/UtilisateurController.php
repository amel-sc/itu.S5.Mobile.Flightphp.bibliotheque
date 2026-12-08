<?php

namespace App\Controller;

use App\Utils\FlashData;
use App\Model\Utilisateur;
use flight\Engine;
use PDO;

class UtilisateurController
{
    private Engine $app;
    private Utilisateur $utilisateur;

    public function __construct(
        Engine $app, 
        Utilisateur $utilisateur,
    )
    {
        $this->app = $app;
        $this->utilisateur = $utilisateur;
    }

    // function to get profil user
    public function index() {
        // get utilisateur by id
        $user = $this->utilisateur->findByIdDetail($_SESSION['id_user']);

        if (!$user) {
            $this->app->redirect('/connexion');
            return;
        }

        $this->app->render('profil/index', [
            'titre' => 'Profil utilisateur',
            'utilisateur' => $user,
            'nonce' => $this->app->get('csp_nonce')
        ]);
    }
}