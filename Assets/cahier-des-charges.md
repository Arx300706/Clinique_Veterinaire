# Cahier des charges : Volako, gestion du budget mensuel

Travail en binôme · Décembre 2026 · ITUniversity

| | |
|---|---|
| Projet | Volako |
| Membres | ETU 4231 (Miora) · ETU 4196 (Armando) |
| Technologies | PHP, FlightPHP, SQLite (PDO) |
| Dépôt | https://github.com/Arx300706/Volako.git |

---

## 1. Contexte et objectif

Bema est un salarié qui apprend à gérer son argent. Une fois son salaire du mois reçu, il doit payer son loyer, sa nourriture, sa connexion internet, ses plaisirs, etc. Aujourd'hui, il note ses dépenses dans un petit carnet. Quand il a besoin d'argent, il refait toutes les additions avec une calculatrice pour savoir combien il peut encore dépenser et combien il peut épargner.

**Objectif de Volako :** remplacer le carnet et la calculatrice par une application web où l'utilisateur saisit son salaire, enregistre ses dépenses par catégorie et voit immédiatement :
- le **reste à dépenser** du mois ;
- l'**épargne possible**.

**Adaptation du cadre général.** Le cahier des charges de la formation parle de clients, produits et commandes. Dans Volako, nous avons gardé la même logique en adaptant les entités :

