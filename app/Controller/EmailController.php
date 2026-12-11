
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

    // Function to verify email after clicking the link
    public function verify(): void
    {
        $token = $_GET['token'] ?? '';

        // Vérifier la présence du token
        if (empty($token)) {
            FlashData::setFlash(
                'email-error',
                'Lien de vérification invalide.'
            );

            $this->app->redirect('/connexion');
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

                $this->app->redirect('/connexion');
                return;
            }

            FlashData::setFlash(
                'email-success',
                'Votre adresse e-mail a été vérifiée avec succès. Vous pouvez maintenant vous connecter.'
            );

            $this->app->redirect('/connexion');

        } catch (\Throwable $th) {
            error_log($th->getMessage());

            FlashData::setFlash(
                'email-error',
                'Une erreur est survenue pendant la vérification de votre adresse e-mail.'
            );

            $this->app->redirect('/connexion');
        }
    }
}
