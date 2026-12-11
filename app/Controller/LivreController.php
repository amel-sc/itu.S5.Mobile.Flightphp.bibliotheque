<?php

namespace App\Controller;

use App\Model\Livre;
use App\Model\Genre;
use App\Helpers\Pagination;
use flight\Engine;
use App\Model\Auteur;
use App\Helpers\Validator;
use App\Utils\Auth;
use App\Utils\FlashData;
use App\Model\Pret;
use App\Model\AuditLog;

class LivreController
{
    private Engine $app;
    private Livre $livre;
    private Genre $genre;
    private Auteur $auteur;
    private Pret $pret;
    private Auth $auth;
    private AuditLog $journal;

    /** Champs d'un livre comparés pour le journal (modification). */
    private const CHAMPS_JOURNAL = ['isbn', 'titre', 'annee', 'resume', 'id_auteur', 'id_genre', 'nombre_exemplaires'];

    public function __construct(
        Engine $app,
        Livre $livre,
        Genre $genre,
        Auteur $auteur,
        Pret $pret,
        Auth $auth,
        AuditLog $journal
    ) {
        $this->app = $app;
        $this->livre = $livre;
        $this->genre = $genre;
        $this->auteur = $auteur;
        $this->pret = $pret;
        $this->auth = $auth;
        $this->journal = $journal;
    }

    // Afficher la liste des livres
    public function index(): void
    {
        $recherche = $this->app->request()->query['q'] ?? '';
        $idGenre = (int) ($this->app->request()->query['genre'] ?? 0);
        $disponible = ($this->app->request()->query['disponible'] ?? '') === '1';
        $tri = $this->app->request()->query['tri'] ?? 'titre';
        $ordre = $this->app->request()->query['ordre'] ?? 'ASC';
        $page = (int) ($this->app->request()->query['page'] ?? 1);

        $total = $this->livre->compter(
            $recherche,
            $idGenre,
            $disponible
        );

        $pagination = new Pagination(
            $total,
            10,
            $page,
            [
                'q' => $recherche,
                'genre' => $idGenre,
                'disponible' => $disponible ? 1 : 0,
                'tri' => $tri,
                'ordre' => $ordre
            ],
            '/livres'
        );

        $livres = $this->livre->rechercher(
            $recherche,
            $idGenre,
            $disponible,
            $tri,
            $ordre,
            $pagination->getPerPage(),
            $pagination->getOffset()
        );

        $this->app->render('livres/liste', [
            'titre' => 'Catalogue des livres',
            'livres' => $livres,
            'genres' => $this->genre->getAll(),
            'pagination' => $pagination,
            'recherche' => $recherche,
            'idGenre' => $idGenre,
            'disponible' => $disponible,
            'tri' => $tri,
            'ordre' => $ordre,
            'messageFlash' => FlashData::getFlash('succes'),
            'messageErreur' => FlashData::getFlash('erreur')
        ]);
    }
    // Afficher les détails d'un livre
    public function show(string $id): void
    {
        $id = (int) $id;

        $livre = $this->livre->trouver($id);

        if ($livre === null) {
            $this->app->notFound();
            return;
        }

        // Prêt en cours de l'utilisateur connecté sur ce livre (adhérent)
        $aDejaEmprunte = $this->auth->estConnecte()
            && $this->pret->aDejaEmprunte($id, $this->auth->id());

        // L'historique contient les noms des adhérents : réservé à la gestion
        $historiquePrets = $this->auth->peutGerer()
            ? $this->livre->historiquePrets($id)
            : [];

        $this->app->render('livres/detail', [
            'titre' => $livre['titre'],
            'livre' => $livre,
            'aDejaEmprunte' => $aDejaEmprunte,
            'historiquePrets' => $historiquePrets,
            'messageFlash' => FlashData::getFlash('succes'),
            'messageErreur' => FlashData::getFlash('erreur')
        ]);
    }

    private function nouveauJeton(): string
    {
        return FlashData::genererJeton('livre_creation');
    }

