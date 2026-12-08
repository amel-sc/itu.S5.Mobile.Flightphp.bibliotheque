<?php

namespace App\Controller;

use App\Utils\FlashData;
use App\Model\Utilisateur;
use App\Model\Langue;
use flight\Engine;
use PDO;

class UtilisateurController
{
    private Engine $app;
    private Utilisateur $utilisateur;
    private Langue $langue;

    public function __construct(
        Engine $app, 
        Utilisateur $utilisateur,
        Langue $langue
    )
    {
        $this->app = $app;
        $this->utilisateur = $utilisateur;
        $this->langue = $langue;
    }

    // function to control for of profil
    public function formControl() {
        // get data sended
        $data = $this->app->request()->data->getData();

        $old = [
            'email' => (string) ($data['email'] ?? ''),
            'nom' => (string) ($data['nom'] ?? ''),
            'prenom' => (string) ($data['prenom'] ?? ''),
            'langue' => (string) ($data['langue'] ?? ''),
        ];

        // champs obligatoire
        if (
            trim($old['email']) === ''
            || trim($old['nom']) === ''
            || trim($old['prenom']) === ''
            || $old['langue'] === ''
            || !isset($data['mdp'])
        ) { 
            FlashData::setOldInput($old);
            $this->app->redirect('/profil/form');
        }

        $this->app->redirect('/profil/form');
    }

    // function to get form to modify profil
    public function form() {
        // get utilisateur by id
        $user = $this->utilisateur->findByIdDetail($_SESSION['id_user']);

        if (!$user) {
            $this->app->redirect('/connexion');
            return;
        }

        // get lnague
        $langues = $this->langue->findAll();

        $this->app->render('profil/form', [
            'titre' => 'Profil utilisateur',
            'utilisateur' => $user,
            'langues' => $langues,
            'nonce' => $this->app->get('csp_nonce')
        ]);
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