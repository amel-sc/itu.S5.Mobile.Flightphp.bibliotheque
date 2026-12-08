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
use App\Controller\AdherentController;
use App\Controller\FormationController;
use App\Controller\AuthController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\AdminMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;
use App\Controller\LivreController;
use App\Controller\PretController;

$router->group('', function (Router $router) use ($config, $app) {
    $router->get('/', function () use ($app) {
        $app->redirect('/connexion');
    });

    // auth
    // connexion
    $router->get('/connexion', [AuthController::class, 'afficherConnexion']);
    $router->post('/connexion', [AuthController::class, 'connexion']);

    // inscription
    $router->get('/inscription', [AuthController::class, 'afficherInscription']);
    $router->post('/inscription', [AuthController::class, 'inscription']);

    // Auth protected
    $router->group('', function (Router $router) {
        // acceuil
        $router->get('/home', [HomeController::class, 'index']);
        // deconnexion
        $router->post('/deconnexion', [AuthController::class, 'deconnexion']);
    }, [AuthMiddleware::class]);

    // adherent
    $router->group('/adherent', function (Router $router) {
        $router->get('', [AdherentController::class, 'index']);
    }, [AuthMiddleware::class, AdminMiddleware::class]);

    // not found
    $app->map('notFound', function () use ($app) {

        $app->response()->status(404);

        $app->render('erreurs/404', [
            'titre' => 'Page introuvable',
            'nonce' => $app->get('csp_nonce')
        ]);

    });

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
    $router->post('/gestion/livres/@id:[0-9]+/supprimer', [LivreController::class, 'destroy']);

    // =====================================
// GESTION DES PRÊTS
// =====================================

    $router->get('/prets', [PretController::class, 'index']);

    // Formulaire de création
    $router->get('/prets/nouveau', [PretController::class, 'create']);

    // Enregistrement d'un prêt
    $router->post('/prets/nouveau', [PretController::class, 'store']);

    // Détails d'un prêt
    $router->get('/prets/@id:[0-9]+', [PretController::class, 'show']);

    // Enregistrer le retour d'un livre
    $router->post('/prets/@id:[0-9]+/retour', [PretController::class, 'retourner']);


    $router->post('/gestion/adherents/@id:[0-9]+/supprimer', [AdherentController::class, 'destroy']);

}, [SecurityHeadersMiddleware::class]);
