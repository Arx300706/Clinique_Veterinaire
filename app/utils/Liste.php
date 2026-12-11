<?php
declare(strict_types=1);

namespace app\utils;

/**
 * Aide commune aux listes : lecture des paramètres de l'adresse (recherche, filtres, tri, page)
 * et construction des liens qui les conservent.
 */
class Liste
{
	/**
	 * Un paramètre qui n'est pas du texte (?q[]=x) est ignoré.
	 *
	 * @param iterable<string, mixed> $query
	 */
	public static function texte(iterable $query, string $nom): string
	{
		foreach ($query as $cle => $valeur) {
			if ($cle === $nom) {
				return is_string($valeur) ? mb_substr(trim($valeur), 0, 100) : '';
			}
		}

		return '';
	}

	/** Date au format AAAA-MM-JJ, sinon chaîne vide. */
	public static function date(string $valeur): string
	{
		$date = \DateTime::createFromFormat('!Y-m-d', $valeur);

		return $date !== false && $date->format('Y-m-d') === $valeur ? $valeur : '';
	}

	/** Motif pour LIKE : « % » et « _ » saisis par la personne sont cherchés tels quels (ESCAPE '\'). */
	public static function motif(string $recherche): string
	{
		return '%' . addcslashes($recherche, '\\%_') . '%';
	}

	/**
	 * Adresse de la liste avec les paramètres actuels, modifiés par $changements. Les vides sont omis.
	 *
	 * @param array<string, mixed> $params
	 * @param array<string, mixed> $changements
	 */
	public static function url(string $chemin, array $params, array $changements = []): string
	{
		$query = array_filter(array_merge($params, $changements), static fn ($v): bool => $v !== '' && $v !== null);

		return $query === [] ? $chemin : $chemin . '?' . http_build_query($query);
	}

	/** Retient la dernière vue d'une liste (recherche, filtres, tri, page) pour pouvoir y revenir. */
	public static function memoriser(string $chemin, array $params): void
	{
		Session::demarrer();
		$_SESSION['listes'][$chemin] = self::url($chemin, $params);
	}

	public static function derniere(string $chemin): string
	{
		Session::demarrer();

		return $_SESSION['listes'][$chemin] ?? $chemin;
	}

	/** En-tête de colonne cliquable : un second clic inverse le sens. */
	public static function entete(string $chemin, array $params, string $colonne, string $libelle): string
	{
		$active = $params['tri'] === $colonne;
		$sens = $active && $params['ordre'] === 'asc' ? 'desc' : 'asc';
		$url = self::url($chemin, $params, ['tri' => $colonne, 'ordre' => $sens, 'page' => null]);
		$etat = $active ? ' aria-sort="' . ($params['ordre'] === 'asc' ? 'ascending' : 'descending') . '"' : '';
		$fleche = $active ? ($params['ordre'] === 'asc' ? ' ▲' : ' ▼') : '';

		return '<th scope="col"' . $etat . '><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">'
			. htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') . $fleche . '</a></th>';
	}

	public static function pagination(string $chemin, array $params, int $page, int $nbPages): string
	{
		$lien = static fn (int $p, string $texte): string => '<a href="'
			. htmlspecialchars(self::url($chemin, $params, ['page' => $p]), ENT_QUOTES, 'UTF-8') . '">' . $texte . '</a>';

		return '<nav aria-label="Pagination">'
			. ($page > 1 ? $lien($page - 1, 'Précédent') : '')
			. '<span>Page ' . $page . ' sur ' . $nbPages . '</span>'
			. ($page < $nbPages ? $lien($page + 1, 'Suivant') : '')
			. '</nav>';
	}
}
