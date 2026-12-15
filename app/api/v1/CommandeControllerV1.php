<?php
declare(strict_types=1);

namespace app\api\v1;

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

		$this->app->json($commandes, 200);
	}

	/** GET /api/v1/commandes/@id */
	public function lire(string $id): void
	{
		$commande = ctype_digit($id) ? $this->model()->getById((int) $id) : null;

		if ($commande === null) {
			$this->app->json(['erreur' => 'Commande introuvable'], 404);
			return;
		}

		$this->app->json($commande, 200);
	}

	private function model(): OrderModel
	{
		return new OrderModel($this->app->db());
	}
}
