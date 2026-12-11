# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | mioraduroc |
| ETU 1 (numéro étudiant du membre 1) | 4231 |
| Membre 2 (user git) | Arx300706 |
| ETU 2 (numéro étudiant du membre 2) | 4196 |
| Contexte choisi (gargote, papeterie, autre) | autre (clinique vétérinaire) |
| Nom du projet | Clinique Vétérinaire |
| Adresse du dépôt Git | https://github.com/Arx300706/Clinique_Veterinaire |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** pas de limite sur les tentatives de connexion ; écrans pas encore essayés sur téléphone ; branches `dev` et `main` à resynchroniser (l'étape 9 a été fusionnée dans `main`).

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 10/12/26 |
| 2 | Commandes et lignes de commande | Terminé | 10/12/26 |
| 3 | Tri, recherche et filtres | Terminé | 11/12/26 |
| 4 | Formulaires complets | Terminé | 11/12/26 |
| 5 | Suppression logique et suppression définitive | Terminé | 11/12/26 |
| 6 | Tableau de bord | Terminé | 11/12/26 |
| 7 | Profil et paramètres | Terminé | 11/12/26 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 11/12/26 |
| 9 | Design finalisé | En cours | … |
| 10 | Jalon final et démonstration | En cours | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1,  ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 10/12/26 | les deux |
| Liste des produits avec leur catégorie | [x] | 10/12/26 | ETU 1 |
| Détail d'un produit | [x] | 10/12/26 | ETU 1 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 10/12/26 | ETU 1 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 10/12/26 | ETU 1 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Chaque produit a une seule catégorie obligatoire (`id_categorie`, clé étrangère `ON DELETE RESTRICT` : on ne peut pas supprimer une catégorie encore utilisée). Le prix est obligatoire et `CHECK (prix >= 0)`. Le stock est `CHECK (stock >= 0)` et peut être vide : un acte (consultation, détartrage) n'a pas de stock, ce qui est différent d'un article en rupture (0). Ces règles sont aussi vérifiées dans le contrôleur pour afficher un message clair. La liste utilise une jointure, donc une seule requête pour les produits et leurs catégories.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 10/12/26 | les deux |
| Création d'une commande avec plusieurs lignes | [x] | 10/12/26 | ETU 1 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 10/12/26 | ETU 1 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 10/12/26 | ETU 1 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 10/12/26 | ETU 1 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 10/12/26 | ETU 1 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 10/12/26 | ETU 1 |
| Annulation d'une commande par le gestionnaire | [x] | 10/12/26 | ETU 1 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total est la somme `quantite × prix_unitaire` des lignes ; il est recalculé en SQL, dans la même transaction que l'enregistrement des lignes, puis stocké dans `orders.total`.
Le prix unitaire (`unit_price` de l'énoncé, colonne `prix_unitaire` chez nous) est copié depuis le produit au moment où la ligne est ajoutée.
Ainsi, une hausse de tarif ne change pas les commandes déjà saisies, y compris quand on modifie leur quantité.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Avec un deuxième compte « utilisateur », nous avons ouvert la commande créée par un autre : la fiche est visible, sans bouton de modification. En tapant `/orders/5/edit`, puis en envoyant à la main la modification et le changement de statut : 403 à chaque fois, la commande ne change pas. L'auteur lui-même reçoit un 403 s'il tente d'annuler ou de modifier après validation.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 11/12/26 | ETU 2 |
| Recherche textuelle avec délai de déclenchement | [x] | 11/12/26 | ETU 2 |
| Filtres (statut, date, catégorie) | [x] | 11/12/26 | ETU 2 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 11/12/26 | ETU 2 |
| Message clair quand aucun résultat ne correspond | [x] | 11/12/26 | ETU 2 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

La page envoie le filtre en GET : il se retrouve dans l'adresse (`/orders?statut=draft`), envoyé par `app.js` 400 ms après la dernière frappe, ou dès qu'on change une liste.
Le contrôleur le lit et le vérifie (statut connu, date valide, colonne de tri dans une liste autorisée), puis le passe au modèle.
Le modèle ajoute la condition au `WHERE` avec une valeur liée (`o.statut = :statut`) : la saisie n'est jamais collée dans le SQL, et le tri, le filtre et `LIMIT/OFFSET` portent sur toute la table.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** 100 000 clients et 100 000 commandes ajoutés sur une copie de la base. Temps de réponse sur le serveur PHP local : liste des clients 31 ms, recherche 126 ms, tri puis page 5 000 395 ms ; liste des commandes 214 ms, filtre statut et dates 37 ms, recherche 588 ms, tri par total page 5 000 786 ms. La recherche et le tri les plus lents parcourent toute la table.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur (sauf les mots de passe, volontairement effacés)
- [x] Protection contre le double envoi (bouton désactivé et jeton serveur à usage unique)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Connexion | E-mail obligatoire, valide, 254 caractères maximum ; mot de passe obligatoire ; vérification du mot de passe haché | E-mail invalide sous le champ ; identifiants incorrects avec un message générique sous le mot de passe |
| Inscription | Nom obligatoire (100 caractères max.) ; e-mail valide, unique (254 caractères max.) ; mot de passe de 8 à 72 octets ; confirmation identique | Message propre au champ ; nom et e-mail conservés, mots de passe effacés |
| Client (création/modification) | Nom et prénom obligatoires (100 max.) ; téléphone obligatoire (7 à 20 caractères autorisés) ; e-mail facultatif, valide, unique (150 max.) ; adresse facultative (255 max.) | Message sous le champ, valeurs conservées |
| Produit/soin (création/modification) | Nom obligatoire (150 max.) ; description facultative (500 max.) ; prix positif ou nul avec deux décimales max. ; stock vide ou entier positif/nul ; catégorie existante | Message sous le champ, valeurs conservées |
| Commande (création/modification) | Client actif existant ; au moins un produit ; produits existants et sans doublon ; quantité entière de 1 à 9999 | Message sous le client ou sur la ligne produit/quantité ; saisie conservée |
| Statut, suppression, annulation et déconnexion | Pas de champ libre ; vérification du rôle, de l’action permise et d’un jeton CSRF/à usage unique selon le formulaire | Refus générique et redirection ; aucune action non autorisée n’est exécutée |
| Recherche et filtres | Valeurs GET vérifiées (dates, statut, tri, catégorie) avant l’accès aux données | Valeur inconnue ignorée ou corrigée par le contrôleur ; ces formulaires ne modifient pas les données |

**Fichier explicatif et démarche :** `Assets/Etape-4-Formulaires.md` détaille le rôle des vues, contrôleurs et jetons, les choix de validation, ainsi que les tests HTTP et leurs résultats.

**Tests réalisés :** inscription invalide → HTTP 422 et valeurs non sensibles conservées ; connexion avec e-mail mal formé → HTTP 422 ; e-mail client de plus de 150 caractères → HTTP 422 ; prix produit négatif → HTTP 422 ; client inexistant et quantité 0 sur une commande → erreurs associées aux champs et saisie conservée. Pour l’anti double envoi, le même POST valide et son jeton ont été renvoyés : une seule ligne client existait en base après le test. `php -l` ne signale pas d’erreur sur les contrôleurs et vues concernés. Les données de test ont été supprimées.

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

La suppression normale (gestionnaire ou administrateur) remplit `deleted_at` sur les clients, les produits et les commandes : la ligne disparaît des listes, des recherches et des fiches, mais reste en base. La suppression définitive se fait depuis la page « Corbeille », réservée à l'administrateur.
Données liées : **blocage** pour un client qui a encore des commandes et pour un produit présent dans une ligne de commande, afin de ne pas casser l'historique (les clés étrangères `ON DELETE RESTRICT` le garantissent aussi en base) ; **cascade** entre une commande et ses lignes, qui n'ont pas de sens sans elle. Seules les commandes en brouillon ou annulées peuvent être supprimées. La règle est aussi décrite dans `docs/ROLES-ET-DROITS.md`.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 11/12/26 | ETU 1 |
| Chiffre d'affaires | [x] | 11/12/26 | ETU 1 |
| Commandes en attente | [x] | 11/12/26 | ETU 1 |
| Choix de la période | [x] | 11/12/26 | ETU 1 |
| Graphique d'évolution adapté à la donnée | [x] | 11/12/26 | ETU 1 |
| Totaux identiques à ceux des listes | [x] | 11/12/26 | les deux |

**Type de graphique choisi et justification :** une courbe du chiffre d'affaires livré, jour par jour. La donnée est un montant qui évolue dans le temps : les dates sont sur l'axe horizontal, les jours sans vente apparaissent à zéro, et il n'y a qu'une série, donc une seule couleur et pas de légende. Le survol donne la date et le montant, et un tableau reprend les mêmes valeurs. La période est limitée à 366 jours.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT COUNT(*) AS commandes,
       SUM(CASE WHEN statut = 'delivered' THEN 1 ELSE 0 END) AS commandes_livrees,
       COALESCE(SUM(CASE WHEN statut = 'delivered' THEN total ELSE 0 END), 0) AS chiffre_affaires,
       SUM(CASE WHEN statut IN ('draft', 'validated') THEN 1 ELSE 0 END) AS commandes_en_attente
FROM orders
WHERE deleted_at IS NULL
  AND date(date) >= :du
  AND date(date) <= :au
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** avec un compte « utilisateur », nous avons envoyé le formulaire de profil en ajoutant à la main `role=administrateur` et `id_user=1`. Le nom a bien été modifié, mais le rôle est resté « utilisateur », le compte administrateur n'a pas changé, et `/trash` et `/dashboard` renvoient toujours 403. Le contrôleur ne lit que le nom et l'e-mail, l'identifiant vient de la session et la requête SQL ne contient pas la colonne `role`. Même résultat en ajoutant `role` au changement de mot de passe.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** testés dans Chrome (sans fenêtre).
- Liste des clients avec recherche et tri → fiche → « Clients » dans le fil d'Ariane, puis retour : la recherche, le tri et la page sont conservés.
- Formulaires client, produit et commande avec une erreur, puis rafraîchissement : la saisie et les messages restent.
- Création réussie, puis rafraîchissement : pas de second enregistrement, le message de succès ne s'affiche qu'une fois.
- Création après une erreur corrigée, puis retour : on revient au formulaire, sans la fenêtre « confirmer le nouvel envoi ».
- Panne provoquée (table retirée sur une copie) : page « Une erreur est survenue », sans détail technique.

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : 5,61:1 au minimum, calculée dans Chrome sur le texte affiché ; seuil 4,5:1)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : https://github.com/Arx300706/Clinique_Veterinaire/commit/dev**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Claude (Claude Code) | Coder les produits et catégories et remplir le suivi | Test par script sur une copie du projet : droits (403), 404, saisie invalide, double envoi, création et modification | Code intégré tel quel, puis complété aux étapes suivantes |
| 2 | Claude (Claude Code) | Coder les commandes et leurs lignes et remplir le suivi | Test par script sur une copie du projet : total, prix figé, statuts, droits entre deux utilisateurs, saisie invalide | Code intégré tel quel, puis complété aux étapes suivantes |
| 3 | Claude (Claude Code) | Coder le tri, la recherche et les filtres et remplir le suivi | Test par script des filtres et cas limites, mesure avec 100 000 lignes, essai de la recherche dans Chrome sans fenêtre | Code intégré tel quel, puis complété aux étapes suivantes |
| 4 | GitHub Copilot | Compléter et expliquer la validation des formulaires, documenter l’étape | Tests HTTP des erreurs de connexion, inscription, client, produit et commande ; rejeu d’un POST valide contrôlé en base ; vérification PHP `-l` | Les contrôleurs et vues existants ont été conservés ; ajout d’erreurs liées aux champs pour la connexion et les commandes |
| 5 | Claude (Claude Code) | Coder la suppression logique, la corbeille et la suppression définitive, et remplir le suivi | Test par script : droits (403), listes et recherches, blocages, cascade, clés étrangères | Code intégré tel quel, puis complété aux étapes suivantes |
| 6 | Claude (Claude Code) | Tester le tableau de bord, le compléter et remplir le suivi | Totaux comparés à ceux des listes, droits (403), dates invalides, rendu et saisie de la période dans Chrome sans fenêtre | Ajout du montant total sur la liste des commandes et du survol du graphique ; correction du script qui rechargeait la page pendant la saisie des dates |
| 7 | Claude (Claude Code) | Coder la page de profil et le changement de mot de passe, et remplir le suivi | Test par script : rôle injecté ignoré, ancien mot de passe faux refusé, saisie invalide, ancien mot de passe refusé après changement | Code intégré tel quel, puis complété aux étapes suivantes |
| 8 | Claude (Claude Code) | Ajouter le fil d'Ariane, les messages et les retours, et remplir le suivi | Parcours dans Chrome sans fenêtre : retour, rafraîchissement, messages, panne provoquée | Code intégré tel quel, puis complété aux étapes suivantes |
| 9 et 10 | Claude (Claude Code) | Logo, charte, affichage sur téléphone, README, fiche de test et suivi | Contrastes et largeur mesurés dans Chrome à 375 px, scénario de démonstration joué en entier | En attente de notre test sur téléphone et du test extérieur |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

