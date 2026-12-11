<?php

namespace App\Controller;

use App\Utils\Auth;
use App\Utils\FlashData;
use App\Model\AuditLog;
use App\Model\Utilisateur;
use App\Model\Langue;
use App\Model\Role;
use flight\Engine;
use PDO;

class UtilisateurController
{
    private Engine $app;
    private Utilisateur $utilisateur;
    private Langue $langue;
    private Role $role;
    private Auth $auth;
    private AuditLog $journal;

    public function __construct(
        Engine $app, 
        Utilisateur $utilisateur,
        Langue $langue,
        Role $role,
        Auth $auth,
        AuditLog $journal
    )
    {
        $this->app = $app;
        $this->utilisateur = $utilisateur;
        $this->langue = $langue;
        $this->role = $role;
        $this->auth = $auth;
        $this->journal = $journal;
    }

    // function to control userForm
    public function userFormControl() {
        $data = $this->app->request()->data->getData();

        $old = [
            'email' => (string) ($data['email'] ?? ''),
            'nom' => (string) ($data['nom'] ?? ''),
            'prenom' => (string) ($data['prenom'] ?? ''),
            'langue' => (string) ($data['langue'] ?? ''),
            'role' => (string) ($data['role'] ?? ''),
        ];

        // Champs obligatoires
        if (
            trim($old['email']) === ''
            || trim($old['nom']) === ''
            || trim($old['prenom']) === ''
            || $old['langue'] === ''
            || $old['role'] === ''
            || !isset($data['mdp'])
        ) {
            $this->newUserError('Tous les champs sont obligatoires.', $old);
            return;
        }

        if (filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) {
            $this->newUserError('Adresse email invalide.', $old);
            return;
        }

        // Email déjà utilisé
        if ($this->utilisateur->findByEmail($old['email'])) {
            $this->newUserError('Cet email est déjà associé à un compte.', $old);
            return;
        }

        // Langue existante
        if (!$this->langue->findById($old['langue'])) {
            $this->newUserError("Une erreur s'est produite lors de l'inscription.", $old);
            return;
        }

        // role existante
        $role = $this->role->findById($old['role']);
        if (!$role) {
            $this->newUserError("Une erreur s'est produite lors de l'inscription.", $old);
            return;
        }

        // Longueur du mot de passe
        if (strlen((string) $data['mdp']) < 8) {
            $this->newUserError('Le mot de passe doit contenir au moins 8 caractères.', $old);
            return;
        }

        $idNouveau = $this->utilisateur->new([
            'email' => $old['email'],
            'nom' => $old['nom'],
            'prenom' => $old['prenom'],
            'id_langue' => $old['langue'],
            'id_role' => $old['role'],
            'mdp' => $data['mdp']
        ]);

        // Journal : jamais le mot de passe, seulement l'identité et le rôle donné
        if ($idNouveau > 0) {
            $this->journal->enregistrer(AuditLog::CREATION, $this->auth->id(), 'utilisateur', $idNouveau, [
                'email' => $old['email'],
                'nom' => $old['nom'],
                'prenom' => $old['prenom'],
                'role' => (string) $role['nom'],
            ]);
        }

        FlashData::setFlash('succes', 'Utilisateur créé avec succès.');

        $this->app->redirect('/user');
    }

    // function for redirection on verification error
    private function newUserError(string $message, array $old): void
    {
        FlashData::setFlash('erreur', $message);
        FlashData::setOldInput($old);

        $this->app->redirect('/user/form');
    }

    // function to get user form
    public function userForm() {
        $langues = $this->langue->findAll();
        $roles = $this->role->findAll();

        $this->app->render('user/form', [
            'titre' => 'User - Form',
            'messageErreur' => FlashData::getFlash('erreur'),
            'messageFlash' => FlashData::getFlash('succes'),
            'old' => FlashData::getOldInput(),
            'langues' => $langues,
            'roles' => $roles,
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

        // restore user : ses prêts lui sont rattachés grâce à leur email
        $resultat = $this->utilisateur->restaurer((int) $id);

        if (!$resultat['succes']) {
            FlashData::setFlash("erreur", $resultat['message']);
            $this->app->redirect('/user');
            return;
        }

        $this->journal->enregistrer(AuditLog::RESTAURATION, $this->auth->id(), 'utilisateur', (int) $id, [
            'email' => (string) $utilisateur['email'],
            'nom' => (string) $utilisateur['nom'],
            'prenom' => (string) $utilisateur['prenom'],
            'prets_rattaches' => $resultat['prets'],
        ]);

        FlashData::setFlash("succes", $resultat['message']);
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

        // delete user (corbeille) : refusé s'il a des prêts en cours,
        // sinon ses prêts sont détachés (id_utilisateur NULL, email conservé)
        $resultat = $this->utilisateur->mettreEnCorbeille((int) $id);

        if (!$resultat['succes']) {
            FlashData::setFlash("erreur", $resultat['message']);
            $this->app->redirect('/user');
            return;
        }

        $this->journal->enregistrer(AuditLog::SUPPRESSION, $this->auth->id(), 'utilisateur', (int) $id, [
            'type' => AuditLog::SUPPRESSION_LOGIQUE,
            'email' => (string) $utilisateur['email'],
            'nom' => (string) $utilisateur['nom'],
            'prenom' => (string) $utilisateur['prenom'],
            'role' => (string) ($utilisateur['role'] ?? ''),
            'prets_detaches' => $resultat['prets'],
        ]);

        FlashData::setFlash("succes", $resultat['message']);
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
            'messageErreur' => FlashData::getFlash('erreur'),
            'messageFlash' => FlashData::getFlash('succes'),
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

        FlashData::setFlash('succes', 'Mot de passe modifié avec succès.');
        $this->app->redirect('/profil/form/mdp');
    }

    // function to get form to modify profil
    public function formMdp() {
        $this->app->render('profil/formMdp', [
            'titre' => 'Profil utilisateur',
            'messageErreur' => FlashData::getFlash('erreur'),
            'messageFlash' => FlashData::getFlash('succes'),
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

        FlashData::setFlash('succes', 'Profil modifié avec succès.');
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
            'messageFlash' => FlashData::getFlash('succes'),
            'messageErreur' => FlashData::getFlash('erreur'),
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
            'erreur' => FlashData::getFlash('email-error'),
            'succes' => FlashData::getFlash('email-success'),
            'profilError' => FlashData::getFlash('profil-error'),
            'profilSuccess' => FlashData::getFlash('profil-success'),
            'nonce' => $this->app->get('csp_nonce')
        ]);
    }
}