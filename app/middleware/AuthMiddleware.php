<?php
declare(strict_types=1);

namespace app\middleware;

use app\utils\Auth;
use app\utils\Session;
use flight\Engine;

/** requireLogin : sans session valide, retour à la page de connexion. */
class AuthMiddleware
{
	/** Seules pages ouvertes tant que l'adresse n'est pas vérifiée : tout le reste est fermé par défaut. */
	private const SANS_VERIFICATION = ['/logout', '/verify-email', '/verify-email/resend', '/profile', '/profile/password', '/profile/preferences'];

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

		$chemin = rtrim(strtolower((string) parse_url($this->app->request()->url, PHP_URL_PATH)), '/');
		if ($utilisateur['email_verified_at'] === null && !in_array($chemin, self::SANS_VERIFICATION, true)) {
			Session::ajouterMessage('erreur', 'Vérifiez votre adresse e-mail pour accéder à cette page.');
			$this->app->redirect('/verify-email');
			exit;
		}
	}
}