À l'étape 3, le script de recherche en direct proposé par l'IA s'appliquait à tout formulaire de filtres. À l'étape 6, il interceptait aussi le formulaire de dates du tableau de bord : la page se rechargeait pendant la saisie. Nous l'avons repéré en essayant le tableau de bord, et limité le script aux listes. Un code qui marche sur la page prévue peut casser une autre page : il faut retester les écrans voisins.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 10/12/26 | … | Produits et catégories, commandes et lignes de commande | Tri, filtres, tableau de bord, profil | Branches `dev` et `main` désynchronisées, conflits dans les fichiers de suivi |
| 11/12/26 | environ 3 h (d'après les commits) | Tri, recherche et filtres, formulaires, suppression, tableau de bord, profil, navigation, design | Test par une personne extérieure, essai sur un vrai téléphone, note de recherche | Pull requests fusionnées dans la mauvaise branche, identité Git à vérifier avant chaque commit |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Modèle de données de départ, validation des formulaires (étape 4, avec GitHub Copilot), tableau de bord (étape 6) |
| Membre 2 (ETU 2) | Produits, commandes, tri et filtres, suppression et corbeille, profil, navigation et design (étapes 1, 2, 3, 5, 7, 8, 9), compléments du tableau de bord, avec l'aide de Claude |

---

## Bilan du binôme

**Points réussis :** les droits sont vérifiés sur le serveur pour chaque action ; le prix d'une commande passée ne change pas ; les totaux du tableau de bord sont les mêmes que ceux des listes ; une suppression ne casse pas l'historique ; la base se recrée avec une commande.

**Difficultés principales du projet :** travailler à deux avec Git (branches, pull requests vers `main` au lieu de `dev`, conflits, identité des commits) ; faire évoluer le schéma sans oublier de recréer la base ; garder le même comportement sur tous les écrans après chaque ajout.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une route relie une méthode et une adresse à une fonction ; les filtres passent en GET et restent dans l'adresse, les modifications en POST avec un jeton ; on redirige après un enregistrement ; tout ce qui vient du navigateur est revérifié ; les valeurs sont liées dans des requêtes préparées et les colonnes de tri viennent d'une liste autorisée ; les écritures liées se font dans une transaction.

**Points à reprendre avec l'enseignant :** comment limiter les tentatives de connexion ; faut-il stocker le total d'une commande ou le calculer à chaque affichage ; gestion du fuseau horaire (les dates sont enregistrées en UTC).
