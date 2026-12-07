<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\api\FormationApiController;
use App\Controller\HomeController;
use App\Controller\FormationController;
use App\Controller\AuthController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;
use App\Controller\LivreController;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);
    // auth
    $router->get('/connexion', [AuthController::class, 'afficherConnexion']);
    $router->post('/connexion', [AuthController::class, 'connexion']);

    // =====================================
    // CATALOGUE DES LIVRES (PUBLIC)
    // =====================================

    $router->get('/livres', [LivreController::class, 'index']);

    $router->get('/livres/@id:[0-9]+', [LivreController::class, 'show']);


    // =====================================
    // GESTION DES LIVRES
    // =====================================

    $router->get('/gestion/livres/nouveau', [LivreController::class, 'create']);

    $router->post('/gestion/livres/nouveau', [LivreController::class, 'store']);

    $router->get('/gestion/livres/@id:[0-9]+/modifier', [LivreController::class, 'edit']);

    $router->post('/gestion/livres/@id:[0-9]+/modifier', [LivreController::class, 'update']);

}, [SecurityHeadersMiddleware::class]);
