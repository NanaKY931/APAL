-- ============================================================================
-- Migration v2 — run this ONLY if you already imported sql/apal_ecommerce.sql
-- before this update. If you're importing the schema fresh, skip this file —
-- apal_ecommerce.sql already includes these changes.
--
-- What this adds:
--   1. users.failed_attempts / users.lockout_until — DB-backed login throttling
--      (replaces the old session-based attempt counter, which a user could
--      bypass simply by clearing cookies or opening a private window).
--   2. client_purchases — a durable record of blueprint/BoQ and finishing-
--      upgrade purchases, which previously only existed as free text in
--      transactions.order_summary and disappeared from the cart at checkout.
-- ============================================================================

USE `apal_ecommerce_db`;

ALTER TABLE `users`
  ADD COLUMN `failed_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `is_active`,
  ADD COLUMN `lockout_until` TIMESTAMP NULL DEFAULT NULL AFTER `failed_attempts`;

CREATE TABLE IF NOT EXISTS `client_purchases` (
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
