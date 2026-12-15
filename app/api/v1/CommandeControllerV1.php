<?php
namespace App\api\v1;

use App\Model\Pret;
use App\Model\Livre;
use App\Model\Utilisateur;
use App\Helpers\Pagination;
use App\Utils\Auth;
use App\Utils\FlashData;
use flight\Engine;

class CommandeControllerV1
{
    private Engine $app;
    private Pret $pret;

    public function __construct(
        Engine $app,
        Pret $pret,
    ) {
        $this->app = $app;
        $this->pret = $pret;
    }

    public function lister(): void
    {
        $prets = $this->pret->listerTous();

        $this->app->json($prets);
    }

    public static function lire(int $id): void
    {
        // TODO : trouver la commande, répondre 200 avec l'objet
        //        ou 404 si elle n'existe pas (voir partie 3)
    }
}