<?php
declare(strict_types=1);

use app\api\v1\CommandeControllerV1;
use app\middleware\AuthMiddleware;
use app\middleware\SecurityHeadersMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */
$router->group('/api/v1', function (Router $router): void {
    $router->get('/commandes', [CommandeControllerV1::class, 'lister']);
    $router->get('/commandes/@id', [CommandeControllerV1::class, 'lire']);
}, [new SecurityHeadersMiddleware($app), new AuthMiddleware($app)]);
