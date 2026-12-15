<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
use flight\Engine;

/** Consultation du journal d'audit (route protégée par RoleMiddleware administrateur). */
class AuditController
{
    private const PAR_PAGE = 25;

    public function __construct(private Engine $app) {}

    public function index(): void
    {
        $query = $this->app->request()->query;
        $action = $this->texte($query['action'] ?? '');
        $userRaw = $this->texte($query['utilisateur'] ?? '');
        $userId = ctype_digit($userRaw) && (int) $userRaw > 0 ? (int) $userRaw : null;
        $dateFrom = $this->date($query['du'] ?? '');
        $dateTo = $this->date($query['au'] ?? '');
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $filters = [
            'action' => $action,
            'actor_user_id' => $userId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
        $model = new AuditLogModel($this->app->db());
        $total = $model->count($filters);
        $nbPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $pageRaw = $this->texte($query['page'] ?? '1');
        $page = ctype_digit($pageRaw) ? (int) $pageRaw : 1;
        $page = min(max($page, 1), $nbPages);

        $this->app->render('audit/index', [
            'evenements' => $model->getPage($filters, self::PAR_PAGE, ($page - 1) * self::PAR_PAGE),
            'actions' => $model->getActions(),
            'utilisateurs' => $model->getUsers(),
            'filtres' => [
                'action' => $action,
                'utilisateur' => $userId === null ? '' : (string) $userId,
                'du' => $dateFrom,
                'au' => $dateTo,
            ],
            'total' => $total,
            'page' => $page,
            'nbPages' => $nbPages,
        ]);
    }

    private function texte(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private function date(mixed $value): string
    {
        $value = $this->texte($value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return '';
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        return $date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            ? $value
            : '';
    }
}
