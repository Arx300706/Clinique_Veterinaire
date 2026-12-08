# Conventions du projet

## 1. Git

**Branches**

| Branche | Rôle |
|---|---|
| `main` | version stable, démontrable. On n'y pousse pas directement : on y fusionne `dev`. |
| `dev` | intégration du travail en cours. |
| `feature/<sujet>` | une fonctionnalité (ex. `feature/auth`, `feature/clients-liste`). Créée depuis `dev`, fusionnée dans `dev`. |
| `fix/<sujet>` | correction de bug. |

**Commits** : en français, à l'impératif, une idée par commit, 70 caractères maximum pour la première ligne.
Format : `<type>: <description>`

| Type | Usage |
|---|---|
| `feat` | nouvelle fonctionnalité |
| `fix` | correction |
| `refactor` | réorganisation sans changer le comportement |
| `docs` | README, documentation, note de recherche |
| `style` | mise en forme, CSS |
| `db` | schéma, seed, requêtes |
| `chore` | configuration, dépendances |

Exemples : `feat: ajoute la liste paginée des clients`, `db: ajoute la table order_lines`, `fix: corrige la redirection après connexion`.

**Routine quotidienne**

```bash
git checkout dev && git pull origin dev     # avant de commencer
git checkout -b feature/<sujet>
# ... travail, commits ...
git push -u origin feature/<sujet>          # puis fusion dans dev
```

Toujours faire `git pull` avant `git push`. Ne jamais modifier de fichiers directement sur GitHub.
Ne jamais committer : `vendor/`, `app/config/config.php`, `*.sqlite`, mots de passe, clés.

## 2. Nommage

| Élément | Règle | Exemple |
|---|---|---|
| Classes PHP | `PascalCase`, une par fichier, nom du fichier = nom de la classe | `CustomerController.php` |
| Namespaces | dossier en minuscules, comme le chemin | `app\controllers`, `app\middleware` |
| Méthodes, variables | `camelCase` | `findByEmail()`, `$totalPrice` |
| Contrôleurs | `<Entité>Controller` | `ProductController` |
| Modèles | `<Entité>` au singulier | `Customer`, `OrderLine` |
| Vues | `snake_case`, un dossier par ressource | `views/customers/list.php` |
| Tables SQL | `snake_case`, pluriel | `customers`, `order_lines` |
| Colonnes SQL | `snake_case`, clé primaire `id`, clé étrangère `<table_singulier>_id` | `customer_id`, `created_at` |
| Routes | minuscules, pluriel, tirets si besoin | `/customers`, `/customers/@id`, `/customers/@id/edit` |
| Fichiers CSS / JS | minuscules, tirets | `dashboard.js` |

**Code PHP :** style PSR-12, indentation à 4 espaces (les fichiers du squelette utilisent des tabulations : ne pas reformater un fichier entier sans raison), `declare(strict_types=1);` dans les nouveaux fichiers.
**Libellés de l'interface :** en français.

## 3. Règles de développement

- **Sécurité :** requêtes SQL préparées uniquement ; toute sortie dans une vue passe par `htmlspecialchars()` ; droits vérifiés côté serveur (middleware), pas seulement en masquant des boutons.
- **Un contrôleur** ne contient pas de SQL : il appelle un modèle.
- **Les routes** sont déclarées uniquement dans `app/config/routes.php`.
- **Messages d'erreur** affichés à l'utilisateur : sans détail technique ; le détail va dans `app/log/`.

## 4. Répartition du travail

Référence : les étiquettes `[A]` et `[B]` de [TODO.md](../TODO.md).

| Étiquette | Membre | Domaine principal |
|---|---|---|
| `[A]` | à renseigner | authentification, rôles, produits, filtres, profil |
| `[B]` | à renseigner | base de données, navigation, clients, commandes, tableau de bord |

Règles : chacun coche ses cases dans `TODO.md` quand c'est fusionné dans `dev` ; on ne travaille pas à deux sur le même fichier en même temps ; les deux membres doivent savoir présenter l'ensemble (démonstration).

## 5. Revue

- Avant de fusionner dans `dev` : l'application démarre (`composer start`) et la page modifiée s'affiche sans erreur.
- Avant de fusionner `dev` dans `main` : le scénario de démonstration du cahier des charges passe en entier.
