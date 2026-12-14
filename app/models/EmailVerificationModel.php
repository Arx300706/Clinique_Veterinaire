<?php
declare(strict_types=1);

namespace app\models;

use PDO;
use PDOException;

/**
 * Jetons de vérification d'adresse. L'adresse à confirmer est gardée avec le jeton :
 * celle du compte (users.email) n'est remplacée qu'à la confirmation.
 */
class EmailVerificationModel
{
    public const VALIDITE_HEURES = 24;
    public const MAX_PAR_HEURE = 3;

    private const UTILISABLE = "token_hash = :hash AND used_at IS NULL AND expires_at > datetime('now')";

    public function __construct(private PDO $db) {}

    /** Renvoie un nouveau jeton (les précédents sont annulés), ou null si la limite de l'heure est atteinte. */
    public function creer(int $idUser, string $email): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM email_verifications WHERE id_user = :id AND created_at > datetime('now', '-1 hour')"
        );
        $stmt->execute(['id' => $idUser]);
        if ((int) $stmt->fetchColumn() >= self::MAX_PAR_HEURE) {
            return null;
        }

        $this->invalider($idUser);
        $jeton = bin2hex(random_bytes(32));
        $this->db->prepare(
            "INSERT INTO email_verifications (id_user, email, token_hash, expires_at)
             VALUES (:id, :email, :hash, datetime('now', :duree))"
        )->execute([
            'id' => $idUser,
            'email' => $email,
            'hash' => hash('sha256', $jeton),
            'duree' => '+' . self::VALIDITE_HEURES . ' hours',
        ]);

        return $jeton;
    }

    /** Dernière adresse demandée et pas encore confirmée (même si son lien a expiré). */
    public function adresseEnAttente(int $idUser): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT email FROM email_verifications WHERE id_user = :id AND used_at IS NULL
             ORDER BY id_email_verification DESC LIMIT 1'
        );
        $stmt->execute(['id' => $idUser]);
        $email = $stmt->fetchColumn();

        return $email === false ? null : (string) $email;
    }

    /** Annule les liens encore actifs quand la personne abandonne un changement d'adresse. */
    public function annulerEnAttente(int $idUser): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE email_verifications SET used_at = datetime('now') WHERE id_user = :id AND used_at IS NULL"
        );
        $stmt->execute(['id' => $idUser]);

        return $stmt->rowCount() > 0;
    }

    /** Adresse que le jeton permet de confirmer, ou null s'il n'est plus utilisable. */
    public function adresseDuJeton(string $jeton): ?string
    {
        $stmt = $this->db->prepare('SELECT email FROM email_verifications WHERE ' . self::UTILISABLE);
        $stmt->execute(['hash' => hash('sha256', $jeton)]);
        $email = $stmt->fetchColumn();

        return $email === false ? null : (string) $email;
    }

    /** Consomme le jeton et applique l'adresse. Faux si le lien est périmé ou l'adresse déjà prise. */
    public function confirmer(string $jeton): bool
    {
        $hash = hash('sha256', $jeton);
        $this->db->beginTransaction();

        // La condition « used_at IS NULL » est dans la mise à jour : deux envois simultanés ne passent pas
        $stmt = $this->db->prepare(
            "UPDATE email_verifications SET used_at = datetime('now') WHERE " . self::UTILISABLE
        );
        $stmt->execute(['hash' => $hash]);
        if ($stmt->rowCount() !== 1) {
            $this->db->rollBack();
            return false;
        }

        $stmt = $this->db->prepare('SELECT id_user, email FROM email_verifications WHERE token_hash = :hash');
        $stmt->execute(['hash' => $hash]);
        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);
        $params = ['email' => $ligne['email'], 'id' => (int) $ligne['id_user']];

        // Un autre compte a pu prendre l'adresse entre la demande et la confirmation
        $autre = (new UserModel($this->db))->findByEmail($params['email']);
        if ($autre !== null && (int) $autre['id_user'] !== $params['id']) {
            $this->db->rollBack();
            return false;
        }

        try {
            $this->db->prepare(
                "UPDATE users SET email = :email, email_verified_at = datetime('now') WHERE id_user = :id"
            )->execute($params);
            // Un lien de réinitialisation envoyé à l'ancienne adresse ne doit plus servir
            $this->db->prepare(
                "UPDATE password_resets SET used_at = datetime('now') WHERE id_user = :id AND used_at IS NULL"
            )->execute(['id' => $params['id']]);
            $this->db->commit();
        } catch (PDOException) {
            $this->db->rollBack();
            return false;
        }

        return true;
    }

    private function invalider(int $idUser): void
    {
        $this->db->prepare(
            "UPDATE email_verifications SET used_at = datetime('now') WHERE id_user = :id AND used_at IS NULL"
        )->execute(['id' => $idUser]);
    }
}
