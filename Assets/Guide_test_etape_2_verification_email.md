# Guide de test — Étape 2 : vérification de l’adresse e-mail

Ce guide explique comment tester les six fonctions cochées à l’étape 2 du fichier `Avancement_binome_niveau3_partie1.md`. Les essais se font en local avec une adresse de test. L’application simule les e-mails en écrivant les liens dans `app/log/mails.log`.

## 1. Préparer l’application

Ouvrir un terminal dans le dossier du projet, celui qui contient `app/`, `database/`, `public/` et `composer.json` :

```bash
cd ~/Documents/S5/webAvance/application_des_fondamentaux_a_trouver_dans_une_application/clinique_veterinaire/Clinique_Veterinaire
```

Si la base de données existait avant l’ajout de la vérification d’e-mail, la migration doit être appliquée une seule fois. Faire une sauvegarde avant :

```bash
cp database/clinique.sqlite database/clinique-sauvegarde.sqlite
php -r '(new PDO("sqlite:database/clinique.sqlite"))->exec(file_get_contents("database/migration_verification_email.sql"));'
```

Cette migration ajoute `users.email_verified_at` et la table `email_verifications`. Si elle a déjà été appliquée, ne pas la relancer : SQLite signalera que la colonne ou la table existe déjà.

Une ancienne base peut aussi manquer les tables `password_resets` et `password_reset_requests`. La confirmation invalide les anciens liens de réinitialisation ; sans `password_resets`, la transaction de confirmation échoue et annule la vérification. La migration suivante crée les tables manquantes sans supprimer les données et peut être relancée sans danger :

```bash
php -r '(new PDO("sqlite:database/clinique.sqlite"))->exec(file_get_contents("database/migration_password_reset_tables.sql"));'
```

Démarrer le serveur dans ce terminal :

```bash
composer start
```

Garder le serveur ouvert et aller sur <http://localhost:8000>. Pour les commandes qui suivent, ouvrir un deuxième terminal dans le même dossier.

> Une machine peut ne pas avoir `rg` (ripgrep). Les commandes de ce guide utilisent les outils PHP standards et `grep` si nécessaire.

## 2. Vérifier le champ de suivi `email_verified_at`

Dans le navigateur, créer un nouveau compte avec une adresse de test. Ne pas utiliser un compte de démonstration : les comptes préexistants sont marqués comme vérifiés.

Avant la confirmation, lire l’état des comptes dans la base :

```bash
php -r '$db=new PDO("sqlite:database/clinique.sqlite"); print_r($db->query("SELECT email, email_verified_at FROM users")->fetchAll(PDO::FETCH_ASSOC));'
```

Pour le compte nouvellement créé, `email_verified_at` doit être `NULL` (affiché comme valeur vide). Après confirmation du lien, relancer la commande : le champ doit contenir une date.

**Code associé :** `database/schema.sql` définit la colonne `email_verified_at`; `app/middleware/AuthMiddleware.php` regarde si sa valeur est `NULL` pour limiter l’accès.

## 3. Vérifier le lien généré à l’inscription

Après l’inscription, vérifier le message de succès dans le navigateur, puis lire le journal :

```bash
cat app/log/mails.log
```

Il doit contenir une entrée adressée à l’adresse de test avec le sujet « Confirmez votre adresse e-mail » et un lien `/verify-email/confirm?token=...`. Copier le lien complet le plus récent dans le navigateur.

La page doit afficher l’adresse à confirmer et un bouton « Confirmer mon adresse ». Le simple fait d’ouvrir le lien ne confirme pas encore l’adresse : cliquer sur le bouton.

**Code associé :** `app/controllers/AuthController.php`, méthode `register()`, appelle `VerificationEmail::envoyer(...)`; `app/utils/VerificationEmail.php` construit le lien; `app/utils/Courriel.php` écrit le message dans `app/log/mails.log`.

## 4. Vérifier le renvoi du lien

Avec le compte connecté mais non vérifié, aller sur <http://localhost:8000/verify-email> et cliquer sur « Renvoyer le lien ». Relire le journal :

```bash
cat app/log/mails.log
```

