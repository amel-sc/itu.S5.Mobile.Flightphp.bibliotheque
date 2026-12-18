<?php

use App\api\v1\CommandeControllerV1;
use App\api\v2\CommandeControllerV2;
use App\api\Reponse;
use App\Middleware\ContexteVueMiddleware;
use App\api\v2\ReponseV2;
use App\api\DeprecationMiddleware;


Flight::group('/api/v1', function () {
    Flight::route('GET /commandes', [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'lire']);
    Flight::route('POST /commandes', [CommandeControllerV1::class, 'creer']);
    Flight::route('PUT /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'modifier']);
    Flight::route('DELETE /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'supprimer']);
},[new DeprecationMiddleware()]);

Flight::group('/api/v2', function () {
    Flight::route('GET /commandes', [CommandeControllerV2::class, 'lister']);
    Flight::route('GET /commandes/@id:[0-9]+', [CommandeControllerV2::class, 'lire']);
    Flight::route('POST /commandes', [CommandeControllerV2::class, 'creer']);
    Flight::route('PUT /commandes/@id:[0-9]+', [CommandeControllerV2::class, 'modifier']);
    Flight::route('DELETE /commandes/@id:[0-9]+', [CommandeControllerV2::class, 'supprimer']);
});

// routes for page not found
Flight::map('notFound', function () use ($app, $container) {
    if (str_starts_with(Flight::request()->url, '/api/v2')) {
        ReponseV2::erreur(
            'NOT_FOUND',
            'Route API introuvable.',
            [],
            404
        );
    } elseif (str_starts_with(Flight::request()->url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
    } else {
        // Sinon : page HTML 404 (votre code existant)
        /** @var ContexteVueMiddleware $contexte */
        $contexte = $container->create(ContexteVueMiddleware::class);
        $contexte->before([]);

        $page = $app->view()->fetch('erreurs/404', [
            'titre' => 'Page introuvable',
        ]);

        $reponse = $app->response();
        $reponse->clearBody();
        $reponse->status(404);
        $reponse->write($page);
    }
});