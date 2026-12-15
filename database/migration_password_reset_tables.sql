-- Ajoute les tables requises par la réinitialisation de mot de passe et la
-- confirmation d'adresse sans supprimer les comptes ni les autres données.
BEGIN;

CREATE TABLE IF NOT EXISTS password_resets (
    id_password_reset INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS password_reset_requests (
    id_request INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    ip TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_reset_requests_date
    ON password_reset_requests (created_at);

COMMIT;
