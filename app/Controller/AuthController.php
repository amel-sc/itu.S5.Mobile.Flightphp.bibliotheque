<?php

namespace App\Controller;

use App\Model\AuditLog;
use App\Utils\Auth;
use App\Utils\FlashData;
use App\Model\Utilisateur;
use App\Model\Langue;
use App\Model\Role;
use App\Model\Token;
use flight\Engine;

class AuthController
{
    private Engine $app;
    private Utilisateur $utilisateur;
    private Langue $langue;
    private Role $role;
    private Auth $auth;
    private AuditLog $journal;
    private Token $token;

    public function __construct(
        Engine $app,
        Utilisateur $utilisateur,
        Langue $langue,
        Role $role,
        Auth $auth,
        AuditLog $journal,
        Token $token
    ) {
        $this->app = $app;
        $this->utilisateur = $utilisateur;
        $this->langue = $langue;
        $this->role = $role;
        $this->auth = $auth;
        $this->journal = $journal;
        $this->token = $token;
    }

    // Déconnexion
    public function deconnexion(): void
    {
        // Avant deconnecter() : ensuite l'utilisateur n'est plus connu
        $idUtilisateur = $this->auth->id();
        $this->journal->enregistrer(AuditLog::DECONNEXION, $idUtilisateur, 'utilisateur', $idUtilisateur);

        $this->auth->deconnecter();

        $this->app->redirect('/connexion');
    }

    // Traitement du formulaire d'inscription
    public function inscription(): void
    {
        $data = $this->app->request()->data->getData();

        $old = [
            'email' => (string) ($data['email'] ?? ''),
            'nom' => (string) ($data['nom'] ?? ''),
            'prenom' => (string) ($data['prenom'] ?? ''),
            'langue' => (string) ($data['langue'] ?? ''),
        ];

        // Champs obligatoires
        if (
            trim($old['email']) === ''
            || trim($old['nom']) === ''
            || trim($old['prenom']) === ''
            || $old['langue'] === ''
            || !isset($data['mdp'])
        ) {
            $this->erreurInscription('Tous les champs sont obligatoires.', $old);
            return;
        }

        if (filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) {
            $this->erreurInscription('Adresse email invalide.', $old);
            return;
        }

        // Email déjà utilisé
        if ($this->utilisateur->findByEmail($old['email'])) {
            $this->erreurInscription('Cet email est déjà associé à un compte.', $old);
            return;
        }

        // Langue existante
        if (!$this->langue->findById($old['langue'])) {
            $this->erreurInscription("Une erreur s'est produite lors de l'inscription.", $old);
            return;
        }

        // Longueur du mot de passe
        if (strlen((string) $data['mdp']) < 8) {
            $this->erreurInscription('Le mot de passe doit contenir au moins 8 caractères.', $old);
            return;
        }

        // Un nouvel inscrit est toujours adhérent (jamais un rôle choisi par le client)
        $role = $this->role->findByNom(Auth::ROLE_ADHERENT);

        $idNouveau = $this->utilisateur->new([
            'email' => $old['email'],
            'nom' => $old['nom'],
            'prenom' => $old['prenom'],
            'id_langue' => $old['langue'],
            'id_role' => $role['id'],
            'mdp' => $data['mdp']
        ]);

        // Journal : l'auteur est le nouvel inscrit lui-même
        if ($idNouveau > 0) {
            $this->journal->enregistrer(AuditLog::CREATION, $idNouveau, 'utilisateur', $idNouveau, [
                'email' => $old['email'],
                'nom' => $old['nom'],
                'prenom' => $old['prenom'],
                'role' => Auth::ROLE_ADHERENT,
                'origine' => 'inscription',
            ]);
        }

        FlashData::setFlash('connexion-succes', 'Compte créé : vous pouvez vous connecter.');

        // generate token for email verification
        $token = $this->token->createTokenByEmail($old['email'], 'verification-email');

        if ($token === null) {
            $this->erreurInscription('Une erreur s\'est produite lors de la génération de token.', $old);
            return;
        }

        $link = 'http://localhost:8000/email/verify?token='
                . urlencode($token) . '&but=/connexion';

        $this->app->redirect('/connexion?link='.urlencode($link));
    }

    // Page d'inscription
    public function afficherInscription(): void
    {
        if ($this->auth->estConnecte()) {
            $this->app->redirect('/home');
            return;
        }

        $this->app->render('auth/inscription', [
            'titre' => 'Inscription',
            'langues' => $this->langue->findAll(),
            'messageErreur' => FlashData::getFlash('inscription-error'),
            'old' => FlashData::getOldInput(),
        ]);
    }

    // Traitement du formulaire de connexion
    public function connexion(): void
    {
        $data = $this->app->request()->data->getData();

        $email = (string) ($data['email'] ?? '');
        $mdp = (string) ($data['mdp'] ?? '');

        $user = $email !== '' ? $this->utilisateur->findByEmail($email) : false;

        // Même message dans tous les cas : on ne révèle pas si l'email existe
        if (
            !$user
            || !empty($user['deleted_at'])
            || !password_verify($mdp, (string) $user['mdp'])
        ) {
            // Journal : motif précis réservé à l'administrateur (jamais le mot de passe)
            $motif = 'mot_de_passe_incorrect';
            if (!$user) {
                $motif = 'email_inconnu';
            } elseif (!empty($user['deleted_at'])) {
                $motif = 'compte_supprime';
            }

            $this->journal->enregistrer(
                AuditLog::CONNEXION_ECHEC,
                null,
                'utilisateur',
                $user ? (int) $user['id'] : null,
                [
                    'email' => $email,
                    'motif' => $motif,
                    'ip' => $this->app->request()->ip,
                ]
            );

            FlashData::setFlash('connexion-error', 'Email ou mot de passe incorrect.');
            FlashData::setOldInput(['email' => $email]);

            $this->app->redirect('/connexion');
            return;
        }

        $this->auth->connecter($user);
        // save user id in session
        $_SESSION['id_user'] = $user['id'];
        // find role by id
        $role = $this->role->findById($user['id_role']);
        $_SESSION['role_user'] = $role['nom'];

        $this->journal->enregistrer(
            AuditLog::CONNEXION,
            (int) $user['id'],
            'utilisateur',
            (int) $user['id'],
            ['ip' => $this->app->request()->ip]
        );

        FlashData::setFlash('succes', 'Connexion réussie. Bienvenue !');
        $this->app->redirect('/home');
    }

    // Page de connexion
    public function afficherConnexion(): void
    {
        if ($this->auth->estConnecte()) {
            $this->app->redirect('/home');
            return;
        }

        $this->app->render('auth/connexion', [
            'titre' => 'Connexion',
            'messageErreur' => FlashData::getFlash('connexion-error'),
            'messageFlash' => FlashData::getFlash('connexion-succes'),
            'erreurEmail' => FlashData::getFlash('email-error'),
            'succesEmail' => FlashData::getFlash('email-success'),
            'old' => FlashData::getOldInput(),
        ]);
    }

    /**
     * @param array<string, string> $old
     */
    private function erreurInscription(string $message, array $old): void
    {
        FlashData::setFlash('inscription-error', $message);
        FlashData::setOldInput($old);

        $this->app->redirect('/inscription');
    }
}
