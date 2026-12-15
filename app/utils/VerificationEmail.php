<?php
declare(strict_types=1);

namespace app\utils;

use app\models\EmailVerificationModel;
use flight\Engine;

/** Envoie (en simulation) le lien qui confirme une adresse. */
class VerificationEmail
{
	/** Faux si la limite d'envois de l'heure est atteinte. */
	public static function envoyer(Engine $app, int $idUser, string $email): bool
	{
		$jeton = (new EmailVerificationModel($app->db()))->creer($idUser, $email);
		if ($jeton === null) {
			return false;
		}
		// L'adresse vient de la configuration, jamais de l'en-tête « Host » envoyé par le client
		$url = rtrim((string) ($app->get('app.url') ?: 'http://localhost:8000'), '/');
		Courriel::envoyer(
			$email,
			'Confirmez votre adresse e-mail',
			'Lien valable ' . EmailVerificationModel::VALIDITE_HEURES . " heures, utilisable une seule fois :\n"
				. $url . '/verify-email/confirm?token=' . $jeton
		);

		return true;
	}
}
