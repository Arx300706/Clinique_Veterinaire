# TODO – Clinique Vétérinaire (FlightPHP + SQLite)

**Périmètre actuel : niveaux 1 et 2 validés, niveau 3 partie 1 terminée** (mot de passe oublié, vérification de l'e-mail, journal des actions, historique des statuts). Le détail du niveau 3 est dans `Assets/Avancement_binome_niveau3_partie1.md` ; la suite du niveau 3 (partie 2) reste à planifier.
Les étapes ci-dessous (1 à 9) décrivent le niveau 1.

Adaptation du contexte : **Customer** = Propriétaire, **Product** = Soin/Médicament/Produit, **Category** = Catégorie de soin, **Order** = Consultation/Facture, **OrderLine** = Ligne de facture.

**Légende :** `[4196]` = Arx300706 (ETU 2) · `[4231]` = mioraduroc (ETU 1) · `[4196+4231]` = les deux. Répartition à ajuster. Les deux membres doivent savoir présenter l'ensemble.
**Statuts :** `Terminé` · `En cours` · `À faire`.
**Renvois :** `§4` = section du cahier des charges · `Piste` = question de recherche du cahier (réponse de 3 à 5 lignes + au moins une source fiable).

**Suivi à rendre :** `Assets/Flightphp-Avancement-20260712.md` (étapes 1 à 9). Quand une tâche est finie : la cocher ici **et** dans ce fichier (date + « réalisé par »). Les réponses aux pistes vont dans le tableau « Pistes de recherche traitées » de l'étape 4.

**Règles du cahier (§2) :** réponse de 3 à 5 lignes avec une source par piste · justifier chaque choix technique · toute valeur chiffrée (taille, contraste, durée) appuyée sur une source · signaler les points ouverts.

---

## Où en est-on ? (mis à jour le 15/12/2026)

| Étape | Sujet | Statut |
|---|---|---|
| 1 | Organisation du binôme | Terminé |
| 2 | Environnement | Terminé |
| 3 | Premier « Hello » avec Flight | Terminé |
| 4 | Cahier des charges, rôles, pistes de recherche | Terminé (pistes à poursuivre) |
| 5 | Modèle de données et base SQLite | Terminé (2 corrections) |
| 6 | Clients de bout en bout | Terminé (droits à brancher à l'étape 7) |
| 7 | Authentification et rôles | Terminé |
| 8 | Maquettes et retours visuels | Terminé (notes du test à déposer) |
| 9 | Jalon de fin de séance | Terminé |

**Niveau 3, partie 1** (détail dans `Assets/Avancement_binome_niveau3_partie1.md`)

| Étape | Sujet | Statut |
|---|---|---|
| 1 | Mot de passe oublié | Terminé |
| 2 | Vérification de l'adresse e-mail | Terminé |
| 3 | Journal des actions sensibles | Terminé |
| 4 | Historique des statuts des commandes | Terminé |
| 5 | Tests de sécurité | Terminé |
| 6 | Jalon de la partie 1 | Terminé |

**Prochaine tâche conseillée :** partie 2 du niveau 3 ; en attendant, limitation des tentatives de connexion (non faite) et essai de l'interface sur un vrai téléphone.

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
- [x] **Justifier le choix des outils** (§2) : FlightPHP, SQLite, PDO, Composer, Tracy → `docs/NOTE-DE-RECHERCHE.md`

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
- [x] **Mot de passe de démo** : corrigé, les 3 comptes ont bien le mot de passe `password123` (vérifié avec `password_verify`)
- [x] Clients du seed étoffés : 15 clients (pagination possible)

---

## Étape 6 : Première entité de bout en bout, les clients (§4 Liste, Détail, Formulaire, Suppression) — Terminé [4231 ]
Une case = une ligne du tableau de l'étape 6 du fichier de suivi.

**Préalable**
- [x] Modèle `CustomerModel` (requêtes préparées PDO) dans `app/models/`
- [x] `CustomerController` dans `app/controllers/` (pas de SQL dans le contrôleur) + routes dans `app/config/routes.php`
- [x] Vues dans `app/views/customers/` (liste, détail, formulaire)

**Les 7 fonctions du tableau**
- [x] **Liste** : `/customers` lue depuis la base, `deleted_at` vide uniquement
- [x] **Pagination** : `LIMIT/OFFSET` côté serveur, « Précédent / Suivant »
- [x] **Détail** : `/customers/@id` avec la fiche et ses commandes (affichage en lecture seule)
- [x] **Page 404 pour un identifiant inexistant** : `/customers/9999` ou `/customers/abc` → 404, jamais une erreur PHP
- [x] **Formulaire de création avec validation côté serveur** : nom, prénom, téléphone obligatoires, e-mail valide et unique ; erreurs près des champs, saisie conservée
- [x] **Modification** : même formulaire prérempli sur `/customers/@id/edit`
- [x] **Suppression avec confirmation** : en POST, remplit `deleted_at` (suppression logique)

**Hors tableau (pour que ce soit propre)**
- [x] Anti double envoi (bouton désactivé ou jeton)
- [x] Messages de succès/erreur, état « liste vide », redirection après un POST réussi

**Pistes de recherche rattachées (§4)**
- [x] Piste Liste : pagination côté client ou côté serveur ? comment trier et filtrer sans tout charger ?
- [x] Piste Détail : en quoi consiste le problème N+1 ? comment réagir à un identifiant inexistant ?
- [x] Piste Formulaire : où valider les données ? comment éviter le double envoi ?
- [x] Piste Suppression : suppression logique ou définitive ? que devient une donnée liée ?

**À rédiger dans le fichier de suivi**
- [x] « Choix techniques justifiés » : modèle + contrôleur séparés, 404, validation serveur, requêtes préparées

**Ordre conseillé :** modèle → liste → détail + 404 → création → modification → suppression → pagination.

---

## Étape 7 : Authentification et rôles (§3, §4 Authentification et Autorisation) — Terminé [4196]
**Les 5 fonctions du tableau**
- [x] **Inscription** (validation, `password_hash`) — rôle `utilisateur` forcé
- [x] **Connexion avec mot de passe haché** (`password_verify`, `session_regenerate_id`)
- [x] **Déconnexion** (destruction de la session)
- [x] **Protection des pages selon le rôle** : middleware `requireLogin` (redirige vers `/login`) et `requireRole(...)`
- [x] **Contrôle des droits sur chaque route** (côté serveur), y compris la suppression d'un client réservée au gestionnaire et à l'administrateur

**Compléments**
- [x] Table `users` (nom, e-mail unique, mot de passe hashé, rôle) et comptes de démo dans le seed
- [x] Page « 403 – Accès interdit »
- [x] Masquer les liens/boutons interdits dans les vues (en plus du contrôle serveur)
- [x] Protection CSRF sur les formulaires
- [ ] Limitation des tentatives de connexion (optionnel, **non fait**)

**À rédiger dans le fichier de suivi**
- [x] Test de sécurité réalisé (ex. changer l'identifiant dans l'adresse, ouvrir une page réservée avec un simple utilisateur) et résultat

*(Les pistes Authentification et Autorisation sont déjà traitées à l'étape 4.)*

---

## Étape 8 : Maquettes et retours visuels (§6 Design d'interface, §4 Navigation et Retour utilisateur) — Terminé (notes du test utilisateur à déposer) [4196+4231]
**Maquettes (§6)** — dans le dépôt : `docs/maquettes/` (écrans dessinés d'après l'application)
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
- [x] Layout commun (header, menu selon rôle, footer, zone de messages flash)
- [x] Une route par écran (`/login`, `/register`, `/customers`, `/customers/@id`, …) — aujourd'hui seulement `/`, `/accueil`, `/test-db`
- [x] Page 404 via `Flight::map('notFound', ...)` (basique, à habiller avec le layout)
- [x] Gestion globale des erreurs (`Flight::map('error', ...)`) : message sans détail technique
- [x] Intégrer le CSS commun (design system)

**Retours visuels (§4 Retour utilisateur) — les 4 cases du fichier de suivi**
- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action
- [x] Remplir « Décisions de design prises (couleurs, polices, composants) »

**Pistes de recherche rattachées — Design (§6), les 8 du cahier**
- [x] Comprendre l'utilisateur : que désigne un persona ? un parcours utilisateur ?
- [x] Structurer l'information : comment organiser un menu ? que montre un tri par cartes ?
- [x] Identité visuelle : que contient une charte graphique ?
- [x] Mise en forme : grille, échelle d'espacement, hiérarchie typographique, pratiques courantes
- [x] Couleur et accessibilité : contraste minimal recommandé ? taille d'une zone tactile ? (**valeurs chiffrées → source citée**)
- [x] Composants cohérents : que désigne un design system ?
- [x] Retour visuel et états : quels états dessiner pour un composant ?
- [x] Prototyper et tester : quels outils de maquette ? comment mener un test avec peu d'utilisateurs ?

**Piste de recherche rattachée — Retour utilisateur (§4)**
- [x] Quels états prévoir pour chaque écran ? comment présenter une erreur sans détail technique ?

---

## Étape 9 : Jalon de fin de séance — Terminé [4196+4231]
- [x] Dépôt Git propre, historique de commits lisible
- [x] `README` (livrable §8) : installation, lancement, `php database/init.php` et comptes de démo
- [x] Base SQLite créée par script, validée sur une installation propre
- [x] Liste des clients affichée depuis la base
- [x] Retirer les routes de test (`/accueil`, `/test-db`)
- [x] Renseigner « Adresse du dernier commit »

**Démonstration du niveau 1** (mini-scénario, avant de passer au niveau 2)
- [x] S'inscrire, puis se connecter (depuis le niveau 3 : avec vérification de l'e-mail)
- [x] Créer un client (avec une erreur volontaire dans le formulaire, puis la corriger), le modifier
- [x] Tenter une action interdite avec un compte utilisateur (403 clair)
- [x] Supprimer un client avec confirmation
- [x] Se déconnecter

---

## Tests, livrables et suivi (niveau 1)

**Tests**
- [x] Sécurité : injections SQL, XSS (`htmlspecialchars`), CSRF, accès direct par URL (contrôlé le 15/12/26 : requêtes préparées, sortie échappée, jeton refusé ou rejoué, pages protégées par rôle)
- [ ] Responsivité (mobile) et accessibilité (focus, labels, contrastes)
- [ ] États : chargement, vide, erreur, succès
- [x] Nettoyer le code (routes de test, fichiers inutiles)

**Livrables du cahier (§8) — état pour le niveau 1**
| Livrable | État | Reste à faire |
|---|---|---|
| Dépôt Git avec un README | Terminé | — |
| Script SQL du schéma et jeu de données | Terminé | — |
| Maquettes de l'interface | À faire | déposer dans `docs/` ou lien Figma |
| Application fonctionnelle | Terminé | essai sur un vrai téléphone |
| Note de recherche | Rédigée (`docs/NOTE-DE-RECHERCHE.md`) | relecture par le binôme |

**Note de recherche : pistes du niveau 1** [4196+4231]
- [x] Authentification : mot de passe ; session ou jeton
- [x] Autorisation : authentification vs autorisation, où vérifier
- [x] Navigation : route, adresse inexistante
- [x] Liste : pagination client/serveur, tri et filtre sans tout charger (étape 6)
- [x] Détail : problème N+1, identifiant inexistant (étape 6)
- [x] Formulaire : où valider, double envoi (étape 6)
- [x] Suppression : logique ou définitive, donnée liée (étape 6)
- [x] Retour utilisateur : états d'écran, erreur sans détail technique (étape 8)
- [x] Design : les 8 pistes du §6 (étape 8)
- [x] Justification de chaque choix technique (étape 3)
- [x] Section « Points ouverts / non résolus »

**Fichier de suivi `Flightphp-Avancement-20260712.md`**
- [ ] Étapes 6 à 9 remplies, journal de séance, répartition globale, bilan
- [ ] Corriger « Nom du projet : Volako » si le nom retenu est Clinique Vétérinaire

---

## Plus tard (non planifié)
Niveau 3, partie 2. Limitation des tentatives de connexion (le mot de passe oublié est déjà limité, pas la connexion).
