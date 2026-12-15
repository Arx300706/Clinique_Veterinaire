-- Met à jour une base existante SANS effacer les données (inutile après « php database/init.php »).
--   php -r '(new PDO("sqlite:database/clinique.sqlite"))->exec(file_get_contents("database/migration_preferences.sql"));'
BEGIN;
-- Préférences de chaque compte (une ligne par compte, créée à la première modification)
-- Sans ligne, les valeurs par défaut s'appliquent : français, notifications activées.
CREATE TABLE user_preferences (
    id_user INTEGER PRIMARY KEY,
    langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);
COMMIT;
