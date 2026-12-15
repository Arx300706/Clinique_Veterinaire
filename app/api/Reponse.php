<?php
declare(strict_types=1);

namespace app\api;

use Flight;

/** Réponses JSON de l'API : un seul endroit pour le format. */
class Reponse
{
	public static function ok(mixed $data, int $code = 200): void
	{
		Flight::json($data, $code);
	}

	public static function erreur(string $message, int $code): void
	{
		Flight::json(['erreur' => $message], $code);
	}
}
