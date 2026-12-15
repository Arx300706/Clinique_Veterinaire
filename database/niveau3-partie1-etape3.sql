-- Migration SQLite vers le journal d'audit du niveau 3, partie 1, étape 3.
-- À exécuter UNE FOIS sur une base existante depuis la racine du projet :
-- php -r '(new PDO("sqlite:database/clinique.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]))->exec(file_get_contents("database/niveau3-partie1-etape3.sql"));'
--
-- La migration conserve les lignes de l'ancien audit_logs.
-- actor_role reste NULL pour les anciennes lignes : le rôle historique n'est pas connu.
-- Les événements existants sont marqués "unknown" car leur résultat ne peut pas
-- être déduit de façon fiable.

PRAGMA foreign_keys = OFF;
BEGIN IMMEDIATE;

ALTER TABLE audit_logs RENAME TO audit_logs_ancienne;

-- Des index éventuellement créés lors d'une tentative précédente portent
-- encore leurs noms globaux après le renommage de la table.
DROP INDEX IF EXISTS idx_audit_logs_created_at;
DROP INDEX IF EXISTS idx_audit_logs_action;
DROP INDEX IF EXISTS idx_audit_logs_actor;

CREATE TABLE audit_logs (
    id_audit_log INTEGER PRIMARY KEY AUTOINCREMENT,
    actor_user_id INTEGER DEFAULT NULL,
    actor_role TEXT DEFAULT NULL CHECK (
        actor_role IS NULL OR actor_role IN (
            'visiteur', 'utilisateur', 'gestionnaire', 'administrateur', 'inconnu'
        )
    ),
    action TEXT NOT NULL,
    target_type TEXT DEFAULT NULL,
    target_id INTEGER DEFAULT NULL,
    result TEXT NOT NULL DEFAULT 'success' CHECK (
        result IN ('success', 'denied', 'failure', 'unknown')
    ),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    details TEXT DEFAULT NULL,
    ip_address TEXT DEFAULT NULL,
    FOREIGN KEY (actor_user_id) REFERENCES users(id_user) ON DELETE SET NULL
);

-- Reprise des anciennes données. Les anciens champs id_user et date deviennent
-- actor_user_id et created_at. Le rôle et le résultat historiques restent inconnus.
INSERT INTO audit_logs (
    id_audit_log, actor_user_id, actor_role, action,
    target_type, target_id, result, created_at, details, ip_address
)
SELECT
    id_audit_log, id_user, NULL, action,
    NULL, NULL, 'unknown', date, details, NULL
FROM audit_logs_ancienne;

DROP TABLE audit_logs_ancienne;

CREATE INDEX idx_audit_logs_created_at ON audit_logs (created_at);
CREATE INDEX idx_audit_logs_action ON audit_logs (action);
CREATE INDEX idx_audit_logs_actor ON audit_logs (actor_user_id, created_at);

COMMIT;
PRAGMA foreign_keys = ON;

-- Définition équivalente pour database/schema.sql (base neuve) :
-- La table audit_logs de schema.sql doit utiliser la même définition que
-- le CREATE TABLE audit_logs ci-dessus, sans ALTER TABLE / INSERT / DROP.
