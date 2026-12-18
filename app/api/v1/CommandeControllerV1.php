<?php
declare(strict_types=1);

namespace app\api\v1;

use app\api\Reponse;
use app\models\CustomerModel;
use app\models\OrderModel;
use app\utils\AuditLogger;
use app\utils\Auth;
use app\utils\OrderRules;
use flight\Engine;
use JsonException;
use Throwable;

class CommandeControllerV1
{
	public function __construct(private Engine $app) {}

	/** POST /api/v1/commandes : crée une commande et ses lignes. */
	public function creer(): void
	{

		$utilisateur = $this->utilisateurConnecte();
		if ($utilisateur === null) {
			Reponse::erreur('Authentification requise pour créer une commande', 401);
			return;
		}

		$data = $this->lireObjetJson();
		if ($data === null) {
			Reponse::erreur('Corps JSON invalide : un objet JSON est attendu', 400);
			return;
		}

		$idCustomer = $data['id_customer'] ?? null;
		if (!is_int($idCustomer) || $idCustomer < 1
			|| (new CustomerModel($this->app->db()))->getById($idCustomer) === null) {
			Reponse::erreur('id_customer doit désigner un client actif', 400);
			return;
		}


		$lines = $this->lireLignes($data['lines'] ?? null);
		if ($lines === null) {
			Reponse::erreur('lines doit contenir au moins un produit actif avec une quantité entière positive', 400);
			return;
		}		

		try {
			$id = $this->model()->create(
				$idCustomer,
				(int) $utilisateur['id_user'],
				$lines
			);

		} catch (Throwable) {
			Reponse::erreur('La commande n’a pas pu être créée', 500);
			return;
		}

		$this->app->response()->header('Location', '/api/v1/commandes/' . $id);
		Reponse::ok(['id_order' => $id], 201);
	}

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
		$commande = ctype_digit($id) && (int) $id > 0
			? $this->model()->getById((int) $id)
			: null;

		if ($commande === null) {
			Reponse::erreur('Commande introuvable', 404);
			return;
		}

		Reponse::ok($commande);
	}

	/** PUT /api/v1/commandes/@id : remplace les lignes et recalcule le total. */
	public function modifier(string $id): void
	{
		$utilisateur = $this->utilisateurConnecte();
		if ($utilisateur === null) {
			Reponse::erreur('Authentification requise pour modifier une commande', 401);
			return;
		}
		if (!ctype_digit($id) || (int) $id < 1) {
			Reponse::erreur('Commande introuvable', 404);
			return;
		}

		$model = $this->model();
		$commande = $model->getById((int) $id);
		if ($commande === null) {
			Reponse::erreur('Commande introuvable', 404);
			return;
		}
		if (!OrderRules::peutModifier($utilisateur, $commande)) {
			Reponse::erreur('Vous n’êtes pas autorisé à modifier cette commande', 403);
			return;
		}

		$data = $this->lireObjetJson();
		if ($data === null) {
			Reponse::erreur('Corps JSON invalide : un objet JSON est attendu', 400);
			return;
		}
		$lines = $this->lireLignes($data['lines'] ?? null);
		if ($lines === null) {
			Reponse::erreur('lines doit contenir au moins un produit actif avec une quantité entière positive', 400);
			return;
		}

		try {
			$model->updateLines((int) $id, $lines);
		} catch (Throwable) {
			Reponse::erreur('La commande n’a pas pu être modifiée', 500);
			return;
		}

		Reponse::ok($model->getById((int) $id));
	}

	/** DELETE /api/v1/commandes/@id : envoie la commande dans la corbeille. */
	public function supprimer(string $id): void
	{
		$utilisateur = $this->utilisateurConnecte();
		if ($utilisateur === null) {
			Reponse::erreur('Authentification requise pour supprimer une commande', 401);
			return;
		}
		if (!ctype_digit($id) || (int) $id < 1) {
			Reponse::erreur('Commande introuvable', 404);
			return;
		}

		$model = $this->model();
		$commande = $model->getById((int) $id);
		if ($commande === null) {
			Reponse::erreur('Commande introuvable', 404);
			return;
		}
		if (!OrderRules::peutSupprimer($utilisateur, $commande)) {
			Reponse::erreur('Vous n’êtes pas autorisé à supprimer cette commande', 403);
			return;
		}

		$db = $this->app->db();
		try {
			$db->beginTransaction();
			if (!$model->softDelete((int) $id)) {
				$db->rollBack();
				Reponse::erreur('Commande introuvable', 404);
				return;
			}
			AuditLogger::enregistrer($this->app, 'order.soft_delete', 'order', (int) $id);
			$db->commit();
		} catch (Throwable) {
			if ($db->inTransaction()) {
				$db->rollBack();
			}
			Reponse::erreur('La commande n’a pas pu être supprimée', 500);
			return;
		}

		$this->app->response()->status(204);
	}

	private function lireObjetJson(): ?array
	{
		try {
			$data = json_decode($this->app->request()->getBody(), true, 512, JSON_THROW_ON_ERROR);
		} catch (JsonException) {
			return null;
		}

		return is_array($data) && !array_is_list($data) ? $data : null;
	}

	/** Convertit [{"id_product":1,"quantite":2}, ...] en [id_product => quantite]. */
	private function lireLignes(mixed $saisie): ?array
	{
		if (!is_array($saisie) || !array_is_list($saisie) || $saisie === []) {
			return null;
		}

		$actifs = array_fill_keys(
			array_map('intval', array_column($this->model()->getProducts(), 'id_product')),
			true
		);
		$lines = [];
		foreach ($saisie as $ligne) {
			if (!is_array($ligne)) {
				return null;
			}
			$idProduct = $ligne['id_product'] ?? null;
			$quantite = $ligne['quantite'] ?? null;
			if (!is_int($idProduct) || !isset($actifs[$idProduct])
				|| !is_int($quantite) || $quantite < 1 || $quantite > 9999
				|| isset($lines[$idProduct])) {
				return null;
			}
			$lines[$idProduct] = $quantite;
		}

		return $lines;
	}

	private function utilisateurConnecte(): ?array
	{
		$utilisateur = Auth::utilisateur($this->app->db());

		return $utilisateur !== null && $utilisateur['email_verified_at'] !== null
			? $utilisateur
			: null;
	}

	private function model(): OrderModel
	{
		return new OrderModel($this->app->db());
	}
}




