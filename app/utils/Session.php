<?php
declare(strict_types=1);

namespace app\utils;

/**
 * Petite aide autour de la session PHP :
 * - jeton de formulaire à usage unique (protège contre le CSRF et le double envoi) ;
 * - jeton CSRF stable pour la déconnexion (présent sur toutes les pages) ;
 * - message « flash » affiché une seule fois après une redirection.
 */
class Session
{
	private static ?string $dernierJeton = null;

	public static function demarrer(): void
	{
		if (session_status() !== PHP_SESSION_ACTIVE) {
			session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
		}
	}

	public static function jetonCsrf(): string
	{
		self::demarrer();

		return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
	}

	public static function verifierCsrf(mixed $jeton): bool
	{
		self::demarrer();

		return is_string($jeton) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $jeton);
	}

	/** Crée un jeton à mettre dans un champ caché du formulaire. */
	public static function creerJeton(): string
	{
		self::demarrer();
		$jeton = bin2hex(random_bytes(32));
		$_SESSION['jetons'][$jeton] = true;
		// On ne garde que les 20 derniers (plusieurs onglets ouverts)
		$_SESSION['jetons'] = array_slice($_SESSION['jetons'], -20, null, true);

		return $jeton;
	}

	/** Vrai si le jeton est valide. Il est alors détruit : un second envoi sera refusé. */
	public static function consommerJeton(mixed $jeton): bool
	{
		self::demarrer();
		if (!is_string($jeton) || !isset($_SESSION['jetons'][$jeton])) {
			return false;
		}
		unset($_SESSION['jetons'][$jeton]);
		self::$dernierJeton = $jeton;

		return true;
	}

	/**
	 * Formulaire refusé : le jeton reste valable, car rien n'a été enregistré.
	 * Rafraîchir la page d'erreur réaffiche alors les mêmes erreurs avec la saisie.
	 * La page peut aussi être gardée par le navigateur : le bouton « retour » ne demande pas
	 * de « confirmer le nouvel envoi du formulaire ».
	 */
	public static function rendreJeton(): void
	{
		header('Cache-Control: private, max-age=0');
		header_remove('Pragma');

		if (self::$dernierJeton !== null) {
			$_SESSION['jetons'][self::$dernierJeton] = true;
		}
	}

	public static function ajouterMessage(string $type, string $texte): void
	{
		self::demarrer();
		$_SESSION['message'] = ['type' => $type, 'texte' => $texte];
	}

	/** @return array{type: string, texte: string}|null */
	public static function lireMessage(): ?array
	{
		self::demarrer();
		$message = $_SESSION['message'] ?? null;
		unset($_SESSION['message']);

		return $message;
	}
}
