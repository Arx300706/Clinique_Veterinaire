<?php
declare(strict_types=1);

namespace app\controllers\web;

use app\utils\Session;
use flight\Engine;

/** Ce que tous les contrôleurs de pages ont en commun : moteur, jeton de formulaire, pages 404 et 403. */
abstract class BaseController
{
	public function __construct(protected Engine $app) {}

	/** Refuse un formulaire sans jeton valide (envoi en double, page expirée, requête forgée). */
	protected function jetonValide(string $retour): bool
	{
		if (Session::consommerJeton($this->app->request()->data['jeton'] ?? null)) {
			return true;
		}

		Session::ajouterMessage('erreur', 'Ce formulaire a déjà été envoyé ou a expiré. Vérifiez avant de recommencer.');
		$this->app->redirect($retour);

		return false;
	}

	protected function introuvable(): void
	{
		$this->app->response()->status(404);
		$this->app->render('errors/404');
	}

	protected function interdit(): void
	{
		$this->app->response()->status(403);
		$this->app->render('errors/403');
	}
}
