<?php

namespace App\Controller;

use App\Utils\FlashData;
use App\Model\Utilisateur;
use App\Model\Langue;
use flight\Engine;
use PDO;

class AuthController
{
    private Engine $app;
    private Utilisateur $utilisateur;
    private Langue $langue;

    public function __construct(
        Engine $app, 
        Utilisateur $utilisateur,
        Langue $langue,
    )
    {
        $this->app = $app;
        $this->utilisateur = $utilisateur;
        $this->langue = $langue;
    }

    // funciton to get page inscription
    public function afficherInscription()
    {
        $langues = $this->langue->findAll();

        $this->app->render('auth/inscription', [
            'titre' => 'Inscription',
            'langues' => $langues,
            'erreur' => FlashData::getFlash("inscription-error"),
            'old' => FlashData::getOldInput()
        ]);
    }

    // function to ccontrol connexion
    public function connexion() {
        // get data from post
        $request = $this->app->request();
        $data = $request->data->getData();

        // find utilisateur by email
        $user = $this->utilisateur->findByEmail($data['email']);

        if (!$user || !password_verify($data['mdp'], $user['mdp'])) {
            FlashData::setFlash("connexion-error", "Email ou mot de passe incorrect");
            FlashData::setOldInput([
                'email' => $data['email']
            ]);

            $this->app->redirect('/connexion');
            return;
        }

        $this->app->redirect('/');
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