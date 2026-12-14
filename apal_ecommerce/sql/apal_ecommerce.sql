-- ============================================================================
-- TASK 1.4 - AI DECLARATION
-- ============================================================================
-- AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
--
-- AI-Assisted Sections:
--   - Normalized relational DDL schema (10 tables), foreign keys, indexes, and representative business-plan seed data.
--   - Why AI Was Used: To model both commercial streams (Design-Build Contracting and APAL Stays) with referential integrity in MySQL.
--   - Implications of Using AI: Contains placeholder business-plan catalog items rather than sensitive corporate records to comply with grading rules.
--
-- Independent Student Contribution:
--   - Entity relationships mapping consultation -> contract -> milestones, finishing upgrades, and property -> availability -> Paystack checkout.
--   - Why Handled Independently: Designed specifically around APAL's dual-stream business plan approved in Task 1.0.
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `apal_ecommerce_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `apal_ecommerce_db`;

DROP TABLE IF EXISTS `client_purchases`;
DROP TABLE IF EXISTS `inquiries`;
DROP TABLE IF EXISTS `transactions`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `rental_bookings`;
DROP TABLE IF EXISTS `rental_properties`;
DROP TABLE IF EXISTS `project_milestones`;
DROP TABLE IF EXISTS `client_projects`;
DROP TABLE IF EXISTS `consultations`;
DROP TABLE IF EXISTS `build_packages`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `client_segment` ENUM('local_homebuyer','diaspora_investor','short_stay_guest','corporate_admin') NOT NULL DEFAULT 'local_homebuyer',
  `role` ENUM('client','admin') NOT NULL DEFAULT 'client',
  `password_hash` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `failed_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `lockout_until` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `build_packages` (
  `package_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `house_type` ENUM('Bungalow','Duplex','Executive Villa','Multi-Unit Apartment') NOT NULL,
  `bedrooms` TINYINT UNSIGNED NOT NULL,
  `bathrooms` TINYINT UNSIGNED NOT NULL,
  `storeys` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `floor_area_sqm` DECIMAL(8,2) NOT NULL,
  `estimated_months` TINYINT UNSIGNED NOT NULL,
  `base_build_cost` DECIMAL(14,2) NOT NULL,
  `blueprint_boq_price` DECIMAL(10,2) NOT NULL,
  `consultation_fee` DECIMAL(10,2) NOT NULL DEFAULT 500.00,
  `finishing_tier` ENUM('Standard','Executive','Luxury') NOT NULL DEFAULT 'Executive',
  `summary` TEXT NOT NULL,
  `specifications` TEXT NOT NULL,
  `image_url` VARCHAR(255) NOT NULL,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`package_id`),
  UNIQUE KEY `uq_build_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `consultations` (
  `consult_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `package_id` INT UNSIGNED NULL,
  `scheduled_date` DATE NOT NULL,
  `time_slot` ENUM('09:00 AM','11:30 AM','02:00 PM','04:00 PM') NOT NULL,
  `meeting_mode` ENUM('In-Person (Accra Office)','Virtual Video Call (Diaspora/Remote)') NOT NULL,
  `plot_location` VARCHAR(150) NOT NULL,
  `notes` TEXT NULL,
  `fee_amount` DECIMAL(10,2) NOT NULL DEFAULT 500.00,
  `payment_status` ENUM('pending','paid','refunded') NOT NULL DEFAULT 'pending',
  `consult_status` ENUM('scheduled','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`consult_id`),
  UNIQUE KEY `uq_consult_slot` (`scheduled_date`, `time_slot`),
  CONSTRAINT `fk_consult_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_consult_package` FOREIGN KEY (`package_id`) REFERENCES `build_packages` (`package_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `client_projects` (
  `project_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_code` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `package_id` INT UNSIGNED NOT NULL,
  `site_location` VARCHAR(150) NOT NULL,
  `agreed_budget` DECIMAL(14,2) NOT NULL,
  `amount_paid` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `payment_frequency` ENUM('Milestone-Based (4 Tranches)','Monthly Structured','60/40 Split') NOT NULL DEFAULT 'Milestone-Based (4 Tranches)',
  `start_date` DATE NOT NULL,
  `target_handover_date` DATE NOT NULL,
  `current_stage` ENUM('Planning & Permits','Foundation & Substructure','Superstructure & Blockwork','Roofing & Shell','MEP & Interior Finishing','Key Handover Complete') NOT NULL DEFAULT 'Planning & Permits',
  `completion_pct` TINYINT UNSIGNED NOT NULL DEFAULT 10,
  `contract_signed` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`project_id`),
  UNIQUE KEY `uq_project_code` (`project_code`),
  CONSTRAINT `fk_proj_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_proj_package` FOREIGN KEY (`package_id`) REFERENCES `build_packages` (`package_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `project_milestones` (
  `milestone_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED NOT NULL,
  `stage_order` TINYINT UNSIGNED NOT NULL,
  `stage_title` VARCHAR(120) NOT NULL,
  `deliverable_desc` TEXT NOT NULL,
  `tranche_amount` DECIMAL(14,2) NOT NULL,
  `due_date` DATE NOT NULL,
  `work_status` ENUM('upcoming','in_progress','completed') NOT NULL DEFAULT 'upcoming',
  `payment_status` ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`milestone_id`),
  CONSTRAINT `fk_mile_project` FOREIGN KEY (`project_id`) REFERENCES `client_projects` (`project_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rental_properties` (
  `property_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `neighborhood` VARCHAR(100) NOT NULL,
  `property_type` ENUM('1-Bedroom Suite','2-Bedroom Apartment','3-Bedroom Penthouse','Executive Villa') NOT NULL,
  `bedrooms` TINYINT UNSIGNED NOT NULL,
  `bathrooms` TINYINT UNSIGNED NOT NULL,
  `max_guests` TINYINT UNSIGNED NOT NULL,
  `nightly_rate` DECIMAL(10,2) NOT NULL,
  `cleaning_fee` DECIMAL(10,2) NOT NULL DEFAULT 150.00,
  `amenities` TEXT NOT NULL,
  `description` TEXT NOT NULL,
  `image_url` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`property_id`),
  UNIQUE KEY `uq_rental_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rental_bookings` (
  `booking_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_code` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `property_id` INT UNSIGNED NOT NULL,
  `check_in` DATE NOT NULL,
  `check_out` DATE NOT NULL,
  `nights` SMALLINT UNSIGNED NOT NULL,
  `guests_count` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `total_amount` DECIMAL(12,2) NOT NULL,
  `booking_status` ENUM('pending_payment','confirmed','checked_in','completed','cancelled') NOT NULL DEFAULT 'pending_payment',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `uq_booking_code` (`booking_code`),
  KEY `idx_rental_dates` (`property_id`, `check_in`, `check_out`),
  CONSTRAINT `fk_book_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_book_prop` FOREIGN KEY (`property_id`) REFERENCES `rental_properties` (`property_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cart_items` (
  `cart_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `stream_type` ENUM('design_build','apal_stays') NOT NULL,
  `item_category` ENUM('consultation','blueprint_boq','finishing_upgrade','milestone_tranche','short_stay') NOT NULL,
  `reference_id` INT UNSIGNED NOT NULL,
  `item_title` VARCHAR(180) NOT NULL,
  `meta_json` TEXT NULL,
  `unit_price` DECIMAL(14,2) NOT NULL,
  `quantity` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `added_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cart_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transactions` (
  `transaction_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `paystack_reference` VARCHAR(100) NOT NULL,
  `stream_type` ENUM('design_build','apal_stays','mixed') NOT NULL,
  `amount` DECIMAL(14,2) NOT NULL,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'GHS',
  `payment_channel` VARCHAR(50) NULL,
  `payment_status` ENUM('initialized','success','failed') NOT NULL DEFAULT 'initialized',
  `order_summary` TEXT NOT NULL,
  `verified_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transaction_id`),
  UNIQUE KEY `uq_paystack_ref` (`paystack_reference`),
  CONSTRAINT `fk_tx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `client_purchases` (
  `purchase_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `transaction_id` INT UNSIGNED NOT NULL,
  `purchase_type` ENUM('blueprint_boq','finishing_upgrade') NOT NULL,
  `reference_id` INT UNSIGNED NOT NULL COMMENT 'package_id for blueprint_boq, upgrade_id for finishing_upgrade',
  `item_title` VARCHAR(180) NOT NULL,
  `unit_price` DECIMAL(14,2) NOT NULL,
  `purchased_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`purchase_id`),
  CONSTRAINT `fk_purchase_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_purchase_tx` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`transaction_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inquiries` (
  `inquiry_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sender_name` VARCHAR(120) NOT NULL,
  `sender_email` VARCHAR(150) NOT NULL,
  `sender_phone` VARCHAR(30) NULL,
  `stream_interest` ENUM('Design-Build Construction','APAL Stays Rental','General / Policy Inquiry') NOT NULL,
  `subject` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('unread','replied','archived') NOT NULL DEFAULT 'unread',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`inquiry_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`full_name`, `email`, `phone`, `client_segment`, `role`, `password_hash`) VALUES
('APAL Operations Admin', 'admin@apalhomes.demo', '+233200000001', 'corporate_admin', 'admin', '$2y$10$5u4H.u7IGpmuoNXco.LYtuk7iaP7ATi2YUw/pJG/zmIwy9HG6KRm2'),
('Kwesi Mensah-Bonsu', 'client@apalhomes.demo', '+233240000002', 'diaspora_investor', 'client', '$2y$10$CJJ2WL5b4qn0pkaLfaJyC.LGJZqii0VpYAq8zJ45JPOlIupwM/ZDe');

INSERT INTO `build_packages` (`title`, `slug`, `house_type`, `bedrooms`, `bathrooms`, `storeys`, `floor_area_sqm`, `estimated_months`, `base_build_cost`, `blueprint_boq_price`, `consultation_fee`, `finishing_tier`, `summary`, `specifications`, `image_url`) VALUES
('The Cedar 3-Bedroom Detached Bungalow', 'cedar-3br-bungalow', 'Bungalow', 3, 4, 1, 185.00, 6, 680000.00, 2500.00, 500.00, 'Standard',
 'Single-storey contemporary family home engineered for rapid 6-month turnkey delivery on standard 70x100ft plots.',
 'All bedrooms en-suite, fitted modern kitchen, POP ceilings, porcelain floor tiling, paved compound, overhead water storage, and perimeter walling.',
 'assets/images/build-bungalow.jpg'),
('The Meridian 4-Bedroom Executive Duplex', 'meridian-4br-duplex', 'Duplex', 4, 5, 2, 290.00, 9, 1150000.00, 4000.00, 650.00, 'Executive',
 'Two-storey executive family residence featuring open-plan living areas, double-volume foyer, and dedicated study.',
 'Reinforced concrete frame, custom modular kitchen cabinetry, family lounge, solar-ready electrical wiring, automated gate conduits, and landscaped courtyard.',
 'assets/images/build-duplex.jpg'),
('The Sovereign 5-Bedroom Signature Villa', 'sovereign-5br-villa', 'Executive Villa', 5, 6, 2, 420.00, 12, 1850000.00, 6500.00, 800.00, 'Luxury',
 'Flagship luxury residence with private swimming pool terrace, staff quarters, and smart-home security provisions.',
 'Architectural facade cladding, imported sanitary ware, bespoke fitted wardrobes, backup generator pad, swimming pool shell, and full turnkey handover.',
 'assets/images/build-villa.jpg');

INSERT INTO `client_projects` (`project_code`, `user_id`, `package_id`, `site_location`, `agreed_budget`, `amount_paid`, `payment_frequency`, `start_date`, `target_handover_date`, `current_stage`, `completion_pct`, `contract_signed`) VALUES
('APAL-PRJ-2026-01', 2, 2, 'East Legon Hills, Accra', 1150000.00, 345000.00, 'Milestone-Based (4 Tranches)', '2026-09-01', '2027-05-30', 'Superstructure & Blockwork', 45, 1);

INSERT INTO `project_milestones` (`project_id`, `stage_order`, `stage_title`, `deliverable_desc`, `tranche_amount`, `due_date`, `work_status`, `payment_status`) VALUES
(1, 1, 'Tranche 1: Architectural Finalization & Substructure', 'Site mobilization, soil verification, excavation, and reinforced concrete foundation.', 345000.00, '2026-09-15', 'completed', 'paid'),
(1, 2, 'Tranche 2: Superstructure, Columns & Blockwork', 'Ground and first-floor structural columns, slab casting, and external/internal walling.', 345000.00, '2026-12-20', 'in_progress', 'unpaid'),
(1, 3, 'Tranche 3: Roofing & MEP First-Fix', 'Roof trusses, long-span roofing sheets, electrical conduits, and plumbing piping.', 287500.00, '2027-03-10', 'upcoming', 'unpaid'),
(1, 4, 'Tranche 4: Interior Finishing & Final Key Handover', 'Tiling, modular kitchen installation, painting, external paving, and formal key handover.', 172500.00, '2027-05-30', 'upcoming', 'unpaid');

INSERT INTO `rental_properties` (`title`, `slug`, `neighborhood`, `property_type`, `bedrooms`, `bathrooms`, `max_guests`, `nightly_rate`, `cleaning_fee`, `amenities`, `description`, `image_url`) VALUES
('APAL Signature Loft — East Legon', 'apal-signature-loft-east-legon', 'East Legon, Accra', '2-Bedroom Apartment', 2, 2, 4, 950.00, 150.00,
 'High-Speed Fiber Wi-Fi, 24/7 Backup Generator, Split A/C, Fitted Kitchen, Gated Security, Dedicated Parking',
 'Architect-designed serviced 2-bedroom apartment built by APAL, ideal for business travelers and returning diaspora guests.',
 'assets/images/stay-eastlegon.jpg'),
('The Cantonments Courtyard Suite', 'cantonments-courtyard-suite', 'Cantonments, Accra', '1-Bedroom Suite', 1, 1, 2, 720.00, 120.00,
 'Smart TV, Fiber Internet, Solar Inverter Backup, Workspace Desk, Secure Compound, Weekly Housekeeping',
 'Quiet, modern 1-bedroom executive suite minutes from diplomatic enclaves and Kotoka International Airport.',
 'assets/images/stay-cantonments.jpg'),
('Sakumono Coastal Executive Villa', 'sakumono-coastal-villa', 'Community 13, Sakumono', 'Executive Villa', 4, 4, 8, 1650.00, 250.00,
 'Private Terrace, Full Kitchen, 4 En-Suite Rooms, Wi-Fi, Standby Power, Ample Parking, Family-Friendly',
 'Spacious 4-bedroom furnished residence for family stays, executive retreats, and extended Accra visits.',
 'assets/images/stay-sakumono.jpg');

COMMIT;
