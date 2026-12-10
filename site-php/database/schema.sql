-- ============================================================================
-- RoueLibre — Schéma de base de données MySQL (importable dans phpMyAdmin)
-- Groupe 4C (ISEP — APP Informatique Ingé 3 S5 · 2026-2027)
-- Conforme au diagramme de classes UML (Document de spécifications v1.0, p. 14)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `rouelibre`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `rouelibre`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `journal_admin`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `contenus_page`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `conversations`;
DROP TABLE IF EXISTS `avis`;
DROP TABLE IF EXISTS `photographies`;
DROP TABLE IF EXISTS `trajets`;
DROP TABLE IF EXISTS `reservations`;
DROP TABLE IF EXISTS `vehicules`;
DROP TABLE IF EXISTS `invitations_admin`;
DROP TABLE IF EXISTS `codes_connexion`;
DROP TABLE IF EXISTS `demandes_inscription`;
DROP TABLE IF EXISTS `utilisateurs`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Utilisateurs (regroupe utilisateur validé, admin et admin principal via `role`)
CREATE TABLE `utilisateurs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(80) NOT NULL,
  `prenom` VARCHAR(80) NOT NULL,
  `date_naissance` DATE NULL,
  `email` VARCHAR(254) NOT NULL,
  `telephone` VARCHAR(30) NULL,
  `adresse` VARCHAR(255) NULL,
  `numero_permis` VARCHAR(40) NULL,
  `date_obtention_permis` DATE NULL,
  `fichier_permis_prive` VARCHAR(255) NULL,
  `role` ENUM('utilisateur', 'admin', 'admin_principal') NOT NULL DEFAULT 'utilisateur',
  `statut` ENUM('en_attente', 'valide', 'refuse', 'suspendu', 'banni', 'suppression_demandee') NOT NULL DEFAULT 'en_attente',
  `nb_refus_permis` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `motif_statut` VARCHAR(255) NULL,
  `date_habilitation` DATETIME NULL,
  `date_nomination_principal` DATETIME NULL,
  `session_token` VARCHAR(64) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_utilisateurs_email` (`email`),
  KEY `idx_utilisateurs_role_statut` (`role`, `statut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Demandes d'inscription (validation du permis par un administrateur — CU01 / CU09)
CREATE TABLE `demandes_inscription` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `utilisateur_id` INT UNSIGNED NULL,
  `admin_id` INT UNSIGNED NULL,
  `nom` VARCHAR(80) NOT NULL,
  `prenom` VARCHAR(80) NOT NULL,
  `date_naissance` DATE NOT NULL,
  `email` VARCHAR(254) NOT NULL,
  `telephone` VARCHAR(30) NOT NULL,
  `adresse` VARCHAR(255) NOT NULL,
  `numero_permis` VARCHAR(40) NOT NULL,
  `date_obtention_permis` DATE NOT NULL,
  `fichier_permis_prive` VARCHAR(255) NOT NULL,
  `statut` ENUM('en_attente', 'acceptee', 'refusee') NOT NULL DEFAULT 'en_attente',
  `motif_refus` VARCHAR(255) NULL,
  `date_demande` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_traitement` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_demandes_statut` (`statut`),
  KEY `idx_demandes_email` (`email`),
  CONSTRAINT `fk_demandes_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_demandes_admin` FOREIGN KEY (`admin_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Codes de connexion sans mot de passe (OTP à usage unique par e-mail — RG08)
CREATE TABLE `codes_connexion` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(254) NOT NULL,
  `code_hash` VARCHAR(255) NOT NULL,
  `tentatives` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `utilise` TINYINT(1) NOT NULL DEFAULT 0,
  `expire_at` DATETIME NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_codes_email_expire` (`email`, `expire_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Invitations d'administrateurs (réservé à l'admin principal — RG10)
