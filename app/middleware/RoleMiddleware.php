<?php
declare(strict_types=1);

namespace app\middleware;

use app\utils\Auth;
use flight\Engine;

/** requireRole : à placer après AuthMiddleware. Rôle insuffisant : 403. */
class RoleMiddleware
{
	public function __construct(private Engine $app, private string $minimum) {}

	public function before(array $params): void
	{
		if (!Auth::aLeRole(Auth::utilisateur($this->app->db()), $this->minimum)) {
			$this->app->halt(403, $this->app->view()->fetch('errors/403'));
		}
	}
}
