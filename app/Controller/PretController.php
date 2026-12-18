<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Pret;
use App\Model\Livre;
use App\Model\Utilisateur;
use App\Helpers\Pagination;
use App\Utils\Auth;
use App\Utils\FlashData;
use flight\Engine;

class PretController
{
    private Engine $app;
    private Pret $pret;
    private Livre $livre;
    private Utilisateur $utilisateur;
    private Auth $auth;

    public function __construct(
        Engine $app,
        Pret $pret,
        Livre $livre,
        Utilisateur $utilisateur,
        Auth $auth
    ) {
        $this->app = $app;
        $this->pret = $pret;
        $this->livre = $livre;
        $this->utilisateur = $utilisateur;
        $this->auth = $auth;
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

        // Affichage
        $this->app->render('prets/liste', [
            'prets' => $prets,
            'titre' => $idAdherent > 0 ? 'Mes prêts' : 'Liste des prêts',
            'suggestions' => $this->pret->suggestionsRecherche($idAdherent),
            'pagination' => $pagination,
            'recherche' => $recherche,
            'statut' => $statut,
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
            'tri' => $tri,
            'ordre' => $ordre,
            'messageFlash' => FlashData::getFlash('succes'),
            'messageErreur' => FlashData::getFlash('erreur')
        ]);
    }

    // Détail d'un prêt
    public function show(string $id): void
    {
        $id = (int) $id;

        $pret = $this->pret->trouver($id);

        // Un adhérent ne peut consulter que ses propres prêts
        if (
            $pret === null
            || (!$this->auth->peutGerer() && (int) $pret['id_utilisateur'] !== $this->auth->id())
        ) {
            $this->app->notFound();
            return;
        }

        $this->app->render('prets/detail', [
            'titre' => 'Détails du prêt',
            'pret' => $pret,
            // Changements de statut, du plus ancien au plus récent
            'historique' => $this->pret->historique($id),
            'messageFlash' => FlashData::getFlash('succes'),
            'messageErreur' => FlashData::getFlash('erreur')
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
            'titre' => 'Nouveau prêt',
            'idLivreSelectionne' => $idLivreSelectionne,
            'messageErreur' => FlashData::getFlash('erreur')
        ]);
    }

    // Enregistrement d'un prêt
// Enregistrement d'un prêt
    public function store(): void
    {
        $donnees = $this->app->request()->data->getData();

        // Validation commune avec l'API
        $erreurs = Pret::valider($donnees, 'creation');

        if (count($erreurs) > 0) {
            $champ = array_key_first($erreurs);

            FlashData::setFlash(
                'erreur',
                $champ . ' : ' . $erreurs[$champ]
            );

            $this->app->redirect('/prets/nouveau');
            return;
        }

        $idLivre = (int) $donnees['id_livre'];
        $idUtilisateur = (int) $donnees['id_utilisateur'];

        // Bibliothécaire ou administrateur connecté
        $idBibliothecaire = $this->auth->id();

        $resultat = $this->pret->creer(
            $idLivre,
            $idUtilisateur,
            $idBibliothecaire
        );

        if (!$resultat['succes']) {
            FlashData::setFlash('erreur', $resultat['message']);
            $this->app->redirect('/prets/nouveau');
            return;
        }

        FlashData::setFlash('succes', 'Le prêt a été enregistré avec succès.');
        $this->app->redirect('/prets');
    }
    // Enregistrer le retour d'un livre
    public function retourner(string $id): void
    {
        $id = (int) $id;

        $donnees = $this->app->request()->data->getData();
        if (($donnees['confirmer_retour'] ?? '') !== '1') {
            FlashData::setFlash('erreur', 'Veuillez confirmer la réception du livre.');
            $this->app->redirect('/prets/' . $id);
            return;
        }

        // Auteur du retour : enregistré dans l'historique du prêt
        $resultat = $this->pret->retourner($id, $this->auth->id());

        if (!$resultat) {
            FlashData::setFlash('erreur', 'Impossible de retourner ce prêt.');
            $this->app->redirect('/prets/' . $id);
            return;
        }

        FlashData::setFlash('succes', 'Le retour du livre a été enregistré avec succès.');
        $this->app->redirect('/prets/' . $id);
    }
}
