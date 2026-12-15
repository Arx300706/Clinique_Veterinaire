# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | mioraduroc |
| ETU 1 (numéro étudiant du membre 1) | 4231 |
| Membre 2 (nom, prénom) | Arx300706 |
| ETU 2 (numéro étudiant du membre 2) | 4196 |
| Contexte choisi (gargote, papeterie, autre) | autre (clinique vétérinaire) |
| Nom du projet | Clinique Vétérinaire |
| Adresse du dépôt Git | https://github.com/Arx300706/Clinique_Veterinaire |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** la connexion n'a pas de limite de tentatives (seul le mot de passe oublié en a une) ; les dates sont enregistrées en UTC alors que les ventes se font à l'heure de Madagascar ; l'envoi d'e-mail est simulé (`app/log/mails.log`) ; l'interface n'a pas encore été essayée sur un vrai téléphone.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 15/12/26 |
| 2 | Alertes du tableau de bord | Terminé | 15/12/26 |
| 3 | Préférences de l'utilisateur | Terminé | 15/12/26 |
| 4 | Gestion de la perte de connexion | Terminé | 15/12/26 |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 15/12/26 | ETU 2 |
| Restauration d'un élément | [x] | 15/12/26 | ETU 1 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 15/12/26 | ETU 2 |
| Restauration et suppression définitive écrites dans le journal | [x] | 15/12/26 | ETU 1 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 15/12/26 | … |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Supprimer un client ou un produit ne supprime jamais ses commandes ni leurs lignes : elles restent en place. Restaurer un client ou un produit ne restaure donc rien d'autre, et ne pose aucun problème. Une commande, elle, ne peut être restaurée que si son client n'est pas dans la corbeille : sinon elle réapparaîtrait avec un client introuvable dans les listes. L'écran affiche alors « restaurez-le d'abord » à la place du bouton, et un envoi forcé à la main est refusé côté serveur.

Pour la suppression définitive, la règle existante est gardée : un client ayant encore une commande (même supprimée), un produit présent dans une ligne de commande et une commande ayant un historique de statuts ne peuvent pas être effacés, afin de conserver l'historique.

Contrôlé le 15/12/26 sur une copie à base recréée : accès à la corbeille (visiteur renvoyé vers la connexion, utilisateur `403`), suppression puis restauration d'une commande, restauration d'une commande refusée tant que son client est dans la corbeille puis acceptée après la restauration du client, restauration sans jeton refusée, suppression définitive refusée au gestionnaire (`403`) et à l'administrateur pour un client ayant des commandes, acceptée pour un produit jamais commandé, et chaque action écrite dans le journal.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. Une suppression définitive est irréversible : la faire seul, sans que personne la voie, risque de faire disparaître une donnée dont la clinique a encore besoin. Beaucoup d'éléments ne pourraient de toute façon pas être effacés (clients avec commandes, commandes avec historique). Mieux vaut que l'administrateur décide élément par élément, avec une page de confirmation, et que l'action soit écrite dans le journal. Un vidage automatique pourrait être envisagé plus tard, mais seulement avec un délai long, un rappel avant effacement et une trace dans le journal.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 15/12/26 | … |
| Alerte de commandes en retard | [x] | 15/12/26 | … |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 15/12/26 | … |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 15/12/26 | … |
| Calcul des alertes réalisé côté base de données | [x] | 15/12/26 | … |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : valeur fixe de 15 unités, inclus (`ProductModel::SEUIL_STOCK_BAS`). Un produit est en alerte à 15 unités ou moins, y compris à 0. Les actes (consultation, détartrage) n'ont pas de stock (`NULL`) et ne sont jamais comptés, tout comme les produits dans la corbeille. Une valeur unique évite d'ajouter une colonne, une migration et un champ de formulaire ; elle est facile à changer à un seul endroit. Limite connue : un seuil par produit serait plus fin, car 15 flacons de vaccin et 15 sacs de croquettes ne se consomment pas au même rythme.
- Critère d'une commande en retard : une commande non supprimée, au statut « en cours » ou « validée » (donc ni payée ni annulée), dont la date de création date de plus de 7 jours (`OrderModel::JOURS_RETARD`). Une commande payée ou annulée est terminée et ne peut pas être « en retard ». Les 7 jours sont un choix du binôme, à confirmer avec le contexte de la clinique. Les dates sont en UTC (point déjà connu de la partie 1) : l'écart de 3 heures avec Madagascar peut décaler l'alerte au plus de quelques heures.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
-- Nombre de produits en alerte (le nombre affiché sur le tableau de bord)
SELECT COUNT(*) FROM products p
WHERE p.deleted_at IS NULL
  AND p.stock IS NOT NULL AND p.stock <= 15;

