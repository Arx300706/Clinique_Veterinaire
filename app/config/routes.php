<?php

use app\controllers\CustomerController;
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

	$router->get('/accueil', function() use ($app) {
		$app->render('accueil', [ 'message' => 'Premiere route ok' ]);
	});

	$router->get('/test-db', function() use ($app) {
		$db = $app->db();
		$fk = $db->query('PRAGMA foreign_keys;')->fetchColumn();
		$clients = $db->query('SELECT COUNT(*) FROM customers;')->fetchColumn();

		$app->json([
			'connexion' => 'OK',
			'foreign_keys' => (int) $fk,
			'nombre_clients' => (int) $clients,
		]);
	});

	$router->get('/customers', [ CustomerController::class, 'index' ]);
	$router->get('/customers/@id', [ CustomerController::class, 'show' ]);
	$router->get('/api/customers', [ CustomerController::class, 'getAll' ]);

}, [SecurityHeadersMiddleware::class]);

// Page introuvable (404)
$app->map('notFound', function () use ($app) {
	$app->response()->status(404);
	echo '<h1>404 - Page introuvable</h1>';
});