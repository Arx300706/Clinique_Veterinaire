# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | mioraduroc |
| ETU 1 (numéro étudiant du membre 1) | 4231 |
| Membre 2 (nom, prénom) | Arx300706 |
| ETU 2 (numéro étudiant du membre 2) | 4196 |
| Contexte choisi (gargote, papeterie, autre) | autre |
| Nom du projet | Volako |
| Adresse du dépôt Git | https://github.com/Arx300706/Clinique_Veterinaire |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12/26 |
| 2 | Environnement installé | Terminé | 07/12/26 |
| 3 | Premier « Hello » avec Flight | Terminé| 07/12/26 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 08/12/26 |
| 5 | Modèle de données et base SQLite | Terminé | 08/12/26 |
| 6 | Première entité de bout en bout (clients) | Terminé | 10/12/26 |
| 7 | Authentification et rôles | Terminé | 10/12/26 |
| 8 | Maquettes et retours visuels | Terminé | 10/12/26 |
| 9 | Jalon de fin de séance | Terminé | 10/12/26 |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : PHP 8.4.27)
- [x] Composer installé (version : Composer 2.2.6 )
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / ~~squelette~~ (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

D'abord l'url écrit dans le navigateur indique le projet, grace à .htaccess, le serveur redirige vers public/index.php, qui est le point d'entrée, ensuite la route est vérifié dans routes.php et si elle existe, la fonction de la route est exécutée et le résultat est affiché dans le navigateur.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir la page d'accueil | oui | oui | oui | oui |
| S'inscrire, se connecter | oui | non concerné | non concerné | non concerné |
| Saisir son salaire et son objectif d'épargne | non | oui | oui | oui |
| Gérer ses catégories et budgets prévus | non | oui | oui | oui |
| Ajouter, modifier, supprimer ses dépenses | non | oui (les siennes) | oui (les siennes) | oui (les siennes) |
| Voir son tableau de bord, exporter en CSV | non | oui | oui | oui |
| Modifier son profil et son mot de passe | non | oui | oui | oui |
| Voir la liste et la fiche des clients | non | oui | oui | oui |
| Créer, modifier un client | non | oui | oui | oui |
| Supprimer un client (avec confirmation) | non | non | oui | oui |
| Voir la liste et la fiche des produits et soins | non | oui | oui | oui |
| Créer, modifier, supprimer un produit ou une catégorie | non | non | oui | oui |
| Voir la liste et la fiche des commandes | non | oui | oui | oui |
| Créer une commande | non | oui | oui | oui |
| Modifier une commande | non | oui (les siennes, tant qu'elle est « en cours ») | oui | oui |
| Annuler ou supprimer une commande | non | non | oui | oui |
| Voir le tableau de bord | non | non | oui | oui |
| Créer, désactiver, changer le rôle d'un compte | non | non | non | oui |
| Voir le journal des actions (niveau 3) | non | non | non | oui |


**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Comment stocker un mot de passe en sécurité ? | On ne garde jamais le mot de passe tel quel dans la base. On garde seulement une version « brouillée » (un hash) qu'on ne peut pas décoder. En PHP, on utilise `password_hash()` quand la personne s'inscrit, et `password_verify()` quand elle se connecte. Comme ça, même si la base est volée, les mots de passe ne sont pas lisibles. | OWASP, Password Storage : https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html ; PHP : https://www.php.net/manual/fr/function.password-hash.php |
| Session ou jeton : quelle différence ? | Avec une session, les infos de la personne connectée restent sur le serveur, et le navigateur garde seulement un petit numéro dans un cookie. Avec un jeton, les infos sont dans le jeton lui-même, que le navigateur envoie à chaque fois. Nous choisissons la session : c'est plus simple pour un site PHP classique, et on peut couper l'accès tout de suite si on change le rôle ou désactive un compte. | OWASP, Session Management : https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html |
| Authentification et autorisation : quelle différence ? Où vérifier les droits ? | L'authentification, c'est savoir qui est la personne (la connexion). L'autorisation, c'est savoir ce qu'elle a le droit de faire (son rôle). Les droits doivent être vérifiés sur le serveur, à chaque page. Cacher un bouton ne suffit pas, car quelqu'un peut taper l'adresse à la main. | OWASP, Authorization : https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html |
| Que désigne une route ? Comment traiter une adresse inexistante ? | Une route relie une adresse (ex. `/clients`) à une fonction qui prépare la page. Si l'adresse n'existe pas, on affiche une page « 404 – Page introuvable ». Si la personne est connectée mais n'a pas le droit, on affiche « 403 – Accès interdit ». Dans Flight, la page 404 se règle avec `notFound` (déjà fait dans `routes.php`). | MDN, erreur 404 : https://developer.mozilla.org/fr/docs/Web/HTTP/Status/404 ; documentation FlightPHP : https://docs.flightphp.com |
| Pagination côté client ou serveur ? Comment trier et filtrer sans tout charger ? | Côté client, on télécharge toutes les lignes puis on les découpe : c'est lent quand il y en a beaucoup. Côté serveur, la base ne renvoie que la page demandée, avec `LIMIT` et `OFFSET`. On trie et on filtre aussi dans la requête SQL (`ORDER BY`, `WHERE`). Nous paginons côté serveur, 10 clients par page. | SQLite, SELECT : https://www.sqlite.org/lang_select.html |
| En quoi consiste le problème N+1 ? Comment réagir à un identifiant inexistant ? | C'est quand on fait 1 requête pour une liste, puis 1 requête de plus pour chaque ligne : 100 clients donnent 101 requêtes. On l'évite avec une jointure ou une seule requête groupée. Notre fiche client fait un nombre fixe de requêtes, quel que soit le nombre de commandes. Si l'identifiant n'existe pas, on répond par une page 404. | Laravel, « Eager Loading » (explique le N+1) : https://laravel.com/docs/eloquent-relationships#eager-loading |
| Où valider les données ? Comment éviter le double envoi ? | On peut valider dans le navigateur pour aider la personne, mais il faut toujours valider sur le serveur, car le navigateur peut être contourné. Contre le double envoi, le formulaire contient un jeton utilisable une seule fois, et on redirige après l'enregistrement. | OWASP, Input Validation : https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html ; CSRF : https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html |
| Suppression logique ou définitive ? Que devient une donnée liée ? | La suppression définitive efface la ligne. La suppression logique la marque seulement comme supprimée (`deleted_at`) : elle disparaît des listes mais reste en base. Nous choisissons la logique, pour garder l'historique des commandes. La base interdit aussi d'effacer un client qui a des commandes (`ON DELETE RESTRICT`). | SQLite, clés étrangères : https://www.sqlite.org/foreignkeys.html |
| Que désigne un persona ? un parcours utilisateur ? | Un persona est un utilisateur type inventé à partir d'observations (ex. la personne à l'accueil). Le parcours utilisateur est la suite des étapes que cette personne suit pour atteindre un but, par exemple enregistrer un nouveau client. | NN/g : https://www.nngroup.com/articles/persona/ ; https://www.nngroup.com/articles/journey-mapping-101/ |
| Comment organiser un menu ? Que montre un tri par cartes ? | Un menu doit être court, avec des mots que les gens comprennent et la même place sur chaque page. Dans un tri par cartes, des personnes regroupent des sujets écrits sur des cartes : on voit comment elles rangent l'information. | NN/g : https://www.nngroup.com/articles/card-sorting-definition/ |
| Que contient une charte graphique ? | Les règles visuelles à respecter : logo, couleurs, polices, espacements et ton des messages. Elle évite que chaque écran soit différent. | NN/g, Design Systems : https://www.nngroup.com/articles/design-systems-101/ |
| Grille, espacement, typographie : quelles pratiques ? | On aligne les éléments sur une grille, on utilise quelques espacements fixes (multiples de 4 ou 8 px) et peu de tailles de texte, la plus grande pour le titre principal. | Atlassian, Spacing : https://atlassian.design/foundations/spacing |
| Quel contraste minimal ? Quelle taille pour une zone tactile ? | Le texte normal doit avoir un contraste d'au moins 4,5:1. Pour une zone tactile, WCAG 2.2 demande au moins 24 px (niveau AA) et recommande 44 px (niveau AAA). Nous visons 44 px pour les boutons et les champs. | WCAG : https://www.w3.org/WAI/WCAG21/Understanding/contrast-minimum.html ; https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html |
| Que désigne un design system ? | Un ensemble de composants réutilisables (boutons, champs, messages) avec leurs règles d'usage. Chez nous : le fichier `app.css` et les morceaux de page communs. | NN/g : https://www.nngroup.com/articles/design-systems-101/ |
| Quels états dessiner pour un composant ? | Au moins : normal, survol, focus (au clavier), désactivé, en cours de chargement et erreur. | Material Design, States : https://m3.material.io/foundations/interaction/states |
| Quels outils de maquette ? Comment tester avec peu d'utilisateurs ? | Figma ou Penpot. On donne une tâche à environ 5 personnes, on les observe sans les aider, on note où elles bloquent, puis on corrige et on recommence. | NN/g : https://www.nngroup.com/articles/why-you-only-need-to-test-with-5-users/ |
| Quels états prévoir pour chaque écran ? Comment présenter une erreur sans détail technique ? | Chargement, liste vide, succès, erreur. Une erreur se dit en mots simples, avec quoi faire ensuite. Le détail technique va dans les journaux du serveur, jamais à l'écran. | NN/g, messages d'erreur : https://www.nngroup.com/articles/error-message-guidelines/ |


---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

User (e-mail UNIQUE, rôle restreint par CHECK), Customer (propriétaires d'animaux, e-mail UNIQUE), Category (libellé UNIQUE), Product (actes et produits avec prix >= 0), Order (dossiers de passage rattachés à un client avec statut contrôlé par CHECK), OrderLine (lignes de commande avec quantite > 0, prix_unitaire >= 0 et UNIQUE(id_order, id_product)) et AuditLog (traçabilité des actions). Les clés étrangères sont activées à chaque connexion PDO via PRAGMA foreign_keys = ON, avec ON DELETE RESTRICT pour protéger l'historique et ON DELETE CASCADE uniquement entre Order et OrderLine. La suppression logique (deleted_at) est retenue sur Customer et Product afin de conserver intactes les factures passées, et prix_unitaire est copié sur OrderLine pour figer le tarif au moment de la commande.

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1) |
|---|---|---|---|
| Liste | [x] | 10/12/26 | ETU 4231 |
| Pagination | [x] | 10/12/26 | ETU 4231 |
| Détail | [x] | 10/12/26 | ETU 4231 |
| Page 404 pour un identifiant inexistant | [x] | 10/12/26 | ETU 4231 |
| Formulaire de création avec validation côté serveur | [x] | 10/12/26 | ETU 4231 |
| Modification | [x] | 10/12/26 | ETU 4231 |
| Suppression avec confirmation | [x] | 10/12/26 | ETU 4231 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Le code est séparé en trois : le modèle (`CustomerModel`) contient le SQL, le contrôleur (`CustomerController`) fait le lien, les vues affichent. Un identifiant inexistant donne une page 404, et les erreurs de saisie s'affichent près du champ, avec la saisie conservée. La validation est faite sur le serveur (le navigateur peut être contourné), les requêtes sont préparées contre l'injection SQL et les vues utilisent `htmlspecialchars()`. Chaque formulaire a un jeton à usage unique contre le double envoi et les requêtes forgées. La suppression est logique (`deleted_at`) : les commandes du client sont conservées.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 4196) |
|---|---|---|---|
| Inscription | [x] | 10/12/26 | ETU 4196 |
| Connexion avec mot de passe haché | [x] | 10/12/26 | ETU 4196 |
| Déconnexion | [x] | 10/12/26 | ETU 1 |
| Protection des pages selon le rôle | [x] | 10/12/26 | ETU 4196 |
| Contrôle des droits sur chaque route | [x] | 10/12/26 | ETU 4196 |

