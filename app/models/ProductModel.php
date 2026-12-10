<?php
declare(strict_types=1);

namespace app\models;

use PDO;

class ProductModel
{
    public function __construct(private PDO $db) {}

    public function count(): int
    {
        return (int) $this->db
            ->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL')
            ->fetchColumn();
    }

    /** La catégorie vient de la même requête (jointure) : pas de problème N+1. */
    public function getPage(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id_product, p.nom, p.prix, p.stock, c.nom AS categorie
             FROM products p
             JOIN categories c ON c.id_category = p.id_categorie
             WHERE p.deleted_at IS NULL
             ORDER BY p.nom, p.id_product
             LIMIT :nb OFFSET :debut'
        );
        $stmt->bindValue('nb', $limit, PDO::PARAM_INT);
        $stmt->bindValue('debut', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id_product, p.nom, p.description, p.prix, p.stock, p.id_categorie, c.nom AS categorie
             FROM products p
             JOIN categories c ON c.id_category = p.id_categorie
             WHERE p.id_product = :id AND p.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        return $product === false ? null : $product;
    }

    public function getCategories(): array
    {
        return $this->db
            ->query('SELECT id_category, nom FROM categories ORDER BY nom')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @param array<string, mixed> $data Données déjà validées. */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (nom, description, prix, stock, id_categorie)
             VALUES (:nom, :description, :prix, :stock, :id_categorie)'
        );
        $stmt->execute($data);

        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $data Données déjà validées. */
    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE products
             SET nom = :nom, description = :description, prix = :prix, stock = :stock, id_categorie = :id_categorie
             WHERE id_product = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }
}
