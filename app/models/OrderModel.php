<?php
declare(strict_types=1);

namespace app\models;

use app\utils\Liste;
use PDO;

class OrderModel
{
    /** Code enregistré en base => libellé affiché */
    public const STATUTS = [
        'en_cours' => 'En cours',
        'validee' => 'Validée',
        'payee' => 'Payée',
        'annulee' => 'Annulée',
    ];

    public function __construct(private PDO $db) {}

    /** Une commande non payée et non annulée depuis plus de ce nombre de jours est « en retard ». */
    public const JOURS_RETARD = 7;

    /** Client et auteur viennent de la même requête : pas de problème N+1. */
    private const SELECTION =
        'SELECT o.id_order, o.id_customer, o.id_user, o.date, o.statut, o.total,
                c.nom AS client_nom, c.prenom AS client_prenom, u.nom AS auteur
         FROM orders o
         JOIN customers c ON c.id_customer = o.id_customer
         JOIN users u ON u.id_user = o.id_user';

    /** Colonnes triables : clé dans l'adresse => colonne SQL (jamais la saisie elle-même). */
    public const TRIS = [
        'numero' => 'o.id_order',
        'date' => 'o.date',
        'client' => 'c.nom COLLATE NOCASE',
        'auteur' => 'u.nom COLLATE NOCASE',
        'statut' => 'o.statut',
        'total' => 'o.total',
    ];

    /** @param array<string, string> $filtres */
    public function count(array $filtres = []): int
    {
        [$where, $valeurs] = $this->conditions($filtres);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM orders o JOIN customers c ON c.id_customer = o.id_customer JOIN users u ON u.id_user = o.id_user ' . $where);
        $stmt->execute($valeurs);

        return (int) $stmt->fetchColumn();
    }

    /** Somme des commandes correspondant aux filtres : mêmes conditions que la liste. */
    public function sum(array $filtres = []): float
    {
        [$where, $valeurs] = $this->conditions($filtres);
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(o.total), 0) FROM orders o JOIN customers c ON c.id_customer = o.id_customer JOIN users u ON u.id_user = o.id_user ' . $where);
        $stmt->execute($valeurs);

        return (float) $stmt->fetchColumn();
    }

    /** @param array<string, string> $filtres */
    public function getPage(int $limit, int $offset, array $filtres = [], string $tri = 'date', string $ordre = 'asc'): array
    {
        [$where, $valeurs] = $this->conditions($filtres);
        $colonne = self::TRIS[$tri] ?? self::TRIS['date'];
        $sens = $ordre === 'desc' ? 'DESC' : 'ASC';

        $stmt = $this->db->prepare(
            self::SELECTION . ' ' . $where . " ORDER BY $colonne $sens, o.id_order $sens LIMIT :nb OFFSET :debut"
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
        $conditions = ['o.deleted_at IS NULL'];
        $valeurs = [];
        if (($filtres['q'] ?? '') !== '') {
            $conditions[] = "(o.id_order || ' ' || c.prenom || ' ' || c.nom || ' ' || c.prenom || ' ' || u.nom) LIKE :q ESCAPE '\\'";
            $valeurs['q'] = Liste::motif($filtres['q']);
        }
        if (($filtres['statut'] ?? '') !== '') {
            $conditions[] = 'o.statut = :statut';
            $valeurs['statut'] = $filtres['statut'];
        }
        if (($filtres['retard'] ?? '') === '1') {
            // Constante du code, jamais une saisie : on peut l'écrire dans la requête
            $conditions[] = "o.statut IN ('en_cours', 'validee') AND o.date < datetime('now', '-" . self::JOURS_RETARD . " days')";
        }
        if (($filtres['du'] ?? '') !== '') {
            $conditions[] = 'o.date >= :du';
            $valeurs['du'] = $filtres['du'];
        }
        if (($filtres['au'] ?? '') !== '') {
            $conditions[] = "o.date < date(:au, '+1 day')";
            $valeurs['au'] = $filtres['au'];
        }

        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $valeurs];
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECTION . ' WHERE o.id_order = :id AND o.deleted_at IS NULL');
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

    /** Historique du plus ancien au plus récent, avec le nom du membre qui a agi. */
    public function getStatusHistory(int $idOrder): array
    {
        $stmt = $this->db->prepare(
            'SELECT h.ancien_statut, h.nouveau_statut, h.changed_at, u.nom
             FROM order_status_history h
             JOIN users u ON u.id_user = h.id_user
             WHERE h.id_order = :id
             ORDER BY h.changed_at ASC, h.id_order_status_history ASC'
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

    public function softDelete(int $idOrder): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE orders SET deleted_at = CURRENT_TIMESTAMP
             WHERE id_order = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $idOrder]);

        return $stmt->rowCount() === 1;
    }

    /** Change le statut et écrit son historique dans la même transaction. */
    public function changeStatus(int $idOrder, string $ancien, string $nouveau, int $idUser): bool
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'UPDATE orders
                SET statut = :nouveau
                WHERE id_order = :id AND statut = :ancien'
            );
            $stmt->execute([
                'nouveau' => $nouveau,
                'id' => $idOrder,
                'ancien' => $ancien,
            ]);

            // Si le statut a déjà changé, ne crée pas de fausse ligne d'historique.
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $historique = $this->db->prepare(
                'INSERT INTO order_status_history
                    (id_order, ancien_statut, nouveau_statut, id_user)
                VALUES
                    (:id_order, :ancien, :nouveau, :id_user)'
            );
            $historique->execute([
                'id_order' => $idOrder,
                'ancien' => $ancien,
                'nouveau' => $nouveau,
                'id_user' => $idUser,
            ]);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
