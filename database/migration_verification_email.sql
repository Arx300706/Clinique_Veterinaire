-- Met à jour une base existante SANS effacer les données (inutile après « php database/init.php »).
--   php -r '(new PDO("sqlite:database/clinique.sqlite"))->exec(file_get_contents("database/migration_verification_email.sql"));'
BEGIN;
ALTER TABLE users ADD COLUMN email_verified_at TEXT DEFAULT NULL;
-- Les comptes créés avant cette règle gardent leur accès
UPDATE users SET email_verified_at = CURRENT_TIMESTAMP;

-- Vérification de l'adresse e-mail : l'adresse à confirmer reste ici tant que le lien n'est pas utilisé
CREATE TABLE email_verifications (
    id_email_verification INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    email TEXT NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);
CREATE INDEX idx_email_verifications_user ON email_verifications (id_user, created_at);
COMMIT;
