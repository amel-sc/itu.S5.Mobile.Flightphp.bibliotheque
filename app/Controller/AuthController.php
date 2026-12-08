<?php

namespace App\Controller;

use App\Utils\FlashData;
use App\Model\Utilisateur;
use App\Model\Langue;
use App\Model\Role;
use flight\Engine;
use PDO;

class AuthController
{
    private Engine $app;
    private Utilisateur $utilisateur;
    private Langue $langue;
    private Role $role;

    public function __construct(
        Engine $app, 
        Utilisateur $utilisateur,
        Langue $langue,
        Role $role,
    )
    {
        $this->app = $app;
        $this->utilisateur = $utilisateur;
        $this->langue = $langue;
        $this->role = $role;
    }

    // function to disconnect 
    public function deconnexion() {
        // Vider les données de session
        $_SESSION = [];

        // Détruire la session
        session_destroy();

        // Rediriger vers la connexion
        $this->app->redirect('/connexion');
    }

    // function to control connexion
    public function inscription() {
        // get data from post
        $request = $this->app->request();
        $data = $request->data->getData();

        // verify if data sended are empty
        if (
            !isset($data['email']) || 
            !isset($data['nom']) || 
            !isset($data['prenom']) || 
            !isset($data['langue']) || 
            !isset($data['mdp'])
        ) {
            FlashData::setFlash("inscription-error", "Une erreur s'est produite lors de l'inscription");
            FlashData::setOldInput($old);

            $this->app->redirect('/inscription');
            return;
        }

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

        // find role for adherent
        $role = $this->role->findByNom("adherent");

        // data for insertion
        $new = [
            'email' => $data['email'],
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'id_langue' => $data['langue'],
            'id_role' => $role['id'],
            'mdp' => $data['mdp']
        ];

        $this->utilisateur->new($new);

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
            'old' => FlashData::getOldInput(),
            'nonce' => $this->app->get('csp_nonce')
        ]);
    }

    // function to ccontrol connexion
    public function connexion() {
        // get data from post
        $request = $this->app->request();
        $data = $request->data->getData();

        // verify if value sended are empty
        if (!isset($data['email']) || !isset($data['mdp'])) {
            FlashData::setFlash("connexion-error", "Email ou mot de passe incorrect");
            FlashData::setOldInput($old);

            $this->app->redirect('/connexion');
            return;
        }
        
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

        // save user id in session
        $_SESSION['id_user'] = $user['id'];
        // find role by id
        $role = $this->role->findById($user['id_role']);
        $_SESSION['role_user'] = $role['nom'];

        $this->app->redirect('/home');
    }

    // function to show page connexion
    public function afficherConnexion()
    {
        $this->app->render('auth/connexion', [
            'titre' => 'Connexion',
            'erreur' => FlashData::getFlash("connexion-error"),
            'old' => FlashData::getOldInput(),
            'nonce' => $this->app->get('csp_nonce')
        ]);
    }
}