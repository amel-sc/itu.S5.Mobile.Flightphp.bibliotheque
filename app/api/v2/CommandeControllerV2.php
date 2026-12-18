<?php
namespace App\api\v2;

use App\Model\Pret;
use App\Utils\Auth;
use flight\Engine;
use Flight;
use App\api\Reponse;
use App\api\v2\CommandePresenterV2;

class CommandeControllerV2
{
    private Engine $app;
    private Pret $pret;

    private Auth $auth;

    public function __construct(
        Engine $app,
        Pret $pret,
        Auth $auth
    ) {
        $this->app = $app;
        $this->pret = $pret;
        $this->auth = $auth;
    }

    public function lister(): void
    {
        $request = $this->app->request();
        $parametres = $request->query->getData();

        // Paramètres de pagination
        $page = 1;
        $limite = 10;

        if (isset($parametres['page'])) {
            $page = (int) $parametres['page'];
        }

        if (isset($parametres['limite'])) {
            $limite = (int) $parametres['limite'];
        }

        // Vérification des valeurs
        if ($page < 1 || $limite < 1) {
            ReponseV2::erreur(
                'VALIDATION',
                'La page et la limite doivent être positives.',
                [],
                400
            );
            return;
        }

        // Limite maximale de 100 résultats
        if ($limite > 100) {
            $limite = 100;
        }

        // Filtre par statut
        $statut = null;

        if (isset($parametres['statut']) && $parametres['statut'] !== '') {
            $statut = $parametres['statut'];
        }

        // Calcul du décalage
        $offset = ($page - 1) * $limite;

        // Récupération des prêts
        $prets = $this->pret->listerTous($statut, $limite, $offset);

        // Transformation avec le Presenter V2
        $resultat = array_map(
            [CommandePresenterV2::class, 'presenter'],
            $prets
        );

        // Nombre total de prêts correspondant au filtre
        $statutPourCompter = str_replace('_', ' ', $statut ?? '');
        $total = $this->pret->compter('', $statutPourCompter);

        // Réponse V2
        $this->app->json([
            'data' => $resultat,
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => $total
            ]
        ]);
    }

    public function lire(string $id): void
    {
        $pret = $this->pret->trouver((int) $id);

        if ($pret == null) {
            ReponseV2::erreur(
                'NOT_FOUND',
                'Prêt introuvable.',
                [],
                404
            );
            return;
        }

        $resultat = CommandePresenterV2::presenter($pret);
        ReponseV2::ok($resultat);
    }

    public function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);

        if (!is_array($data)) {
            ReponseV2::erreur(
                'INVALID_JSON',
                'Le corps JSON est invalide.',
                [],
                400
            );
            return;
        }

        $erreurs = Pret::valider($data, 'creation');

        if (count($erreurs) > 0) {
            ReponseV2::erreur(
                'VALIDATION',
                'Les données du prêt sont invalides.',
                $erreurs,
                400
            );
            return;
        }

        $idLivre = (int) $data['id_livre'];
        $idUtilisateur = (int) $data['id_utilisateur'];
        $idBibliothecaire = $this->auth->id();

        $resultat = $this->pret->creer(
            $idLivre,
            $idUtilisateur,
            $idBibliothecaire
        );

        if (!$resultat['succes']) {
            ReponseV2::erreur(
                'CREATION_IMPOSSIBLE',
                $resultat['message'],
                [],
                400
            );
            return;
        }

        $id = $resultat['id_pret'];

        Flight::response()->header('Location', "/api/v2/commandes/$id");

        ReponseV2::ok([
            'message' => 'Prêt créé avec succès',
            'id' => $id
        ], 201);
    }

    public function modifier(string $id): void
    {
        $pret = $this->pret->trouver((int) $id);

        if ($pret == null) {
            ReponseV2::erreur(
                'NOT_FOUND',
                'Prêt introuvable.',
                [],
                404
            );
            return;
        }

        $data = json_decode(Flight::request()->getBody(), true);

        if (!is_array($data)) {
            ReponseV2::erreur(
                'INVALID_JSON',
                'Le corps JSON est invalide.',
                [],
                400
            );
            return;
        }

        $erreurs = Pret::valider($data, 'modification');

        if (count($erreurs) > 0) {
            ReponseV2::erreur(
                'VALIDATION',
                'Les données de modification sont invalides.',
                $erreurs,
                400
            );
            return;
        }

        $nouveauStatut = $data['statut'];

        $resultat = $this->pret->changerStatut(
            (int) $id,
            $nouveauStatut,
            $this->auth->id()
        );

        if (!$resultat['succes']) {
            ReponseV2::erreur(
                'MODIFICATION_IMPOSSIBLE',
                $resultat['message'],
                [],
                400
            );
            return;
        }

        ReponseV2::ok([
            'message' => 'Prêt modifié avec succès'
        ]);
    }
    public function supprimer(string $id): void
    {
        $pret = $this->pret->trouver((int) $id);

        if ($pret == null) {
            ReponseV2::erreur(
                'NOT_FOUND',
                'Prêt introuvable.',
                [],
                404
            );
            return;
        }

        // Annuler le prêt
        $resultat = $this->pret->changerStatut(
            (int) $id,
            Pret::STATUT_ANNULE,
            $this->auth->id()
        );

        if (!$resultat['succes']) {
            ReponseV2::erreur(
                'SUPPRESSION_IMPOSSIBLE',
                $resultat['message'],
                [],
                400
            );
            return;
        }

        // Suppression réussie : réponse sans contenu
        Flight::response()->status(204);
    }
}