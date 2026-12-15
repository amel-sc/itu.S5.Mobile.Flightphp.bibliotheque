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

    public static function lister(): void
    {

        // Récupération des filtres
        $recherche = $this->app->request()->query->q ?? '';
        $statut = $this->app->request()->query->statut ?? '';
        $dateDebut = $this->app->request()->query->date_debut ?? '';
        $dateFin = $this->app->request()->query->date_fin ?? '';

        // Tri
        $tri = $this->app->request()->query->tri ?? 'date_pret';
        $ordre = $this->app->request()->query->ordre ?? 'DESC';

        // Pagination
        $page = (int) ($this->app->request()->query->page ?? 1);
        $limite = 10;

        // Un adhérent ne voit que ses prêts ; la gestion voit tout (0 = pas de filtre)
        $idAdherent = $this->auth->peutGerer() ? 0 : $this->auth->id();

        // Nombre total de prêts
        $total = $this->pret->compter(
            $recherche,
            $statut,
            $dateDebut,
            $dateFin,
            $idAdherent
        );

        $params = [
            'q' => $recherche,
            'statut' => $statut,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'tri' => $tri,
            'ordre' => $ordre
        ];

        $pagination = new Pagination(
            $total,
            $limite,
            $page,
            $params,
            '/prets'
        );

        // Récupération des prêts
        $prets = $this->pret->rechercher(
            $recherche,
            $statut,
            $dateDebut,
            $dateFin,
            $tri,
            $ordre,
            $limite,
            $pagination->getOffset(),
            $idAdherent
        );
        Flight::json($prets);
    }

    public static function lire(int $id): void
    {
        // TODO : trouver la commande, répondre 200 avec l'objet
        //        ou 404 si elle n'existe pas (voir partie 3)
    }
}