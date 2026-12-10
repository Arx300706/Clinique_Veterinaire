<?php

use app\controllers\AuthController;
use app\controllers\CustomerController;
use app\middleware\AuthMiddleware;
use app\middleware\RoleMiddleware;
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
		$app->view()->set('utilisateur', \app\utils\Auth::utilisateur($app->db()));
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

	// Pages publiques (visiteur)
	$router->get('/login', [ AuthController::class, 'loginForm' ]);
	$router->post('/login', [ AuthController::class, 'login' ]);
	$router->get('/register', [ AuthController::class, 'registerForm' ]);
	$router->post('/register', [ AuthController::class, 'register' ]);

	// Pages réservées aux personnes connectées (utilisateur et plus)
	$router->group('', function (Router $router) use ($app) {
		$router->post('/logout', [ AuthController::class, 'logout' ]);

		$router->get('/customers', [ CustomerController::class, 'index' ]);
		// « create » doit être déclaré avant « @id », sinon il serait pris pour un identifiant
		$router->get('/customers/create', [ CustomerController::class, 'createForm' ]);
		$router->post('/customers/create', [ CustomerController::class, 'store' ]);
		$router->get('/customers/@id', [ CustomerController::class, 'show' ]);
		$router->get('/customers/@id/edit', [ CustomerController::class, 'editForm' ]);
		$router->post('/customers/@id/edit', [ CustomerController::class, 'update' ]);
		$router->get('/api/customers', [ CustomerController::class, 'getAll' ]);

		// Suppression : gestionnaire et administrateur seulement
		$router->get('/customers/@id/delete', [ CustomerController::class, 'confirmDelete' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));
		$router->post('/customers/@id/delete', [ CustomerController::class, 'delete' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));
	}, [ AuthMiddleware::class ]);

}, [SecurityHeadersMiddleware::class]);

// Page introuvable (404)
$app->map('notFound', function () use ($app) {
	$app->response()->status(404);
	$app->render('errors/404');
});