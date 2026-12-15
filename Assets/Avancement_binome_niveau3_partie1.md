# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** pas de limite sur les tentatives de connexion ; les dates sont enregistrées en UTC (une vente après minuit à Madagascar est comptée la veille) ; interface pas encore essayée sur un vrai téléphone ; test par une personne extérieure à faire.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 11/12/26 |
| 2 | Vérification de l'adresse e-mail | Terminé | 11/12/26 |
| 3 | Journal des actions sensibles | Terminé | 14/12/26 |
| 4 | Historique des changements de statut des commandes | Terminé | 15/12/26 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 15/12/26 |
| 6 | Jalon de la partie 1 | Terminé | 15/12/26 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/26 | ETU 2 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11/12/26 | ETU 2 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11/12/26 | ETU 2 |
| Page de saisie du nouveau mot de passe | [x] | 11/12/26 | ETU 2 |
| Jeton à usage unique, invalidé après emploi | [x] | 11/12/26 | ETU 2 |
| Message identique que le compte existe ou non | [x] | 11/12/26 | ETU 2 |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/26 | ETU 2 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 30 minutes. C'est assez pour ouvrir le message et saisir un nouveau mot de passe, et un lien oublié dans une boîte mail ou un journal ne reste pas utilisable longtemps.
- Jeton stocké en clair ou haché, avec la raison : haché (SHA-256). Le jeton ouvre le compte comme un mot de passe : une copie de la base ne donne aucun lien utilisable. Un hachage rapide suffit, car le jeton fait 32 octets aléatoires et ne peut pas être deviné.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : simulé. Le lien est écrit dans `app/log/mails.log` (ignoré par Git) : le projet tourne en local, sans serveur d'envoi ni mot de passe de messagerie à protéger. Le lien n'est jamais affiché à l'écran.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le lien suffit pour changer le mot de passe : toute personne qui le lit (boîte mail, historique du navigateur, journal) peut prendre le compte.
L'expiration limite la durée pendant laquelle un lien qui a fuité reste dangereux.
L'usage unique empêche de le rejouer après emploi pour changer à nouveau le mot de passe à la place du propriétaire.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11/12/26 | ETU 1 |
| Lien de vérification envoyé à l'inscription | [x] | 11/12/26 | ETU 1 |
| Renvoi possible du lien | [x] | 11/12/26 | ETU 1 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/26 | ETU 1 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/26 | ETU 1 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/26 | ETU 1 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Un compte non vérifié peut se connecter, voir et corriger son profil, renvoyer le lien et se déconnecter. Clients, produits, commandes, tableau de bord, corbeille et API sont bloqués (redirection vers `/verify-email`), car ils contiennent des données personnelles de clients : on ne les ouvre pas à une personne qui n'a pas prouvé que l'adresse est la sienne. Le contrôle est fait côté serveur et toute nouvelle page protégée est bloquée par défaut. Les comptes créés avant cette règle sont considérés comme vérifiés.

Lien : jeton aléatoire de 32 octets, haché (SHA-256), valable 24 heures, à usage unique, 3 envois par heure et par compte. L'envoi est simulé (`app/log/mails.log`).

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 14/12/26 | ETU 1 |
| Connexions échouées enregistrées | [x] | 14/12/26 | ETU 1 |
| Suppressions (logiques et définitives) enregistrées | [x] | 14/12/26 | ETU 1 |
| Changements de rôle enregistrés | [x] | 14/12/26 | ETU 1 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 14/12/26 | ETU 1 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 14/12/26 | ETU 1 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 14/12/26 | ETU 1 |

L’implémentation et une première vérification technique ont été faites le 14/12/26 avec Codex. Selon la consigne du projet, les cases des fonctions restent à cocher après essai, compréhension et démonstration par les deux membres du binôme.

**Liste des actions journalisées et justification de chacune :**


| Action | Raison de la journaliser |
|---|---|
| `auth.login_failed` (et `auth.login_succeeded`) | Repérer des tentatives d’accès anormales et retracer les connexions. Le mot de passe n’est jamais conservé. |
| `customer.soft_delete`, `product.soft_delete`, `order.soft_delete` | Garder une trace des suppressions logiques et identifier l’élément concerné. |
| `customer.permanent_delete`, `product.permanent_delete`, `order.permanent_delete` | Garder une trace des suppressions définitives depuis la corbeille. |
| `customer.restored`, `product.restored`, `order.restored` | Retracer les restaurations effectuées depuis la corbeille. |
| `user.role_changed` | Savoir qui a modifié les privilèges d’un compte et quels étaient l’ancien et le nouveau rôle. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 15/12/26 | ETU 1 |
| Enregistrement automatique à chaque changement de statut | [x] | 15/12/26 | ETU 1 |
| Affichage chronologique dans le détail d'une commande | [x] | 15/12/26 | ETU 1 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 15/12/26 | ETU 1 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| en_cours | validee | Auteur de la commande ou gestionnaire |
| en_cours | annulee | Gestionnaire |
| validee | payee | Gestionnaire |
| validee | annulee | Gestionnaire |
| payee ou annulee | aucun | Aucun changement ultérieur |

