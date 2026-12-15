<?php
declare(strict_types=1);

namespace app\models;

use app\utils\Liste;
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
             WHERE id_customer = :customer_id AND deleted_at IS NULL
             ORDER BY date DESC, id_order DESC'
        );
        $stmt->execute(['customer_id' => $customerId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Colonnes triables : clé dans l'adresse => colonne SQL (jamais la saisie elle-même). */
    public const TRIS = [
        'nom' => 'nom COLLATE NOCASE',
        'prenom' => 'prenom COLLATE NOCASE',
        'email' => 'email COLLATE NOCASE',
        'telephone' => 'telephone',
        'adresse' => 'adresse COLLATE NOCASE',
    ];

    /** @param array<string, string> $filtres */
    public function count(array $filtres = []): int
    {
        [$where, $valeurs] = $this->conditions($filtres);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM customers ' . $where);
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
            'SELECT id_customer, nom, prenom, email, telephone, adresse FROM customers' . ' ' . $where . " ORDER BY $colonne $sens, id_customer $sens LIMIT :nb OFFSET :debut"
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
        $conditions = ['deleted_at IS NULL'];
        $valeurs = [];
        if (($filtres['q'] ?? '') !== '') {
            $conditions[] = "(prenom || ' ' || nom || ' ' || prenom || ' ' || COALESCE(email, '') || ' ' || telephone || ' ' || COALESCE(adresse, '')) LIKE :q ESCAPE '\\'";
            $valeurs['q'] = Liste::motif($filtres['q']);
        }

        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $valeurs];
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
    public function softDelete(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE customers SET deleted_at = CURRENT_TIMESTAMP
             WHERE id_customer = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() === 1;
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
