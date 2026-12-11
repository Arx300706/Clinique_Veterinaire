# Modèle de données — Clinique Vétérinaire

## 1. Dictionnaire des entités (Types, Clés et Contraintes)

### `User` (Utilisateurs de l'application)
| Attribut | Type SQLite | Clés | Contraintes | Description |
| :--- | :--- | :--- | :--- | :--- |
| `id_user` | `INTEGER` | `PRIMARY KEY` | `AUTOINCREMENT`, `NOT NULL` | Identifiant unique de l'utilisateur |
| `nom` | `TEXT` | — | `NOT NULL` | Nom complet de l'employé / praticien |
| `email` | `TEXT` | `UNIQUE` | `NOT NULL` | Adresse e-mail de connexion |
| `mot_de_passe` | `TEXT` | — | `NOT NULL` | Mot de passe haché (`password_hash()`) |
| `role` | `TEXT` | — | `NOT NULL`, `DEFAULT 'utilisateur'`, `CHECK (role IN ('visiteur', 'utilisateur', 'gestionnaire', 'administrateur'))` | Rôle déterminant les permissions |

---

### `Customer` (Clients / Propriétaires d'animaux)
| Attribut | Type SQLite | Clés | Contraintes | Description |
| :--- | :--- | :--- | :--- | :--- |
| `id_customer` | `INTEGER` | `PRIMARY KEY` | `AUTOINCREMENT`, `NOT NULL` | Identifiant unique du client |
| `nom` | `TEXT` | — | `NOT NULL` | Nom de famille du client |
| `prenom` | `TEXT` | — | `NOT NULL` | Prénom du client |
| `email` | `TEXT` | `UNIQUE` | `NULL` (optionnel) | Adresse e-mail du propriétaire |
| `telephone` | `TEXT` | — | `NOT NULL` | Numéro de téléphone de contact |
| `adresse` | `TEXT` | — | `NULL` (optionnel) | Adresse postale du client |
| `deleted_at` | `TEXT` | — | `DEFAULT NULL` | Horodatage de suppression logique (corbeille) |

---

### `Category` (Catégories de prestations et produits)
| Attribut | Type SQLite | Clés | Contraintes | Description |
| :--- | :--- | :--- | :--- | :--- |
| `id_category` | `INTEGER` | `PRIMARY KEY` | `AUTOINCREMENT`, `NOT NULL` | Identifiant unique de la catégorie |
| `nom` | `TEXT` | `UNIQUE` | `NOT NULL` | Libellé (ex. *Consultations & actes*, *Vaccins & prévention*) |
| `description` | `TEXT` | — | `NULL` (optionnel) | Détails sur le type de prestations ou produits regroupés |

---

### `Product` (Produits et actes vétérinaires)
| Attribut | Type SQLite | Clés | Contraintes | Description |
| :--- | :--- | :--- | :--- | :--- |
| `id_product` | `INTEGER` | `PRIMARY KEY` | `AUTOINCREMENT`, `NOT NULL` | Identifiant unique du produit ou de l'acte |
| `nom` | `TEXT` | — | `NOT NULL` | Nom du produit ou de l'acte (ex. *Consultation*, *Vaccin*, *Détartrage*) |
| `description` | `TEXT` | — | `NULL` (optionnel) | Description détaillée |
| `prix` | `REAL` | — | `NOT NULL`, `CHECK (prix >= 0)` | Tarif unitaire actuel |
| `stock` | `INTEGER` | — | `NULL` autorisé (acte), `CHECK (stock >= 0)` | Quantité disponible |
| `id_categorie` | `INTEGER` | `FOREIGN KEY` | `NOT NULL`, `REFERENCES Category(id_category) ON DELETE RESTRICT` | Catégorie de rattachement |
| `deleted_at` | `TEXT` | — | `DEFAULT NULL` | Horodatage de suppression logique |

---

### `Order` (Commandes / Dossiers de passage)
| Attribut | Type SQLite | Clés | Contraintes | Description |
| :--- | :--- | :--- | :--- | :--- |
| `id_order` | `INTEGER` | `PRIMARY KEY` | `AUTOINCREMENT`, `NOT NULL` | Identifiant unique de la commande / facture |
| `id_customer` | `INTEGER` | `FOREIGN KEY` | `NOT NULL`, `REFERENCES Customer(id_customer) ON DELETE RESTRICT` | Client concerné par la commande |
| `id_user` | `INTEGER` | `FOREIGN KEY` | `NOT NULL`, `REFERENCES User(id_user) ON DELETE RESTRICT` | Employé qui a saisi la commande (sert à la règle « un utilisateur ne modifie que ses commandes ») |
| `date` | `TEXT` | — | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date et heure de création (format ISO `YYYY-MM-DD HH:MM:SS`) |
| `statut` | `TEXT` | — | `NOT NULL`, `DEFAULT 'draft'`, `CHECK (statut IN ('draft', 'validated', 'delivered', 'cancelled'))` | État d'avancement de la commande |
| `total` | `REAL` | — | `NOT NULL`, `DEFAULT 0`, `CHECK (total >= 0)` | Somme des lignes |
| `deleted_at` | `TEXT` | — | `DEFAULT NULL` | Horodatage de suppression logique |

