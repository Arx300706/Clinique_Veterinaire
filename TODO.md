# TODO – Clinique Vétérinaire (FlightPHP + SQLite)

**Périmètre actuel : niveau 1 (socle) uniquement** — inscription, connexion, rôles, gestion des clients (liste, détail, formulaire, suppression) (§7 du cahier des charges).
Les niveaux 2 (produits, commandes, filtres, tableau de bord, profil) et 3 (avancé) ne sont **pas encore pris en compte** : ils seront ajoutés ici une fois le niveau 1 validé.

Adaptation du contexte : **Customer** = Propriétaire, **Product** = Soin/Médicament/Produit, **Category** = Catégorie de soin, **Order** = Consultation/Facture, **OrderLine** = Ligne de facture.

**Légende :** `[4196]` = Arx300706 (ETU 2) · `[4231]` = mioraduroc (ETU 1) · `[4196+4231]` = les deux. Répartition à ajuster. Les deux membres doivent savoir présenter l'ensemble.
**Statuts :** `Terminé` · `En cours` · `À faire`.
**Renvois :** `§4` = section du cahier des charges · `Piste` = question de recherche du cahier (réponse de 3 à 5 lignes + au moins une source fiable).

**Suivi à rendre :** `Assets/Flightphp-Avancement-20260712.md` (étapes 1 à 9). Quand une tâche est finie : la cocher ici **et** dans ce fichier (date + « réalisé par »). Les réponses aux pistes vont dans le tableau « Pistes de recherche traitées » de l'étape 4.

**Règles du cahier (§2) :** réponse de 3 à 5 lignes avec une source par piste · justifier chaque choix technique · toute valeur chiffrée (taille, contraste, durée) appuyée sur une source · signaler les points ouverts.

---

## Où en est-on ? (mis à jour le 08/12/2026)

| Étape | Sujet | Statut |
|---|---|---|
| 1 | Organisation du binôme | Terminé |
| 2 | Environnement | Terminé |
| 3 | Premier « Hello » avec Flight | Terminé |
| 4 | Cahier des charges, rôles, pistes de recherche | Terminé (pistes à poursuivre) |
| 5 | Modèle de données et base SQLite | Terminé (2 corrections) |
| 6 | Clients de bout en bout | **En cours** |
| 7 | Authentification et rôles | À faire |
| 8 | Maquettes et retours visuels | À faire (maquettes à déposer dans le dépôt) |
| 9 | Jalon de fin de séance | À faire |

**Prochaines tâches conseillées :** layout commun (étape 8) → liste des clients depuis la base (étape 6) ; en parallèle la connexion (étape 7).

---

## Étape 1 : Organisation du binôme — Terminé
- [x] Contexte et nom du projet choisis (clinique vétérinaire)
- [x] Dépôt Git partagé, branches `main` / `dev`
- [x] `.gitignore` en place (`vendor/`, `*.sqlite`, `config.php`, logs)
- [x] Règles de travail écrites (branches, commits, nommage) → `docs/CONVENTIONS.md`
- [ ] Remplir « Répartition du travail pour cette étape » et « Difficultés rencontrées »

---

## Étape 2 : Environnement — Terminé
- [x] PHP installé, Composer installé
- [x] Extension `pdo_sqlite` présente
- [x] Environnement comparable chez les deux membres
- [ ] Remplir « Difficultés rencontrées et solutions trouvées »

---

## Étape 3 : Premier « Hello » avec Flight — Terminé
- [x] FlightPHP installé via Composer (`flightphp/core`)
- [x] Structure : `app/controllers`, `app/models`, `app/views`, `app/middleware`, `public/`, `database/`, `docs/`
- [x] `public/index.php` + `.htaccess` + lancement `php -S` / `composer start`
- [x] Une première route répond dans le navigateur
- [x] Explication du chemin d'une requête rédigée
- [ ] **Justifier le choix des outils** (§2) : FlightPHP, SQLite, PDO, Composer, Tracy → à écrire dans la note de recherche

