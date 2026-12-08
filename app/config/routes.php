<?php

use app\middleware\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

// Toutes les routes passent par SecurityHeadersMiddleware
$router->group('', function (Router $router) use ($app) {

	$router->get('/', function () use ($app) {
		$app->render('welcome', ['message' => 'Clinique Vétérinaire']);
	});

}, [SecurityHeadersMiddleware::class]);

// Page introuvable (404)
$app->map('notFound', function () use ($app) {
	$app->response()->status(404);
	echo '<h1>404 - Page introuvable</h1>';
});
