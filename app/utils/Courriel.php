<?php
declare(strict_types=1);

namespace app\utils;

/** Envoi simulé : le message est écrit dans app/log/mails.log (dossier ignoré par Git). */
class Courriel
{
	public static function envoyer(string $destinataire, string $sujet, string $texte): void
	{
		$dossier = __DIR__ . '/../log';
		if (!is_dir($dossier)) {
			mkdir($dossier, 0770, true);
		}
		$message = sprintf("[%s UTC] À : %s\nSujet : %s\n%s\n\n", gmdate('Y-m-d H:i:s'), $destinataire, $sujet, $texte);
		file_put_contents($dossier . '/mails.log', $message, FILE_APPEND | LOCK_EX);
	}
}