---

## Étape 4 : Cahier des charges, rôles et pistes de recherche — Terminé
**Rôles et droits (§3) [4196]**
- [x] Tableau des droits des 4 rôles → `docs/ROLES-ET-DROITS.md`
- [x] Ce que voit chaque rôle dans le menu
- [ ] Trancher les points ouverts : inscription ouverte à tous ? comptes en lecture pour le gestionnaire ?

**Pistes déjà traitées** (§4 Authentification, Autorisation, Navigation)
- [x] Piste : comment stocker un mot de passe en sécurité ?
- [x] Piste : session ou jeton, quelle différence ?
- [x] Piste : authentification et autorisation, quelle différence ? où vérifier les droits ?
- [x] Piste : que désigne une route ? comment traiter une adresse inexistante ?
- [ ] Vérifier que les liens des sources s'ouvrent

---

## Étape 5 : Modèle de données et base SQLite (§5) — Terminé [4231]
**Livrables demandés : attributs, types, clés, contraintes, schéma**
- [x] Attributs, types, clés, contraintes de chaque entité → `Assets/entites.md`
- [x] Schéma du modèle de données → `Assets/schema_database.png`
- [x] `database/schema.sql` (tables, FK, CHECK, UNIQUE, index)
- [x] `database/seed.sql` (3 comptes, 5 clients, 4 catégories, 8 produits, 4 commandes, 8 lignes)
- [x] `database/init.php` crée `database/clinique.sqlite`
- [x] Connexion PDO fonctionnelle (`PRAGMA foreign_keys = ON`), testée avec `/test-db`
- [ ] Remplir « Entités retenues et choix importants » et « Difficultés rencontrées » dans le fichier de suivi

**À corriger / compléter**
- [ ] **Mot de passe de démo** : le commentaire de `seed.sql` dit `password123`, mais le hash correspond à `password` (vérifié avec `password_verify`)
- [ ] Étoffer les clients du seed (~15) pour que la pagination ait de quoi paginer

---

## Étape 6 : Première entité de bout en bout, les clients (§4 Liste, Détail, Formulaire, Suppression) — En cours [4231]
Une case = une ligne du tableau de l'étape 6 du fichier de suivi.

