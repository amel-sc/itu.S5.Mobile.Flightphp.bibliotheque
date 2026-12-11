<?php

namespace App\Controller;

use App\Utils\Auth;
use App\Utils\FlashData;
use App\Model\Utilisateur;
use App\Model\Langue;
use App\Model\Role;
use flight\Engine;
use App\Model\Token;

class PasswordController
{
    private Engine $app;
    private Token $token;

    public function __construct(
        Engine $app,
        Token $token
    ) {
        $this->app = $app;
        $this->token = $token;
    }

    // function to control reset password of user
    public function formControl(): void
    {
        $data = $this->app->request()->data->getData();

        $token = trim($data['token'] ?? '');
        $password = $data['password'] ?? '';
        $passwordConfirm = $data['password_confirm'] ?? '';

        // Vérifier la présence du token
        if (empty($token)) {
            FlashData::setFlash(
                'password-error',
                'Lien de réinitialisation invalide.'
            );

            $this->app->redirect('/password');
            return;
        }

        // Vérifier les mots de passe
        if (empty($password) || empty($passwordConfirm)) {
            FlashData::setFlash(
                'password-error',
                'Veuillez remplir tous les champs.'
            );

            $this->app->redirect(
                '/password/form?' . http_build_query(['token' => $token])
            );
            return;
        }

        // Vérifier la correspondance
        if ($password !== $passwordConfirm) {
            FlashData::setFlash(
                'password-error',
                'Les mots de passe ne correspondent pas.'
            );

            $this->app->redirect(
                '/password/form?' . http_build_query(['token' => $token])
            );
            return;
        }

        // Vérifier la longueur minimale
        if (strlen($password) < 8) {
            FlashData::setFlash(
                'password-error',
                'Le mot de passe doit contenir au moins 8 caractères.'
            );

            $this->app->redirect(
                '/password/form?' . http_build_query(['token' => $token])
            );
            return;
        }

        try {
            // Hasher le nouveau mot de passe
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Modifier le mot de passe et utiliser le token
            $success = $this->token->resetPassword(
                $token,
                $passwordHash
            );

            if (!$success) {
                FlashData::setFlash(
                    'password-error',
                    'Ce lien est invalide ou a expiré.'
                );

                $this->app->redirect('/password');
                return;
            }

            FlashData::setFlash(
                'connexion-success',
                'Votre mot de passe a été modifié avec succès.'
            );

            $this->app->redirect('/connexion');

        } catch (\Throwable $th) {
            error_log($th->getMessage());

            FlashData::setFlash(
                'password-error',
                'Une erreur est survenue lors de la modification du mot de passe.'
            );

            $this->app->redirect('/password');
        }
    }

    // function to show page for reset password
    public function form(): void
    {
        $token = $_GET['token'] ?? '';

        if (empty($token)) {
            FlashData::setFlash(
                'password-error',
                'Lien de réinitialisation invalide.'
            );

            $this->app->redirect('/password');
            return;
        }

        try {
            // Vérifier le jeton
            $tokenData = $this->token->verifyToken($token);

            if (!$tokenData) {
                FlashData::setFlash(
                    'password-error',
                    'Ce lien est invalide ou a expiré.'
                );

                $this->app->redirect('/password');
                return;
            }

            // Afficher le formulaire
            $this->app->render('password/form', [
                'titre' => 'Modifier le mot de passe - Bibliothèque',
                'token' => $token,
                'erreur' => FlashData::getFlash('password-error'),
                'succes' => FlashData::getFlash('connexion-success'),
            ]);

        } catch (\Throwable $th) {
            error_log($th->getMessage());

            FlashData::setFlash(
                'password-error',
                'Une erreur est survenue.'
            );

            $this->app->redirect('/password');
        }
    }

    // function to control generation of password
    public function indexControl(): void
    {
        $data = $this->app->request()->data->getData();

        $email = trim($data['email'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            FlashData::setFlash(
                'password-error',
                'Veuillez saisir une adresse e-mail valide.'
            );

            $this->app->redirect('/password');
            return;
        }

        try {
            // Vérifier la limite de demandes
            $allowed = $this->token->registerPasswordResetRequest($email);

            if (!$allowed) {
                FlashData::setFlash(
                    'password-error',
                    'Trop de demandes. Veuillez réessayer dans 15 minutes.'
                );

                $this->app->redirect('/password');
                return;
            }

            // Générer le token
            $token = $this->token->createTokenByEmail($email);

            if ($token === null) {
                FlashData::setFlash(
                    'password-success',
                    'Si un compte correspond à cette adresse, un lien de réinitialisation sera envoyé.'
                );

                $this->app->redirect('/password');
                return;
            }

            $link = 'http://localhost:8000/password/form?token='
                . urlencode($token);

            $this->app->render('password/index', [
                'titre' => 'Réinitialiser le mot de passe - Bibliothèque',
                'link' => $link,
            ]);

        } catch (\Throwable $th) {
            error_log($th->getMessage());

            FlashData::setFlash(
                'password-error',
                'Une erreur est survenue. Veuillez réessayer.'
            );

            $this->app->redirect('/password');
        }
    }


    public function index(): void
    {
        $this->app->render('password/index', [
            'titre' => 'Réinitialiser Mot de passe - Bibliothèque',
            'erreur' => FlashData::getFlash('password-error'),
            'succes' => FlashData::getFlash('password-success'),
        ]);
    }
}
