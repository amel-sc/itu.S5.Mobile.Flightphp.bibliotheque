<?php

namespace App\Controller;

use App\Utils\FlashData;
use App\Model\Token;
use flight\Engine;

class EmailController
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

    // Function to ask for email checking
    public function askEmailToken(): void {
        $data = $this->app->request()->data->getData();

        $email = trim($data['email'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            FlashData::setFlash(
                'profil-error',
                'Veuillez saisir une adresse e-mail valide.'
            );

            $this->app->redirect('/profil');
            return;
        }

        try {
            // Vérifier la limite de demandes
            $allowed = $this->token->tokenRequest($email, 'verification-email');

            if (!$allowed) {
                FlashData::setFlash(
                    'profil-error',
                    'Trop de demandes. Veuillez réessayer dans 15 minutes.'
                );

                $this->app->redirect('/profil');
                return;
            }

            // Générer le token
            $token = $this->token->createTokenByEmail($email, 'verification-email');

            if ($token === null) {
                FlashData::setFlash(
                    'profil-success',
                    'Si un compte correspond à cette adresse, un lien de vérification sera envoyé.'
                );

                $this->app->redirect('/profil');
                return;
            }

            $link = 'http://localhost:8000/email/verify?token='
                . urlencode($token) . '&but=/profil';

            $this->app->render('profil/verify', [
                'titre' => 'Vérifier l\'email - Bibliothèque',
                'link' => $link,
                'erreur' => FlashData::getFlash('profil-error'),
                'succes' => FlashData::getFlash('profil-success'),
            ]);

        } catch (\Throwable $th) {
            error_log($th->getMessage());

            FlashData::setFlash(
                'profil-error',
                'Une erreur est survenue. Veuillez réessayer.'
            );

            $this->app->redirect('/profil');
        }
    } 

    // Function to verify email after clicking the link
    public function verify(): void
    {
        $token = $_GET['token'] ?? '';
        $but = $_GET['but'] ?? '';

        // Vérifier la présence du but
        if (empty($but)) {
            FlashData::setFlash(
                'email-error',
                'Une erreur s\'est produite.'
            );

            $this->app->redirect("/");
            return;
        }

        // Vérifier la présence du token
        if (empty($token)) {
            FlashData::setFlash(
                'email-error',
                'Lien de vérification invalide.'
            );

            $this->app->redirect($but);
            return;
        }

        try {
            // Vérifier et confirmer l'adresse email
            $success = $this->token->verifyEmail($token);

            if (!$success) {
                FlashData::setFlash(
                    'email-error',
                    'Ce lien de vérification est invalide, expiré ou déjà utilisé.'
                );

                $this->app->redirect($but);
                return;
            }

            FlashData::setFlash(
                'email-success',
                'Votre adresse e-mail a été vérifiée avec succès. Vous pouvez maintenant vous connecter.'
            );

            $this->app->redirect($but);

        } catch (\Throwable $th) {
            error_log($th->getMessage());

            FlashData::setFlash(
                'email-error',
                'Une erreur est survenue pendant la vérification de votre adresse e-mail.'
            );

            $this->app->redirect($but);
        }
    }
}
