<?php
declare(strict_types=1);

$baseDir = __DIR__;
$dbPath = $baseDir . '/clinique_veterinaire.sqlite';
$schemaPath = $baseDir . '/schema.sql';
$seedPath = $baseDir . '/seed.sql';

if (!file_exists($schemaPath) || !file_exists($seedPath)) {
	fwrite(STDERR, "Erreur : schema.sql ou seed.sql est introuvable dans {$baseDir}.\n");
	exit(1);
}

try {
	$pdo = new PDO('sqlite:' . $dbPath, null, null, [
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		PDO::ATTR_EMULATE_PREPARES => false,
	]);

	$pdo->exec('PRAGMA foreign_keys = ON;');

	$schemaSql = file_get_contents($schemaPath);
	$seedSql = file_get_contents($seedPath);

	if ($schemaSql === false || $seedSql === false) {
		throw new RuntimeException('Impossible de lire schema.sql ou seed.sql.');
	}

	$pdo->exec($schemaSql);
	$pdo->exec($seedSql);

	$fkStatus = (int) $pdo->query('PRAGMA foreign_keys;')->fetchColumn();
	$tables = $pdo->query(
		"SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name;"
	)->fetchAll(PDO::FETCH_COLUMN);

	echo "Base créée avec succès : {$dbPath}\n";
	echo "PRAGMA foreign_keys : {$fkStatus}\n";
	echo "Tables (" . count($tables) . ") : " . implode(', ', $tables) . "\n";
} catch (Throwable $e) {
	fwrite(STDERR, "Erreur : " . $e->getMessage() . "\n");
	exit(1);
}