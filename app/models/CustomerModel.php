<?php
declare(strict_types=1);

namespace app\models;

use PDO;

class CustomerModel
{
    public function __construct(private PDO $db) {}

    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT id_customer, nom, prenom, email, telephone, adresse
             FROM customers
             WHERE deleted_at IS NULL
             ORDER BY nom, prenom'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_customer, nom, prenom, email, telephone, adresse, created_at
             FROM customers
             WHERE id_customer = :id AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        return $customer === false ? null : $customer;
    }

    public function getOrdersByCustomerId(int $customerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id_order, date, statut
             FROM orders
             WHERE id_customer = :customer_id
             ORDER BY date DESC, id_order DESC'
        );
        $stmt->execute(['customer_id' => $customerId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}