CREATE TABLE `invitations_admin` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invite_par_id` INT UNSIGNED NOT NULL,
  `email_destinataire` VARCHAR(254) NOT NULL,
  `token` VARCHAR(64) NOT NULL,
  `statut` ENUM('en_attente', 'acceptee', 'expiree', 'revoquee') NOT NULL DEFAULT 'en_attente',
  `expire_at` DATETIME NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_invitation_token` (`token`),
  CONSTRAINT `fk_invitation_admin` FOREIGN KEY (`invite_par_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Véhicules (Paris intramuros, boîte automatique, focus électrique — F08 / F09 / F17)
CREATE TABLE `vehicules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `marque` VARCHAR(60) NOT NULL,
  `modele` VARCHAR(80) NOT NULL,
  `categorie_fr` VARCHAR(50) NOT NULL,
  `categorie_en` VARCHAR(50) NOT NULL,
  `immatriculation` VARCHAR(20) NOT NULL,
  `motorisation` ENUM('electrique', 'hybride', 'hybride_leger', 'critair1') NOT NULL DEFAULT 'electrique',
  `transmission` ENUM('automatique', 'manuelle') NOT NULL DEFAULT 'automatique',
  `autonomie_km` SMALLINT UNSIGNED NOT NULL DEFAULT 420,
  `places` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `tarif_minute` DECIMAL(5,2) NOT NULL,
  `assurance_incluse` TINYINT(1) NOT NULL DEFAULT 1,
  `duree_max_heures` TINYINT UNSIGNED NOT NULL DEFAULT 24,
  `adresse` VARCHAR(160) NOT NULL,
  `arrondissement` TINYINT UNSIGNED NOT NULL,
  `latitude` DECIMAL(9,6) NOT NULL,
  `longitude` DECIMAL(9,6) NOT NULL,
  `code_vehicule` VARCHAR(12) NOT NULL,
  `photo_url` VARCHAR(500) NULL,
  `etat` ENUM('disponible', 'reserve', 'prise_en_charge', 'en_cours', 'restitution', 'indisponible') NOT NULL DEFAULT 'disponible',
  `motif_blocage` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vehicules_immat` (`immatriculation`),
  KEY `idx_vehicules_etat_arr` (`etat`, `arrondissement`),
  KEY `idx_vehicules_motorisation` (`motorisation`),
  KEY `idx_vehicules_marque_modele` (`marque`, `modele`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Réservations temporaires (blocage anti-double réservation — RG02 / RG03)
CREATE TABLE `reservations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference` VARCHAR(20) NOT NULL,
  `utilisateur_id` INT UNSIGNED NOT NULL,
  `vehicule_id` INT UNSIGNED NOT NULL,
  `statut` ENUM('active', 'scannee', 'confirmee', 'annulee', 'expiree') NOT NULL DEFAULT 'active',
  `debut_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expiration_at` DATETIME NOT NULL,
  `date_scan` DATETIME NULL,
  `prolongee` TINYINT(1) NOT NULL DEFAULT 0,
  `tentatives_code` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_reservations_ref` (`reference`),
  KEY `idx_reservations_user_statut` (`utilisateur_id`, `statut`),
  KEY `idx_reservations_vehicule_statut` (`vehicule_id`, `statut`),
  CONSTRAINT `fk_reservations_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reservations_vehicule` FOREIGN KEY (`vehicule_id`) REFERENCES `vehicules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Trajets (F11 / F12 / F13)
CREATE TABLE `trajets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` INT UNSIGNED NOT NULL,
  `utilisateur_id` INT UNSIGNED NOT NULL,
  `vehicule_id` INT UNSIGNED NOT NULL,
  `debut_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fin_at` DATETIME NULL,
  `duree_secondes` INT UNSIGNED NULL,
  `tarif_minute_applique` DECIMAL(5,2) NOT NULL,
  `montant_indicatif` DECIMAL(8,2) NULL,
  `adresse_depart` VARCHAR(180) NOT NULL,
  `adresse_retour` VARCHAR(180) NULL,
  `statut` ENUM('en_cours', 'restitution_photos', 'restitution_avis', 'termine') NOT NULL DEFAULT 'en_cours',
  `retard_restitution` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_trajets_reservation` (`reservation_id`),
  KEY `idx_trajets_user` (`utilisateur_id`, `statut`),
  CONSTRAINT `fk_trajets_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trajets_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trajets_vehicule` FOREIGN KEY (`vehicule_id`) REFERENCES `vehicules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Photographies (4 départ + 4 retour, plafond global de 40 fichiers conservés — RG04 / RG05)
CREATE TABLE `photographies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` INT UNSIGNED NOT NULL,
  `trajet_id` INT UNSIGNED NULL,
  `phase` ENUM('depart', 'retour') NOT NULL,
  `angle` ENUM('avant', 'arriere', 'gauche', 'droite') NOT NULL,
  `emplacement_prive` VARCHAR(255) NOT NULL,
  `date_ajout` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_suppression` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_photos_reservation` (`reservation_id`, `phase`),
  KEY `idx_photos_purge` (`date_suppression`, `date_ajout`),
  CONSTRAINT `fk_photos_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_photos_trajet` FOREIGN KEY (`trajet_id`) REFERENCES `trajets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Avis post-trajet (lus uniquement par les administrateurs — RG09 / RG10)
CREATE TABLE `avis` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `trajet_id` INT UNSIGNED NOT NULL,
  `utilisateur_id` INT UNSIGNED NOT NULL,
  `vehicule_id` INT UNSIGNED NOT NULL,
  `note` TINYINT UNSIGNED NOT NULL,
  `categorie` VARCHAR(40) NULL,
  `commentaire` TEXT NULL,
  `probleme_securite` TINYINT(1) NOT NULL DEFAULT 0,
  `critique` TINYINT(1) NOT NULL DEFAULT 0,
  `statut_traitement` ENUM('a_etudier', 'en_cours', 'traite') NOT NULL DEFAULT 'a_etudier',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_avis_trajet` (`trajet_id`),
  KEY `idx_avis_critique` (`critique`, `statut_traitement`),
  CONSTRAINT `fk_avis_trajet` FOREIGN KEY (`trajet_id`) REFERENCES `trajets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_avis_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_avis_vehicule` FOREIGN KEY (`vehicule_id`) REFERENCES `vehicules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Conversations / tickets d'assistance & formulaire Contact global (F14 / F21)
CREATE TABLE `conversations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `utilisateur_id` INT UNSIGNED NULL,
  `type_conversation` ENUM('visiteur', 'utilisateur') NOT NULL DEFAULT 'visiteur',
  `categorie` VARCHAR(40) NULL,
  `objet` VARCHAR(140) NOT NULL,
  `statut` ENUM('ouvert', 'cloture') NOT NULL DEFAULT 'ouvert',
  `cloture_par` ENUM('utilisateur', 'admin') NULL,
  `nom_visiteur` VARCHAR(80) NULL,
  `prenom_visiteur` VARCHAR(80) NULL,
  `email_visiteur` VARCHAR(254) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `closed_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_conv_user_statut` (`utilisateur_id`, `statut`),
  KEY `idx_conv_statut` (`statut`),
  CONSTRAINT `fk_conv_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Messages liés aux conversations
CREATE TABLE `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` INT UNSIGNED NOT NULL,
  `auteur_id` INT UNSIGNED NULL,
  `auteur_type` ENUM('visiteur', 'utilisateur', 'admin') NOT NULL,
  `contenu` TEXT NOT NULL,
  `lu` TINYINT(1) NOT NULL DEFAULT 0,
  `canal` ENUM('site', 'email') NOT NULL DEFAULT 'site',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_msg_conv` (`conversation_id`, `created_at`),
  CONSTRAINT `fk_msg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_auteur` FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Contenus modifiables du site (FAQ, CGU, Mentions légales, Confidentialité — F18 / CU12)
CREATE TABLE `contenus_page` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `page` ENUM('faq', 'cgu', 'mentions', 'confidentialite') NOT NULL,
  `groupe_fr` VARCHAR(100) NULL,
  `groupe_en` VARCHAR(100) NULL,
  `titre_fr` VARCHAR(220) NOT NULL,
  `titre_en` VARCHAR(220) NOT NULL,
  `contenu_fr` TEXT NOT NULL,
  `contenu_en` TEXT NOT NULL,
  `ordre` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `actif` TINYINT(1) NOT NULL DEFAULT 1,
  `modifie_par_id` INT UNSIGNED NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contenus_page_ordre` (`page`, `actif`, `ordre`),
  CONSTRAINT `fk_contenus_admin` FOREIGN KEY (`modifie_par_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Notifications boîte de réception commune administrateurs
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type_notif` ENUM('inscription', 'avis', 'message') NOT NULL,
  `priorite` ENUM('normale', 'critique') NOT NULL DEFAULT 'normale',
  `statut` ENUM('a_etudier', 'en_cours', 'traite') NOT NULL DEFAULT 'a_etudier',
  `demande_id` INT UNSIGNED NULL,
  `avis_id` INT UNSIGNED NULL,
  `message_id` INT UNSIGNED NULL,
  `traite_par_id` INT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_statut_prio` (`statut`, `priorite`, `created_at`),
  CONSTRAINT `fk_notif_demande` FOREIGN KEY (`demande_id`) REFERENCES `demandes_inscription` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notif_avis` FOREIGN KEY (`avis_id`) REFERENCES `avis` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notif_message` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notif_admin` FOREIGN KEY (`traite_par_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Journal des actions administrateurs (traçabilité back-office)
CREATE TABLE `journal_admin` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NOT NULL,
  `action` VARCHAR(120) NOT NULL,
  `cible` VARCHAR(160) NOT NULL,
  `details` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_journal_admin_date` (`admin_id`, `created_at`),
  CONSTRAINT `fk_journal_admin` FOREIGN KEY (`admin_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
