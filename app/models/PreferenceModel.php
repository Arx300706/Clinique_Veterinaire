<?php
declare(strict_types=1);

namespace app\models;

use PDO;

/** Préférences d'un compte : langue de l'interface et notifications par e-mail. */
class PreferenceModel
{
    public function __construct(private PDO $db) {}

    /** Crée la ligne à la première modification, la met à jour ensuite. Les valeurs sont validées avant. */
    public function enregistrer(int $idUser, string $langue, bool $notifications): void
    {
        $this->db->prepare(
            "INSERT INTO user_preferences (id_user, langue, notifications) VALUES (:id, :langue, :notif)
             ON CONFLICT(id_user) DO UPDATE SET langue = excluded.langue, notifications = excluded.notifications,
                                                updated_at = datetime('now')"
        )->execute(['id' => $idUser, 'langue' => $langue, 'notif' => $notifications ? 1 : 0]);
    }
}