L’écriture automatique, les règles côté serveur et l’affichage chronologique sont implémentés. Les cases correspondantes restent à cocher après essai, compréhension et démonstration par les deux membres, conformément à la consigne générale.

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Conforme : lien rendu expiré en base, page `410` « ce lien n’est plus valable : il a expiré, a déjà été utilisé ou est incomplet », sans formulaire. Un envoi forcé à la main est aussi refusé (`410`) et l'ancien mot de passe reste valable. |
| Jeton de réinitialisation déjà utilisé | Refusé | Conforme : 1er usage accepté, puis le même lien en GET et un POST rejoué avec un autre mot de passe donnent `410`. Seul le mot de passe choisi au 1er usage fonctionne ; le pirate et l'ancien sont refusés (`401`). |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Conforme : même redirection (`303`) et contenu de page identique octet pour octet (815 octets). Seule différence, invisible à l'écran : aucun e-mail n'est écrit pour l'adresse inconnue. |
| Plusieurs demandes rapprochées | Limite appliquée | Conforme : 5 demandes pour la même adresse, 3 e-mails envoyés (maximum 3 par heure) ; 12 adresses depuis la même IP, 10 envois (maximum 10). La réponse affichée reste la même au-delà de la limite. |
| Accès au journal avec un compte non administrateur | Refus (403) | Conforme : utilisateur et gestionnaire reçoivent `403` sur `/admin/journal` ; visiteur renvoyé vers `/login` ; administrateur `200`. Un gestionnaire reçoit aussi `403` sur `/admin/users` et sur le changement de rôle (le rôle du compte visé est resté inchangé). |
| Changement de statut non autorisé par un utilisateur | Refus | Conforme : `403` et statut inchangé en base pour une commande d'un autre, un saut `en_cours`→`payee`, un retour `payee`→`validee`, une annulation et `validee`→`payee` sur sa propre commande. Le changement autorisé (`en_cours`→`validee`, par l'auteur) passe (`303`) et crée une ligne d'historique. |

**Autres tests réalisés :**

- Une commande payée ne peut plus changer, même par l'administrateur (`403` vers `en_cours` et vers `annulee`).
- Après une réinitialisation réussie, l'ancien mot de passe est refusé.
- Vérification de l'e-mail (étape 2) : pages de l'application bloquées avant vérification, ancien lien refusé après un renvoi, lien à usage unique, lien expiré, limite de 3 envois par heure, ancienne adresse conservée jusqu'à la confirmation.

