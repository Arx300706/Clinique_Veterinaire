# Clinique Vétérinaire

Application web de gestion d'une clinique vétérinaire : propriétaires (clients), soins et produits, consultations (commandes) et tableau de bord. Projet en binôme, ITUniversity, décembre 2026.

**Technologies :** PHP 8, [FlightPHP 3](https://docs.flightphp.com), SQLite (via PDO).

## Prérequis

- PHP 8.1 ou plus, avec les extensions `pdo_sqlite` et `sqlite3`
- [Composer](https://getcomposer.org)
- Git

Vérification : `php -v` et `php -m | grep -i sqlite`.

## Installation

```bash
git clone https://github.com/Arx300706/Clinique_Veterinaire.git
cd Clinique_Veterinaire
git checkout dev

composer install
cp app/config/config_sample.php app/config/config.php
```

`app/config/config.php` n'est pas versionné : chacun a sa copie locale.

## Base de données

La base est un fichier SQLite : `database/clinique.sqlite` (non versionné, recréé à partir des scripts).

```bash
php database/init.php          # supprime la base, la recrée, remet les données de démonstration (demande confirmation)
php database/init.php --yes    # idem sans confirmation
```

Le script repart **toujours de zéro** : ancien fichier supprimé, tables recréées depuis `schema.sql`, données remises depuis `seed.sql`. Le relancer ne crée donc jamais de doublons, mais il **efface** tout ce qui a été saisi à la main.

> Les scripts sont dans `database/` : `schema.sql` (structure), `seed.sql` (données de démonstration), `init.php` (réinitialisation).
> Les clés étrangères sont activées à chaque connexion (`PRAGMA foreign_keys = ON`, dans `app/config/services.php`).

## Lancement

```bash
composer start          # équivaut à : php -S localhost:8000 -t public
```

Ouvrir <http://localhost:8000>.

Par défaut, les erreurs affichent un message simple (le détail va dans `app/log/`). Pour développer avec la barre de débogage : `APP_DEBUG=1 composer start`.

## Fonctions

| Rubrique | Contenu | Accès minimum |
|---|---|---|
| Clients | liste avec tri et recherche, fiche, création, modification | utilisateur |
| Produits et soins | liste avec tri, recherche et catégorie | lecture : utilisateur ; écriture : gestionnaire |
| Commandes | plusieurs lignes, total, statuts, filtres par statut et date | utilisateur (modification de ses propres brouillons) |
| Tableau de bord | indicateurs, période, graphique, alertes (stock de 15 unités ou moins, commandes non payées depuis plus de 7 jours) | gestionnaire |
| Suppression | logique, avec confirmation | gestionnaire |
| Corbeille | consultation et restauration (gestionnaire) ; suppression définitive (administrateur) | gestionnaire / administrateur selon l’action |
| Perte de connexion | message clair, saisie conservée, bouton « Réessayer », bandeau hors ligne ; un nouvel essai ne crée pas de doublon (jeton de formulaire à usage unique) | tous |
| Mon profil | nom, e-mail, mot de passe, préférences (langue français ou anglais, notifications par e-mail) | utilisateur |
| Mot de passe oublié | lien à usage unique, valable 30 minutes (envoi simulé : `app/log/mails.log`) | visiteur |
| Vérification de l'e-mail | lien à usage unique, valable 24 heures (même fichier) ; données de la clinique bloquées tant que l'adresse n'est pas vérifiée | — |
| Journal d'audit | connexions, suppressions, restaurations et changements de rôle ; consultation réservée à l'administrateur (`/admin/journal`) | administrateur |
| Gestion des rôles | consultation des comptes et modification des rôles, réservées à l'administrateur (`/admin/users`) | administrateur |

**Après un `git pull`** : `php database/init.php` recrée la base et efface ses données. Pour une ancienne base qui n'a pas encore les colonnes `products.stock`, `orders.total` et `orders.deleted_at`, sauvegardez-la puis exécutez une seule fois la migration non destructive :

```bash
cp database/clinique.sqlite database/clinique-avant-corbeille.sqlite
php -r '(new PDO("sqlite:database/clinique.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]))->exec(file_get_contents("database/migration_niveau2_stock_total_corbeille.sql"));'
```

Les stocks existants sont inconnus et restent `NULL`; les totaux des commandes sont recalculés depuis leurs lignes. Pour une installation neuve, `php database/init.php` crée le schéma courant.

Pour garder vos données lors du passage à la vérification de l'e-mail, lancez plutôt une seule fois :

```bash
php -r '(new PDO("sqlite:database/clinique.sqlite"))->exec(file_get_contents("database/migration_verification_email.sql"));'
```

Pour ajouter les préférences (langue, notifications) sans effacer les données :

```bash
php -r '(new PDO("sqlite:database/clinique.sqlite"))->exec(file_get_contents("database/migration_preferences.sql"));'
```

Si une ancienne base ne contient pas encore les tables de réinitialisation du mot de passe, les créer sans effacer les données :

```bash
php -r '(new PDO("sqlite:database/clinique.sqlite"))->exec(file_get_contents("database/migration_password_reset_tables.sql"));'
```

## Fonctions non terminées et limites connues

| Sujet | État |
|---|---|
| Envoi réel d'e-mails | Non fait. Les e-mails (réinitialisation, vérification, notifications) sont simulés et écrits dans `app/log/mails.log`. Aucun serveur de messagerie n'est configuré. |
| Traduction (français / anglais) | Partielle. Traduits : menu, pied de page, messages, fil d'Ariane, profil, tableau de bord et e-mails de notification. Les listes, formulaires, pages de connexion et pages d'erreur restent en français. |
| Perte de connexion | Testée avec Chrome (hors ligne simulé). Non testée sur un vrai téléphone ni avec JavaScript désactivé (dans ce cas, le formulaire part normalement et la page d'erreur du navigateur s'affiche). |
| Cookie de session | `HttpOnly` et `SameSite=Lax`, mais pas `Secure` : l'application est prévue pour `localhost` en HTTP. En production, il faudrait HTTPS et l'option `Secure`. |
| Comptes de démonstration | Mot de passe commun et public (`password123`) : à supprimer avant toute mise en ligne. |
| Base SQLite | Un seul fichier, adapté à un petit nombre d'utilisateurs simultanés. Pas de sauvegarde automatique. |
| Tests automatisés | Un seul script (`tests/email_verification_test.php`). Les autres vérifications (droits par route, corbeille, alertes, préférences, hors ligne) ont été faites à la main ou avec des scripts jetables, non conservés dans le dépôt. |

## Comptes de démonstration

Créés par `php database/init.php`. Le mot de passe est le même pour les trois : `password123`.

| Rôle           | E-mail                       | Droits sur les clients |
|----------------|------------------------------|------------------------|
| Administrateur | `admin@clinique-veto.mg`     | consulter, créer, modifier, supprimer |
| Gestionnaire   | `gestion@clinique-veto.mg`   | consulter, créer, modifier, supprimer |
| Utilisateur    | `accueil@clinique-veto.mg`   | consulter, créer, modifier |

Un compte créé par la page d'inscription a toujours le rôle utilisateur. Détail : [docs/ROLES-ET-DROITS.md](docs/ROLES-ET-DROITS.md).

## Structure du projet

```
app/
├── commands/      commandes en ligne (runway)
├── config/        bootstrap, config, routes, services
├── controllers/   un contrôleur par ressource
├── middleware/    contrôles avant les routes (sécurité, rôles)
├── models/        accès aux données (requêtes SQL)
├── utils/         fonctions utilitaires
├── views/         pages HTML (PHP)
├── cache/ log/    fichiers générés (non versionnés)
public/            seul dossier exposé : index.php, css/, js/, img/
database/          schema.sql, seed.sql, clinique.sqlite (local)
docs/              charte, maquettes, rôles et droits, conventions
Assets/            documents de cadrage (cahier des charges, notes)
```

## Documentation

- [TODO.md](TODO.md) : liste des tâches et répartition
- [docs/charte.md](docs/charte.md) : charte graphique
- [docs/test-utilisateur.md](docs/test-utilisateur.md) : fiche de test par une personne extérieure
- [docs/maquettes/](docs/maquettes/README.md) : maquettes
- [docs/CONVENTIONS.md](docs/CONVENTIONS.md) : conventions de nommage, de commits et de travail à deux
- [Assets/](Assets/) : cahier des charges et notes d'avancement
