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
| 4 | Cahier des charges lu et note de recherche commencée | À faire | 08/12/26 |
| 5 | Modèle de données et base SQLite | À faire | 07/12/26 |
| 6 | Première entité de bout en bout (clients) | À faire | 07/12/26 |
| 7 | Authentification et rôles | À faire | 07/12/26 |
| 8 | Maquettes et retours visuels | À faire | 07/12/26 |
| 9 | Jalon de fin de séance | À faire | 07/12/26 |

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
| Comment stocker un mot de passe en sécurité ? | Ne jamais le stocker en clair ni avec un hash rapide (MD5, SHA-1). On stocke un hash lent et salé : Argon2id en priorité, sinon bcrypt. En PHP : `password_hash()` à l'inscription (le sel est généré et inclus dans le résultat) et `password_verify()` à la connexion. | OWASP Password Storage Cheat Sheet : https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html ; PHP : https://www.php.net/manual/fr/function.password-hash.php |
| Session ou jeton : quelle différence ? | Session : l'état est gardé côté serveur, le navigateur ne porte qu'un identifiant dans un cookie ; on peut la révoquer tout de suite. Jeton (ex. JWT) : l'état est dans un jeton signé porté par le client, sans stockage serveur, mais difficile à révoquer avant expiration. Choix : session PHP, car l'application est rendue côté serveur et le rôle doit pouvoir changer immédiatement. | OWASP Session Management Cheat Sheet : https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html |
| Authentification et autorisation : quelle différence ? Où vérifier les droits ? | Authentification : prouver qui on est (connexion). Autorisation : vérifier ce que cette personne a le droit de faire. Les droits se vérifient toujours côté serveur, à chaque requête (middleware par route, et dans le contrôleur pour les conditions comme « ma commande »). Masquer un bouton ne protège rien. Défaut d'autorisation = faille n°1 de l'OWASP Top 10. | OWASP Authorization Cheat Sheet : https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html ; OWASP Top 10, A01 : https://owasp.org/Top10/A01_2021-Broken_Access_Control/ |
| Que désigne une route ? Comment traiter une adresse inexistante ? | Une route associe une méthode HTTP et un chemin (ex. `GET /customers/@id`) à une fonction qui produit la réponse. Pour une adresse sans route, on renvoie le code 404 avec une page claire ; pour un utilisateur connecté sans droit, un 403 ; non connecté, une redirection vers la connexion. Dans Flight : `$app->map('notFound', ...)`, déjà en place dans `app/config/routes.php`. | MDN, codes 403 et 404 : https://developer.mozilla.org/fr/docs/Web/HTTP/Status/404 ; documentation FlightPHP : https://docs.flightphp.com |

*Pistes restantes à traiter (pagination, N+1, validation, suppression logique, design…) : voir la liste dans `TODO.md`, phase 6.1.*

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

…

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [ ] | … | … |
| Pagination | [ ] | … | … |
| Détail | [ ] | … | … |
| Page 404 pour un identifiant inexistant | [ ] | … | … |
| Formulaire de création avec validation côté serveur | [ ] | … | … |
| Modification | [ ] | … | … |
| Suppression avec confirmation | [ ] | … | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | … |
| Connexion avec mot de passe haché | [ ] | … | … |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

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
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
