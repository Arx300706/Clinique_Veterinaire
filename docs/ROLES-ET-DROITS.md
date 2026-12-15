# Rôles et droits

Contexte : clinique vétérinaire. Correspondance avec le cahier des charges : Customer = propriétaire (client), Product = soin ou produit, Order = consultation / facture.

## 1. Les quatre rôles

| Rôle | Qui | Stocké en base ? | Valeur (`users.role`) |
|---|---|---|---|
| Visiteur | personne non connectée | non (absence de session) | — |
| Utilisateur | employé (accueil, assistant) qui saisit clients et commandes | oui | `utilisateur` |
| Gestionnaire | responsable de la clinique : catalogue, suppressions, pilotage | oui | `gestionnaire` |
| Administrateur | responsable des comptes et des droits | oui | `administrateur` |

**Hiérarchie (choix de conception) :** chaque rôle hérite des droits du précédent.
`Visiteur < Utilisateur < Gestionnaire < Administrateur`.
Avantage : un seul niveau à comparer côté serveur (1, 2, 3), pas de tableau de droits à maintenir par route.
Conséquence : l'administrateur peut aussi tout faire côté activité, ce qui évite de bloquer la clinique si le gestionnaire est absent.

## 2. Tableau des droits par action

✅ autorisé · ❌ interdit · 🔸 autorisé sous condition (voir notes)

### 2.1 Compte et accès

| Page / action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:-:|:-:|:-:|:-:|
| Voir la page d'accueil / connexion | ✅ | ✅ | ✅ | ✅ |
| S'inscrire | ✅ | ❌ (déjà connecté) | ❌ | ❌ |
| Se connecter | ✅ | ❌ (déjà connecté) | ❌ | ❌ |
| Mot de passe oublié (niveau 3) | ✅ | ✅ | ✅ | ✅ |
| Se déconnecter | ❌ | ✅ | ✅ | ✅ |
| Voir et modifier son profil | ❌ | ✅ | ✅ | ✅ |
| Changer son mot de passe | ❌ | 🔸 | 🔸 | 🔸 |

Tant que son adresse e-mail n'est pas vérifiée, un compte connecté n'accède qu'à son profil, au renvoi du lien et à la déconnexion, quel que soit son rôle.

Notes : changer le mot de passe ou l'e-mail exige de saisir le mot de passe actuel. Un utilisateur connecté qui ouvre `/login` ou `/register` est redirigé vers le tableau de bord ou la liste des clients.

### 2.2 Clients (propriétaires)

| Page / action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:-:|:-:|:-:|:-:|
| Liste (pagination, tri, recherche, filtres) | ❌ | ✅ | ✅ | ✅ |
| Fiche détaillée (avec ses commandes) | ❌ | ✅ | ✅ | ✅ |
| Créer | ❌ | ✅ | ✅ | ✅ |
| Modifier | ❌ | ✅ | ✅ | ✅ |
| Supprimer (avec confirmation) | ❌ | ❌ | ✅ | ✅ |

### 2.3 Catégories et produits / soins

| Page / action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:-:|:-:|:-:|:-:|
| Liste et fiche des produits | ❌ | ✅ | ✅ | ✅ |
| Créer / modifier un produit | ❌ | ❌ | ✅ | ✅ |
| Supprimer un produit | ❌ | ❌ | ✅ | ✅ |
| Gérer les catégories (créer, modifier, supprimer) | ❌ | ❌ | ✅ | ✅ |

Un produit déjà utilisé dans une commande n'est pas supprimé définitivement : il est désactivé (voir §5).

### Suppression et données liées

La suppression normale (gestionnaire) remplit `deleted_at`. La suppression définitive (administrateur, depuis la corbeille) suit ces règles :

| Élément | Données liées | Règle |
|---|---|---|
| Client | commandes | **bloquée** tant qu'une commande existe, même supprimée |
| Produit | lignes de commande | **bloquée** tant qu'il figure dans une ligne |
| Commande (brouillon ou annulée seulement) | ses lignes | **cascade** : les lignes partent avec elle |

