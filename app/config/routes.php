<?php

use app\controllers\AdminUserController;
use app\controllers\AuditController;
use app\controllers\AuthController;
use app\controllers\CustomerController;
use app\controllers\DashboardController;
use app\controllers\EmailVerificationController;
use app\controllers\OrderController;
use app\controllers\PasswordResetController;
use app\controllers\ProductController;
use app\controllers\ProfileController;
use app\controllers\TrashController;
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

	// Pages publiques (visiteur)
	$router->get('/login', [ AuthController::class, 'loginForm' ]);
	$router->post('/login', [ AuthController::class, 'login' ]);
	$router->get('/register', [ AuthController::class, 'registerForm' ]);
	$router->post('/register', [ AuthController::class, 'register' ]);
	$router->get('/forgot-password', [ PasswordResetController::class, 'forgotForm' ]);
	$router->post('/forgot-password', [ PasswordResetController::class, 'forgot' ]);
	$router->get('/reset-password', [ PasswordResetController::class, 'resetForm' ]);
	$router->post('/reset-password', [ PasswordResetController::class, 'reset' ]);

	// Le lien reçu par e-mail doit fonctionner même sans être connecté
	$router->get('/verify-email/confirm', [ EmailVerificationController::class, 'confirmForm' ]);
	$router->post('/verify-email/confirm', [ EmailVerificationController::class, 'confirm' ]);

	// Pages réservées aux personnes connectées (utilisateur et plus)
	$router->group('', function (Router $router) use ($app) {
		$router->post('/logout', [ AuthController::class, 'logout' ]);

		$router->get('/verify-email', [ EmailVerificationController::class, 'notice' ]);
		$router->post('/verify-email/resend', [ EmailVerificationController::class, 'resend' ]);

		// Profil : chacun ne modifie que le sien (identifiant pris dans la session)
		$router->get('/profile', [ ProfileController::class, 'show' ]);
		$router->post('/profile', [ ProfileController::class, 'update' ]);
		$router->post('/profile/password', [ ProfileController::class, 'updatePassword' ]);
		$router->post('/profile/preferences', [ ProfileController::class, 'updatePreferences' ]);
		$router->get('/dashboard', [ DashboardController::class, 'index' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));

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

		// Produits et soins : lecture pour tous les connectés, écriture pour le gestionnaire
		$router->get('/products', [ ProductController::class, 'index' ]);
		$router->get('/products/create', [ ProductController::class, 'createForm' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));
		$router->post('/products/create', [ ProductController::class, 'store' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));
		$router->get('/products/@id', [ ProductController::class, 'show' ]);
		$router->get('/products/@id/edit', [ ProductController::class, 'editForm' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));
		$router->post('/products/@id/edit', [ ProductController::class, 'update' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));

		// Commandes : les droits qui dépendent de la commande (auteur, statut) sont vérifiés dans le contrôleur
		$router->get('/orders', [ OrderController::class, 'index' ]);
		$router->get('/orders/create', [ OrderController::class, 'createForm' ]);
		$router->post('/orders/create', [ OrderController::class, 'store' ]);
		$router->get('/orders/@id', [ OrderController::class, 'show' ]);
		$router->get('/orders/@id/edit', [ OrderController::class, 'editForm' ]);
		$router->post('/orders/@id/edit', [ OrderController::class, 'update' ]);
		$router->post('/orders/@id/status', [ OrderController::class, 'changeStatus' ]);
		$router->get('/orders/@id/cancel', [ OrderController::class, 'confirmCancel' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));
		$router->post('/orders/@id/cancel', [ OrderController::class, 'cancel' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));

		// Suppression logique (gestionnaire), puis définitive depuis la corbeille (administrateur)
		$router->get('/products/@id/delete', [ ProductController::class, 'confirmDelete' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));
		$router->post('/products/@id/delete', [ ProductController::class, 'delete' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));
		$router->get('/orders/@id/delete', [ OrderController::class, 'confirmDelete' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));
		$router->post('/orders/@id/delete', [ OrderController::class, 'delete' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));
		$router->get('/trash', [ TrashController::class, 'index' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));
		$router->post('/trash/@type/@id/restore', [ TrashController::class, 'restore' ])
			->addMiddleware(new RoleMiddleware($app, 'gestionnaire'));
		$router->get('/trash/@type/@id/delete', [ TrashController::class, 'confirm' ])
			->addMiddleware(new RoleMiddleware($app, 'administrateur'));
		$router->post('/trash/@type/@id/delete', [ TrashController::class, 'destroy' ])
			->addMiddleware(new RoleMiddleware($app, 'administrateur'));
		$router->get('/admin/journal', [ AuditController::class, 'index' ])
			->addMiddleware(new RoleMiddleware($app, 'administrateur'));
		$router->get('/admin/users', [ AdminUserController::class, 'index' ])
			->addMiddleware(new RoleMiddleware($app, 'administrateur'));
		$router->post('/admin/users/@id/role', [ AdminUserController::class, 'updateRole' ])
			->addMiddleware(new RoleMiddleware($app, 'administrateur'));
	}, [ AuthMiddleware::class ]);

}, [SecurityHeadersMiddleware::class]);

// Page introuvable (404)
$app->map('notFound', function () use ($app) {
	$app->response()->status(404);
	$app->render('errors/404');
});