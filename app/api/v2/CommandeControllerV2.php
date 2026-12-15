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
        $data = $request->query->getData();

        $statut = $data['statut'] ?? null;
        $limite = $data['limite'] ?? null;
        $page = $data['page'] ?? null;
        $offset = 0;

        if ($limite != null && $page != null) {
            $offset = ($page - 1) * $limite;
        }

        $prets = $this->pret->listerTous($statut, $limite, $offset);

        $resultat = array_map([CommandePresenterV2::class, 'presenter'], $prets);

        $this->app->json($resultat);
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

    public function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);

        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = Pret::valider($data, 'creation');

        if (count($erreurs) > 0) {
            $champ = array_key_first($erreurs);
            Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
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
            Reponse::erreur($resultat['message'], 400);
            return;
        }

        $id = $resultat['id_pret'];

        Flight::response()->header('Location', "/api/v1/commandes/$id");

        Reponse::ok([
            'message' => 'Prêt créé avec succès',
            'id' => $id
        ], 201);
    }

    public function modifier(string $id): void
    {
        $pret = $this->pret->trouver((int) $id);

        if ($pret == null) {
            Reponse::erreur('Prêt introuvable', 404);
            return;
        }

        $data = json_decode(Flight::request()->getBody(), true);

        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = Pret::valider($data, 'modification');

        if (count($erreurs) > 0) {
            $champ = array_key_first($erreurs);
            Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
            return;
        }

        $nouveauStatut = $data['statut'];

        $resultat = $this->pret->changerStatut(
            (int) $id,
            $nouveauStatut,
            $this->auth->id()
        );

        if (!$resultat['succes']) {
            Reponse::erreur($resultat['message'], 400);
            return;
        }

        Reponse::ok([
            'message' => 'Prêt modifié avec succès'
        ], 200);
    }
    public function supprimer(string $id): void
    {
        $pret = $this->pret->trouver((int) $id);

        if ($pret == null) {
            Reponse::erreur('Prêt introuvable', 404);
            return;
        }

        // Annuler le prêt
        $resultat = $this->pret->changerStatut(
            (int) $id,
            Pret::STATUT_ANNULE,
            $this->auth->id()
        );

        if (!$resultat['succes']) {
            Reponse::erreur($resultat['message'], 404);
            return;
        }

        // Réponse sans contenu
        Flight::response()->status(204);
    }
}