-- Activation des clés étrangères dans SQLite
PRAGMA foreign_keys = ON;

-- Nettoyage préalable (ordre inverse des dépendances)
DROP TABLE IF EXISTS user_preferences;
DROP TABLE IF EXISTS email_verifications;
DROP TABLE IF EXISTS password_reset_requests;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS order_lines;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;

-- 1. Utilisateurs de l'application
CREATE TABLE users (
    id_user INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    mot_de_passe TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur' CHECK (role IN ('visiteur', 'utilisateur', 'gestionnaire', 'administrateur')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- NULL tant que la personne n'a pas ouvert le lien envoyé à son adresse
    email_verified_at TEXT DEFAULT NULL
);

-- 2. Clients (propriétaires d'animaux)
CREATE TABLE customers (
    id_customer INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT UNIQUE,
    telephone TEXT NOT NULL,
    adresse TEXT,
    deleted_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 3. Catégories de prestations et produits
CREATE TABLE categories (
    id_category INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    description TEXT
);

-- 4. Produits et actes vétérinaires
CREATE TABLE products (
    id_product INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    description TEXT,
    prix REAL NOT NULL CHECK (prix >= 0),
    -- NULL pour un acte (consultation, vaccination) : pas de stock à suivre
    stock INTEGER CHECK (stock IS NULL OR stock >= 0),
    id_categorie INTEGER NOT NULL,
    deleted_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_categorie) REFERENCES categories(id_category) ON DELETE RESTRICT
);

-- 5. Commandes / Dossiers de passage
CREATE TABLE orders (
    id_order INTEGER PRIMARY KEY AUTOINCREMENT,
    id_customer INTEGER NOT NULL,
    id_user INTEGER NOT NULL,
    date TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut TEXT NOT NULL DEFAULT 'en_cours' CHECK (statut IN ('en_cours', 'validee', 'payee', 'annulee')),
    -- Somme des lignes, recalculée à chaque modification
    total REAL NOT NULL DEFAULT 0 CHECK (total >= 0),
    deleted_at TEXT DEFAULT NULL,
    FOREIGN KEY (id_customer) REFERENCES customers(id_customer) ON DELETE RESTRICT,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE RESTRICT
);

-- Historique des transitions de statut; l'état courant reste dans orders.statut.
CREATE TABLE order_status_history (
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
CREATE INDEX idx_order_status_history_order_date
    ON order_status_history (id_order, changed_at, id_order_status_history);

-- 6. Lignes de commande
CREATE TABLE order_lines (
    id_order_line INTEGER PRIMARY KEY AUTOINCREMENT,
    id_order INTEGER NOT NULL,
    id_product INTEGER NOT NULL,
    quantite INTEGER NOT NULL DEFAULT 1 CHECK (quantite > 0),
    prix_unitaire REAL NOT NULL CHECK (prix_unitaire >= 0),
    UNIQUE (id_order, id_product),
    FOREIGN KEY (id_order) REFERENCES orders(id_order) ON DELETE CASCADE,
    FOREIGN KEY (id_product) REFERENCES products(id_product) ON DELETE RESTRICT
);

-- 7. Journal des actions sensibles (niveau 3)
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
CREATE INDEX idx_audit_logs_created_at ON audit_logs (created_at);
CREATE INDEX idx_audit_logs_action ON audit_logs (action);
CREATE INDEX idx_audit_logs_actor ON audit_logs (actor_user_id, created_at);

-- Index utiles pour les recherches et filtres
CREATE INDEX idx_customers_nom ON customers(nom);
CREATE INDEX idx_products_categorie ON products(id_categorie);
CREATE INDEX idx_orders_customer ON orders(id_customer);
CREATE INDEX idx_orders_statut ON orders(statut);
CREATE INDEX idx_orders_user ON orders(id_user);
CREATE INDEX idx_orders_date ON orders(date);

-- Jetons de réinitialisation du mot de passe : seul le haché du jeton est conservé
CREATE TABLE password_resets (
    id_password_reset INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);

-- Demandes de réinitialisation (compte existant ou non), pour limiter leur nombre
CREATE TABLE password_reset_requests (
    id_request INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    ip TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_reset_requests_date ON password_reset_requests (created_at);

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

-- Préférences de chaque compte (une ligne par compte, créée à la première modification)
-- Sans ligne, les valeurs par défaut s'appliquent : français, notifications activées.
CREATE TABLE user_preferences (
    id_user INTEGER PRIMARY KEY,
    langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);
