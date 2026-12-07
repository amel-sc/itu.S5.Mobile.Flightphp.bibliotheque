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
use App\Utils\DatabaseFactory;
use flight\net\Router;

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
        // adherent
        $router->group('/adherent', function (Router $router) {
            $router->get('', [AdherentController::class, 'index']);
        }, [AuthMiddleware::class, [RoleMiddleware::class, 'roles' => ['admin']]]);
    }, [AuthMiddleware::class]);

    // not found
    $app->map('notFound', function () use ($app) {

        $app->response()->status(404);

        $app->render('erreurs/404', [
            'titre' => 'Page introuvable',
            'nonce' => $app->get('csp_nonce')
        ]);

    });

}, [SecurityHeadersMiddleware::class]);