-- Les cinq produits les plus bas, affichés dans l'alerte
SELECT p.id_product, p.nom, p.prix, p.stock, c.nom AS categorie
FROM products p JOIN categories c ON c.id_category = p.id_categorie
WHERE p.deleted_at IS NULL
  AND p.stock IS NOT NULL AND p.stock <= 15
ORDER BY p.stock ASC, p.id_product ASC
LIMIT 5;
```

La condition de commande en retard est écrite de la même façon, dans la base : `o.statut IN ('en_cours', 'validee') AND o.date < datetime('now', '-7 days')`.

**Cohérence entre l'alerte et la liste :** le tableau de bord et les listes (`/products?stock_bas=1`, `/orders?retard=1`) utilisent les mêmes conditions SQL, écrites une seule fois dans `ProductModel` et `OrderModel`. Le nombre de l'alerte et le nombre de lignes de la liste ne peuvent donc pas différer.

**Contrôle du 15/12/26** (lancé par l'IA sur une copie à base recréée) : seuil testé à 15 (alerte), 16 (pas d'alerte), 0 (alerte), stock vide (pas d'alerte) et produit supprimé (pas d'alerte) ; commande en retard testée selon le statut (payée, annulée : non), l'ancienneté (6 jours : non, 8 jours : oui) et la corbeille (non) ; message « Aucune alerte » quand rien ne se déclenche ; tableau de bord refusé à un simple utilisateur (`403`) ; paramètres d'adresse inventés (`stock_bas=abc`, tableaux, injection SQL, page 999) sans erreur. Contrastes calculés : texte sur fond d'alerte 12,9:1 et lien sur fond d'alerte 5,3:1 (minimum de 4,5:1 pour du texte, WCAG 2.1, critère 1.4.3).

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 15/12/26 | ETU 2 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 15/12/26 | ETU 2 |
| Activation et désactivation des notifications | [x] | 15/12/26 | ETU 2 |
| Préférences enregistrées côté serveur | [x] | 15/12/26 | ETU 2 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 15/12/26 | ETU 2 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Un fichier de langue par langue dans `app/lang/` (`fr.php` et `en.php`), chacun renvoyant un tableau « clé => texte », et une petite classe `Lang` (`app/utils/Lang.php`) : `Lang::t('menu.accueil')` donne le texte dans la langue de la personne connectée, avec des paramètres du type `{n}` pour les nombres et les noms. Les pages n'écrivent plus le texte à la main : elles appellent une clé.

Pourquoi des fichiers PHP plutôt qu'un tableau dans la base ou du texte écrit dans les vues : ajouter une langue revient à ajouter un fichier, sans toucher aux pages ; le texte reste hors de la base (rien à migrer, pas de requête en plus) ; une clé absente d'une langue retombe sur le français, puis sur la clé elle-même, donc une traduction oubliée n'efface jamais un texte. Les noms de fichier viennent d'une liste fixe dans le code (`Lang::LANGUES`), jamais d'une saisie.

Préférences : table `user_preferences` (une ligne par compte, clé étrangère vers `users`, `ON DELETE CASCADE`, contraintes `CHECK` sur la langue et les notifications). Sans ligne, les valeurs par défaut s'appliquent (français, notifications activées) : les comptes existants n'ont donc rien à migrer. Les préférences sont lues dans la même requête que le compte (`LEFT JOIN`), donc sans requête en plus par page, et elles suivent le compte, pas le navigateur.

Les notifications : un e-mail (simulé, `app/log/mails.log`) est envoyé à l'auteur d'une commande quand quelqu'un d'autre en change le statut, dans la langue de l'auteur, seulement si les notifications sont activées et si son adresse est vérifiée. Les e-mails de sécurité (vérification de l'adresse, mot de passe oublié) sont toujours envoyés, quel que soit ce réglage.

**Limites connues :** seuls le menu, le pied de page, les libellés des messages, la page de profil et le tableau de bord sont traduits ; les autres pages (clients, produits, commandes, formulaires, messages de validation) restent en français. Un visiteur non connecté voit le français, puisque la langue est liée au compte. Contrôlé le 15/12/26 par l'IA sur une copie : mise à jour d'une base existante par script, passage à l'anglais, même langue depuis un second navigateur après déconnexion, langues inventées ou tableaux refusés sans rien modifier, jeton obligatoire, rôle non modifiable par ce formulaire, contrainte de la base, tableau de bord en anglais, e-mail de notification en anglais et en français, aucune notification si elles sont désactivées, si l'adresse n'est pas vérifiée ou si l'acteur est l'auteur.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 15/12/26 | ETU 1 |
| Saisie du formulaire conservée après l'échec | [x] | 15/12/26 | ETU 1 |
| Bouton pour réessayer | [x] | 15/12/26 | ETU 1 |
| Détection de l'état en ligne ou hors ligne | [x] | 15/12/26 | ETU 1 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 15/12/26 | ETU 1 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Principe : les formulaires (envois en POST) partent avec `fetch` au lieu de recharger la page (`public/js/app.js`). Si l'envoi échoue, la page n'est pas remplacée par la page d'erreur du navigateur : la saisie reste en place, un message (`role="alert"`) explique la cause et un bouton « Réessayer » renvoie le formulaire. Si l'envoi aboutit, la réponse du serveur remplace la page, comme une navigation normale (message de succès compris). Le bandeau d'état en bas de l'écran suit les événements `offline` et `online` du navigateur. Sans JavaScript, les formulaires partent normalement. Les textes sont dans les fichiers de langue (français et anglais).

Test réalisé le 15/12/26 par l'IA, dans un vrai Chrome piloté par le protocole DevTools (le même mécanisme que les outils du navigateur), sur une copie à base recréée. À refaire à la main : onglet Réseau des outils du navigateur (F12), réglage « Hors connexion » (Offline), puis remplir « Nouveau client » et envoyer.

| Situation simulée | Résultat constaté |
|---|---|
| Réseau coupé avant l'envoi (mode hors ligne) | Bandeau « hors ligne » ; envoi refusé avec un message clair ; saisie conservée ; bouton d'envoi de nouveau utilisable ; rien créé en base. |
| Réseau rétabli puis « Réessayer » | Bandeau « Connexion rétablie » ; client créé une seule fois, fiche affichée avec le message de succès. |
| Serveur arrêté (réseau « en ligne ») | Message « le serveur est injoignable », saisie conservée ; après redémarrage du serveur, « Réessayer » crée le client une seule fois. |
| Réponse perdue : le serveur enregistre mais le navigateur ne reçoit rien (connexion coupée après l'envoi) | Le navigateur signale un échec alors que la ligne existe déjà ; « Réessayer » est refusé par le serveur (« Ce formulaire a déjà été envoyé… Vérifiez la liste ») ; toujours une seule ligne. |
| Interface en anglais | Message et bouton affichés en anglais (« You are offline… », « Try again »). |
| Parcours normaux avec le nouveau mode d'envoi | Connexion, création d'un client, commande à plusieurs lignes (champs répétés), erreurs de validation du serveur, « Ajouter une ligne » et recherche en direct encore actives après le remplacement de la page, déconnexion, retour arrière : 30 contrôles réussis au total. |

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Quand la connexion coupe après l'envoi, le serveur a peut-être déjà enregistré la ligne alors que le navigateur n'a reçu aucune réponse : la personne croit que ça a échoué, réessaie, et la ligne est créée deux fois.
Pour l'éviter, chaque formulaire contient un jeton qui ne sert qu'une fois (`Session::consommerJeton`) : si le premier envoi était arrivé, le serveur refuse le second et demande de vérifier la liste ; s'il n'était pas arrivé, le jeton est encore valable et le second envoi réussit.
Le bouton d'envoi est aussi désactivé pendant un envoi pour éviter le double clic.

**Limites connues :** délai d'attente fixé à 20 secondes (au-delà, l'envoi est considéré comme échoué, avec un message qui invite à vérifier la liste) ; le bandeau d'état repose sur ce que le navigateur sait de son réseau (`navigator.onLine`) : un Wi-Fi connecté mais sans accès à Internet est détecté seulement à l'échec de l'envoi ; la barre de débogage Tracy (mode développement) n'est pas rechargée après un envoi ; pas de file d'attente hors ligne : rien n'est envoyé automatiquement au retour du réseau, la personne doit cliquer sur « Réessayer ».

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

…

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Constats des vérifications (faites sur une copie propre du dépôt, le 15/12/26) :**

- **Secrets :** `config.php`, `.env`, `*.sqlite` et `app/log/*` sont dans `.gitignore` et n'apparaissent dans aucun commit (`git log --all`). La recherche de motifs `password/secret/api_key/smtp` dans les fichiers suivis et dans l'historique ne trouve que des valeurs d'exemple (`config_sample.php`) et le mot de passe de démonstration `password123`, public et documenté. Aucun envoi réel d'e-mail, donc aucun identifiant de messagerie.
- **Droits :** chaque route a été appelée avec 4 profils (visiteur, utilisateur, gestionnaire, administrateur). Visiteur : redirection vers la connexion partout. Utilisateur : 403 sur le tableau de bord, la corbeille, le journal, la gestion des rôles, la création/modification/suppression de produits et la suppression de clients. Gestionnaire : 200 sur la corbeille et le tableau de bord, 403 sur le journal, les rôles et la suppression définitive. Administrateur : accès à tout. Les POST sans jeton sont refusés (403 ou redirection). Les droits qui dépendent de l'état de la commande donnent bien 403 pour une commande payée (annulation et suppression) et pour une commande validée (suppression), et 200 pour une commande en cours.
- **Base :** `php database/init.php --yes` sur une copie sans base : aucune erreur, 3 utilisateurs, 8 produits, 4 commandes, `PRAGMA foreign_key_check` sans violation.
- **Non fait :** relecture sur téléphone par le binôme (à faire à la main) ; tests automatisés conservés dans le dépôt (seul `tests/email_verification_test.php` existe).

**Faiblesses connues du projet, expliquées honnêtement :** envoi d'e-mails seulement simulé (`app/log/mails.log`) ; traduction anglaise limitée au menu, au profil, au tableau de bord et aux e-mails ; perte de connexion testée avec Chrome seulement (pas sur un vrai téléphone, pas sans JavaScript) ; cookie de session sans l'option `Secure` (HTTP en local) ; comptes de démonstration au mot de passe public ; base SQLite unique sans sauvegarde automatique ; peu de tests automatisés conservés. Détail dans le `README`, section « Fonctions non terminées et limites connues ».

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Constats du jalon (vérifiés le 15/12/26 sur une copie propre de `dev`) :**

- **Dépôt Git : non coché.** L'arbre de travail est propre, mais l'historique n'est pas encore lisible partout : certains messages sont vagues (« etape 3 ok ! », « fichier avancement », « Etapes 5 »), les auteurs apparaissent sous plusieurs identités (`Miora`, `mioraduroc`, `mioraduro`, `Your Name <you@example.com>` pour les 10 premiers commits) et la branche `main` est en retard sur `dev` (25 commits non fusionnés au 15/12/26). À faire : fusionner `dev` dans `main` par une pull request et fixer `user.name` / `user.email` dans chaque dépôt local.
- **README :** installation, lancement, fonctions, comptes de démonstration, migrations et limites connues sont présents et correspondent au code (vérifié en recréant la base).
- **`schema.sql` et `seed.sql` :** `php database/init.php --yes` sur une copie sans base crée toutes les tables, y compris `user_preferences`, `email_verifications` et `order_status_history`, sans erreur (3 utilisateurs, 8 produits, 4 commandes, aucune violation de clé étrangère).
- **Note de recherche :** rédigée dans [docs/NOTE-DE-RECHERCHE.md](../docs/NOTE-DE-RECHERCHE.md) : justification de chaque outil, authentification, données envoyées, suppression, jetons, perte de connexion, points ouverts et 17 sources (documentations officielles, OWASP, MDN, W3C ; adresses vérifiées le 15/12/26). Le contenu décrit le code réel du dépôt, mais les sources n'ont été vérifiées que pour leur accessibilité : chaque membre doit les lire et savoir expliquer chaque section avant la démonstration.

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Résultat du scénario :** rejoué de bout en bout par l'IA sur une copie propre, base recréée, sans erreur. Détails : lien de réinitialisation suivi, nouveau mot de passe accepté, réutilisation du lien refusée (410) ; inscription, accès aux données bloqué puis ouvert après vérification ; commande 4 passée de « en cours » à « validée » avec une ligne d'historique ; produit supprimé, présent dans la corbeille (`/trash/products/4/restore`), restauré ; alerte « stock bas » avec lien `/products?stock_bas=1` ; langue anglaise conservée après déconnexion et reconnexion ; journal avec `product.soft_delete`, `product.restored` et les connexions ; 30 contrôles dans un vrai Chrome piloté (réseau coupé, serveur arrêté, réponse perdue : 23 + 7, tous réussis). Les membres du binôme doivent encore le rejouer à la main avant la démonstration, chacun sur au moins quatre des huit points.

**Adresse du dernier commit :** `6799f2e` sur la branche `dev` (<https://github.com/Arx300706/Clinique_Veterinaire/commit/6799f2e>) : à remplacer par le dernier commit réel après la fusion de ce suivi.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Niveau 3, partie 2, étape 1 | Claude Code | Vérifier la corbeille existante, ajouter la règle de restauration d'une commande et remplir le suivi | Tests lancés par l'IA sur une copie à base recréée (accès par rôle, restauration, règle des données liées, jetons, suppression définitive, journal) | Aucune par le binôme à ce stade : à rejouer par les deux membres |
| Niveau 3, partie 2, étape 2 | Claude Code | Réaliser les alertes de stock bas et de commandes en retard, avec liens vers les listes filtrées, et remplir le suivi | Tests lancés par l'IA sur une copie à base recréée (seuils, statuts, corbeille, droits, paramètres invalides, cohérence avec les listes) et rendu vérifié dans Chrome | Aucune par le binôme à ce stade : à rejouer par les deux membres |
| Niveau 3, partie 2, étape 3 | Claude Code | Réaliser les préférences (table, langue en deux langues, notifications) et remplir le suivi | Tests lancés par l'IA sur une copie à base migrée (valeurs piégées, persistance entre navigateurs, notifications, contraintes) et rendu vérifié dans Chrome | Aucune par le binôme à ce stade : à rejouer par les deux membres |
| Niveau 3, partie 2, étape 4 | Claude Code | Gérer la perte de connexion (message, saisie conservée, réessayer, état en ligne, pas de doublon) et remplir le suivi | Tests lancés par l'IA dans un vrai Chrome piloté (réseau coupé, serveur arrêté, réponse perdue, parcours normaux, deux langues) sur une copie à base recréée | Aucune par le binôme à ce stade : à rejouer par les deux membres avec les outils du navigateur |
| Niveau 3, partie 2, étape 5 | Claude Code | Contrôle qualité final : secrets, droits de chaque route, base recréée, liste des limites dans le `README` | Appel de chaque route avec 4 profils sur une copie propre, recherche de motifs de secrets dans les fichiers suivis et dans tout l'historique, `init.php` puis `foreign_key_check` | Aucune par le binôme à ce stade : à rejouer, relecture sur téléphone à faire à la main |
| Niveau 3, partie 2, étape 6 | Claude Code | Rejouer le scénario de démonstration et remplir le jalon, le journal, la répartition et le bilan | Scénario rejoué sur une copie propre (8 points) et 30 contrôles dans Chrome piloté ; état du dépôt lu avec `git log` | Le bilan et la notion expliquée sont à réécrire avec les mots du binôme |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Lors de l'étape 4, les premiers tests dans Chrome affichaient 6 échecs. Le test cherchait le bouton « Réessayer » avec `document.querySelector('[data-reessayer]')`, mais la balise `<script>` portait déjà un attribut de ce nom (le texte du bouton) : le test tombait sur la mauvaise balise. Le défaut venait du choix du nom d'attribut et pas du test seul. L'IA a renommé l'attribut du bouton en `data-action="reessayer"` et relancé : 23 contrôles réussis sur 23. Dans le même esprit, un contrôle de contraste annonçait 13,1 et 5,2 alors que le calcul donne 12,9 et 5,3 : le chiffre a été corrigé après recalcul. Ces erreurs ont été repérées parce que les résultats ont été rejoués et recalculés, et non pris tels quels.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 15/12/26 | à compléter | Étapes 1 à 6 de la partie 2 : corbeille et règle de restauration, alertes, préférences et langue, perte de connexion, contrôle qualité, jalon (code et tests faits avec l'IA, mises en dépôt par les deux membres) | Relecture sur téléphone, relecture de la note de recherche, fusion de `dev` dans `main`, rejeu à la main du scénario, réécriture du bilan avec les mots du binôme | Identité Git à vérifier avant chaque commit ; une pull request oubliée sans `git push` ; commits répartis sous plusieurs noms |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Mise en dépôt des étapes 1 à 4 (corbeille, alertes, préférences, perte de connexion) : commits et pull requests #25 à #28, d'après l'historique Git. |
| Membre 2 (ETU 2) | Étape 5 (contrôle qualité, section « Fonctions non terminées et limites connues » du `README`) : commit `6799f2e`. Étape 6 (jalon et bilan) : à mettre en dépôt. |

Le travail n'est pas réparti à parts égales : le code et les tests de cette partie ont été produits avec l'IA, et l'historique Git montre surtout qui a mis les fichiers en dépôt. Pour que les deux membres sachent présenter l'ensemble, chacun doit relire le code des étapes qu'il n'a pas commitées, rejouer à la main au moins quatre points du scénario de l'étape 6 et savoir expliquer en démonstration comment fonctionnent la corbeille, les alertes, les préférences et la perte de connexion.

---

## Bilan final du projet

**Points réussis :** une application complète de gestion de clinique (clients, produits, commandes avec historique des statuts, tableau de bord avec alertes) ; trois rôles avec contrôle des droits sur chaque route ; mot de passe oublié et vérification de l'e-mail avec jetons hachés à usage unique ; journal d'audit ; suppression logique avec corbeille ; préférences en deux langues ; gestion de la perte de connexion sans doublon. Les contrôles ont été faits sur des copies propres, jamais sur la vraie base.

**Difficultés principales du projet :** le travail en binôme avec Git (pull requests fusionnées dans la mauvaise branche, identités d'auteur différentes, oubli de `git push`) ; garantir qu'un formulaire envoyé deux fois ne crée pas de doublon ; faire cohabiter la vérification de l'e-mail, les rôles et les préférences sans casser les parcours existants ; tester la perte de connexion, qui demande un vrai navigateur.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** à rédiger par le binôme avec ses propres mots. Pistes tirées du projet : une route associe une adresse et une méthode (GET ou POST) à un contrôleur, et un middleware vérifie la connexion et le rôle avant lui ; les données d'un formulaire arrivent dans la requête et ne sont jamais crues sans contrôle (jeton CSRF, liste de valeurs autorisées) ; les requêtes SQL préparées empêchent l'injection ; la suppression logique (`deleted_at`) permet la corbeille.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** à compléter par le binôme. Constat de cette partie : chaque résultat de l'IA a été contrôlé par des tests sur une copie de la base, et deux erreurs de l'IA (nom d'attribut ambigu, chiffres de contraste) ont été repérées de cette façon. Reste à faire : comprendre et expliquer soi-même le code produit, ce que le journal de séance ne montre pas encore.

**Points à reprendre avec l'enseignant :** la note de recherche (rédigée à partir du code, à relire et à compléter par le binôme) ; la fusion de `dev` dans `main` et l'historique Git à nettoyer ; le test sur un vrai téléphone ; l'envoi réel d'e-mails (aujourd'hui simulé) ; la traduction complète de l'interface ; le cookie de session sans l'option `Secure` ; les tests automatisés à conserver dans le dépôt.
