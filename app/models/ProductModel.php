<?php
declare(strict_types=1);

namespace app\models;

use app\utils\Liste;
use PDO;

class ProductModel
{
    public function __construct(private PDO $db) {}

    /** Stock bas : à ce nombre d'unités ou moins. Les actes (stock vide) n'ont pas de stock à surveiller. */
    public const SEUIL_STOCK_BAS = 15;

    /** Colonnes triables : clé dans l'adresse => colonne SQL (jamais la saisie elle-même). */
    public const TRIS = [
        'nom' => 'p.nom COLLATE NOCASE',
        'categorie' => 'c.nom COLLATE NOCASE',
        'prix' => 'p.prix',
        'stock' => 'p.stock',
    ];

    /** @param array<string, string> $filtres */
    public function count(array $filtres = []): int
    {
        [$where, $valeurs] = $this->conditions($filtres);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM products p ' . $where);
        $stmt->execute($valeurs);

        return (int) $stmt->fetchColumn();
    }

    /** @param array<string, string> $filtres */
    public function getPage(int $limit, int $offset, array $filtres = [], string $tri = 'nom', string $ordre = 'asc'): array
    {
        [$where, $valeurs] = $this->conditions($filtres);
        $colonne = self::TRIS[$tri] ?? self::TRIS['nom'];
        $sens = $ordre === 'desc' ? 'DESC' : 'ASC';

        $stmt = $this->db->prepare(
            'SELECT p.id_product, p.nom, p.prix, p.stock, c.nom AS categorie FROM products p JOIN categories c ON c.id_category = p.id_categorie' . ' ' . $where . " ORDER BY $colonne $sens, p.id_product $sens LIMIT :nb OFFSET :debut"
        );
        foreach ($valeurs as $nom => $valeur) {
            $stmt->bindValue($nom, $valeur);
        }
        $stmt->bindValue('nb', $limit, PDO::PARAM_INT);
        $stmt->bindValue('debut', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array{0: string, 1: array<string, string>} clause WHERE et valeurs liées */
    private function conditions(array $filtres): array
    {
        $conditions = ['p.deleted_at IS NULL'];
        $valeurs = [];
        if (($filtres['q'] ?? '') !== '') {
            $conditions[] = "(p.nom || ' ' || COALESCE(p.description, '')) LIKE :q ESCAPE '\\'";
            $valeurs['q'] = Liste::motif($filtres['q']);
        }
        if (($filtres['categorie'] ?? '') !== '') {
            $conditions[] = 'p.id_categorie = :categorie';
            $valeurs['categorie'] = $filtres['categorie'];
        }
        if (($filtres['stock_bas'] ?? '') === '1') {
            // Constante du code, jamais une saisie : on peut l'écrire dans la requête
            $conditions[] = 'p.stock IS NOT NULL AND p.stock <= ' . self::SEUIL_STOCK_BAS;
        }

        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $valeurs];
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

    /** Suppression logique : les commandes déjà saisies gardent leurs lignes. */
    public function softDelete(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE products SET deleted_at = CURRENT_TIMESTAMP
             WHERE id_product = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() === 1;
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