| Cadre général | Volako |
|---|---|
| Customer (client) | Dépense, entité principale gérée de bout en bout |
| Category | Catégorie de dépense (loyer, nourriture, connexion, plaisirs…) |
| Order / OrderLine | Mois budgétaire (salaire et objectif d'épargne) |
| Product | Pas d'équivalent direct (point ouvert, voir section 9) |

## 2. Organisation et consignes

- Le travail se fait en binôme : les deux membres participent à la recherche, à la conception et à la démonstration, et chacun sait présenter l'ensemble.
- Répartition (détail dans `TODO.md`) :
  - ETU 4196 : socle, sécurité, navigation, profil et retours utilisateur.
  - ETU 4231 : base de données, salaire et budget, dépenses, suppression, tableau de bord.
  - Les deux : intégration et finitions.
- Branches Git : `main`, `dev`, `release`, `hotfix`. Messages de commit : « fonctionnalité - description courte ».
- Chaque piste de recherche reçoit une réponse de 3 à 5 lignes avec au moins une source fiable. Chaque choix technique est justifié, et toute valeur chiffrée est appuyée par une source.
- Les points ouverts ou non résolus sont signalés dans la section 9.

## 3. Rôles et droits

| Rôle | Description |
|---|---|
| Visiteur | Personne non connectée |
| Utilisateur | Salarié qui gère son propre budget (comme Bema) |
| Gestionnaire | Utilisateur avec accès en lecture à des synthèses, sans modifier les données des autres |
| Administrateur | Responsable des comptes et des droits |

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir la page d'accueil | oui | oui | oui | oui |
| S'inscrire, se connecter | oui | non concerné | non concerné | non concerné |
| Saisir son salaire et son objectif d'épargne | non | oui | oui | oui |
| Gérer ses catégories et leurs budgets prévus | non | oui | oui | oui |
| Ajouter, modifier, supprimer ses dépenses | non | oui | oui | oui |
| Voir son tableau de bord | non | oui | oui | oui |
| Exporter ses dépenses en CSV | non | oui | oui | oui |
| Modifier son profil et son mot de passe | non | oui | oui | oui |
| Voir les statistiques globales (sans détail des dépenses) | non | non | oui | oui |
| Voir ou modifier les données d'un autre compte | non | non | non | non, sauf comptes (ci-dessous) |
| Créer, désactiver, changer le rôle d'un compte | non | non | non | oui |

Règle fondamentale : **toute requête sur les données budgétaires est filtrée par `user_id`**. Même l'administrateur ne lit pas les dépenses d'un autre utilisateur, il gère seulement les comptes.

## 4. Fonctionnalités attendues

| Besoin | Fonctionnalités | Pistes de recherche |
|---|---|---|
| Authentification | Inscription (avec création des catégories par défaut), connexion, déconnexion, limite de tentatives, message d'erreur générique | Comment stocker un mot de passe en sécurité ? Session ou jeton ? |
| Autorisation | Quatre rôles, middleware `auth`, protection CSRF, contrôle des droits sur chaque route | Authentification et autorisation : quelle différence ? Où vérifier les droits ? |
| Navigation | Menu (Tableau de bord, Dépenses, Catégories, Mois, Profil), une adresse par écran, page 404 | Que désigne une route ? Comment traiter une adresse inexistante ? |
| Salaire et budget | Saisie du salaire du mois et de l'objectif d'épargne, budget prévu par catégorie, sélecteur de mois | Comment modéliser un mois budgétaire ? |
| Liste | Dépenses paginées, triées, avec recherche et filtres (catégorie, période) conservés dans l'URL | Pagination côté client ou serveur ? Comment filtrer sans tout charger ? |
| Détail | Fiche d'une dépense avec sa catégorie et son mois | Qu'est-ce que le problème N+1 ? Comment réagir à un identifiant inexistant ? |
| Formulaire | Création et modification d'une dépense (montant, catégorie, date, note) avec validation serveur | Où valider les données ? Comment éviter le double envoi ? |
| Suppression | Confirmation, suppression logique (`deleted_at`), corbeille et restauration | Suppression logique ou définitive ? Que devient une donnée liée ? |
| Tableau de bord | Salaire, total dépensé, **reste à dépenser**, **épargne possible**, répartition par catégorie (prévu et réel) en graphique, alertes de dépassement | Quels indicateurs pour ce métier ? Quel graphique pour quelle donnée ? |
| Profil et paramètres | Nom, e-mail, mot de passe (ancien mot de passe demandé), devise (Ar, €…) | Quelles modifications demandent une vérification supplémentaire ? |
| Retour utilisateur | Messages de succès et d'erreur (icône en plus de la couleur), état de chargement, état « liste vide », erreurs lisibles | Quels états prévoir pour chaque écran ? Comment présenter une erreur sans détail technique ? |

### Formules du tableau de bord

- `reste à dépenser = salaire du mois − total des dépenses du mois`
- `épargne possible = reste à dépenser`, comparée à l'objectif d'épargne fixé
- Les totaux utilisent la même requête que les listes, pour que les chiffres restent identiques partout.

## 5. Données

Entités prévues : `User`, `Category`, `Month`, `Expense`. `AuditLog` est possible en niveau avancé.

Un utilisateur a plusieurs catégories et plusieurs mois ; un mois regroupe plusieurs dépenses ; chaque dépense appartient à une catégorie.

| Table | Attributs | Clés et contraintes |
|---|---|---|
| `users` | id, nom, email, mot_de_passe_hash, role, devise, cree_le | PK id ; email unique ; role dans (utilisateur, gestionnaire, administrateur) |
| `categories` | id, user_id, nom, budget_prevu, couleur | PK id ; FK user_id → users ; budget_prevu ≥ 0 |
| `mois` | id, user_id, periode (AAAA-MM), salaire, objectif_epargne | PK id ; FK user_id ; unique (user_id, periode) ; salaire ≥ 0 |
| `depenses` | id, user_id, category_id, montant, date, note, deleted_at | PK id ; FK user_id et category_id ; montant > 0 ; index (user_id, date) |

Choix importants :
- Clés étrangères activées (`PRAGMA foreign_keys = ON`).
- Suppression logique pour les dépenses (`deleted_at`), pour permettre corbeille et restauration.
- Le fichier `.sqlite` n'est pas versionné : il est recréé par `php database/init.php`.

À produire : `database/schema.sql`, `database/seed.sql` et un schéma du modèle (image dans `Assets/`).

## 6. Design d'interface

| Besoin de design | Décision envisagée |
|---|---|
| Comprendre l'utilisateur | Un persona (Bema, salarié) et un parcours : inscription → salaire → dépenses → tableau de bord |
| Structurer l'information | Menu principal à 5 entrées, différent selon connecté ou non |
| Identité visuelle | Charte simple : couleurs, polices et logo Volako (à fixer) |
| Mise en forme | Grille, échelle d'espacement et hiérarchie typographique cohérentes, interface mobile d'abord |
| Couleur et accessibilité | Contraste suffisant et zones tactiles assez grandes (valeurs à citer depuis WCAG, source à ajouter) ; une information n'est jamais portée par la couleur seule |
| Composants cohérents | Boutons, formulaires, tableaux, messages et état vide réutilisables |
| Retour visuel et états | Pour chaque composant : normal, survol, focus, désactivé, erreur, chargement, vide |
| Prototyper et tester | Maquettes des écrans principaux ; test rapide avec quelques utilisateurs |

## 7. Niveaux de réalisation

- **Niveau 1, socle :** inscription, connexion, rôles, gestion des dépenses (liste, détail, formulaire, suppression avec confirmation).
- **Niveau 2, complet :** salaire et catégories, tri, recherche, filtres, tableau de bord, profil, export CSV.
- **Niveau 3, avancé :** mot de passe oublié par e-mail, corbeille et restauration, journal des actions.

Objectif de l'équipe : niveau 2, avec la corbeille du niveau 3 déjà prévue.

## 8. Livrables

- Dépôt Git avec un `README` (installation et lancement)
- `database/schema.sql` et `database/seed.sql`
- Maquettes de l'interface
- Application fonctionnelle
- Note de recherche : une réponse courte par piste, avec les sources consultées

**Démonstration prévue :** s'inscrire, saisir un salaire, ajouter des dépenses, filtrer la liste, tenter une action interdite (ouvrir la dépense d'un autre compte), supprimer avec confirmation, consulter le tableau de bord.

## 9. Points ouverts

- Le rôle « Gestionnaire » est peu naturel dans un budget personnel : à confirmer avec l'enseignant (voir si on garde les statistiques globales ou si on le retire).
- L'entité `Product` n'a pas d'équivalent ; on pourrait ajouter des « dépenses récurrentes » (loyer, connexion) si le temps le permet.
- Les valeurs de contraste et de taille tactile doivent être appuyées par une source (WCAG).
- Les droits exacts de l'administrateur sont à valider au point de synchronisation n°1.
