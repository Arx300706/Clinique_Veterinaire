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
}