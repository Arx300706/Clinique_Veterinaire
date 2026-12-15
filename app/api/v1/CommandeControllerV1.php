<?php
declare(strict_types=1);

namespace app\api\v1;

use app\api\Reponse;
use app\models\OrderModel;
use flight\Engine;

class CommandeControllerV1
{
	public function __construct(private Engine $app) {}

	/** GET /api/v1/commandes */
	public function lister(): void
	{
		$model = $this->model();
		$total = $model->count();
		$commandes = $total === 0 ? [] : $model->getPage($total, 0, [], 'numero', 'asc');

		Reponse::ok($commandes);
	}

	/** GET /api/v1/commandes/@id */
	public function lire(string $id): void
	{
		$commande = ctype_digit($id) ? $this->model()->getById((int) $id) : null;

		if ($commande === null) {
			Reponse::erreur('Commande introuvable', 404);
			return;
		}

		Reponse::ok($commande);
	}

	private function model(): OrderModel
	{
		return new OrderModel($this->app->db());
	}
}
