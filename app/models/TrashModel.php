<?php
declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Lignes supprimées logiquement (deleted_at rempli) et leur suppression définitive.
 * Suppression définitive : on bloque tant que l'historique des commandes dépend de la ligne ;
 * seules les lignes d'une commande partent avec elle (ON DELETE CASCADE).
 * Restauration : supprimer un client ou un produit ne supprime jamais ses commandes ou leurs lignes,
 * donc il n'y a rien d'autre à restaurer ; seule une commande exige que son client soit actif.
 */
class TrashModel
{
    /** type dans l'adresse => [table, clé, libellé SQL, titre affiché] */
    public const TYPES = [
        'customers' => ['customers', 'id_customer', "prenom || ' ' || nom", 'Clients'],
        'products' => ['products', 'id_product', 'nom', 'Produits et soins'],
        'orders' => ['orders', 'id_order', "'Commande n° ' || id_order", 'Commandes'],
    ];

    public function __construct(private PDO $db) {}

    /** Les noms de table et de colonne viennent de TYPES, jamais de la saisie. */
    public function getAll(string $type): array
    {
        [$table, $cle, $libelle] = self::TYPES[$type];

        return $this->db
            ->query("SELECT $cle AS id, $libelle AS libelle, deleted_at FROM $table
                     WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC, $cle DESC")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(string $type, int $id): ?array
    {
        [$table, $cle, $libelle] = self::TYPES[$type];
        $stmt = $this->db->prepare(
            "SELECT $cle AS id, $libelle AS libelle FROM $table WHERE $cle = :id AND deleted_at IS NOT NULL"
        );
        $stmt->execute(['id' => $id]);
        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);

        return $ligne === false ? null : $ligne;
    }

    /** Pourquoi la suppression définitive est refusée, ou null si elle est permise. */
    public function blocage(string $type, int $id): ?string
    {
        $requetes = [
            'customers' => ['SELECT COUNT(*) FROM orders WHERE id_customer = :id', 'Ce client a encore %d commande(s), même supprimée(s).'],
            'products' => ['SELECT COUNT(*) FROM order_lines WHERE id_product = :id', 'Ce produit figure dans %d ligne(s) de commande.'],
            'orders' => ['SELECT COUNT(*) FROM order_status_history WHERE id_order = :id', 'Cette commande possède %d changement(s) de statut dans l’historique. Elle ne peut pas être supprimée définitivement afin de conserver cette trace.'],
        ];
        if (!isset($requetes[$type])) {
            return null;
        }

        $stmt = $this->db->prepare($requetes[$type][0]);
        $stmt->execute(['id' => $id]);
        $nombre = (int) $stmt->fetchColumn();

        return $nombre === 0 ? null : sprintf($requetes[$type][1], $nombre);
    }

    /** Pourquoi la restauration est refusée, ou null si elle est permise. */
    public function blocageRestauration(string $type, int $id): ?string
    {
        if ($type !== 'orders') {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT c.prenom || ' ' || c.nom FROM orders o
             JOIN customers c ON c.id_customer = o.id_customer
             WHERE o.id_order = :id AND c.deleted_at IS NOT NULL"
        );
        $stmt->execute(['id' => $id]);
        $client = $stmt->fetchColumn();

        return $client === false ? null : 'Le client « ' . $client . ' » est dans la corbeille : restaurez-le d’abord.';
    }

    /** Restaure une ligne supprimée logiquement. */
    public function restore(string $type, int $id): bool
    {
        [$table, $cle] = self::TYPES[$type];
        $stmt = $this->db->prepare("UPDATE $table SET deleted_at = NULL WHERE $cle = :id AND deleted_at IS NOT NULL");
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() === 1;
    }

    /** N'efface qu'une ligne déjà supprimée logiquement. Les clés étrangères restent le dernier filet. */
    public function destroy(string $type, int $id): bool
    {
        [$table, $cle] = self::TYPES[$type];
        $stmt = $this->db->prepare("DELETE FROM $table WHERE $cle = :id AND deleted_at IS NOT NULL");
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() === 1;
    }
}
