<?php
declare(strict_types=1);

namespace app\models;

use PDO;

class UserModel
{
    public function __construct(private PDO $db) {}

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id_user, nom, email, role FROM users WHERE id_user = :id');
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
