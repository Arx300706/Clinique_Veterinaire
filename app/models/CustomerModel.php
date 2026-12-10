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

    public function count(): int
    {
        return (int) $this->db
            ->query('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL')
            ->fetchColumn();
    }

    public function getPage(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(
            'SELECT id_customer, nom, prenom, email, telephone, adresse
             FROM customers
             WHERE deleted_at IS NULL
             ORDER BY nom, prenom, id_customer
             LIMIT :nb OFFSET :debut'
        );
        $stmt->bindValue('nb', $limit, PDO::PARAM_INT);
        $stmt->bindValue('debut', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * L'e-mail est UNIQUE dans la base, y compris pour les clients supprimés :
     * on les inclut donc dans la vérification.
     */
    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM customers
             WHERE lower(email) = lower(:email) AND id_customer <> :sauf'
        );
        $stmt->execute(['email' => $email, 'sauf' => $exceptId ?? 0]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /** @param array<string, string> $data Données déjà validées. */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO customers (nom, prenom, email, telephone, adresse)
             VALUES (:nom, :prenom, :email, :telephone, :adresse)'
        );
        $stmt->execute($this->parameters($data));

        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, string> $data Données déjà validées. */
    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE customers
             SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone, adresse = :adresse
             WHERE id_customer = :id AND deleted_at IS NULL'
        );
        $stmt->execute($this->parameters($data) + ['id' => $id]);
    }

    /** Suppression logique : la ligne reste, les commandes du client aussi. */
    public function softDelete(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE customers SET deleted_at = CURRENT_TIMESTAMP
             WHERE id_customer = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
    }

    /** E-mail et adresse vides sont enregistrés comme NULL. */
    private function parameters(array $data): array
    {
        return [
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'email' => $data['email'] === '' ? null : $data['email'],
            'telephone' => $data['telephone'],
            'adresse' => $data['adresse'] === '' ? null : $data['adresse'],
        ];
    }
}
