# Note de recherche : Clinique Vétérinaire

Projet de gestion d'une clinique vétérinaire (clients, produits et soins, commandes), réalisé en binôme avec FlightPHP et SQLite. Cette note explique les choix techniques et les décisions de sécurité, avec les sources qui les appuient et les points qui restent ouverts.

> **À relire par le binôme.** Les décisions décrites ici sont celles du code du dépôt (fichiers cités). Les sources sont des documentations officielles dont l'adresse a répondu le 15/12/26 ; chaque membre doit les lire avant de présenter la note et corriger toute phrase qu'il ne peut pas expliquer.

## 1. Choix des outils

| Outil | Pourquoi ce choix | Limite connue |
|---|---|---|
| **FlightPHP 3** | Petit framework : routes, middlewares et vues se comprennent en quelques fichiers (`app/config/routes.php`). Convient à un projet d'apprentissage où l'on doit pouvoir expliquer le chemin d'une requête. | Moins d'outils intégrés qu'un grand framework (pas de gestion de formulaires ni de migrations : on écrit des scripts SQL à la main). |
| **SQLite** | Un seul fichier, aucun serveur à installer, créé par `php database/init.php`. Chaque membre a sa propre base. | Peu adapté à beaucoup d'écritures simultanées ; les clés étrangères doivent être activées à chaque connexion (`PRAGMA foreign_keys = ON`, dans `app/config/services.php`). |
| **PDO** | Requêtes préparées : les valeurs saisies ne sont jamais collées dans le texte SQL, ce qui empêche l'injection SQL. | Il faut penser à lier chaque valeur ; les noms de colonnes de tri ne peuvent pas être liés et sont donc filtrés par une liste autorisée. |
| **Composer** | Installe les dépendances (`vendor/`) de la même façon chez les deux membres ; `composer.lock` fige les versions. | `vendor/` n'est pas versionné : il faut lancer `composer install`. |
| **Tracy** | Affiche les erreurs en développement (`APP_DEBUG=1`), les écrit dans `app/log/` sinon. | Ne doit jamais être activé en production (détails techniques visibles). |

## 2. Authentification et autorisation

- **Mots de passe :** stockés avec `password_hash` (algorithme de PHP, sel inclus), vérifiés avec `password_verify`. Jamais en clair.
- **Session :** cookie `HttpOnly` et `SameSite=Lax`, mode strict (`app/utils/Session.php`). Le cookie n'a pas l'option `Secure`, car le projet tourne en HTTP sur `localhost` : à ajouter avec HTTPS.
- **Authentification et autorisation sont deux questions différentes :** « qui es-tu ? » (`AuthMiddleware`) et « as-tu le droit ? » (`RoleMiddleware`, plus des règles dans les contrôleurs pour ce qui dépend de la donnée, comme l'auteur ou le statut d'une commande).
- **Où vérifier :** côté serveur, sur chaque route. Masquer un bouton dans le menu ne protège rien : un utilisateur peut taper l'adresse. C'est pourquoi la matrice de droits a été testée route par route (suivi de la partie 2, étape 5).
- **Rôles hiérarchiques** (utilisateur < gestionnaire < administrateur) plutôt qu'un droit par action : plus simple à vérifier et à expliquer. Détail et décisions dans [ROLES-ET-DROITS.md](ROLES-ET-DROITS.md).
- **Inscription publique = rôle utilisateur seulement.** Sinon n'importe qui pourrait s'inscrire administrateur.

## 3. Données envoyées par l'utilisateur

- **Validation côté serveur** (le navigateur peut être contourné) ; les attributs HTML (`required`, `maxlength`) ne servent qu'au confort.
- **Injection SQL :** requêtes préparées partout ; test fait avec `' OR 1=1 --` dans la recherche et `DROP TABLE` dans le tri : aucune donnée perdue.
- **XSS (script injecté dans une page) :** toute valeur affichée est échappée ; test fait avec `<script>alert(1)</script>` comme nom de client : la page affiche le texte et n'exécute rien. En plus, `SecurityHeadersMiddleware` envoie une politique `Content-Security-Policy` avec un nonce.
- **CSRF (formulaire envoyé à l'insu de l'utilisateur) :** chaque formulaire porte un jeton à usage unique ; les actions qui modifient les données passent en POST, jamais en GET.
- **Double envoi :** le jeton à usage unique fait aussi office de protection contre le doublon : un deuxième envoi du même formulaire est refusé avec un message.

## 4. Listes, détail, suppression

