<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\api\FormationApiController;
use App\Controller\TestController;
use App\Controller\FormationController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [TestController::class, 'index']);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {

        $router->group('/formations', function (Router $router) {
            $router->get('', [FormationController::class, 'index']);
        });

        $router->group('/api', function (Router $router) {
            $router->get('/formations', [FormationApiController::class, 'findAll']);
            $router->get('/formations/@id:[0-9]+', [FormationApiController::class, 'findById']);
            $router->post('/formations', [FormationApiController::class, 'add']);
        });
    }
}, [SecurityHeadersMiddleware::class]);
