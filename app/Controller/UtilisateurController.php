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

    // function to get user form
    public function userForm() {
        $langues = $this->langue->findAll();

        $this->app->render('user/form', [
            'titre' => 'User - Form',
            'erreur' => FlashData::getFlash('erreur'),
            'succes' => FlashData::getFlash('succes'),
            'old' => FlashData::getOldInput(),
            'langues' => $langues,
            'nonce' => $this->app->get('csp_nonce')
        ]);
    }

    // function to restore utilisateur by id
    public function userRestore($id) {
        // verify if utilisateur is not the one connected
        if ($id == $_SESSION['id_user']) {
            FlashData::setFlash("erreur", "Une erreur s'est produite lors de la suppression.");
            $this->app->redirect('/user');
            return;
        }

        // verify if user exist
        $utilisateur = $this->utilisateur->findByIdDetail($id);

        if (!$utilisateur) {
            FlashData::setFlash("erreur", "Utilisateur introuvable.");
            $this->app->redirect('/user');
            return;
        }

        // verify if utilisateur is already restaured
        if (!$utilisateur['deleted_at']) {
            FlashData::setFlash("erreur", "Utilisateur déjà restauré.");
            $this->app->redirect('/user');
            return;
        }

        // restore user
        $this->utilisateur->restoreById($id);

        FlashData::setFlash("succes", "Utilisateur restaurer avec succès.");
        $this->app->redirect('/user');
    }

    // function to delete utilisateur by id
    public function userDelete($id) {
        // verify if utilisateur is not the one connected
        if ($id == $_SESSION['id_user']) {
            FlashData::setFlash("erreur", "Une erreur s'est produite lors de la suppression.");
            $this->app->redirect('/user');
            return;
        }

        // verify if user exist
        $utilisateur = $this->utilisateur->findByIdDetail($id);

        if (!$utilisateur) {
            FlashData::setFlash("erreur", "Utilisateur introuvable.");
            $this->app->redirect('/user');
            return;
        }

        // verify if utilisateur is already deleted
        if ($utilisateur['deleted_at']) {
            FlashData::setFlash("erreur", "Utilisateur déjà supprimé.");
            $this->app->redirect('/user');
            return;
        }

        // delete user
        $this->utilisateur->deleteById($id);

        FlashData::setFlash("succes", "Utilisateur supprimer avec succès.");
        $this->app->redirect('/user');
    }

    // function to show page of user detail
    public function userDetail($id) {
        // find utilisateur by id
        $utilisateur = $this->utilisateur->findByIdDetail($id);

        if (!$utilisateur) {
            FlashData::setFlash("erreur", "Utilisateur introuvable.");
            $this->app->redirect('/user');
            return;
        }

        $this->app->render('user/detail', [
            'titre' => 'User - Detail',
            'utilisateur' => $utilisateur,
            'nonce' => $this->app->get('csp_nonce')
        ]);
    }

    // function to show page to show list of utilisateur
    public function users() {
        $utilisateurs = $this->utilisateur->findAllDetail();

        $this->app->render('user/index', [
            'titre' => 'User - Liste',
            'erreur' => FlashData::getFlash('erreur'),
            'succes' => FlashData::getFlash('succes'),
            'utilisateurs' => $utilisateurs,
            'nonce' => $this->app->get('csp_nonce')
        ]);
    }

    // function to update password
    public function formMdpControl() {
        // get data sended
        $data = $this->app->request()->data->getData();

        $user = $this->utilisateur->findById(isset($_SESSION['id_user']));

        // verify if user exsit
        if (!$user) {
            $this->app->redirect('/connexion');
            return;
        }

        $old = [
            'oldMdp' => (string) ($data['oldMdp'] ?? ''),
            'newMdp' => (string) ($data['newMdp'] ?? ''),
        ];

        // champs obligatoire
        if (
            trim($old['oldMdp']) === ''
            || trim($old['newMdp']) === ''
        ) { 
            FlashData::setFlash('erreur', 'Formulaire invalide');
            $this->app->redirect('/profil/form/mdp');
            return;
        }

        // verify length of new mdp
        if (strlen((string) $old['newMdp']) < 8) {
            FlashData::setFlash('erreur', 'Le mot de passe doit contenir au moins 8 caractères.');
            $this->app->redirect('/profil/form/mdp');
            return;
        }

        // verify if mdp is correct
        if (!password_verify($old['oldMdp'], $user['mdp'])) {
            FlashData::setFlash('erreur', 'Ancien mot de passe incorrect.');
            $this->app->redirect('/profil/form/mdp');
            return;
        }

        $dataModif = [
            'id' => $user['id'],
            'mdp' => password_hash($old['newMdp'], PASSWORD_DEFAULT),
        ];

        $this->utilisateur->updateMdp($dataModif);

        FlashData::setFlash('succes', 'Mot de passe modifier avec succès');
        $this->app->redirect('/profil/form/mdp');
    }

    // function to get form to modify profil
    public function formMdp() {
        $this->app->render('profil/formMdp', [
            'titre' => 'Profil utilisateur',
            'erreur' => FlashData::getFlash('erreur'),
            'succes' => FlashData::getFlash('succes'),
            'nonce' => $this->app->get('csp_nonce')
        ]);
    }

    // function to control for of profil
    public function formControl() {
        // get data sended
        $data = $this->app->request()->data->getData();

        $old = [
            'nom' => (string) ($data['nom'] ?? ''),
            'prenom' => (string) ($data['prenom'] ?? ''),
            'id_langue' => (string) ($data['id_langue'] ?? ''),
        ];

        // find utilisateur in session
        if (!isset($_SESSION['id_user'])) {
            $this->app->redirect('/connexion');
            return;
        }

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