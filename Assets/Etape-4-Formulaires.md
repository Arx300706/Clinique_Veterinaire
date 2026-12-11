# Étape 4 — Formulaires complets

> Note de travail rédigée pour expliquer les choix faits et les vérifications effectuées. Date : 11/12/2026.

## Mon objectif

Je voulais que les formulaires donnent des erreurs faciles à comprendre, gardent la saisie utile quand une validation échoue, et ne permettent pas qu’un double clic ou le renvoi d’une ancienne requête crée deux fois la même donnée. Les contrôles du navigateur aident la personne, mais le serveur refait toujours les vérifications : une requête peut être envoyée sans utiliser le formulaire affiché.

## Comment un formulaire est traité

1. La vue affiche le formulaire, ses champs et un jeton caché créé par `Session::creerJeton()`.
2. À l’envoi, le contrôleur vérifie et consomme le jeton avec `Session::consommerJeton()`, puis lit les valeurs envoyées.
3. Le contrôleur valide chaque valeur côté serveur. Si une valeur est incorrecte, il répond avec le statut HTTP 422 et réaffiche le formulaire avec les données non sensibles et une erreur associée au champ.
4. Si tout est valide, le modèle enregistre les données avec PDO, puis le contrôleur redirige vers la page suivante.

Le modèle conserve les requêtes SQL et l’accès à la base ; le contrôleur décide si les données peuvent être enregistrées ; la vue présente le formulaire et les erreurs. Cette séparation évite de mettre du SQL dans les pages et facilite la compréhension des responsabilités.

## Pourquoi ces choix

- **Validation serveur :** `required`, `maxlength`, `min`, `type=email` et les autres attributs HTML sont pratiques, mais ils peuvent être contournés. Les contrôleurs vérifient donc aussi les valeurs reçues avant tout enregistrement.
- **Erreurs près du champ :** chaque message est affiché à côté de la donnée à corriger. Les attributs `aria-invalid` et `aria-describedby` relient le champ au message, notamment pour les lecteurs d’écran.
- **Saisie conservée :** après un refus, les champs sont remplis avec les valeurs envoyées pour éviter de tout retaper. Les mots de passe ne sont jamais réaffichés ; il faut les saisir à nouveau.
- **Anti double envoi :** le jeton de formulaire est aléatoire, valable une seule fois et consommé au premier POST. Un second envoi du même formulaire ne peut donc pas refaire l’action. Le JavaScript désactive aussi le bouton pendant l’envoi, mais cette aide visuelle ne remplace pas le contrôle serveur.
- **Réponses compréhensibles :** les erreurs de saisie sont des messages destinés à la personne, et non des détails SQL ou PHP.

## Formulaires concernés et règles

| Formulaire | Contrôles effectués par le serveur | Ce qui est montré ou conservé |
|---|---|---|
| Connexion (`/login`) | E-mail obligatoire, format valide, 254 caractères maximum ; mot de passe obligatoire ; vérification du mot de passe haché. Le message d’identifiants incorrects reste générique pour ne pas révéler si un compte existe. | L’e-mail reste rempli ; le mot de passe est effacé. Les erreurs sont associées aux champs. |
| Inscription (`/register`) | Nom obligatoire, 100 caractères maximum ; e-mail valide, 254 caractères maximum et unique ; mot de passe entre 8 caractères et 72 octets maximum ; confirmation identique. Le rôle du nouveau compte est attribué côté serveur. | Nom et e-mail conservés ; mots de passe effacés ; erreurs près des champs. |
| Création / modification d’un client | Nom et prénom obligatoires (100 caractères maximum) ; téléphone obligatoire et limité aux chiffres, espaces, points, tirets et `+` initial (7 à 20 caractères) ; e-mail facultatif, valide, unique et de 150 caractères maximum ; adresse facultative, 255 caractères maximum. | Les valeurs sont conservées et les erreurs sont affichées sous le champ correspondant. |
| Création / modification d’un produit ou soin | Nom obligatoire (150 caractères maximum) ; description facultative (500 maximum) ; prix obligatoire, positif ou nul avec au plus deux décimales ; stock vide ou entier positif/nul ; catégorie existante obligatoire. La base vérifie également ses contraintes, dont `prix >= 0` et `stock >= 0`. | Valeurs conservées ; chaque erreur est liée à son champ. L’écriture reste réservée au gestionnaire. |
| Création d’une commande | Client actif existant ; au moins une ligne avec un produit existant ; un même produit au plus une fois ; quantité entière comprise entre 1 et 9999. | Le client, les lignes et les quantités sont conservés. Une erreur de client, de produit ou de quantité apparaît à côté du champ concerné. |
| Modification des lignes d’une commande | Produits existants ou déjà présents dans cette commande ; pas de doublon ; quantités entières entre 1 et 9999. | Les lignes saisies restent présentes après une erreur. Les erreurs sont affichées sur la ligne correspondante. |
| Changement de statut, suppression ou annulation | Pas de donnée libre à valider dans la confirmation ; le serveur contrôle le rôle, la transition de statut autorisée et le jeton du formulaire. | Refus si l’action ou le jeton n’est pas autorisé. Les confirmations passent par POST pour effectuer l’action. |
| Déconnexion | Jeton CSRF stable vérifié côté serveur. | Pas de champ utilisateur à valider. |
| Recherche et filtres des listes | Les valeurs de filtre, dates et colonnes de tri sont lues et vérifiées par les contrôleurs avant d’être transmises au modèle. Ce ne sont pas des formulaires d’écriture. | Les filtres sont gardés dans l’adresse pour pouvoir rafraîchir ou partager la recherche. |

