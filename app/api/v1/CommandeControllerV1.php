<?php
namespace App\api\v1;

use App\Model\Pret;
use App\Model\Livre;
use App\Model\Utilisateur;
use App\Helpers\Pagination;
use App\Utils\Auth;
use App\Utils\FlashData;
use flight\Engine;
use Flight;
use App\api\Reponse;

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

    public function lire(string $id): void
    {
        $pret = $this->pret->trouver((int) $id);

        if ($pret == null) {
            Reponse::erreur("Prêt introuvable", 404);
            return;
        } else {
            Reponse::ok($pret);
        }
    }
}