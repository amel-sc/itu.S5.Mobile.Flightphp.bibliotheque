<?php
namespace App\api\v1;

use App\Model\Pret;
use App\Utils\Auth;
use flight\Engine;
use Flight;
use App\api\Reponse;


class CommandeControllerV1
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
        $prets = $this->pret->listerTous();

        $this->app->json($prets);
    }

    public function lire(string $id): void
    {
        $pret = $this->pret->trouver((int) $id);

        if ($pret == null) {
            $this->app->json([
                'success' => false,
                'message' => 'Prêt introuvable'
            ], 404);
            return;
        } else {
            $this->app->json([
                'success' => true,
                'data' => $pret
            ], 200);
        }
    }

    public function creer(): void
    {
        // Lire le corps de la requête JSON
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $idLivre = (int) ($data['id_livre'] ?? 0);
        $idUtilisateur = (int) ($data['id_utilisateur'] ?? 0);

        if ($idLivre <= 0 || $idUtilisateur <= 0) {
            Reponse::erreur('Livre ou adhérent invalide', 400);
            return;
        }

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

        $nouveauStatut = $data['statut'] ?? '';

        if (!is_string($nouveauStatut) || $nouveauStatut == '') {
            Reponse::erreur('Le statut est obligatoire', 400);
            return;
        }

        // Modifier le statut du prêt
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