    // Afficher le formulaire d'ajout
    public function create(): void
    {
        $this->app->render('livres/formulaire', [
            'titre' => 'Ajouter un livre',
            'mode' => 'ajouter',
            'action' => '/gestion/livres/nouveau',
            'donnees' => [
                'nombre_exemplaires' => 1
            ],
            'erreurs' => [],
            'jeton' => $this->nouveauJeton(),
            'auteurs' => $this->auteur->getAll(),
            'genres' => $this->genre->getAll()
        ]);
    }
    // Enregistrer un nouveau livre
    public function store(): void
    {
        $donnees = $this->app->request()->data->getData();

        // Vérifier et consommer le jeton du formulaire (anti double envoi)
        $jeton = (string) ($donnees['jeton'] ?? '');

        if (!FlashData::consommerJeton('livre_creation', $jeton)) {
            $erreurs = [
                'jeton' => ['Ce formulaire a déjà été envoyé ou a expiré.']
            ];

            $this->app->render('livres/formulaire', [
                'titre' => 'Ajouter un livre',
                'mode' => 'ajouter',
                'action' => '/gestion/livres/nouveau',
                'donnees' => $donnees,
                'erreurs' => $erreurs,
                'jeton' => $this->nouveauJeton(),
                'messageErreur' => 'Ce formulaire a déjà été envoyé ou a expiré.',
                'auteurs' => $this->auteur->getAll(),
                'genres' => $this->genre->getAll()
            ]);

            return;
        }

        // Valider les données
        $validator = new Validator();

        $validator->validate($donnees, [
            'isbn' => ['required', 'isbn'],
            'titre' => ['required', 'min:2', 'max:255'],
            'annee' => ['required', 'integer'],
            'id_auteur' => ['required', 'integer'],
            'id_genre' => ['required', 'integer'],
            'nombre_exemplaires' => ['required', 'integer', 'min:1']
        ]);

        $erreurs = $validator->getErrors();

        if ($this->livre->isbnExiste($donnees['isbn'] ?? '')) {
            $erreurs['isbn'][] = 'Cet ISBN existe déjà.';
        }

        if (count($erreurs) > 0) {
            $this->app->render('livres/formulaire', [
                'titre' => 'Ajouter un livre',
                'mode' => 'ajouter',
                'action' => '/gestion/livres/nouveau',
                'donnees' => $donnees,
                'erreurs' => $erreurs,
                'jeton' => $this->nouveauJeton(),
                'messageErreur' => "Le livre n'a pas été enregistré : vérifiez les champs en rouge.",
                'auteurs' => $this->auteur->getAll(),
                'genres' => $this->genre->getAll()
            ]);

            return;
        }

        // Créer le livre une seule fois
        $idLivre = $this->livre->creer($donnees);

        if ($idLivre > 0) {
            $this->journal->enregistrer(AuditLog::CREATION, $this->auth->id(), 'livre', $idLivre, [
                'isbn' => (string) $donnees['isbn'],
                'titre' => (string) $donnees['titre'],
                'nombre_exemplaires' => (int) $donnees['nombre_exemplaires'],
            ]);
        }

        // Afficher le formulaire sans redirection
        $this->app->render('livres/formulaire', [
            'titre' => 'Ajouter un livre',
            'mode' => 'ajouter',
            'action' => '/gestion/livres/nouveau',
            'donnees' => [
                'nombre_exemplaires' => 1
            ],
            'erreurs' => [],
            'jeton' => $this->nouveauJeton(),
            'messageFlash' => 'Le livre a été enregistré avec succès.',
            'auteurs' => $this->auteur->getAll(),
            'genres' => $this->genre->getAll()
        ]);
    }

    // Afficher le formulaire de modification
    public function edit(string $id): void
    {
        $livre = $this->livre->trouver($id);

        if ($livre === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('livres/formulaire', [
            'titre' => 'Modifier un livre',
            'mode' => 'modifier',
            'action' => '/gestion/livres/' . $id . '/modifier',
            'donnees' => $livre,
            'erreurs' => [],
            'auteurs' => $this->auteur->getAll(),
            'genres' => $this->genre->getAll()
        ]);
    }

    // Enregistrer les modifications
    public function update(string $id): void
    {
        $livre = $this->livre->trouver($id);

        if ($livre === null) {
            $this->app->notFound();
            return;
        }

        $donnees = $this->app->request()->data->getData();

        $validator = new Validator();

        $validator->validate($donnees, [
            'isbn' => ['required', 'isbn'],
            'titre' => ['required', 'min:2', 'max:255'],
            'annee' => ['required', 'integer'],
            'id_auteur' => ['required', 'integer'],
            'id_genre' => ['required', 'integer'],
            'nombre_exemplaires' => ['required', 'integer', 'min:1']
        ]);

        $erreurs = $validator->getErrors();

        if ($this->livre->isbnExiste($donnees['isbn'] ?? '', $id)) {
            $erreurs['isbn'][] = 'Cet ISBN est déjà utilisé par un autre livre.';
        }

        if (count($erreurs) > 0) {
            $this->app->render('livres/formulaire', [
                'titre' => 'Modifier un livre',
                'mode' => 'modifier',
                'action' => '/gestion/livres/' . $id . '/modifier',
                'donnees' => $donnees,
                'erreurs' => $erreurs,
                'messageErreur' => "Le livre n'a pas été modifié : vérifiez les champs en rouge.",
                'auteurs' => $this->auteur->getAll(),
                'genres' => $this->genre->getAll()
            ]);
            return;
        }

        $this->livre->modifier($id, $donnees);

        // Journal : seulement les champs qui ont changé, avec l'ancienne et la nouvelle valeur
        $changements = [];
        foreach (self::CHAMPS_JOURNAL as $champ) {
            $avant = (string) ($livre[$champ] ?? '');
            $apres = (string) ($donnees[$champ] ?? '');

            if ($avant !== $apres) {
                $changements[$champ] = ['avant' => $avant, 'apres' => $apres];
            }
        }

        $this->journal->enregistrer(AuditLog::MODIFICATION, $this->auth->id(), 'livre', (int) $id, [
            'titre' => (string) $livre['titre'],
            'changements' => $changements,
        ]);

        FlashData::setFlash('succes', 'Le livre a été modifié avec succès.');
        $this->app->redirect('/livres/' . $id);
    }

    // Supprimer logiquement un livre
    public function destroy(string $id): void
    {
        $id = (int) $id;

        if ($id <= 0) {
            $this->app->redirect('/livres');
            return;
        }

        // Le rôle (bibliothécaire / admin) est vérifié par GestionMiddleware

        // Lu avant la suppression : le journal garde le titre et l'ISBN
        $livre = $this->livre->trouver($id);

        // Appeler la suppression logique du modèle
        $resultat = $this->livre->supprimer($id);

        // Afficher le résultat
        if ($resultat['succes']) {
            $this->journal->enregistrer(AuditLog::SUPPRESSION, $this->auth->id(), 'livre', $id, [
                'type' => AuditLog::SUPPRESSION_LOGIQUE,
                'titre' => (string) ($livre['titre'] ?? ''),
                'isbn' => (string) ($livre['isbn'] ?? ''),
            ]);

            FlashData::setFlash('succes', 'Le livre a été supprimé avec succès.');
            $this->app->redirect('/livres');
            return;
        }

        FlashData::setFlash('erreur', $resultat['message']);
        $this->app->redirect('/livres/' . $id);
    }
}