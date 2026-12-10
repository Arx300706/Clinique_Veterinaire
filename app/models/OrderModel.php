<?php
declare(strict_types=1);

namespace app\models;

use PDO;

class OrderModel
{
    /** Code enregistré en base => libellé affiché */
    public const STATUTS = [
        'draft' => 'Brouillon',
        'validated' => 'Validée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée',
    ];

    public function __construct(private PDO $db) {}

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    }

    /** Client et auteur viennent de la même requête : pas de problème N+1. */
    private const SELECTION =
        'SELECT o.id_order, o.id_customer, o.id_user, o.date, o.statut, o.total,
                c.nom AS client_nom, c.prenom AS client_prenom, u.nom AS auteur
         FROM orders o
         JOIN customers c ON c.id_customer = o.id_customer
         JOIN users u ON u.id_user = o.id_user';

    public function getPage(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(self::SELECTION . ' ORDER BY o.date DESC, o.id_order DESC LIMIT :nb OFFSET :debut');
        $stmt->bindValue('nb', $limit, PDO::PARAM_INT);
        $stmt->bindValue('debut', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECTION . ' WHERE o.id_order = :id');
        $stmt->execute(['id' => $id]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        return $order === false ? null : $order;
    }

    public function getLines(int $idOrder): array
    {
        $stmt = $this->db->prepare(
            'SELECT l.id_product, l.quantite, l.prix_unitaire, p.nom
             FROM order_lines l
             JOIN products p ON p.id_product = l.id_product
             WHERE l.id_order = :id
             ORDER BY l.id_order_line'
        );
        $stmt->execute(['id' => $idOrder]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Produits proposés dans le formulaire (les produits supprimés ne le sont plus). */
    public function getProducts(): array
    {
        return $this->db
            ->query('SELECT id_product, nom, prix FROM products WHERE deleted_at IS NULL ORDER BY nom')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @param array<int, int> $lines identifiant du produit => quantité */
    public function create(int $idCustomer, int $idUser, array $lines): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('INSERT INTO orders (id_customer, id_user) VALUES (:client, :auteur)');
            $stmt->execute(['client' => $idCustomer, 'auteur' => $idUser]);
            $id = (int) $this->db->lastInsertId();
            $this->saveLines($id, $lines);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $id;
    }

    /** @param array<int, int> $lines identifiant du produit => quantité */
    public function updateLines(int $idOrder, array $lines): void
    {
        $this->db->beginTransaction();
        try {
            $this->saveLines($idOrder, $lines);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Remplace les lignes puis recalcule le total (à appeler dans une transaction).
     * Une ligne déjà présente garde son ancien prix ; une nouvelle ligne copie le prix actuel.
     */
    private function saveLines(int $idOrder, array $lines): void
    {
        $anciens = array_column($this->getLines($idOrder), 'prix_unitaire', 'id_product');
        $actuels = array_column($this->getProducts(), 'prix', 'id_product');

        $this->db->prepare('DELETE FROM order_lines WHERE id_order = :id')->execute(['id' => $idOrder]);
        $insert = $this->db->prepare(
            'INSERT INTO order_lines (id_order, id_product, quantite, prix_unitaire)
             VALUES (:commande, :produit, :quantite, :prix)'
        );
        foreach ($lines as $idProduct => $quantite) {
            $insert->execute([
                'commande' => $idOrder,
                'produit' => $idProduct,
                'quantite' => $quantite,
                'prix' => $anciens[$idProduct] ?? $actuels[$idProduct],
            ]);
        }

        $this->db->prepare(
            'UPDATE orders SET total =
                (SELECT COALESCE(SUM(quantite * prix_unitaire), 0) FROM order_lines WHERE id_order = :lignes)
             WHERE id_order = :id'
        )->execute(['lignes' => $idOrder, 'id' => $idOrder]);
    }

    /** Ne change le statut que s'il n'a pas bougé entre-temps. */
    public function changeStatus(int $idOrder, string $ancien, string $nouveau): bool
    {
        $stmt = $this->db->prepare('UPDATE orders SET statut = :nouveau WHERE id_order = :id AND statut = :ancien');
        $stmt->execute(['nouveau' => $nouveau, 'id' => $idOrder, 'ancien' => $ancien]);

        return $stmt->rowCount() === 1;
    }
}
