-- À utiliser seulement si order_status_history existe déjà avec les anciens
-- codes anglais. Cette migration conserve ses lignes et traduit les codes.
-- delivered est ici repris comme payee, conformément au tableau de bord actuel.
PRAGMA foreign_keys = OFF;
BEGIN IMMEDIATE;

CREATE TABLE order_status_history_new (
    id_order_status_history INTEGER PRIMARY KEY AUTOINCREMENT,
    id_order INTEGER NOT NULL,
    ancien_statut TEXT NOT NULL CHECK (ancien_statut IN ('en_cours', 'validee', 'payee', 'annulee')),
    nouveau_statut TEXT NOT NULL CHECK (nouveau_statut IN ('validee', 'payee', 'annulee')),
    id_user INTEGER NOT NULL,
    changed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (
        (ancien_statut = 'en_cours' AND nouveau_statut IN ('validee', 'annulee'))
        OR (ancien_statut = 'validee' AND nouveau_statut IN ('payee', 'annulee'))
    ),
    FOREIGN KEY (id_order) REFERENCES orders(id_order) ON DELETE RESTRICT,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE RESTRICT
);

INSERT INTO order_status_history_new
    (id_order_status_history, id_order, ancien_statut, nouveau_statut, id_user, changed_at)
SELECT id_order_status_history, id_order,
       CASE ancien_statut WHEN 'draft' THEN 'en_cours' WHEN 'validated' THEN 'validee' WHEN 'delivered' THEN 'payee' WHEN 'cancelled' THEN 'annulee' ELSE ancien_statut END,
       CASE nouveau_statut WHEN 'validated' THEN 'validee' WHEN 'delivered' THEN 'payee' WHEN 'cancelled' THEN 'annulee' ELSE nouveau_statut END,
       id_user, changed_at
FROM order_status_history;

DROP TABLE order_status_history;
ALTER TABLE order_status_history_new RENAME TO order_status_history;
CREATE INDEX idx_order_status_history_order_date
    ON order_status_history (id_order, changed_at, id_order_status_history);

COMMIT;
PRAGMA foreign_keys = ON;
