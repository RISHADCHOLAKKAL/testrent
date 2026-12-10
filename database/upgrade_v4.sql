-- ============================================================================
-- SMART HOME v4.0 – FINAL VISIT & QUALITY / ITEMS CHECK BEFORE AGREEMENT
-- ============================================================================

USE `smart_home_db`;

CREATE TABLE IF NOT EXISTS `final_quality_checks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `agreement_id` INT UNSIGNED NOT NULL,
  `property_id` INT UNSIGNED NOT NULL,
  `submitted_by` INT UNSIGNED NOT NULL,
  `submitted_role` ENUM('owner', 'tenant') NOT NULL,
  `visit_date` DATE NOT NULL,
  `items_json` TEXT NOT NULL,
  `overall_notes` TEXT NULL,
  `status` ENUM('pending_confirmation', 'confirmed', 'revision_requested') NOT NULL DEFAULT 'pending_confirmation',
  `confirmed_by` INT UNSIGNED NULL,
  `confirmed_at` DATETIME NULL,
  `opposite_remarks` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fqc_agr` (`agreement_id`),
  CONSTRAINT `fk_fqc_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fqc_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fqc_sub` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fqc_conf` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