Restauration (gestionnaire ou administrateur) : supprimer un client ou un produit ne supprime pas ses commandes ni leurs lignes, donc restaurer un client ou un produit ne restaure rien d'autre. Une commande ne peut être restaurée que si son client n'est pas dans la corbeille : il faut restaurer le client d'abord.

### 2.4 Commandes (consultations / factures)

| Page / action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:-:|:-:|:-:|:-:|
| Liste et fiche des commandes | ❌ | ✅ | ✅ | ✅ |
| Créer une commande | ❌ | ✅ | ✅ | ✅ |
| Modifier une commande | ❌ | 🔸 | ✅ | ✅ |
| Valider une commande (`draft` → `validated`) | ❌ | 🔸 | ✅ | ✅ |
| Marquer comme livrée (`validated` → `delivered`) | ❌ | ❌ | ✅ | ✅ |
| Annuler une commande | ❌ | ❌ | ✅ | ✅ |
| Supprimer une commande | ❌ | ❌ | ✅ | ✅ |

Condition 🔸 : l'utilisateur ne modifie que **les commandes qu'il a créées**, et seulement tant que leur statut est `draft`. Le gestionnaire peut encore modifier une commande `validated`. Une commande `delivered` ou `cancelled` ne se modifie plus.

### 2.5 Pilotage

| Page / action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:-:|:-:|:-:|:-:|
| Tableau de bord (indicateurs et graphique) | ❌ | ❌ | ✅ | ✅ |
| Historique des modifications d'une fiche (niveau 3) | ❌ | ❌ | ✅ | ✅ |
| Corbeille : voir et restaurer | ❌ | ❌ | ✅ | ✅ |
| Corbeille : supprimer définitivement | ❌ | ❌ | ❌ | ✅ |
| Journal des actions, `AuditLog` (niveau 3) | ❌ | ❌ | ❌ | ✅ |

### 2.6 Administration des comptes

| Page / action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:-:|:-:|:-:|:-:|
| Liste des comptes | ❌ | ❌ | ❌ | ✅ |
| Créer un compte | ❌ | ❌ | ❌ | ✅ |
| Changer le rôle d'un compte | ❌ | ❌ | ❌ | 🔸 |
| Activer / désactiver un compte | ❌ | ❌ | ❌ | 🔸 |
| Réinitialiser le mot de passe d'un compte | ❌ | ❌ | ❌ | ✅ |

Condition 🔸 : un administrateur ne peut pas modifier son propre rôle ni désactiver son propre compte, et on ne peut pas retirer le dernier administrateur actif.

## 3. Ce que voit chaque rôle dans le menu

Principe : on **masque** ce qui est interdit (confort), mais le serveur **vérifie toujours** (sécurité). Cacher un lien ne protège rien.

| Entrée de menu | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:-:|:-:|:-:|:-:|
| Accueil | ✅ | ✅ | ✅ | ✅ |
| Connexion | ✅ | — | — | — |
| Inscription | ✅ | — | — | — |
| Tableau de bord | — | — | ✅ | ✅ |
| Clients | — | ✅ | ✅ | ✅ |
| Commandes | — | ✅ | ✅ | ✅ |
| Produits | — | ✅ (lecture) | ✅ | ✅ |
| Catégories | — | — | ✅ | ✅ |
| Corbeille | — | — | ✅ (restaurer) | ✅ (restaurer et supprimer définitivement) |
| Utilisateurs (comptes) | — | — | — | ✅ |
| Journal des actions | — | — | — | ✅ |
| Mon profil | — | ✅ | ✅ | ✅ |
| Déconnexion | — | ✅ | ✅ | ✅ |

Les boutons d'action suivent la même règle : « Supprimer » n'apparaît qu'à partir de Gestionnaire, « Modifier » sur une commande n'apparaît à l'utilisateur que si elle est à lui et en cours.

## 4. Application côté serveur

