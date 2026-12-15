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
        // TODO : trouver la commande, répondre 200 avec l'objet
        //        ou 404 si elle n'existe pas (voir partie 3)

		if (!ctype_digit($id) || (int) $id < 1) {
			$this->app->json(['erreur' => 'Commande introuvable'], 404);
			return;
		}

		$commande = $this->model()->getById((int) $id);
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