**Préalable**
- [ ] Modèle `Customer` (requêtes préparées PDO) dans `app/models/` (vide aujourd'hui)
- [ ] `CustomerController` dans `app/controllers/` (pas de SQL dans le contrôleur) + routes dans `app/config/routes.php`
- [ ] Vues dans `app/views/customers/` (liste, détail, formulaire)

**Les 7 fonctions du tableau**
- [ ] **Liste** : `/customers` lue depuis la base, `deleted_at` vide uniquement
- [ ] **Pagination** : `LIMIT/OFFSET` côté serveur, « Précédent / Suivant »
- [ ] **Détail** : `/customers/@id` avec la fiche et ses commandes (affichage en lecture seule)
- [ ] **Page 404 pour un identifiant inexistant** : `/customers/9999` ou `/customers/abc` → 404, jamais une erreur PHP
- [ ] **Formulaire de création avec validation côté serveur** : nom, prénom, téléphone obligatoires, e-mail valide et unique ; erreurs près des champs, saisie conservée
- [ ] **Modification** : même formulaire prérempli sur `/customers/@id/edit`
- [ ] **Suppression avec confirmation** : en POST, remplit `deleted_at` (suppression logique)

**Hors tableau (pour que ce soit propre)**
- [ ] Anti double envoi (bouton désactivé ou jeton)
- [ ] Messages de succès/erreur, état « liste vide », redirection après un POST réussi

**Pistes de recherche rattachées (§4)**
- [ ] Piste Liste : pagination côté client ou côté serveur ? comment trier et filtrer sans tout charger ?
- [ ] Piste Détail : en quoi consiste le problème N+1 ? comment réagir à un identifiant inexistant ?
- [ ] Piste Formulaire : où valider les données ? comment éviter le double envoi ?
- [ ] Piste Suppression : suppression logique ou définitive ? que devient une donnée liée ?

**À rédiger dans le fichier de suivi**
- [ ] « Choix techniques justifiés » : modèle + contrôleur séparés, 404, validation serveur, requêtes préparées

**Ordre conseillé :** modèle → liste → détail + 404 → création → modification → suppression → pagination.

---

## Étape 7 : Authentification et rôles (§3, §4 Authentification et Autorisation) — À faire [4196]
**Les 5 fonctions du tableau**
- [ ] **Inscription** (validation, `password_hash`) — rôle `utilisateur` forcé
- [ ] **Connexion avec mot de passe haché** (`password_verify`, `session_regenerate_id`)
- [ ] **Déconnexion** (destruction de la session)
- [ ] **Protection des pages selon le rôle** : middleware `requireLogin` (redirige vers `/login`) et `requireRole(...)`
- [ ] **Contrôle des droits sur chaque route** (côté serveur), y compris la suppression d'un client réservée au gestionnaire et à l'administrateur

**Compléments**
- [x] Table `users` (nom, e-mail unique, mot de passe hashé, rôle) et comptes de démo dans le seed
- [ ] Page « 403 – Accès interdit »
- [ ] Masquer les liens/boutons interdits dans les vues (en plus du contrôle serveur)
- [ ] Protection CSRF sur les formulaires
- [ ] Limitation des tentatives de connexion (optionnel)

**À rédiger dans le fichier de suivi**
- [ ] Test de sécurité réalisé (ex. changer l'identifiant dans l'adresse, ouvrir une page réservée avec un simple utilisateur) et résultat

*(Les pistes Authentification et Autorisation sont déjà traitées à l'étape 4.)*

---

## Étape 8 : Maquettes et retours visuels (§6 Design d'interface, §4 Navigation et Retour utilisateur) — À faire [4196+4231]
**Maquettes (§6) — cases cochées à la main, mais rien dans le dépôt**
- [x] Personas (2–3) et parcours utilisateur
- [x] Arborescence / organisation du menu (tri par cartes)
- [x] Charte graphique (couleurs, typographies, logo)
- [x] Grille, échelle d'espacement, hiérarchie typographique
- [x] Contrastes (≥ 4.5:1) et zones tactiles (≥ 44 px), sources WCAG citées
- [x] Mini design system : boutons, champs, tableaux, cartes, alertes, modales
- [x] Maquettes Figma : connexion, inscription, liste, détail, formulaire, 404
- [x] Test utilisateur avec 3–5 personnes + notes
- [ ] **Déposer dans le dépôt** (`docs/maquettes/` ou lien Figma dans le README) : maquettes, charte, notes du test (livrable « Maquettes de l'interface »)

**Gabarit et navigation (§4 Navigation : menu, une adresse par écran, page introuvable) [4231]**
- [ ] Layout commun (header, menu selon rôle, footer, zone de messages flash)
- [ ] Une route par écran (`/login`, `/register`, `/customers`, `/customers/@id`, …) — aujourd'hui seulement `/`, `/accueil`, `/test-db`
- [x] Page 404 via `Flight::map('notFound', ...)` (basique, à habiller avec le layout)
- [ ] Gestion globale des erreurs (`Flight::map('error', ...)`) : message sans détail technique
- [ ] Intégrer le CSS commun (design system)

**Retours visuels (§4 Retour utilisateur) — les 4 cases du fichier de suivi**
- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action
- [ ] Remplir « Décisions de design prises (couleurs, polices, composants) »

**Pistes de recherche rattachées — Design (§6), les 8 du cahier**
- [ ] Comprendre l'utilisateur : que désigne un persona ? un parcours utilisateur ?
- [ ] Structurer l'information : comment organiser un menu ? que montre un tri par cartes ?
- [ ] Identité visuelle : que contient une charte graphique ?
- [ ] Mise en forme : grille, échelle d'espacement, hiérarchie typographique, pratiques courantes
- [ ] Couleur et accessibilité : contraste minimal recommandé ? taille d'une zone tactile ? (**valeurs chiffrées → source citée**)
- [ ] Composants cohérents : que désigne un design system ?
- [ ] Retour visuel et états : quels états dessiner pour un composant ?
- [ ] Prototyper et tester : quels outils de maquette ? comment mener un test avec peu d'utilisateurs ?

**Piste de recherche rattachée — Retour utilisateur (§4)**
- [ ] Quels états prévoir pour chaque écran ? comment présenter une erreur sans détail technique ?

---

## Étape 9 : Jalon de fin de séance — À faire [4196+4231]
- [ ] Dépôt Git propre, historique de commits lisible
- [ ] `README` (livrable §8) : installation et lancement (fait) + **comptes de démo** et `php database/init.php` à ajouter
- [ ] Base SQLite créée par script, validée sur une installation propre
- [ ] Liste des clients affichée depuis la base
- [ ] Retirer les routes de test (`/accueil`, `/test-db`)
- [ ] Renseigner « Adresse du dernier commit »

**Démonstration du niveau 1** (mini-scénario, avant de passer au niveau 2)
- [ ] S'inscrire, puis se connecter
- [ ] Créer un client (avec une erreur volontaire dans le formulaire, puis la corriger), le modifier
- [ ] Tenter une action interdite avec un compte utilisateur (403 clair)
- [ ] Supprimer un client avec confirmation
- [ ] Se déconnecter

---

## Tests, livrables et suivi (niveau 1)

**Tests**
- [ ] Sécurité : injections SQL, XSS (`htmlspecialchars`), CSRF, accès direct par URL
- [ ] Responsivité (mobile) et accessibilité (focus, labels, contrastes)
- [ ] États : chargement, vide, erreur, succès
- [ ] Nettoyer le code (routes de test, fichiers inutiles)

**Livrables du cahier (§8) — état pour le niveau 1**
| Livrable | État | Reste à faire |
|---|---|---|
| Dépôt Git avec un README | En cours | comptes de démo, `php database/init.php` |
| Script SQL du schéma et jeu de données | En cours | corriger le mot de passe, étoffer les clients |
| Maquettes de l'interface | À faire | déposer dans `docs/` ou lien Figma |
| Application fonctionnelle | En cours | clients, authentification |
| Note de recherche | En cours | voir le suivi ci-dessous |

**Note de recherche : pistes du niveau 1** [4196+4231]
- [x] Authentification : mot de passe ; session ou jeton
- [x] Autorisation : authentification vs autorisation, où vérifier
- [x] Navigation : route, adresse inexistante
- [ ] Liste : pagination client/serveur, tri et filtre sans tout charger (étape 6)
- [ ] Détail : problème N+1, identifiant inexistant (étape 6)
- [ ] Formulaire : où valider, double envoi (étape 6)
- [ ] Suppression : logique ou définitive, donnée liée (étape 6)
- [ ] Retour utilisateur : états d'écran, erreur sans détail technique (étape 8)
- [ ] Design : les 8 pistes du §6 (étape 8)
- [ ] Justification de chaque choix technique (étape 3)
- [ ] Section « Points ouverts / non résolus »

**Fichier de suivi `Flightphp-Avancement-20260712.md`**
- [ ] Étapes 6 à 9 remplies, journal de séance, répartition globale, bilan
- [ ] Corriger « Nom du projet : Volako » si le nom retenu est Clinique Vétérinaire

---

## Plus tard (non planifié)
Niveaux 2 et 3 : produits, commandes, tri/recherche/filtres, tableau de bord, profil, mot de passe oublié, corbeille, historique, journal. Les points de schéma à trancher à ce moment-là (stock, propriétaire d'une commande, statuts…) seront ajoutés au TODO à ce stade.
