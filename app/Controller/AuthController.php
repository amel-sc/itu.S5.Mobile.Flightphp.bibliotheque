<?php

namespace App\Controller;

use App\Utils\FlashData;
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
        $request = $this->app->request();
        $data = $request->data->getData();

        // find utilisateur by email
        $user = $this->utilisateur->findByEmail($data['email']);

        if (!$user) {
            FlashData::setFlash("connexion-error", "Email introuvable");
            FlashData::setOldInput([
                'email' => $data['email']
            ]);
        }

        $this->app->redirect('/connexion');
    }

    // function to show page connexion
    public function afficherConnexion()
    {
        $this->app->render('auth/connexion', [
            'titre' => 'Connexion',
            'erreur' => FlashData::getFlash("connexion-error"),
            'old' => FlashData::getOldInput()
        ]);
    }
}