- **Listes :** tri, filtre et recherche faits par SQL, pas en chargeant toute la table ; paramètres invalides ramenés à une valeur par défaut.
- **Détail :** une requête avec jointure plutôt qu'une requête par ligne (problème « N+1 ») ; un identifiant inexistant ou non numérique donne une page 404 claire.
- **Suppression logique** (colonne `deleted_at`) plutôt que définitive : l'historique des commandes reste cohérent, la corbeille permet de restaurer, et seule la suppression définitive (administrateur) efface vraiment. Règle : une commande ne se restaure pas tant que son client est dans la corbeille.
- **Donnée liée :** une suppression définitive est refusée si d'autres données en dépendent (clés étrangères activées).

## 5. Comptes et sécurité des échanges (niveau 3)

- **Mot de passe oublié et vérification de l'e-mail :** jetons aléatoires, stockés **hachés** (SHA-256) pour qu'une fuite de la base ne donne pas de lien valable ; usage unique ; durée limitée (30 minutes et 24 heures) ; réponse identique que l'adresse existe ou non, pour ne pas révéler les comptes ; nombre de demandes limité par adresse et par IP.
- **E-mails simulés :** écrits dans `app/log/mails.log`, aucun serveur de messagerie. Limite assumée.
- **Journal d'audit :** connexions, suppressions, restaurations, changements de rôle, consultable par l'administrateur uniquement.
- **Préférences :** la langue est comparée à une liste autorisée (`fr`, `en`) et la base refuse toute autre valeur (`CHECK`). Les e-mails de sécurité sont envoyés quelles que soient les notifications choisies.

## 6. Retour à l'utilisateur et perte de connexion

- **États d'écran :** message de succès ou d'erreur après chaque action, page 403 et 404 lisibles, erreur serveur sans détail technique.
- **Perte de connexion :** le formulaire est envoyé avec `fetch` ; si le réseau échoue, la saisie reste à l'écran, un message explique ce qui s'est passé et un bouton « Réessayer » apparaît. Le serveur peut avoir enregistré sans que le navigateur reçoive la réponse : le deuxième essai est alors refusé par le jeton à usage unique, avec un message qui invite à vérifier la liste. Testé avec Chrome piloté (réseau coupé, serveur arrêté, réponse perdue).
- **Accessibilité :** contrastes des couleurs vérifiés par calcul ; messages d'erreur avec `role="alert"`.

## 7. Points ouverts

- Envoi réel d'e-mails (service de messagerie, configuration, secrets hors dépôt).
- Traduction complète de l'interface (aujourd'hui : menu, profil, tableau de bord, e-mails de notification).
- Cookie de session `Secure` et HTTPS en production.
- Limitation des tentatives de **connexion** (seul le mot de passe oublié est limité).
- Test sur un vrai téléphone et sans JavaScript.
- Tests automatisés conservés dans le dépôt (un seul script aujourd'hui).
- L'inscription publique doit-elle être validée par un administrateur ? (choix actuel : ouverte, rôle utilisateur).

## 8. Sources

Adresses ayant répondu (code HTTP 200) le 15/12/26.

**Outils**
- FlightPHP, documentation : <https://docs.flightphp.com/>
- SQLite, clés étrangères : <https://www.sqlite.org/foreignkeys.html>
- PHP, extension PDO : <https://www.php.net/manual/en/book.pdo.php>
- PHP, `password_hash` : <https://www.php.net/manual/en/function.password-hash.php>
- Composer, documentation : <https://getcomposer.org/doc/>
- Tracy, débogueur : <https://tracy.nette.org/en/>

**Sécurité (OWASP)**
- Prévention de l'injection SQL : <https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html>
- Prévention du CSRF : <https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html>
- Gestion des sessions : <https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html>
- Autorisation : <https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html>
- Mot de passe oublié : <https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html>
- Attaques XSS : <https://owasp.org/www-community/attacks/xss/>

**Web et accessibilité (MDN, W3C)**
- Content Security Policy : <https://developer.mozilla.org/en-US/docs/Web/HTTP/CSP>
- Code 303 (redirection après un POST) : <https://developer.mozilla.org/en-US/docs/Web/HTTP/Status/303>
- Événement `online` / `offline` : <https://developer.mozilla.org/en-US/docs/Web/API/Window/online_event>
- Annuler une requête `fetch` (`AbortController`) : <https://developer.mozilla.org/en-US/docs/Web/API/AbortController>
- WCAG 2.1 (contrastes) : <https://www.w3.org/TR/WCAG21/>
