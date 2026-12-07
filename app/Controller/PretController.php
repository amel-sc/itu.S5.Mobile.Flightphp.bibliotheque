<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Pret;
use App\Helpers\Pagination;
use flight\Engine;

class PretController
{
    private Engine $app;
    private Pret $pret;

    public function __construct(Engine $app, Pret $pret)
    {
        $this->app = $app;
        $this->pret = $pret;
    }

    // Liste des prêts
    public function index(): void
    {
        $recherche = $this->app->request()->query->recherche ?? '';
        $statut = $this->app->request()->query->statut ?? '';
        $dateDebut = $this->app->request()->query->date_debut ?? '';
        $dateFin = $this->app->request()->query->date_fin ?? '';

        $page = (int) ($this->app->request()->query->page ?? 1);
        $limite = 10;

        $total = $this->pret->compter($recherche, $statut, $dateDebut, $dateFin);

        $pagination = new Pagination($total, $page, $limite);

        $prets = $this->pret->rechercher(
            $recherche,
            $statut,
            $dateDebut,
            $dateFin,
            'date_pret',
            'DESC',
            $limite,
            $pagination->getOffset()
        );

        $this->app->render('prets/liste', [
            'prets' => $prets,
            'pagination' => $pagination,
            'recherche' => $recherche,
            'statut' => $statut,
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin
        ]);
    }

    // Détail d'un prêt
    public function show(int $id): void
    {
        $pret = $this->pret->trouver($id);

        if ($pret === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('prets/detail', [
            'pret' => $pret
        ]);
    }

    // Formulaire de création
    public function create(): void
    {
        $this->app->render('prets/formulaire');
    }

    // Enregistrement d'un prêt
    public function store(): void
    {
        $idLivre = (int) $this->app->request()->data->id_livre;
        $idUtilisateur = (int) $this->app->request()->data->id_utilisateur;

        // À remplacer par l'identifiant réel du bibliothécaire connecté
        $idBibliothecaire = 1;

        $resultat = $this->pret->creer(
            $idLivre,
            $idUtilisateur,
            $idBibliothecaire
        );

        if (!$resultat['succes']) {
            $this->app->halt(400, $resultat['message']);
            return;
        }

        $this->app->redirect('/prets');
    }

    // Enregistrer le retour d'un livre
    public function retourner(int $id): void
    {
        $resultat = $this->pret->retourner($id);

        if (!$resultat) {
            $this->app->halt(400, 'Impossible de retourner ce prêt.');
            return;
        }

        $this->app->redirect('/prets/' . $id);
    }
}