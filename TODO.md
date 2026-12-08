# TODO – Clinique Vétérinaire (FlightPHP + SQLite)

Adaptation du contexte : **Customer** = Propriétaire, **Product** = Soin/Médicament/Produit, **Category** = Catégorie de soin, **Order** = Consultation/Facture, **OrderLine** = Ligne de facture.
Légende : `[4196]` = membre A, `[4231]` = membre 4231 (répartition binôme, à ajuster). Les deux doivent savoir présenter l'ensemble.

---

## Phase 0 – Préparation (ensemble)
- [ ] Choisir et valider le contexte (clinique vétérinaire) et les noms/libellés
- [ ] Initialiser le dépôt Git (branches `main` / `dev`, `.gitignore` pour `*.sqlite`, `vendor/`)
- [ ] Installer FlightPHP via Composer (`flightphp/core`)
- [ ] Structure du projet : `app/controllers`, `app/models`, `app/views`, `app/middleware`, `public/`, `database/`, `docs/`
- [ ] Configurer `public/index.php` + `.htaccess` (ou serveur `php -S`) pour les routes
- [ ] Connexion SQLite via PDO (`PRAGMA foreign_keys = ON`)
- [ ] Rédiger le README (installation, lancement, comptes de démo)
- [ ] Définir les conventions (nommage, commits, répartition des tâches)

---

## Phase 1 – Conception (avant de coder)

### 1.1 Rôles et droits [4196]
- [ ] Tableau des droits (Visiteur / Utilisateur / Gestionnaire / Administrateur) par page et par action
- [ ] Définir ce que voit chaque rôle dans le menu

### 1.2 Base de données [4231]
- [ ] Attributs, types, clés, contraintes de chaque entité : User, Customer, Category, Product, Order, OrderLine (+ AuditLog niveau 3)
- [ ] Schéma du modèle de données (MCD/MLD ou diagramme ERD)
- [ ] Script `database/schema.sql` (tables, FK, CHECK, UNIQUE, index)
- [ ] Script `database/seed.sql` (jeu de démonstration : 4 rôles, ~15 clients, ~20 produits, ~30 commandes)

### 1.3 Design d'interface (maquettes) [4196+4231]
- [ ] Personas (2–3) et parcours utilisateur
- [ ] Arborescence / organisation du menu (tri par cartes)
- [ ] Charte graphique (couleurs, typographies, logo)
- [ ] Grille, échelle d'espacement, hiérarchie typographique
- [ ] Contrastes (≥ 4.5:1) et zones tactiles (≥ 44 px) – citer les sources (WCAG)
- [ ] Mini design system : boutons, champs, tableaux, cartes, alertes, modales (états : normal, survol, focus, désactivé, erreur)
- [ ] Maquettes (Figma) : connexion, inscription, liste, détail, formulaire, tableau de bord, profil, 404
- [ ] Test utilisateur avec 3–5 personnes + notes

---

## Phase 2 – Niveau 1 : Socle

### 2.1 Authentification [4196]
- [ ] Table `users` (nom, email unique, mot de passe hashé, rôle)
- [ ] Inscription (validation, `password_hash` bcrypt/argon2)
- [ ] Connexion (`password_verify`, `session_regenerate_id`)
- [ ] Déconnexion (destruction de session)
- [ ] Protection CSRF sur les formulaires
- [ ] Limitation des tentatives de connexion (optionnel)

### 2.2 Autorisation (rôles) [4196]
- [ ] Middleware `requireLogin`
- [ ] Middleware `requireRole(...)` appliqué côté serveur sur chaque route sensible
- [ ] Masquer les liens/boutons interdits dans les vues (en plus du contrôle serveur)
- [ ] Page « 403 – Accès interdit »
- [ ] Compte administrateur par défaut dans le seed

### 2.3 Navigation et gabarit [4231]
- [ ] Layout commun (header, menu selon rôle, footer, zone de messages flash)
- [ ] Une route par écran (`/login`, `/customers`, `/customers/@id`, …)
- [ ] Page 404 via `Flight::map('notFound', ...)`
- [ ] Gestion globale des erreurs (`Flight::map('error', ...)`) : message sans détail technique
- [ ] Intégrer le CSS commun (design system)

### 2.4 Gestion des clients (propriétaires) [4231]
- [ ] Modèle `Customer` (requêtes préparées PDO)
- [ ] Liste des clients
- [ ] Fiche détaillée (client + animaux/commandes liées)
- [ ] Formulaire création / modification (validation côté serveur + côté client)
- [ ] Anti double envoi (désactiver bouton + token)
- [ ] Suppression avec modale de confirmation
- [ ] Messages succès/erreur, état vide, état de chargement

---

## Phase 3 – Niveau 2 : Complet

### 3.1 Catégories et produits/soins [4196]
- [ ] CRUD `Category`
- [ ] CRUD `Product` (nom, prix, stock, catégorie, actif)
- [ ] Liste produits avec pagination, tri, recherche, filtre par catégorie
- [ ] Fiche produit
- [ ] Réservé aux rôles Gestionnaire/Admin pour création/modification/suppression

