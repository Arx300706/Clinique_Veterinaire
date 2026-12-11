<?php
declare(strict_types=1);

namespace app\models;

use PDO;

/** Requêtes de synthèse du tableau de bord. */
class DashboardModel
{
    public function __construct(private PDO $db) {}

    /** Indicateurs de la période. Les commandes supprimées sont exclues. */
    public function getSummary(string $du, string $au, string $aujourdhui): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS commandes,
                    SUM(CASE WHEN statut = 'delivered' THEN 1 ELSE 0 END) AS commandes_livrees,
                    COALESCE(SUM(CASE WHEN statut = 'delivered' THEN total ELSE 0 END), 0) AS chiffre_affaires,
                    SUM(CASE WHEN statut IN ('draft', 'validated') THEN 1 ELSE 0 END) AS commandes_en_attente
             FROM orders
             WHERE deleted_at IS NULL
               AND date(date) >= :du
               AND date(date) <= :au"
        );
        $stmt->execute(['du' => $du, 'au' => $au]);
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);

        $today = $this->db->prepare(
            'SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND date(date) = :aujourdhui'
        );
        $today->execute(['aujourdhui' => $aujourdhui]);
        $summary['commandes_aujourdhui'] = (int) $today->fetchColumn();

        foreach (['commandes', 'commandes_livrees', 'commandes_en_attente'] as $key) {
            $summary[$key] = (int) ($summary[$key] ?? 0);
        }
        $summary['chiffre_affaires'] = (float) ($summary['chiffre_affaires'] ?? 0);

        return $summary;
    }

    /** Chiffre d'affaires livré par jour, pour dessiner une série temporelle. */
    public function getDailyRevenue(string $du, string $au): array
    {
        $stmt = $this->db->prepare(
            "SELECT date(date) AS jour,
                    COALESCE(SUM(CASE WHEN statut = 'delivered' THEN total ELSE 0 END), 0) AS chiffre_affaires
             FROM orders
             WHERE deleted_at IS NULL
               AND date(date) >= :du
               AND date(date) <= :au
             GROUP BY date(date)
             ORDER BY jour"
        );
        $stmt->execute(['du' => $du, 'au' => $au]);

        $revenus = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $revenus[$row['jour']] = (float) $row['chiffre_affaires'];
        }

        return $revenus;
    }
}
