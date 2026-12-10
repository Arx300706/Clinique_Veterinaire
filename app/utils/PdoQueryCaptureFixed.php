<?php
declare(strict_types=1);

namespace app\utils;

use flight\debug\database\PdoQueryCapture;
use PDO;
use PDOStatement;

/**
 * Correctif local pour flightphp/tracy-extensions.
 *
 * PdoQueryCapture::query() transmet $fetch_mode_args comme UN tableau au lieu de
 * l'étaler. Résultat : query($sql, PDO::FETCH_ASSOC) plante avec
 * « PDO::query() expects exactly 2 arguments for the fetch mode provided, 3 given ».
 * On redéfinit query() ici plutôt que de modifier vendor/ (qui est réinstallé par Composer).
 * Utilisé seulement en mode développement (barre Tracy affichée).
 */
class PdoQueryCaptureFixed extends PdoQueryCapture
{
	public function query(string $query, int|null $fetchMode = null, mixed ...$fetch_mode_args): PDOStatement|false
	{
		$start_time = microtime(true);
		$result = PDO::query($query, $fetchMode, ...$fetch_mode_args);
		$execution_time = microtime(true) - $start_time;

		self::$query_data[uniqid('', true)] = [
			'query' => $query,
			'execution_time' => $execution_time,
			'params' => [],
			'backtrace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS),
			'rows' => $result === false ? 0 : $result->rowCount(),
		];

		return $result;
	}
}