**Conditions des tests :** lancés le 15/12/26 par l'IA sur une copie du projet avec une base recréée par `php database/init.php` (la base de travail n'a pas été modifiée), avec `curl` et le serveur PHP intégré. Les deux membres doivent les rejouer à la main.

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Contrôle du 15/12/26** (lancé par l'IA sur une copie du dépôt, base recréée par `php database/init.php`) : la base se crée sans erreur (intégrité `ok`, clés étrangères actives), tous les fichiers PHP passent `php -l`, `php tests/email_verification_test.php` réussit, les tests de l'étape 5 donnent les mêmes résultats, et le parcours de démonstration fonctionne (inscription, vérification de l'e-mail, connexion, création avec erreur puis corrigée, modification, `403` pour un utilisateur, suppression confirmée par un gestionnaire, déconnexion, changement de rôle journalisé par l'administrateur). À rejouer à la main par les deux membres avant la démonstration.

**Démonstration conseillée (3 minutes) :** 1) mot de passe oublié : demander un lien, l'ouvrir depuis `app/log/mails.log` ; 2) s'inscrire, constater le blocage, ouvrir le lien de vérification ; 3) en administrateur, changer un rôle puis montrer la ligne dans `/admin/journal`.

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Niveau 3, étape 1 | Claude Code | Réaliser le mot de passe oublié (tables, pages, jeton, limite) et remplir le suivi | Tests automatiques lancés par l'IA sur une copie : message identique, jeton haché, expiration, usage unique, limites, connexion avec le nouveau mot de passe ; tests du niveau 2 rejoués | Aucune par le binôme à ce stade : code à relire et à essayer par les deux membres |
| Niveau 3, étape 2 | Claude Code | Réaliser la vérification de l'adresse e-mail et remplir le suivi | Tests lancés par l'IA sur une copie : pages bloquées, renvoi, ancien lien refusé, usage unique, expiration, limite, ancienne adresse conservée, mise à jour d'une base existante | mise à jour de la bases de données ( migration_password_reset_tables.sql) |
| Niveau 3, étape 3 | Codex | Corriger et terminer le journal d’audit : schéma, migration, enregistrement des actions, filtres, pagination, accès administrateur et gestion des rôles | tests HTTP sur copie : connexion échouée sans mot de passe dans l’audit, accès admin/403 gestionnaire, changement de rôle, suppression logique, restauration et suppression définitive ; `php -l` sur les fichiers PHP | Correction des noms de colonnes et de `NOW()` ; modèle et contrôleur d’audit ; page `/admin/journal`; journalisation des connexions et suppressions ; page admin des rôles ; restauration journalisée ; mise à jour de `schema.sql`, `seed.sql`, README et droits |
| Niveau 3, étape 4 | Codex | Aligner l’historique des statuts sur les valeurs réelles de la base, enregistrer chaque transition, appliquer les droits et afficher la chronologie | Relecture du code et comparaison avec les statuts de la base ; essai fonctionnel par les deux membres  | Règles `en_cours` → `validee` → `payee`, annulation `annulee`, écriture transactionnelle de l’historique, affichage dans le détail, mise à jour des règles, schéma, seed et indicateurs du tableau de bord |
| Niveau 3, étape 5 | Claude Code | Exécuter les six tests de sécurité et remplir le tableau | Tests lancés par l'IA sur une copie à base recréée ; résultats relevés (codes HTTP, état de la base, e-mails écrits) | Aucune par le binôme à ce stade : à rejouer par les deux membres |
| Niveau 3, étape 6 | Claude Code | Vérifier l'ensemble de la partie 1 (base, syntaxe, parcours, attaques courantes) et mettre à jour le jalon et le `TODO.md` | Tests lancés par l'IA sur une copie ; un test mal écrit par l'IA (champ `csrf` au lieu de `jeton`) a d'abord laissé croire à un défaut de journalisation, écarté en relisant le contrôleur | Aucune par le binôme à ce stade : à rejouer par les deux membres |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
|  11/12/26  | 1h | verification email  | correction confirmation  | lorsque l'on confirme , le profil n'est toujours pas vérifié |
|14/12/26|2h|Implémentation du journal d'audit|Tests et corrections|Problèmes de performance sur les grandes quantités de données|
|15/12/26|—|Implémentation de l’historique des statuts et alignement avec la base|Essais, compréhension et démonstration par les deux membres|Aucun blocage identifié|
---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Étape 2 (vérification de l'adresse e-mail), étape 3 (journal des actions), étape 4 (historique des statuts des commandes), étape 5 (tests de sécurité) et étape 6 (jalon, `TODO.md`) : mise en dépôt et suivi. |
| Membre 2 (ETU 2) | Étape 1 (mot de passe oublié) : page de demande, jeton haché avec expiration et usage unique, envoi simulé, limite des demandes. |

Le travail n'a pas été réparti à parts égales sur cette partie. Pour que les deux membres sachent présenter l'ensemble, chacun doit rejouer à la main les tests de l'étape 5 sur les fonctions qu'il n'a pas faites, et expliquer en démonstration le code de l'autre.

---

## Bilan de la partie 1

**Points réussis :** les trois fonctions de la partie 1 marchent et ont été contrôlées de bout en bout : mot de passe oublié (jeton haché, 30 minutes, usage unique, limites par adresse et par IP), vérification de l'e-mail (accès bloqué tant que l'adresse n'est pas confirmée, ancienne adresse gardée jusqu'à la confirmation) et journal des actions (lisible seulement par l'administrateur, sans mot de passe ni jeton). Les six tests de sécurité de l'étape 5 donnent le résultat attendu.

**Difficultés principales :** faire évoluer la base sans effacer les données de l'autre membre (il a fallu écrire des scripts de migration en plus de `schema.sql`) ; faire correspondre l'historique des statuts aux valeurs réellement utilisées dans la base ; relire du code généré par l'IA pour être sûrs de le comprendre. Un test écrit par l'IA a d'abord laissé croire à un défaut de journalisation : l'erreur venait du test (mauvais nom de champ), ce qu'on a vu en relisant le contrôleur.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** un lien envoyé par e-mail équivaut à un mot de passe. On ne garde donc en base que son empreinte (hachage), on le fait expirer et on ne le laisse servir qu'une fois. Il faut aussi répondre de la même façon que le compte existe ou non, pour qu'on ne puisse pas deviner qui a un compte, et limiter le nombre de demandes. Enfin, cacher un bouton ne protège pas : chaque droit est vérifié côté serveur.

**Points à reprendre avec l'enseignant :** la connexion n'a pas de limite de tentatives (seul le mot de passe oublié en a une) ; les dates sont enregistrées en UTC alors que les ventes se font à l'heure de Madagascar ; l'envoi d'e-mail est simulé dans `app/log/mails.log` ; l'interface n'a pas encore été essayée sur un vrai téléphone.
