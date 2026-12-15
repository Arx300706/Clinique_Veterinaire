<?php
declare(strict_types=1);

namespace app\utils;

use app\models\UserModel;
use PDO;

/** Connexion et niveaux de droits (voir docs/ROLES-ET-DROITS.md). */
class Auth
{
	private const NIVEAUX = ['utilisateur' => 1, 'gestionnaire' => 2, 'administrateur' => 3];

	/** Le rôle est relu en base à chaque requête : un compte rétrogradé perd ses droits tout de suite. */
	public static function utilisateur(PDO $db): ?array
	{
		Session::demarrer();
		$id = $_SESSION['id_user'] ?? null;

		$utilisateur = is_int($id) ? (new UserModel($db))->findById($id) : null;
		// Toutes les pages de la requête s'affichent dans la langue choisie par la personne
		Lang::definir($utilisateur['langue'] ?? Lang::DEFAUT);

		return $utilisateur;
	}

	public static function aLeRole(?array $utilisateur, string $minimum): bool
	{
		return (self::NIVEAUX[$utilisateur['role'] ?? ''] ?? 0) >= self::NIVEAUX[$minimum];
	}

	public static function connecter(int $idUser): void
	{
		Session::demarrer();
		// Nouvel identifiant de session : empêche la « fixation de session »
		session_regenerate_id(true);
		$_SESSION = ['id_user' => $idUser];
	}

	public static function deconnecter(): void
	{
		Session::demarrer();
		$_SESSION = [];
		$p = session_get_cookie_params();
		setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'httponly' => true, 'samesite' => 'Lax']);
		session_destroy();
	}
}
