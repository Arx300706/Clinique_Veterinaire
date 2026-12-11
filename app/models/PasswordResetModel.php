<?php
declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Jetons de réinitialisation du mot de passe.
 * Toutes les dates sont calculées par SQLite (UTC) pour ne pas mélanger les fuseaux.
 */
class PasswordResetModel
{
    public const VALIDITE_MINUTES = 30;
    public const MAX_PAR_EMAIL = 3;
    public const MAX_PAR_IP = 10;

    public function __construct(private PDO $db) {}

    /** Enregistre la demande et répond vrai, sauf si la limite de l'heure est atteinte. */
    public function autoriserDemande(string $email, string $ip): bool
    {
        $this->db->exec("DELETE FROM password_reset_requests WHERE created_at <= datetime('now', '-1 hour')");

        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(email = :email), 0) AS par_email, COALESCE(SUM(ip = :ip), 0) AS par_ip
             FROM password_reset_requests'
        );
        $email = mb_strtolower($email);
        $stmt->execute(['email' => $email, 'ip' => $ip]);
        $nb = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($nb['par_email'] >= self::MAX_PAR_EMAIL || $nb['par_ip'] >= self::MAX_PAR_IP) {
            return false;
        }

        $this->db->prepare('INSERT INTO password_reset_requests (email, ip) VALUES (:email, :ip)')
            ->execute(['email' => $email, 'ip' => $ip]);

        return true;
    }

    /** Annule les anciens jetons du compte et renvoie le nouveau (il n'est pas conservé en clair). */
    public function creer(int $idUser): string
    {
        $this->invalider($idUser);

        $jeton = bin2hex(random_bytes(32));
        $stmt = $this->db->prepare(
            "INSERT INTO password_resets (id_user, token_hash, expires_at)
             VALUES (:id, :hash, datetime('now', :duree))"
        );
        $stmt->execute([
            'id' => $idUser,
            'hash' => hash('sha256', $jeton),
            'duree' => '+' . self::VALIDITE_MINUTES . ' minutes',
        ]);

        return $jeton;
    }

    /** Identifiant du compte si le jeton est encore utilisable, sinon null. */
    public function compteDuJeton(string $jeton): ?int
    {
        $stmt = $this->db->prepare(
            "SELECT id_user FROM password_resets
             WHERE token_hash = :hash AND used_at IS NULL AND expires_at > datetime('now')"
        );
        $stmt->execute(['hash' => hash('sha256', $jeton)]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    /** Change le mot de passe et consomme le jeton. Faux si le jeton n'est plus utilisable. */
    public function utiliser(string $jeton, string $motDePasse): bool
    {
        $idUser = $this->compteDuJeton($jeton);
        if ($idUser === null) {
            return false;
        }

        $this->db->beginTransaction();
        // La condition « used_at IS NULL » est dans la mise à jour : deux envois simultanés ne passent pas
        $stmt = $this->db->prepare(
            "UPDATE password_resets SET used_at = datetime('now')
             WHERE token_hash = :hash AND used_at IS NULL AND expires_at > datetime('now')"
        );
        $stmt->execute(['hash' => hash('sha256', $jeton)]);
        if ($stmt->rowCount() !== 1) {
            $this->db->rollBack();
            return false;
        }
        (new UserModel($this->db))->updatePassword($idUser, $motDePasse);
        $this->invalider($idUser);
        $this->db->commit();

        return true;
    }

    private function invalider(int $idUser): void
    {
        $this->db->prepare(
            "UPDATE password_resets SET used_at = datetime('now') WHERE id_user = :id AND used_at IS NULL"
        )->execute(['id' => $idUser]);
    }
}
