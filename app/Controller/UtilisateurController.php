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

    // function to get form to modify profil
    public function formMdp() {
        $this->app->render('profil/formMdp', [
            'titre' => 'Profil utilisateur',
            'erreur' => FlashData::getFlash('erreur'),
            'old' => FlashData::getOldInput(),
            'nonce' => $this->app->get('csp_nonce')
        ]);
    }

    // function to control for of profil
    public function formControl() {
        // get data sended
        $data = $this->app->request()->data->getData();

        // find utilisateur in session
        if (!isset($_SESSION['id_user'])) {
            FlashData::setFlash('erreur', 'Erreur lors de la modification du profil');
            FlashData::setOldInput($old);
            $this->app->redirect('/profil/form');
            return;
        }

        $old = [
            'nom' => (string) ($data['nom'] ?? ''),
            'prenom' => (string) ($data['prenom'] ?? ''),
            'id_langue' => (string) ($data['id_langue'] ?? ''),
        ];

        // champs obligatoire
        if (
            trim($old['nom']) === ''
            || trim($old['prenom']) === ''
            || $old['id_langue'] === ''
        ) { 
            FlashData::setFlash('erreur', 'Formulaire invalide');
            FlashData::setOldInput($old);
            $this->app->redirect('/profil/form');
            return;
        }

        // create data for profil modification
        $dataModif = $old;
        $dataModif['id'] = $_SESSION['id_user'];

        $this->utilisateur->updateProfil($dataModif);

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
            'erreur' => FlashData::getFlash('erreur'),
            'old' => FlashData::getOldInput(),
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