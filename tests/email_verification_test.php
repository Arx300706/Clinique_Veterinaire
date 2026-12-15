<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/models/UserModel.php';
require_once __DIR__ . '/../app/models/EmailVerificationModel.php';

use app\models\EmailVerificationModel;

function verifier(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('ÉCHEC : ' . $message);
    }
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE users (
    id_user INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    mot_de_passe TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur',
    email_verified_at TEXT DEFAULT NULL
)");
$db->exec("CREATE TABLE email_verifications (
    id_email_verification INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    email TEXT NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
)");
$db->exec("CREATE TABLE password_resets (
    id_password_reset INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
)");

$creerUtilisateur = static function (string $email, ?string $verifieLe = null) use ($db): int {
    $stmt = $db->prepare(
        'INSERT INTO users (nom, email, mot_de_passe, email_verified_at) VALUES (:nom, :email, :mdp, :verifie)'
    );
    $stmt->execute([
        'nom' => 'Compte test',
        'email' => $email,
        'mdp' => 'hachage-factice-pour-test',
        'verifie' => $verifieLe,
    ]);

    return (int) $db->lastInsertId();
};

$verification = new EmailVerificationModel($db);

// Annuler une demande doit rendre son ancien lien inutilisable sans changer l'adresse actuelle.
$id = $creerUtilisateur('ancienne@example.test', '2026-12-11 10:00:00');
$jeton = $verification->creer($id, 'nouvelle@example.test');
verifier(is_string($jeton), 'la création du lien doit réussir');
$hashEnBase = $db->query('SELECT token_hash FROM email_verifications')->fetchColumn();
verifier($hashEnBase === hash('sha256', $jeton), 'la base doit contenir le hachage, pas le jeton');
verifier($verification->adresseEnAttente($id) === 'nouvelle@example.test', 'la nouvelle adresse doit rester en attente');
verifier($verification->annulerEnAttente($id), 'la demande en attente doit pouvoir être annulée');
verifier($verification->adresseDuJeton($jeton) === null, 'le lien annulé doit être refusé');
verifier(!$verification->annulerEnAttente($id), 'une seconde annulation sans demande doit être sans effet');
$adresse = $db->query('SELECT email FROM users WHERE id_user = ' . $id)->fetchColumn();
verifier($adresse === 'ancienne@example.test', 'l adresse actuelle doit rester inchangée après annulation');

// Un lien valide s'utilise une seule fois et applique l'adresse seulement à la confirmation.
$id = $creerUtilisateur('avant@example.test');
$jeton = $verification->creer($id, 'apres@example.test');
verifier(is_string($jeton), 'la création du lien de confirmation doit réussir');
verifier($verification->confirmer($jeton), 'un lien valide doit confirmer l adresse');
verifier(!$verification->confirmer($jeton), 'un lien déjà utilisé doit être refusé');
$stmt = $db->prepare('SELECT email, email_verified_at FROM users WHERE id_user = :id');
$stmt->execute(['id' => $id]);
$compte = $stmt->fetch(PDO::FETCH_ASSOC);
verifier($compte['email'] === 'apres@example.test' && $compte['email_verified_at'] !== null, 'la confirmation doit mettre à jour l adresse et sa date');

// Un lien expiré ne doit ni être affiché comme valide ni être consommé.
$id = $creerUtilisateur('expire@example.test');
$jeton = $verification->creer($id, 'expire-nouveau@example.test');
$db->exec("UPDATE email_verifications SET expires_at = datetime('now', '-1 second') WHERE id_user = " . $id);
verifier($verification->adresseDuJeton($jeton) === null, 'un lien expiré doit être invalide');
verifier(!$verification->confirmer($jeton), 'un lien expiré ne doit pas confirmer l adresse');

// Une demande plus récente invalide le lien précédent; la quatrième demande horaire est refusée.
$id = $creerUtilisateur('renvoi@example.test');
$ancienJeton = $verification->creer($id, 'renvoi@example.test');
$nouveauJeton = $verification->creer($id, 'renvoi@example.test');
verifier(is_string($ancienJeton) && is_string($nouveauJeton), 'les deux premières demandes doivent réussir');
verifier($verification->adresseDuJeton($ancienJeton) === null, 'un renvoi doit invalider le lien précédent');
verifier($verification->adresseDuJeton($nouveauJeton) === 'renvoi@example.test', 'le dernier lien doit rester valide');
$id = $creerUtilisateur('limite@example.test');
for ($i = 0; $i < EmailVerificationModel::MAX_PAR_HEURE; $i++) {
    verifier(is_string($verification->creer($id, 'limite@example.test')), 'les trois premières demandes doivent réussir');
}
verifier($verification->creer($id, 'limite@example.test') === null, 'la quatrième demande horaire doit être bloquée');

fwrite(STDOUT, "OK : hachage, annulation, confirmation à usage unique, expiration, renvoi et limite horaire.\n");