| Situation | Réponse |
|---|---|
| Non connecté sur une page protégée | redirection vers `/login` (puis retour à la page demandée) |
| Connecté mais rôle insuffisant | page **403 – Accès interdit** |
| Identifiant inexistant (`/customers/9999`) | page **404** |
| Condition non remplie (commande d'un autre, déjà livrée) | **403** |

Mise en œuvre prévue (FlightPHP) :
- `AuthMiddleware` : vérifie qu'une session existe.
- `RoleMiddleware('gestionnaire')` : compare le niveau du rôle (utilisateur = 1, gestionnaire = 2, administrateur = 3) au niveau minimal de la route.
- Les conditions 🔸 (propriétaire de la commande, statut) sont vérifiées **dans le contrôleur**, car elles dépendent de la donnée.
- Le rôle est relu en base à chaque requête (pas seulement dans la session) pour qu'un compte désactivé ou rétrogradé perde ses droits immédiatement.

### Routes et niveau minimal

| Route | Méthode | Minimum |
|---|---|---|
| `/`, `/login`, `/register`, `/forgot-password`, `/reset-password` | GET, POST | Visiteur |
| `/logout`, `/profile` | GET, POST | Utilisateur |
| `/customers`, `/customers/@id` | GET | Utilisateur |
| `/customers/create`, `/customers/@id/edit` | GET, POST | Utilisateur |
| `/customers/@id/delete` | POST | Gestionnaire |
| `/products`, `/products/@id` | GET | Utilisateur |
| `/products/create`, `/products/@id/edit`, `/products/@id/delete` | GET, POST | Gestionnaire |
| `/categories/*` | GET, POST | Gestionnaire |
| `/orders`, `/orders/@id`, `/orders/create` | GET, POST | Utilisateur |
| `/orders/@id/edit` | GET, POST | Utilisateur (+ condition 🔸) |
| `/orders/@id/cancel`, `/orders/@id/delete` | POST | Gestionnaire |
| `/dashboard` | GET | Gestionnaire |
| `/trash` | GET | Gestionnaire |
| `/trash/@type/@id/restore` | POST | Gestionnaire |
| `/trash/@type/@id/delete` | GET, POST | Administrateur |
| `/admin/journal` | GET | Administrateur |
| `/admin/users` | GET | Administrateur |
| `/admin/users/@id/role` | POST | Administrateur |

Les suppressions passent en **POST** (jamais en GET) avec jeton CSRF, pour qu'un simple lien ne puisse pas supprimer une donnée.

## 5. Décisions et points ouverts

**Décisions prises (à justifier dans la note de recherche)**
1. **Hiérarchie des rôles** plutôt qu'un droit par action : plus simple à vérifier et à expliquer.
2. **Inscription publique = rôle `utilisateur` uniquement.** Seul un administrateur promeut un compte. Sinon n'importe qui pourrait s'inscrire comme administrateur.
3. **Suppression réservée au gestionnaire** : l'employé qui saisit ne peut pas effacer de données.
4. **Tableau de bord réservé au gestionnaire** : il contient le chiffre d'affaires.
5. **Désactivation plutôt que suppression** pour les comptes et les produits déjà utilisés, afin de ne pas casser l'historique des commandes.

**Points ouverts (à trancher en binôme)**
- Faut-il que l'inscription publique soit ouverte, ou validée par l'administrateur ? (choix actuel : ouverte, rôle `utilisateur`).
- L'utilisateur doit-il voir un mini tableau de bord (ses commandes du jour) ? Choix actuel : non.
- Le gestionnaire peut-il voir les comptes en lecture seule ? Choix actuel : non.

**Conséquence pour la démonstration.** Le scénario du cahier des charges demande de « tenter une action interdite », puis de supprimer et de consulter le tableau de bord. Il faut donc deux comptes de démonstration :
1. S'inscrire (compte `utilisateur`), créer un client et une commande, filtrer une liste.
2. Avec ce compte, tenter une action interdite (ouvrir `/admin/users` ou supprimer un client) : page 403.
3. Se reconnecter en gestionnaire : supprimer avec confirmation, consulter le tableau de bord.