Une nouvelle entrée doit apparaître. Utiliser le lien le plus récent. Pour vérifier que le précédent a été invalidé, ouvrir l’ancien lien : la page doit indiquer qu’il n’est plus valable. Le modèle autorise au maximum trois demandes par heure et par compte; une demande supplémentaire est refusée.

**Code associé :** `app/controllers/EmailVerificationController.php`, méthode `resend()`; `app/models/EmailVerificationModel.php`, méthodes `creer()` et `invalider()` ainsi que la constante `MAX_PAR_HEURE`.

## 5. Vérifier l’accès limité avant confirmation

Créer un autre compte de test et ne pas confirmer son lien. Tant que cette session est connectée, ouvrir directement :

- <http://localhost:8000/customers>
- <http://localhost:8000/products>

Les pages doivent rediriger vers `/verify-email`. Confirmer ensuite le lien, puis réessayer : les pages doivent être accessibles.

**Code associé :** `app/middleware/AuthMiddleware.php` compare `email_verified_at` à `NULL`. Les chemins autorisés avant vérification sont listés dans `SANS_VERIFICATION`; les autres sont bloqués. Le middleware est appliqué au groupe de routes protégées dans `app/config/routes.php`.

## 6. Vérifier le changement d’adresse

Se connecter avec un compte vérifié, aller sur <http://localhost:8000/profile> et modifier l’adresse e-mail. Le formulaire demande le mot de passe actuel. Utiliser une nouvelle adresse de test qui n’appartient à aucun autre compte.

Après l’envoi, l’application doit afficher la page de vérification. Avant de cliquer sur le nouveau lien, vérifier le profil ou interroger la base : l’ancienne adresse doit encore être celle du compte. Ouvrir le lien envoyé à la nouvelle adresse dans `app/log/mails.log`, puis cliquer sur « Confirmer mon adresse ». L’adresse du compte doit alors être remplacée.

Commande pour vérifier l’état en base :

```bash
php -r '$db=new PDO("sqlite:database/clinique.sqlite"); print_r($db->query("SELECT email, email_verified_at FROM users")->fetchAll(PDO::FETCH_ASSOC));'
```

**Code associé :** `app/controllers/ProfileController.php`, méthode `update()`, demande la confirmation de la nouvelle adresse; `app/models/EmailVerificationModel.php`, méthode `confirmer()`, ne remplace l’adresse et ne renseigne `email_verified_at` qu’après validation du jeton.

## 7. Vérifier que l’ancienne adresse reste conservée jusqu’à confirmation

Ce contrôle fait partie du test précédent : comparer l’adresse dans le profil ou la base avant et après confirmation.

- Avant confirmation : `users.email` contient toujours l’ancienne adresse. La nouvelle adresse est conservée comme adresse en attente dans `email_verifications`.
- Après confirmation : `users.email` contient la nouvelle adresse et `email_verified_at` contient une date.

Pour afficher aussi les demandes en attente :

```bash
php -r '$db=new PDO("sqlite:database/clinique.sqlite"); print_r($db->query("SELECT id_user, email, expires_at, used_at FROM email_verifications ORDER BY id_email_verification DESC")->fetchAll(PDO::FETCH_ASSOC));'
```

**Code associé :** le commentaire et la méthode `creer()` de `app/models/EmailVerificationModel.php` stockent l’adresse à confirmer avec le jeton. La mise à jour de `users.email` a lieu dans `confirmer()` uniquement après validation du jeton.

## 8. Comprendre pourquoi le lien ne fonctionne qu’une fois

Le jeton est aléatoire, mais la base ne conserve que son hachage SHA-256. Le lien expire après 24 heures et la confirmation renseigne `used_at`. Une seconde tentative avec le même lien doit afficher qu’il n’est plus valable.

**Code associé :** `app/models/EmailVerificationModel.php`, constantes `VALIDITE_HEURES` et `MAX_PAR_HEURE`, méthodes `creer()`, `adresseDuJeton()` et `confirmer()`; `app/controllers/EmailVerificationController.php`, méthodes `confirmForm()` et `confirm()`.

## Résultats à noter dans le suivi

Pour chaque test, noter le résultat réellement observé et la date. Ne garder la case `[x]` que si le comportement a été essayé et compris par les membres du binôme. En cas d’échec, noter le message affiché et consulter `app/log/exception.log` avant de conclure.

