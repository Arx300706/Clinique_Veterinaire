<?php
declare(strict_types=1);

/**
 * Réinitialisation complète de la base SQLite.
 *
 *   php database/init.php          demande confirmation, puis réinitialise
 *   php database/init.php --yes    réinitialise sans confirmation (scripts, installation)
 *
 * Ce que fait le script, dans l'ordre :
 *   1. supprime le fichier clinique.sqlite (et ses fichiers annexes) : plus aucune donnée, plus aucune table,
 *      et les compteurs d'identifiants (AUTOINCREMENT) repartent de 1 ;
 *   2. recrée la base vide et exécute schema.sql (tables, contraintes, index) ;
 *   3. insère le jeu de démonstration de seed.sql, en une seule transaction (tout ou rien) ;
 *   4. vérifie le résultat (intégrité, clés étrangères, nombre de lignes par table).
 *
 * Comme la base repart toujours de zéro, lancer le script plusieurs fois ne duplique jamais les données.
 * ATTENTION : toutes les données saisies à la main dans la base sont perdues.
 */

$baseDir = __DIR__;
$dbPath = $baseDir . '/clinique.sqlite';
$schemaPath = $baseDir . '/schema.sql';
$seedPath = $baseDir . '/seed.sql';

/** Supprime le fichier de base et les fichiers annexes SQLite s'ils existent. */
function supprimerBase(string $dbPath): void
{
	foreach ([$dbPath, $dbPath . '-journal', $dbPath . '-wal', $dbPath . '-shm'] as $fichier) {
		if (file_exists($fichier) && !unlink($fichier)) {
			throw new RuntimeException("Impossible de supprimer {$fichier} (vérifier les droits ou fermer le programme qui l'utilise).");
		}
	}
}

// 0. Vérifications préalables
foreach ([$schemaPath, $seedPath] as $fichier) {
	if (!is_readable($fichier)) {
		fwrite(STDERR, "Erreur : {$fichier} est introuvable ou illisible.\n");
		exit(1);
	}
}

$sansConfirmation = in_array('--yes', $argv ?? [], true) || in_array('-y', $argv ?? [], true);

if (file_exists($dbPath) && !$sansConfirmation && function_exists('posix_isatty') && posix_isatty(STDIN)) {
	echo "La base existante sera ENTIÈREMENT supprimée puis recréée :\n  {$dbPath}\n";
	echo "Toutes les données saisies depuis la dernière initialisation seront perdues. Continuer ? [o/N] ";
	$reponse = strtolower(trim((string) fgets(STDIN)));
	if (!in_array($reponse, ['o', 'oui', 'y', 'yes'], true)) {
		echo "Annulé : la base n'a pas été modifiée.\n";
		exit(0);
	}
}

try {
	$schemaSql = file_get_contents($schemaPath);
	$seedSql = file_get_contents($seedPath);
	if ($schemaSql === false || $seedSql === false) {
		throw new RuntimeException('Impossible de lire schema.sql ou seed.sql.');
	}

	// 1. Tout supprimer
	$existait = file_exists($dbPath);
	supprimerBase($dbPath);
	echo $existait ? "Ancienne base supprimée.\n" : "Aucune base existante.\n";

	// 2. Recréer la structure
	$pdo = new PDO('sqlite:' . $dbPath, null, null, [
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		PDO::ATTR_EMULATE_PREPARES => false,
	]);
	$pdo->exec('PRAGMA foreign_keys = ON;');
	$pdo->exec($schemaSql);
	echo "Structure créée (schema.sql).\n";

	// 3. Remettre les données de démonstration, tout ou rien
	$pdo->beginTransaction();
	try {
		$pdo->exec($seedSql);
		$pdo->commit();
	} catch (Throwable $e) {
		$pdo->rollBack();
		throw $e;
	}
	echo "Données de démonstration insérées (seed.sql).\n";

	// 4. Vérifications
	$fkStatus = (int) $pdo->query('PRAGMA foreign_keys;')->fetchColumn();
	$integrite = (string) $pdo->query('PRAGMA integrity_check;')->fetchColumn();
	$fkErreurs = $pdo->query('PRAGMA foreign_key_check;')->fetchAll();
	$tables = $pdo->query(
		"SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name;"
	)->fetchAll(PDO::FETCH_COLUMN);

	if ($integrite !== 'ok' || $fkErreurs !== []) {
		throw new RuntimeException('Base incohérente après création (intégrité : ' . $integrite . ', erreurs de clés étrangères : ' . count($fkErreurs) . ').');
	}

	echo "\nBase prête : {$dbPath}\n";
	echo "PRAGMA foreign_keys : {$fkStatus}\n";
	echo "Intégrité : {$integrite}\n";
	echo "Lignes par table :\n";
	foreach ($tables as $table) {
		$nb = (int) $pdo->query('SELECT COUNT(*) FROM "' . $table . '";')->fetchColumn();
		echo sprintf("  %-14s %d\n", $table, $nb);
	}
} catch (Throwable $e) {
	// Ne jamais laisser une base à moitié remplie
	if (isset($pdo)) {
		$pdo = null;
	}
	try {
		supprimerBase($dbPath);
	} catch (Throwable $ignore) {
	}
	fwrite(STDERR, "Erreur : " . $e->getMessage() . "\n");
	fwrite(STDERR, "La base incomplète a été supprimée. Corriger l'erreur puis relancer.\n");
	exit(1);
}
