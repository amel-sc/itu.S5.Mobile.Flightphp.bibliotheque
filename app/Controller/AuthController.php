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

    public function inscription() {
        // get data from post
        $request = $this->app->request();
        $data = $request->data->getData();

        $old = [
            'email' => $data['email'],
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'langue' => $data['langue'],
        ];

        // verify if email already exist
        $user = $this->utilisateur->findByEmail($data['email']);
        if ($user) {
            FlashData::setFlash("inscription-error", "Email est déjà associé à un compte");
            FlashData::setOldInput($old);

            $this->app->redirect('/inscription');
            return;
        }

        // verify if langue exist
        if (!$this->langue->findById($data['langue'])) {
            FlashData::setFlash("inscription-error", "Une erreur s'est produite lors de l'inscription");
            FlashData::setOldInput($old);

            $this->app->redirect('/inscription');
            return;
        }

        // verify passwords length
        if (strlen($data['mdp']) < 8) {
            FlashData::setFlash("inscription-error", "Mot de passe trop court");
            FlashData::setOldInput($old);

            $this->app->redirect('/inscription');
            return;
        }

        // create user
        

        $this->app->redirect('/connexion');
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
        
        $old = [
            'email' => $data['email'],
        ];

        // find utilisateur by email
        $user = $this->utilisateur->findByEmail($data['email']);

        if (!$user || !password_verify($data['mdp'], $user['mdp'])) {
            FlashData::setFlash("connexion-error", "Email ou mot de passe incorrect");
            FlashData::setOldInput($old);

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