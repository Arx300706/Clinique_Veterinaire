<?php
declare(strict_types=1);

namespace app\utils;

use app\models\AuditLogModel;
use flight\Engine;

/** Construit le contexte de l'acteur et centralise l'écriture de l'audit. */
final class AuditLogger
{
    /** @param array<string, mixed>|null $actor null means resolve the current session */
    public static function enregistrer(
        Engine $app,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        string $result = 'success',
        array|string|null $details = null,
        ?array $actor = null,
        ?string $anonymousRole = null
    ): void {
        $db = $app->db();
        $actor ??= Auth::utilisateur($db);
        $role = $actor['role'] ?? $anonymousRole ?? 'visiteur';
        $actorId = isset($actor['id_user']) ? (int) $actor['id_user'] : null;
        $ipAddress = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])
            ? $_SERVER['REMOTE_ADDR']
            : null;

        (new AuditLogModel($db))->enregistrer(
            $actorId,
            (string) $role,
            $action,
            $targetType,
            $targetId,
            $result,
            $details,
            $ipAddress
        );
    }
}