---

### `OrderLine` (Lignes de commande)
| Attribut | Type SQLite | Clés | Contraintes | Description |
| :--- | :--- | :--- | :--- | :--- |
| `id_order_line` | `INTEGER` | `PRIMARY KEY` | `AUTOINCREMENT`, `NOT NULL` | Identifiant unique de la ligne |
| `id_order` | `INTEGER` | `FOREIGN KEY` | `NOT NULL`, `REFERENCES Order(id_order) ON DELETE CASCADE` | Commande parente |
| `id_product` | `INTEGER` | `FOREIGN KEY` | `NOT NULL`, `REFERENCES Product(id_product) ON DELETE RESTRICT` | Produit ou acte facturé |
| `quantite` | `INTEGER` | — | `NOT NULL`, `DEFAULT 1`, `CHECK (quantite > 0)` | Quantité commandée (strictement positive) |
| `prix_unitaire` | `REAL` | — | `NOT NULL`, `CHECK (prix_unitaire >= 0)` | Prix unitaire figé au moment de la commande |

---

### `AuditLog` (Journal des actions — Niveau avancé)
| Attribut | Type SQLite | Clés | Contraintes | Description |
| :--- | :--- | :--- | :--- | :--- |
| `id_audit_log` | `INTEGER` | `PRIMARY KEY` | `AUTOINCREMENT`, `NOT NULL` | Identifiant unique de l'entrée du journal |
| `id_user` | `INTEGER` | `FOREIGN KEY` | `NOT NULL`, `REFERENCES User(id_user) ON DELETE RESTRICT` | Utilisateur ayant effectué l'action |
| `action` | `TEXT` | — | `NOT NULL` | Type d'opération (ex. `CREATE_ORDER`, `DELETE_CUSTOMER`, `UPDATE_ROLE`) |
| `date` | `TEXT` | — | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Horodatage de l'action |
| `details` | `TEXT` | — | `NULL` (optionnel) | Informations complémentaires (entité cible, anciennes/nouvelles valeurs) |

---

### `PasswordReset` (Jetons de réinitialisation du mot de passe, table `password_resets`)
| Attribut | Type SQLite | Clés | Contraintes | Description |
| :--- | :--- | :--- | :--- | :--- |
| `id_password_reset` | `INTEGER` | `PRIMARY KEY` | `AUTOINCREMENT` | Identifiant |
| `id_user` | `INTEGER` | `FOREIGN KEY` | `NOT NULL`, `REFERENCES users(id_user) ON DELETE CASCADE` | Compte concerné |
| `token_hash` | `TEXT` | — | `NOT NULL`, `UNIQUE` | Haché SHA-256 du jeton (jamais le jeton lui-même) |
| `expires_at` | `TEXT` | — | `NOT NULL` | Fin de validité (UTC) |
| `used_at` | `TEXT` | — | `NULL` tant que le jeton est utilisable | Date d'emploi ou d'annulation |
| `created_at` | `TEXT` | — | `DEFAULT CURRENT_TIMESTAMP` | Création |

### `PasswordResetRequest` (table `password_reset_requests`)
| Attribut | Type SQLite | Clés | Contraintes | Description |
| :--- | :--- | :--- | :--- | :--- |
| `id_request` | `INTEGER` | `PRIMARY KEY` | `AUTOINCREMENT` | Identifiant |
| `email` | `TEXT` | — | `NOT NULL` | Adresse demandée (compte existant ou non) |
| `ip` | `TEXT` | — | `NOT NULL` | Adresse IP du demandeur |
| `created_at` | `TEXT` | — | `DEFAULT CURRENT_TIMESTAMP` | Sert à limiter le nombre de demandes par heure |

---

## 2. Règles d'intégrité et choix techniques retenus

* **Activation des clés étrangères :** En SQLite, exécuter `PRAGMA foreign_keys = ON;` à chaque connexion PDO afin d'appliquer les contraintes référentielles.
* **Protection de l'historique (`ON DELETE RESTRICT`) :** Empêche la suppression physique d'un client, d'une catégorie, d'un produit ou d'un utilisateur s'il est lié à des commandes ou à des logs existants.
* **Suppression en cascade contrôlée (`ON DELETE CASCADE`) :** Supprimer une commande (`Order`) supprime automatiquement ses lignes associées (`OrderLine`).
* **Suppression logique (`deleted_at`) :** Utilisée sur `Customer` et `Product` pour masquer les éléments supprimés dans l'interface tout en préservant l'intégrité des anciennes factures.
* **Historisation des prix :** `OrderLine.prix_unitaire` copie `Product.prix` lors de l'ajout de la ligne pour éviter qu'une future hausse de tarif ne modifie les factures passées.
* **Contrainte d'unicité recommandée :** Ajouter `UNIQUE (id_order, id_product)` sur `OrderLine` si l'on souhaite éviter deux lignes distinctes pour un même produit dans une même commande (on incrémente alors `quantite`).