PRAGMA foreign_keys = ON;

-- 1. Utilisateurs (mot de passe commun pour les tests : password123)
INSERT INTO users (nom, email, mot_de_passe, role) VALUES
('Dr. Rasoa Andrianaivo', 'admin@clinique-veto.mg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'administrateur'),
('Dr. Hery Rakoto', 'gestion@clinique-veto.mg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'gestionnaire'),
('Miora Randria', 'accueil@clinique-veto.mg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'utilisateur');

-- 2. Catégories
INSERT INTO categories (nom, description) VALUES
('Consultations & actes', 'Examens cliniques généraux, chirurgie légère et soins courants'),
('Vaccins & prévention', 'Protocoles vaccinaux annuels, puces électroniques et bilans préventifs'),
('Médicaments & antiparasitaires', 'Vermifuges, traitements anti-puces/tiques et prescriptions vétérinaires'),
('Alimentation & accessoires', 'Croquettes médicalisées, laisses, colliers et hygiène');

-- 3. Produits et actes vétérinaires (montants en Ariary)
INSERT INTO products (nom, description, prix, id_categorie) VALUES
('Consultation générale', 'Examen clinique complet de l''animal (chien, chat, NAC)', 35000, 1),
('Détartrage ultrason', 'Nettoyage dentaire sous anesthésie légère', 120000, 1),
('Vaccin antirabique', 'Injection vaccin contre la rage + carnet de santé', 45000, 2),
('Vaccin CHPPiL (Chien)', 'Rappel annuel polyvalent canin', 60000, 2),
('Vaccin Typhus-Coryza (Chat)', 'Rappel annuel polyvalent félin', 55000, 2),
('Pipette antiparasitaire', 'Protection externe puces et tiques (1 mois)', 28000, 3),
('Comprimé vermifuge', 'Traitement antiparasitaire interne large spectre', 15000, 3),
('Croquettes digestion sensible 2kg', 'Alimentation diététique pour troubles digestifs', 48000, 4);

-- 4. Clients (propriétaires)
INSERT INTO customers (nom, prenom, email, telephone, adresse) VALUES
('Ravelo', 'Jean-Marc', 'jm.ravelo@email.mg', '034 12 345 67', 'Lot II M 45 Analakely, Antananarivo'),
('Razafy', 'Nadia', 'nadia.razafy@email.mg', '032 98 765 43', 'Cité des 67 Ha Sud, Antananarivo'),
('Andriamampianina', 'Tojo', 'tojo.andria@email.mg', '033 11 223 34', 'Andoharanofotsy, Antananarivo'),
('Ramaroson', 'Claire', 'claire.ramaroson@email.mg', '034 55 667 78', 'Ivandry, Antananarivo'),
('Rakotomalala', 'Faly', NULL, '032 44 332 21', 'Tanjombato, Antananarivo');

-- 5. Commandes / Dossiers de visite
-- id_user : employé qui a saisi la commande (1 admin, 2 gestionnaire, 3 utilisateur)
INSERT INTO orders (id_customer, id_user, date, statut) VALUES
(1, 3, '2026-12-01 09:30:00', 'payee'),
(2, 3, '2026-12-03 14:15:00', 'payee'),
(3, 2, '2026-12-06 10:45:00', 'validee'),
(4, 3, '2026-12-08 08:50:00', 'en_cours');

-- 6. Lignes de commande
INSERT INTO order_lines (id_order, id_product, quantite, prix_unitaire) VALUES
-- Commande 1 (Jean-Marc Ravelo : consultation + vaccin rage + vermifuge)
(1, 1, 1, 35000),
(1, 3, 1, 45000),
(1, 7, 2, 15000),
-- Commande 2 (Nadia Razafy : vaccin chat + pipette)
(2, 5, 1, 55000),
(2, 6, 1, 28000),
-- Commande 3 (Tojo Andriamampianina : détartrage + croquettes)
(3, 2, 1, 120000),
(3, 8, 1, 48000),
-- Commande 4 (Claire Ramaroson : consultation en cours)
(4, 1, 1, 35000);

-- 7. Journal d'audit (exemples)
INSERT INTO audit_logs (id_user, action, date, details) VALUES
(1, 'SEED_INIT', '2026-12-01 08:00:00', 'Initialisation de la base de données de démonstration'),
(3, 'CREATE_ORDER', '2026-12-08 08:50:00', 'Création de la commande #4 pour le client #4');