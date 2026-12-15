-- Historique des transitions de statut (codes réellement utilisés par le projet).
-- À exécuter une seule fois sur une base existante.
-- L'historique commence à partir des prochains changements : l'état courant
-- ne permet pas de reconstruire les transitions déjà passées.

PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

CREATE TABLE IF NOT EXISTS order_status_history (
    id_order_status_history INTEGER PRIMARY KEY AUTOINCREMENT,
    id_order INTEGER NOT NULL,
    ancien_statut TEXT NOT NULL CHECK (
        ancien_statut IN ('en_cours', 'validee', 'payee', 'annulee')
    ),
    nouveau_statut TEXT NOT NULL CHECK (
        nouveau_statut IN ('validee', 'payee', 'annulee')
    ),
    id_user INTEGER NOT NULL,
    changed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (
        (ancien_statut = 'en_cours' AND nouveau_statut IN ('validee', 'annulee'))
        OR
        (ancien_statut = 'validee' AND nouveau_statut IN ('payee', 'annulee'))
    ),
    FOREIGN KEY (id_order) REFERENCES orders(id_order) ON DELETE RESTRICT,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_order_status_history_order_date
    ON order_status_history (id_order, changed_at, id_order_status_history);

COMMIT;
