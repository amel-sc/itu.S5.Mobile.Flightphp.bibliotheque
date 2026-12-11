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
                'token' => $token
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

        if (empty($email)) {
            FlashData::setFlash(
                'password-error',
                'Veuillez saisir votre adresse e-mail.'
            );

            $this->app->redirect('/password');
            return;
        }

        try {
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

            // Construire le lien de réinitialisation
            $link = 'http://localhost:8000/password/form?token='
                . urlencode($token);

            // Transmettre le lien à la vue
            $this->app->render('password/index', [
                'titre' => 'Réinitialiser Mot de passe - Bibliothèque',
                'link' => $link,
            ]);

        } catch (\Throwable $th) {

            FlashData::setFlash(
                'password-error',
                'Une erreur est survenue. Veuillez réessayer.'
            );

            // Enregistrer l'erreur dans les logs
            error_log($th->getMessage());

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
