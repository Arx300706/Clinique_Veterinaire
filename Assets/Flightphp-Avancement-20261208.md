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
| 4 | Formulaires complets | À faire | … |
| 5 | Suppression logique et suppression définitive | À faire | … |
| 6 | Tableau de bord | À faire | … |
| 7 | Profil et paramètres | À faire | … |
| 8 | Navigation et retours à l'utilisateur | À faire | … |
| 9 | Design finalisé | À faire | … |
| 10 | Jalon final et démonstration | À faire | … |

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

- [ ] Message d'erreur affiché près du champ concerné
- [ ] Saisie conservée après une erreur
- [ ] Protection contre le double envoi (bouton désactivé ou jeton)
- [ ] Validation côté serveur au moins aussi stricte que côté client
- [ ] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| … | … | … |

---

## Étape 5 : Suppression logique et suppression définitive

- [ ] Champ `deleted_at` présent sur les entités concernées
- [ ] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [ ] Les listes et les recherches ignorent les lignes supprimées
- [ ] Suppression définitive réservée à l'administrateur
- [ ] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

…

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [ ] | … | … |
| Chiffre d'affaires | [ ] | … | … |
| Commandes en attente | [ ] | … | … |
| Choix de la période | [ ] | … | … |
| Graphique d'évolution adapté à la donnée | [ ] | … | … |
| Totaux identiques à ceux des listes | [ ] | … | … |

**Type de graphique choisi et justification :** …

**Requête SQL principale du tableau de bord (à coller) :**

```sql
…
```

---

## Étape 7 : Profil et paramètres

- [ ] Modification du nom et de l'e-mail
- [ ] Changement de mot de passe avec saisie de l'ancien
- [ ] Aucun champ « rôle » accepté dans une requête de profil
- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** …

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [ ] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** …

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Claude (Claude Code) | Coder les produits et catégories et remplir le suivi | Test par script sur une copie du projet : droits (403), 404, saisie invalide, double envoi, création et modification | … |
| 2 | Claude (Claude Code) | Coder les commandes et leurs lignes et remplir le suivi | Test par script sur une copie du projet : total, prix figé, statuts, droits entre deux utilisateurs, saisie invalide | … |
| 3 | Claude (Claude Code) | Coder le tri, la recherche et les filtres et remplir le suivi | Test par script des filtres et cas limites, mesure avec 100 000 lignes, essai de la recherche dans Chrome sans fenêtre | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
