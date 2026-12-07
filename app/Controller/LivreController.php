<?php

namespace App\Controller;

use App\Model\Livre;
use App\Model\Genre;
use App\Helpers\Pagination;
use flight\Engine;
use App\Model\Auteur;
use App\Helpers\Validator;
use flight\Session;

class LivreController
{
    private Engine $app;
    private Livre $livre;
    private Genre $genre;
    private Auteur $auteur;
    private Session $session;

    public function __construct(
        Engine $app,
        Livre $livre,
        Genre $genre,
        Auteur $auteur,
        Session $session
    ) {
        $this->app = $app;
        $this->livre = $livre;
        $this->genre = $genre;
        $this->auteur = $auteur;
        $this->session = $session;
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
            'role' => 'visiteur',
            'livres' => $livres,
            'genres' => $this->genre->getAll(),
            'pagination' => $pagination,
            'recherche' => $recherche,
            'idGenre' => $idGenre,
            'disponible' => $disponible,
            'tri' => $tri,
            'ordre' => $ordre
        ]);
    }
    // Afficher les détails d'un livre
    public function show(int $id): void
    {
        $livre = $this->livre->trouver($id);

        if ($livre === null) {
            $this->app->notFound();
            return;
        }

        $historiquePrets = $this->livre->historiquePrets($id);

        $this->app->render('livres/detail', [
            'titre' => $livre['titre'],
            'role' => 'visiteur',
            'livre' => $livre,
            'historiquePrets' => $historiquePrets
        ]);
    }

    private function nouveauJeton(): int
    {
        $jeton = random_int(100000000, 999999999);

        $jetons = $this->session->get('livre_creation_jetons', []);

        $jetons[(string) $jeton] = true;

        $this->session->set('livre_creation_jetons', $jetons);

        return $jeton;
    }

    // Afficher le formulaire d'ajout
    public function create(): void
    {
        $this->app->render('livres/formulaire', [
            'titre' => 'Ajouter un livre',
            'role' => 'visiteur',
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

        // Vérifier le jeton du formulaire
        $jeton = $donnees['jeton'] ?? '';

        $jetons = $this->session->get('livre_creation_jetons', []);

        if (
            !ctype_digit((string) $jeton)
            || !isset($jetons[(string) $jeton])
        ) {
            $erreurs = [
                'jeton' => ['Ce formulaire a déjà été envoyé ou a expiré.']
            ];

            $this->app->render('livres/formulaire', [
                'titre' => 'Ajouter un livre',
                'role' => 'visiteur',
                'mode' => 'ajouter',
                'action' => '/gestion/livres/nouveau',
                'donnees' => $donnees,
                'erreurs' => $erreurs,
                'jeton' => $this->nouveauJeton(),
                'auteurs' => $this->auteur->getAll(),
                'genres' => $this->genre->getAll()
            ]);

            return;
        }

        // Consommer le jeton avant toute création
        unset($jetons[(string) $jeton]);

        $this->session->set('livre_creation_jetons', $jetons);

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
                'role' => 'visiteur',
                'mode' => 'ajouter',
                'action' => '/gestion/livres/nouveau',
                'donnees' => $donnees,
                'erreurs' => $erreurs,
                'jeton' => $this->nouveauJeton(),
                'auteurs' => $this->auteur->getAll(),
                'genres' => $this->genre->getAll()
            ]);

            return;
        }

        // Créer le livre une seule fois
        $this->livre->creer($donnees);

        // Afficher le formulaire sans redirection
        $this->app->render('livres/formulaire', [
            'titre' => 'Ajouter un livre',
            'role' => 'visiteur',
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
    public function edit(int $id): void
    {
        $livre = $this->livre->trouver($id);

        if ($livre === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('livres/formulaire', [
            'titre' => 'Modifier un livre',
            'role' => 'visiteur',
            'mode' => 'modifier',
            'action' => '/gestion/livres/' . $id . '/modifier',
            'donnees' => $livre,
            'erreurs' => [],
            'auteurs' => $this->auteur->getAll(),
            'genres' => $this->genre->getAll()
        ]);
    }

    // Enregistrer les modifications
    public function update(int $id): void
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
                'role' => 'visiteur',
                'mode' => 'modifier',
                'action' => '/gestion/livres/' . $id . '/modifier',
                'donnees' => $donnees,
                'erreurs' => $erreurs,
                'auteurs' => $this->auteur->getAll(),
                'genres' => $this->genre->getAll()
            ]);
            return;
        }

        $this->livre->modifier($id, $donnees);

        $this->app->redirect('/livres/' . $id);
    }

}