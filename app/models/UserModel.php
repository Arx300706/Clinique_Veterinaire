<?php
declare(strict_types=1);

namespace app\models;

use PDO;

class UserModel
{
    public function __construct(private PDO $db) {}

    public function findById(int $id): ?array
    {
        // Les préférences viennent de la même requête (pas de requête en plus par page) ; sans ligne : valeurs par défaut
        $stmt = $this->db->prepare(
            "SELECT u.id_user, u.nom, u.email, u.role, u.email_verified_at,
                    COALESCE(p.langue, 'fr') AS langue, COALESCE(p.notifications, 1) AS notifications
             FROM users u LEFT JOIN user_preferences p ON p.id_user = u.id_user
             WHERE u.id_user = :id"
        );
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    /** Seule méthode qui renvoie le mot de passe haché (pour la connexion). */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_user, nom, email, role, mot_de_passe FROM users WHERE lower(email) = lower(:email)'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    public function getPasswordHash(int $id): string
    {
        $stmt = $this->db->prepare('SELECT mot_de_passe FROM users WHERE id_user = :id');
        $stmt->execute(['id' => $id]);

        return (string) $stmt->fetchColumn();
    }

    /** Le rôle n'est pas dans la requête, ni l'e-mail : il ne change qu'après vérification. */
    public function updateName(int $id, string $nom): void
    {
        $this->db->prepare('UPDATE users SET nom = :nom WHERE id_user = :id')
            ->execute(['nom' => $nom, 'id' => $id]);
    }

    public function updatePassword(int $id, string $motDePasse): void
    {
        $this->db->prepare('UPDATE users SET mot_de_passe = :hash WHERE id_user = :id')
            ->execute(['hash' => password_hash($motDePasse, PASSWORD_DEFAULT), 'id' => $id]);
    }

    /** Comptes affichés dans la page d'administration, sans mot de passe. */
    public function getAllForAdmin(): array
    {
        return $this->db->query(
            'SELECT id_user, nom, email, role, email_verified_at
             FROM users ORDER BY nom COLLATE NOCASE, email COLLATE NOCASE'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAdministrateurs(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'administrateur'")->fetchColumn();
    }

    public function updateRole(int $id, string $role): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET role = :role WHERE id_user = :id AND role <> :role');
        $stmt->execute(['role' => $role, 'id' => $id]);

        return $stmt->rowCount() === 1;
    }

    /** Le rôle est toujours « utilisateur » : il ne vient jamais du formulaire. */
    public function create(string $nom, string $email, string $motDePasse): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO users (nom, email, mot_de_passe, role) VALUES (:nom, :email, :hash, 'utilisateur')"
        );
        $stmt->execute([
            'nom' => $nom,
            'email' => $email,
            'hash' => password_hash($motDePasse, PASSWORD_DEFAULT),
        ]);

        return (int) $this->db->lastInsertId();
    }
}
