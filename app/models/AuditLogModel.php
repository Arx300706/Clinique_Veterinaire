<?php
declare(strict_types=1);

namespace app\models;

use PDO;

/** Lecture et écriture du journal d'audit. Les valeurs de filtre sont toujours liées. */
class AuditLogModel
{
    public function __construct(private PDO $db) {}

    /** @param array<string, mixed>|string|null $details */
    public function enregistrer(
        ?int $actorId,
        ?string $actorRole,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        string $result = 'success',
        array|string|null $details = null,
        ?string $ipAddress = null
    ): void {
        $detailsJson = is_array($details)
            ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
            : $details;

        $stmt = $this->db->prepare(
            'INSERT INTO audit_logs
                (actor_user_id, actor_role, action, target_type, target_id, result, details, ip_address)
             VALUES
                (:actor_user_id, :actor_role, :action, :target_type, :target_id, :result, :details, :ip_address)'
        );
        $stmt->execute([
            'actor_user_id' => $actorId,
            'actor_role' => $actorRole,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'result' => $result,
            'details' => $detailsJson,
            'ip_address' => $ipAddress,
        ]);
    }

    /** @param array{action?: string, actor_user_id?: int|null, date_from?: string, date_to?: string} $filters */
    public function count(array $filters): int
    {
        [$where, $params] = $this->conditions($filters);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM audit_logs a ' . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /** @param array{action?: string, actor_user_id?: int|null, date_from?: string, date_to?: string} $filters */
    public function getPage(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->conditions($filters);
        $stmt = $this->db->prepare(
            'SELECT a.id_audit_log, a.actor_user_id, a.actor_role, a.action,
                    a.target_type, a.target_id, a.result, a.created_at, a.details,
                    a.ip_address, u.nom AS actor_name, u.email AS actor_email
             FROM audit_logs a
             LEFT JOIN users u ON u.id_user = a.actor_user_id
             ' . $where . '
             ORDER BY a.created_at DESC, a.id_audit_log DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<string> */
    public function getActions(): array
    {
        return $this->db->query('SELECT DISTINCT action FROM audit_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return list<array{id_user: int, nom: string, email: string}> */
    public function getUsers(): array
    {
        return $this->db->query('SELECT id_user, nom, email FROM users ORDER BY nom, email')->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array{0: string, 1: array<string, int|string>} */
    private function conditions(array $filters): array
    {
        $clauses = [];
        $params = [];

        if (($filters['action'] ?? '') !== '') {
            $clauses[] = 'a.action = :action';
            $params[':action'] = $filters['action'];
        }
        if (!empty($filters['actor_user_id'])) {
            $clauses[] = 'a.actor_user_id = :actor_user_id';
            $params[':actor_user_id'] = (int) $filters['actor_user_id'];
        }
        if (($filters['date_from'] ?? '') !== '') {
            $clauses[] = 'a.created_at >= :date_from';
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if (($filters['date_to'] ?? '') !== '') {
            $clauses[] = 'a.created_at <= :date_to';
            $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        return [$clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses), $params];
    }
}