**Test de sécurité réalisé (exemple : changere l'identifiant dans l'adresse) et résultat :**

Avec un compte « utilisateur », nous avons ouvert `/customers/1/delete` et envoyé la requête de suppression à la main : page 403, le client n'est pas supprimé. Sans être connecté, `/customers` et `/api/customers` renvoient vers la connexion. À l'inscription, nous avons ajouté `role=administrateur` à la requête : le compte créé reste « utilisateur ». Un rôle retiré dans la base s'applique dès la page suivante.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** couleur principale bleu-vert `#0f6e6e`, rouge réservé aux erreurs et à la suppression, police du système, espacements multiples de 4 px, boutons et champs d'au moins 44 px de haut. Contrastes du texte entre 6 et 14,8 pour 1 (minimum WCAG : 4,5). Même en-tête, menu et pied de page partout ; les messages disent « Erreur » ou « Succès » en plus de la couleur. Détail et maquettes : [docs/maquettes/](../docs/maquettes/README.md).

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : https://github.com/Arx300706/Clinique_Veterinaire/commit/dev**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/26 | … | Organisation du binôme, installation de PHP et Composer, premier « Hello » avec Flight | Note de recherche, modèle de données | Aucun blocage noté |
| 08/12/26 | environ 3 h | Dépôt Git, structure du projet, README et conventions, rôles et droits, modèle de données, `schema.sql`, `seed.sql`, première version de `init.php` | Clients de bout en bout, authentification | Conflit Git à résoudre, base à corriger |
| 10/12/26 | … | Clients (liste, pagination, détail, création, modification, suppression), authentification et rôles, design commun et maquettes, jalon de fin de séance | Niveau 2, limite des tentatives de connexion, essai des écrans sur téléphone | Branches et pull requests, chemin de la base absent de `config_sample.php` |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Schéma des entités, `schema.sql`, `seed.sql`, première version de `init.php`, routes de test, liste des clients, fiche détail et pagination côté serveur |
| Membre 2 | Initialisation du dépôt, structure du projet, README et conventions, rôles et droits, fin de la gestion des clients (création, modification, suppression), authentification et rôles, design commun, maquettes et jalon final. Une partie du code et de la documentation a été produite avec l'aide d'une IA (Claude) |

---

## Bilan du binôme

**Points réussis :** le niveau 1 fonctionne de bout en bout : inscription, connexion, droits selon le rôle, gestion des clients avec validation, pagination et suppression avec confirmation. La base se recrée avec une seule commande, sans doublons. Le scénario complet a été vérifié par script sur une copie propre du projet.

**Difficultés principales du projet :** travailler à deux avec Git (branches, push refusé, conflits, identité des commits) ; garder la base, la configuration et les mots de passe de démonstration cohérents entre nos deux machines ; faire en sorte qu'une installation neuve marche, et pas seulement la nôtre.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une route associe une adresse et une méthode à une fonction (GET affiche, POST modifie). Les données d'un formulaire sont toujours revérifiées sur le serveur, avec un jeton contre les envois forgés ou en double, puis on redirige. Les requêtes préparées évitent l'injection SQL, l'échappement dans les vues évite le XSS. La session garde la personne connectée et les droits sont contrôlés sur chaque route, pas seulement en cachant un bouton.

**Points à reprendre avec l'enseignant :** comment limiter les tentatives de connexion ; jusqu'où aller dans les tests pour le niveau 2 ; comment déclarer l'usage de l'IA au niveau 1.