## Modifications de code effectuées

- Dans `AuthController`, la connexion vérifie maintenant côté serveur qu’un e-mail est renseigné, valide et ne dépasse pas 254 caractères ; le mot de passe doit être renseigné. Les erreurs sont passées à la vue. L’inscription impose aussi explicitement la limite d’e-mail de 254 caractères.
- Dans la vue de connexion, les erreurs de courriel et de mot de passe apparaissent sous les champs concernés. Le champ e-mail annonce la même limite de 254 caractères que le serveur.
- Dans la vue d’inscription, les limites côté navigateur correspondent aux règles serveur (nom 100, e-mail 254, mot de passe 8 à 72), les messages sont associés aux champs et les mots de passe restent volontairement vides après erreur.
- Dans `CustomerController`, l’e-mail du client est vérifié à 150 caractères, comme l’indique le formulaire.
- Dans `OrderController` et sa vue, les erreurs du client et des lignes sont maintenant repérées par champ/ligne. Les quantités et sélections sont conservées lorsque la commande est refusée.
- Les formulaires client, produit et commande possédaient déjà la validation serveur, le réaffichage des valeurs et les jetons à usage unique ; je les ai conservés et vérifiés au lieu de remplacer leur fonctionnement.

## Tests effectués et résultats

Les tests ont été envoyés à l’application locale par HTTP (`curl`) avec des sessions et des jetons de formulaire. Les données créées pour les essais étaient temporaires et ont été supprimées à la fin.

| Vérification | Essai | Résultat observé |
|---|---|---|
| Inscription avec saisie invalide | E-mail incorrect, mot de passe trop court et confirmation différente | HTTP 422 ; erreurs visibles près des champs ; nom conservé ; mot de passe non réaffiché. |
| Connexion sans contrôle navigateur | POST avec un e-mail mal formé | HTTP 422 et message d’e-mail invalide associé au champ. |
| Client avec e-mail trop long | POST avec une adresse de plus de 150 caractères | HTTP 422 ; erreur sous l’e-mail ; les autres valeurs de formulaire restent présentes. |
| Produit avec prix négatif | POST avec `prix=-1` | HTTP 422 ; erreur associée au prix ; nom et autres champs restent remplis. |
| Commande invalide | Client inexistant et quantité `0` | HTTP 422 ; erreurs associées au client et à la quantité ; la quantité `0` reste visible pour pouvoir la corriger. |
| Anti double envoi sur une création valide | Création d’un client temporaire, puis renvoi exact du même POST et du même jeton | Premier POST redirigé ; rejeu refusé ; vérification SQLite : une seule ligne créée. |
| Syntaxe PHP | `php -l` sur contrôleurs et vues concernés | Aucune erreur de syntaxe détectée. |

Ces essais vérifient les cas d’erreur et le rejet d’un rejeu ; ils ne remplacent pas un test manuel de chaque écran dans plusieurs navigateurs. La désactivation du bouton par JavaScript a été relue dans `public/js/app.js` ; le blocage du rejeu a, lui, été vérifié côté serveur et dans la base.

## Fichiers utiles pour relire le fonctionnement

- Routes et méthodes HTTP : `app/config/routes.php`.
- Connexion, inscription et leurs règles : `app/controllers/AuthController.php`.
- Création/modification des clients : `app/controllers/CustomerController.php`.
- Création/modification des produits : `app/controllers/ProductController.php`.
- Création/modification des commandes : `app/controllers/OrderController.php`.
- Cycle de vie des jetons : `app/utils/Session.php`.
- Exemples de vues avec erreurs près des champs : `app/views/auth/login.php`, `app/views/auth/register.php`, `app/views/customers/formulaire.php`, `app/views/products/formulaire.php`, `app/views/orders/formulaire.php`.
- Désactivation visuelle du bouton et recherche différée : `public/js/app.js`.

## Ce que je retiens

La validation HTML rend le formulaire plus agréable, mais seule la validation PHP protège les données. Le contrôleur garde la saisie non sensible et associe chaque erreur à son champ. Le jeton unique protège le POST même si JavaScript est désactivé : le bouton désactivé améliore le retour visuel, tandis que le jeton empêche réellement le même formulaire d’être rejoué.

## Usage de l’IA

J’ai utilisé GitHub Copilot pour repérer les formulaires et leurs contrôles existants, compléter les validations et erreurs manquantes, puis préparer les tests. J’ai vérifié les changements avec des requêtes HTTP, en contrôlant les réponses, le HTML rendu et, pour le double envoi, le nombre de lignes réellement enregistrées. Je dois pouvoir réexpliquer ces contrôles et les présenter avec mon binôme.