### 3.2 Commandes (consultations/factures) [4231]
- [ ] Table `orders` + `order_lines` (quantité, prix unitaire figé, sous-total)
- [ ] Formulaire de création : choisir un client, ajouter/retirer des lignes
- [ ] Calcul du total (côté serveur) et contrôle du stock
- [ ] Transaction SQL (commande + lignes + décrément stock)
- [ ] Statuts de commande (en cours, payée, annulée)
- [ ] Liste des commandes : pagination, tri, recherche, filtres (statut, date, client)
- [ ] Fiche commande avec lignes et client (éviter le problème N+1 : `JOIN`)
- [ ] Gestion d'un identifiant inexistant (404)

### 3.3 Listes : pagination / tri / recherche / filtres [4196]
- [ ] Pagination côté serveur (`LIMIT/OFFSET`) réutilisable
- [ ] Tri par colonnes (liste blanche des colonnes autorisées → pas d'injection)
- [ ] Recherche (`LIKE`) + filtres combinables, conservés dans l'URL
- [ ] Appliquer aux listes clients, produits, commandes

### 3.4 Tableau de bord [4231]
- [ ] Indicateurs : chiffre d'affaires du mois, nb commandes, nb clients, produits en rupture, top produits
- [ ] Graphique (ex. Chart.js) : CA par mois (courbe/barres) ou répartition par catégorie
- [ ] Justifier le choix du graphique pour chaque donnée

### 3.5 Profil et paramètres [4196]
- [ ] Modifier nom / email
- [ ] Changer le mot de passe (demander l'ancien mot de passe)
- [ ] Vérification supplémentaire pour email/mot de passe

### 3.6 Administration des comptes [4196]
- [ ] Liste des utilisateurs, changement de rôle, activation/désactivation (Admin uniquement)
- [ ] Empêcher un admin de se retirer son propre droit admin

---

## Phase 4 – Niveau 3 : Avancé (si le temps le permet)
- [ ] Mot de passe oublié par e-mail (token à durée limitée, table `password_resets`, PHPMailer / Mailtrap) [4196]
- [ ] Suppression logique (`deleted_at`) + corbeille avec restauration [4231]
- [ ] Historique des modifications d'une fiche [4231]
- [ ] Table `audit_log` (qui, quoi, quand, avant/après) + page de consultation (Admin) [4196]

---

## Phase 5 – Tests et finitions (ensemble)
- [ ] Scénario de démonstration complet :
  1. S'inscrire
  2. Créer un client et une commande
  3. Filtrer une liste
  4. Tenter une action interdite (403)
  5. Supprimer avec confirmation
  6. Consulter le tableau de bord
- [ ] Vérifier la sécurité : injections SQL, XSS (`htmlspecialchars`), CSRF, accès direct par URL
- [ ] Vérifier la responsivité (mobile) et l'accessibilité (focus, labels, contrastes)
- [ ] Vérifier tous les états : chargement, vide, erreur, succès
- [ ] Corriger les bugs, nettoyer le code

---

## Phase 6 – Livrables

### 6.1 Note de recherche [A+4231]
Une réponse de 3–5 lignes par piste, avec au moins une source fiable (OWASP, MDN, php.net, WCAG, docs FlightPHP, SQLite.org…).
- [ ] Stockage sécurisé des mots de passe
- [ ] Session vs jeton
- [ ] Authentification vs autorisation (où vérifier les droits)
- [ ] Route / adresse inexistante (404)
- [ ] Pagination client vs serveur ; tri et filtre sans tout charger
- [ ] Problème N+1 ; identifiant inexistant
- [ ] Où valider les données ; éviter le double envoi
- [ ] Suppression logique vs définitive ; données liées
- [ ] Indicateurs et graphiques adaptés au métier
- [ ] Modifications nécessitant une vérification supplémentaire
- [ ] États d'écran ; présenter une erreur sans détail technique
- [ ] Persona, parcours, tri par cartes, charte graphique
- [ ] Grille/espacement/typographie, contraste minimal, zone tactile
- [ ] Design system, états des composants, outils de maquette, test avec peu d'utilisateurs
- [ ] Justifier chaque choix technique (FlightPHP, SQLite, PDO, bibliothèques)
- [ ] Section « Points ouverts / non résolus »

### 6.2 Remise finale
- [ ] Dépôt Git propre avec README complet
- [ ] `schema.sql` + `seed.sql`
- [ ] Maquettes exportées (PDF/PNG ou lien Figma)
- [ ] Application fonctionnelle (testée sur une installation propre)
- [ ] Note de recherche (PDF/MD)
- [ ] Répétition de la démonstration à deux (chacun sait tout présenter)

---

## Ordre conseillé
1. Phase 0 → 1 (conception) → 2 (socle) → **démo intermédiaire niveau 1**
2. Phase 3 (complet) → Phase 5 (tests)
3. Phase 4 (avancé) seulement si tout le reste est stable
4. Phase 6 en continu (rédiger la note de recherche au fur et à mesure)
