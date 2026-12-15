<?php
declare(strict_types=1);

use app\api\Reponse;
use app\api\v1\CommandeControllerV1;
use app\middleware\SecurityHeadersMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */
$router->group('/api/v1', function (Router $router): void {
    $router->get('/commandes', [CommandeControllerV1::class, 'lister']);
    $router->get('/commandes/@id', [CommandeControllerV1::class, 'lire']);
    $router->post('/commandes', [CommandeControllerV1::class, 'creer']);
    $router->put('/commandes/@id', [CommandeControllerV1::class, 'modifier']);
    $router->delete('/commandes/@id', [CommandeControllerV1::class, 'supprimer']);
}, [new SecurityHeadersMiddleware($app)]);

// Une URL inconnue sous /api répond en JSON ; le reste garde la page 404 HTML
$app->map('notFound', function () use ($app): void {
	if (str_starts_with($app->request()->url, '/api')) {
		Reponse::erreur('Route introuvable', 404);
		return;
	}

	$app->response()->status(404);
	$app->render('errors/404');
});
