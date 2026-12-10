<?php
declare(strict_types=1);

namespace app\middleware;

use app\utils\Auth;
use app\utils\Session;
use flight\Engine;

/** requireLogin : sans session valide, retour à la page de connexion. */
class AuthMiddleware
{
	public function __construct(private Engine $app) {}

	public function before(array $params): void
	{
		$utilisateur = Auth::utilisateur($this->app->db());

		if ($utilisateur === null) {
			// On retient la page demandée pour y revenir après la connexion
			if ($this->app->request()->method === 'GET') {
				$_SESSION['apres_connexion'] = $this->app->request()->url;
			}
			Session::ajouterMessage('erreur', 'Connectez-vous pour accéder à cette page.');
			$this->app->redirect('/login');
			exit;
		}

		// Disponible dans toutes les vues (menu, boutons masqués)
		$this->app->view()->set('utilisateur', $utilisateur);
	}
}
