-- Met à niveau une ancienne base sans effacer clients, produits ni commandes.
-- À exécuter UNE FOIS depuis la racine du projet après avoir sauvegardé la base :
-- php -r '(new PDO("sqlite:database/clinique.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]))->exec(file_get_contents("database/migration_niveau2_stock_total_corbeille.sql"));'
-- Les stocks existants sont inconnus et restent NULL; les totaux sont recalculés
-- depuis order_lines. Les commandes existantes ne sont pas marquées supprimées.

BEGIN IMMEDIATE;

ALTER TABLE products ADD COLUMN stock INTEGER CHECK (stock IS NULL OR stock >= 0);
ALTER TABLE orders ADD COLUMN total REAL NOT NULL DEFAULT 0 CHECK (total >= 0);
ALTER TABLE orders ADD COLUMN deleted_at TEXT DEFAULT NULL;

UPDATE orders
SET total = COALESCE(
    (SELECT SUM(quantite * prix_unitaire)
     FROM order_lines
     WHERE order_lines.id_order = orders.id_order),
    0
);

COMMIT;
