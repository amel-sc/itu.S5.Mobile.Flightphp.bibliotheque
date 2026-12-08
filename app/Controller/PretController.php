<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Pret;
use App\Model\Livre;
use App\Model\Utilisateur;
use App\Helpers\Pagination;
use flight\Engine;

class PretController
{
    private Engine $app;
    private Pret $pret;
    private Livre $livre;
    private Utilisateur $utilisateur;

    public function __construct(
        Engine $app,
        Pret $pret,
        Livre $livre,
        Utilisateur $utilisateur
    ) {
        $this->app = $app;
        $this->pret = $pret;
        $this->livre = $livre;
        $this->utilisateur = $utilisateur;
    }

    // Liste des prêts
    public function index(): void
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

        // Nombre total de prêts
        $total = $this->pret->compter(
            $recherche,
            $statut,
            $dateDebut,
            $dateFin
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
            $pagination->getOffset()
        );

        // Affichage
        $this->app->render('prets/liste', [
            'prets' => $prets,
            'suggestions' => $this->pret->suggestionsRecherche(),
            'pagination' => $pagination,
            'recherche' => $recherche,
            'statut' => $statut,
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
            'tri' => $tri,
            'ordre' => $ordre
        ]);
    }

    // Détail d'un prêt
    public function show(string $id): void
    {
        $id = (int) $id;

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
        $idLivreSelectionne = (int) ($this->app->request()->query->livre ?? 0);

        // Récupérer uniquement les livres disponibles
        $livres = $this->livre->rechercher(
            '',
            0,
            true,
            'titre',
            'ASC',
            1000,
            0
        );

        // Récupérer les adhérents
        $adherents = $this->utilisateur->listerAdherents();

        $this->app->render('prets/formulaire', [
            'livres' => $livres,
            'adherents' => $adherents,
            'idLivreSelectionne' => $idLivreSelectionne,
            'cspNonce' => (string) $this->app->get('csp_nonce')
        ]);
    }

    // Enregistrement d'un prêt
    public function store(): void
    {
        $donnees = $this->app->request()->data->getData();
        $idLivre = (int) ($donnees['id_livre'] ?? 0);
        $idUtilisateur = (int) ($donnees['id_utilisateur'] ?? 0);

        // Identifiant temporaire du bibliothécaire de test
        $idBibliothecaire = 2;

        if ($idLivre <= 0 || $idUtilisateur <= 0) {
            $this->app->halt(400, 'Veuillez sélectionner un adhérent et un livre valides.');
            return;
        }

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
    public function retourner(string $id): void
    {
        $id = (int) $id;

        $donnees = $this->app->request()->data->getData();
        if (($donnees['confirmer_retour'] ?? '') !== '1') {
            $this->app->halt(400, 'Veuillez confirmer la réception du livre.');
            return;
        }

        $resultat = $this->pret->retourner($id);

        if (!$resultat) {
            $this->app->halt(400, 'Impossible de retourner ce prêt.');
            return;
        }

        $this->app->redirect('/prets/' . $id);
    }
}
