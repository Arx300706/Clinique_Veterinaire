<?php
declare(strict_types=1);

namespace app\utils;

/**
 * Textes de l'interface : un fichier par langue dans app/lang/ (clé => texte).
 * La langue vient des préférences de la personne connectée (Auth::utilisateur la fixe à chaque requête) ;
 * un visiteur voit le français. Une clé absente d'une langue retombe sur le français, puis sur la clé.
 */
class Lang
{
	/** code => nom affiché dans la langue elle-même */
	public const LANGUES = ['fr' => 'Français', 'en' => 'English'];
	public const DEFAUT = 'fr';

	private static string $courante = self::DEFAUT;
	/** @var array<string, array<string, string>> */
	private static array $textes = [];

	public static function definir(string $code): void
	{
		self::$courante = isset(self::LANGUES[$code]) ? $code : self::DEFAUT;
	}

	public static function code(): string
	{
		return self::$courante;
	}

	/** @param array<string, scalar> $valeurs remplace {nom} dans le texte */
	public static function t(string $cle, array $valeurs = [], ?string $langue = null): string
	{
		$langue = $langue !== null && isset(self::LANGUES[$langue]) ? $langue : self::$courante;
		$texte = self::charger($langue)[$cle] ?? self::charger(self::DEFAUT)[$cle] ?? $cle;
		$remplacements = [];
		foreach ($valeurs as $nom => $valeur) {
			$remplacements['{' . $nom . '}'] = (string) $valeur;
		}

		return strtr($texte, $remplacements);
	}

	/** Même chose, prêt à être écrit dans une page HTML. */
	public static function e(string $cle, array $valeurs = []): string
	{
		return htmlspecialchars(self::t($cle, $valeurs), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}

	/** @return array<string, string> */
	private static function charger(string $langue): array
	{
		// Le code de langue est toujours une clé de LANGUES : jamais une saisie utilisée comme nom de fichier
		return self::$textes[$langue] ??= require __DIR__ . '/../lang/' . $langue . '.php';
	}
}
