-- ============================================================================
-- SMART HOME – AI-POWERED PROPERTY RENTAL & MANAGEMENT SYSTEM
-- Complete Normalized MySQL Database Schema (InnoDB, utf8mb4)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `smart_home_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `smart_home_db`;

SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. USERS & AUTHENTICATION
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `mobile` VARCHAR(20) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'owner', 'tenant') NOT NULL DEFAULT 'tenant',
  `can_be_owner` TINYINT(1) NOT NULL DEFAULT 0,
  `can_be_tenant` TINYINT(1) NOT NULL DEFAULT 1,
  `status` ENUM('active', 'suspended', 'pending_approval', 'deletion_requested', 'deleted') NOT NULL DEFAULT 'active',
  `is_verified_email` TINYINT(1) NOT NULL DEFAULT 0,
  `is_verified_mobile` TINYINT(1) NOT NULL DEFAULT 0,
  `is_verified_owner` TINYINT(1) NOT NULL DEFAULT 0,
  `email_verification_token` VARCHAR(128) NULL,
  `mobile_otp` VARCHAR(10) NULL,
  `failed_login_attempts` INT NOT NULL DEFAULT 0,
  `locked_until` DATETIME NULL,
  `last_active_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_mobile` (`mobile`),
  KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `profile_photo` VARCHAR(255) NULL,
  `address` TEXT NULL,
  `district` VARCHAR(80) NULL,
  `locality` VARCHAR(120) NULL,
  `pincode` VARCHAR(10) NULL,
  `occupation` VARCHAR(120) NULL,
  `bio` TEXT NULL,
  `emergency_contact_name` VARCHAR(120) NULL,
  `emergency_contact_phone` VARCHAR(20) NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_profiles_user_id` (`user_id`),
  CONSTRAINT `fk_user_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `owner_verifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `id_type` ENUM('aadhaar', 'pan', 'passport', 'voter_id', 'driving_license') NOT NULL,
  `id_number_masked` VARCHAR(40) NOT NULL,
  `document_path` VARCHAR(255) NOT NULL,
  `ownership_proof_path` VARCHAR(255) NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `admin_notes` TEXT NULL,
  `reviewed_by` INT UNSIGNED NULL,
  `reviewed_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_owner_verif_user` (`user_id`),
  KEY `idx_owner_verif_status` (`status`),
  CONSTRAINT `fk_owner_verif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_owner_verif_admin` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pw_reset_user` (`user_id`),
  CONSTRAINT `fk_pw_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `email_attempted` VARCHAR(160) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` VARCHAR(255) NULL,
  `status` ENUM('success', 'failed', 'blocked') NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_hist_user` (`user_id`),
  KEY `idx_login_hist_ip` (`ip_address`, `created_at`),
  CONSTRAINT `fk_login_hist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `session_id` VARCHAR(128) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` VARCHAR(255) NULL,
  `last_activity` DATETIME NOT NULL,
  `is_revoked` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_sessions_sid` (`session_id`),
  KEY `idx_user_sessions_user` (`user_id`),
  CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. PROPERTIES, KSEB DUPLICATE BLOCKER & LIFECYCLE
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `properties` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `listing_type` ENUM('rent', 'sale') NOT NULL DEFAULT 'rent',
  `property_type` ENUM('House', 'Apartment', 'Villa', 'Flat', 'Room', 'PG', 'Hostel') NOT NULL,
  `full_address` TEXT NOT NULL,
  `district` VARCHAR(80) NOT NULL,
  `municipality` VARCHAR(100) NULL,
  `panchayat` VARCHAR(100) NULL,
  `locality` VARCHAR(120) NOT NULL,
  `pincode` VARCHAR(10) NOT NULL,
  `latitude` DECIMAL(10, 7) NULL,
  `longitude` DECIMAL(10, 7) NULL,
  `monthly_rent` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `advance_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `sale_price` DECIMAL(14, 2) NULL,
  `bedrooms` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `bathrooms` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `balconies` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `floor_number` INT NULL DEFAULT 0,
  `total_floors` INT NULL DEFAULT 1,
  `built_up_area` INT UNSIGNED NOT NULL DEFAULT 500,
  `land_area` DECIMAL(10, 2) NULL,
  `furnishing_status` ENUM('Unfurnished', 'Semi-Furnished', 'Fully-Furnished') NOT NULL DEFAULT 'Unfurnished',
  `parking_availability` ENUM('None', 'Two-Wheeler', 'Car', 'Both') NOT NULL DEFAULT 'None',
  `car_parking_accessible` TINYINT(1) NOT NULL DEFAULT 0,
  `video_tour_url` VARCHAR(255) NULL,
  `available_date` DATE NOT NULL,
  `expected_vacancy_date` DATE NULL,
  `property_rules` TEXT NULL,
  `contact_preference` ENUM('Chat & Phone', 'Chat Only', 'Phone Only') NOT NULL DEFAULT 'Chat & Phone',
  `visiting_hours` VARCHAR(120) NULL DEFAULT '10:00 AM - 6:00 PM',

  -- KSEB Duplicate Blocker (13 digits, strictly UNIQUE)
  `kseb_consumer_number` CHAR(13) NOT NULL,
  `kseb_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `kseb_exception_approved` TINYINT(1) NOT NULL DEFAULT 0,
  `kseb_exception_reason` VARCHAR(255) NULL,

  -- Advanced Kerala / Regional Attributes
  `water_source` ENUM('Well', 'Borewell', 'Pipeline', 'Multiple') NOT NULL DEFAULT 'Pipeline',
  `summer_water_availability` ENUM('Adequate', 'Moderate', 'Scarce') NOT NULL DEFAULT 'Adequate',
  `flood_risk` ENUM('Low', 'Moderate', 'High', 'Unknown') NOT NULL DEFAULT 'Unknown',
  `landslide_risk` ENUM('Low', 'Moderate', 'High', 'Unknown') NOT NULL DEFAULT 'Unknown',
  `road_accessibility` ENUM('Tar Road', 'Concrete Road', 'Mud Road', 'Narrow Lane') NOT NULL DEFAULT 'Tar Road',
  `electricity_backup` ENUM('None', 'Inverter', 'Generator', 'Solar + Inverter') NOT NULL DEFAULT 'None',
  `internet_availability` TINYINT(1) NOT NULL DEFAULT 1,
  `waste_management` VARCHAR(120) NULL DEFAULT 'Haritha Karma Sena / Municipal',
  `solar_power` TINYINT(1) NOT NULL DEFAULT 0,
  `pet_policy` TINYINT(1) NOT NULL DEFAULT 0,
  `bachelor_policy` TINYINT(1) NOT NULL DEFAULT 1,
  `family_only_policy` TINYINT(1) NOT NULL DEFAULT 0,
  `student_policy` TINYINT(1) NOT NULL DEFAULT 1,
  `gate_closing_time` VARCHAR(40) NULL,
  `security_facilities` VARCHAR(255) NULL,

  -- Four-stage Lifecycle + Extended States
  `lifecycle_status` ENUM(
    'AVAILABLE',
    'VISIT_SCHEDULED',
    'OCCUPIED',
    'NOTICE_PERIOD',
    'AVAILABLE_SOON',
    'TEMPORARILY_UNAVAILABLE',
    'SOLD_OUT'
  ) NOT NULL DEFAULT 'AVAILABLE',

  -- Moderation & 15-Day Expiry
  `approval_status` ENUM('pending', 'approved', 'rejected', 'flagged') NOT NULL DEFAULT 'approved',
  `is_suspicious` TINYINT(1) NOT NULL DEFAULT 0,
  `suspicious_reason` VARCHAR(255) NULL,
  `is_duplicate_flagged` TINYINT(1) NOT NULL DEFAULT 0,
  `duplicate_of_id` INT UNSIGNED NULL,
  `is_expired_hidden` TINYINT(1) NOT NULL DEFAULT 0,
  `last_confirmed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` DATETIME NOT NULL,
  `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_properties_kseb` (`kseb_consumer_number`),
  KEY `idx_properties_owner` (`owner_id`),
  KEY `idx_properties_search` (`district`, `locality`, `property_type`, `lifecycle_status`, `monthly_rent`),
  KEY `idx_properties_expiry` (`is_expired_hidden`, `expires_at`),
  CONSTRAINT `fk_properties_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `property_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(150) NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_prop_images_prop` (`property_id`),
  CONSTRAINT `fk_prop_images_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `amenities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `icon` VARCHAR(50) NULL DEFAULT 'fa-check-circle',
  `category` VARCHAR(60) NULL DEFAULT 'General',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_amenities_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `property_amenities` (
  `property_id` INT UNSIGNED NOT NULL,
  `amenity_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`property_id`, `amenity_id`),
  CONSTRAINT `fk_pa_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pa_amenity` FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `property_status_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NOT NULL,
  `old_status` VARCHAR(40) NULL,
  `new_status` VARCHAR(40) NOT NULL,
  `changed_by` INT UNSIGNED NULL,
  `reason` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_psh_prop` (`property_id`),
  CONSTRAINT `fk_psh_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_psh_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `property_availability_confirmations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NOT NULL,
  `confirmed_by` INT UNSIGNED NOT NULL,
  `confirmed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `next_expiry_at` DATETIME NOT NULL,
  `action_type` ENUM('confirmed', 'auto_expired', 'reactivated') NOT NULL DEFAULT 'confirmed',
  PRIMARY KEY (`id`),
  KEY `idx_pac_prop` (`property_id`),
  CONSTRAINT `fk_pac_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pac_user` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rent_increase_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NOT NULL,
  `old_rent` DECIMAL(12, 2) NOT NULL,
  `new_rent` DECIMAL(12, 2) NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `effective_date` DATE NOT NULL,
  `changed_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rih_prop` (`property_id`),
  CONSTRAINT `fk_rih_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rih_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. VISITS, RENTAL APPLICATIONS & AGREEMENTS
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `property_visits` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NOT NULL,
  `tenant_id` INT UNSIGNED NOT NULL,
  `visit_date` DATE NOT NULL,
  `time_slot` VARCHAR(40) NOT NULL,
  `visitor_notes` TEXT NULL,
  `owner_notes` TEXT NULL,
  `status` ENUM('pending', 'approved', 'rejected', 'rescheduled', 'cancelled', 'completed') NOT NULL DEFAULT 'pending',
  `visit_feedback` TEXT NULL,
  `rating` TINYINT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_visits_prop_date` (`property_id`, `visit_date`, `status`),
  KEY `idx_visits_tenant` (`tenant_id`),
  CONSTRAINT `fk_visits_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_visits_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_applications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NOT NULL,
  `tenant_id` INT UNSIGNED NOT NULL,
  `employment_info` VARCHAR(200) NOT NULL,
  `monthly_income` DECIMAL(12, 2) NULL,
  `occupants_count` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `family_or_roommate_details` TEXT NULL,
  `expected_move_in_date` DATE NOT NULL,
  `id_document_path` VARCHAR(255) NULL,
  `supporting_doc_path` VARCHAR(255) NULL,
  `message_to_owner` TEXT NULL,
  `owner_remarks` TEXT NULL,
  `status` ENUM('pending', 'approved', 'rejected', 'info_requested', 'withdrawn') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_apps_prop_status` (`property_id`, `status`),
  KEY `idx_apps_tenant` (`tenant_id`),
  CONSTRAINT `fk_apps_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_apps_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_agreements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `agreement_code` VARCHAR(30) NOT NULL,
  `property_id` INT UNSIGNED NOT NULL,
  `owner_id` INT UNSIGNED NOT NULL,
  `tenant_id` INT UNSIGNED NOT NULL,
  `application_id` INT UNSIGNED NULL,
  `monthly_rent` DECIMAL(12, 2) NOT NULL,
  `advance_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `security_deposit` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `notice_period_days` INT NOT NULL DEFAULT 30,
  `rent_due_day` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `rules_and_conditions` TEXT NULL,
  `status` ENUM('active', 'notice_period', 'expired', 'terminated', 'renewed') NOT NULL DEFAULT 'active',
  `move_in_date` DATE NULL,
  `move_out_date` DATE NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_agreement_code` (`agreement_code`),
  KEY `idx_agreements_prop` (`property_id`, `status`),
  KEY `idx_agreements_tenant` (`tenant_id`),
  CONSTRAINT `fk_agr_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_agr_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_agr_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_agr_app` FOREIGN KEY (`application_id`) REFERENCES `rental_applications` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `agreement_documents` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `agreement_id` INT UNSIGNED NOT NULL,
  `uploaded_by` INT UNSIGNED NOT NULL,
  `document_type` ENUM('draft_agreement', 'signed_agreement', 'tenant_id', 'property_doc', 'other') NOT NULL DEFAULT 'signed_agreement',
  `title` VARCHAR(150) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_agr_docs_agr` (`agreement_id`),
  CONSTRAINT `fk_agr_docs_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_agr_docs_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tenants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `agreement_id` INT UNSIGNED NOT NULL,
  `property_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `move_in_date` DATE NOT NULL,
  `move_out_date` DATE NULL,
  `notice_submitted_at` DATETIME NULL,
  `expected_move_out_date` DATE NULL,
  `notice_reason` TEXT NULL,
  `status` ENUM('active', 'notice_period', 'moved_out') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tenants_prop_status` (`property_id`, `status`),
  CONSTRAINT `fk_tenants_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tenants_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tenants_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. RENT, PAYMENTS, UTILITIES & ROOMMATE SPLITTING
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `rent_payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `agreement_id` INT UNSIGNED NOT NULL,
  `property_id` INT UNSIGNED NOT NULL,
  `tenant_id` INT UNSIGNED NOT NULL,
  `billing_month` CHAR(7) NOT NULL COMMENT 'YYYY-MM',
  `due_date` DATE NOT NULL,
  `amount` DECIMAL(12, 2) NOT NULL,
  `late_fee` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `status` ENUM('pending', 'verification_pending', 'paid', 'overdue') NOT NULL DEFAULT 'pending',
  `paid_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rent_agr_month` (`agreement_id`, `billing_month`),
  KEY `idx_rent_tenant_status` (`tenant_id`, `status`),
  CONSTRAINT `fk_rent_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rent_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rent_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payment_records` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rent_payment_id` INT UNSIGNED NOT NULL,
  `submitted_by` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(12, 2) NOT NULL,
  `payment_method` ENUM('UPI', 'Bank Transfer', 'Cash', 'Cheque') NOT NULL DEFAULT 'UPI',
  `transaction_ref` VARCHAR(100) NOT NULL,
  `receipt_path` VARCHAR(255) NULL,
  `notes` TEXT NULL,
  `status` ENUM('submitted', 'verified', 'rejected') NOT NULL DEFAULT 'submitted',
  `verified_by` INT UNSIGNED NULL,
  `verified_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pay_rec_rent` (`rent_payment_id`),
  CONSTRAINT `fk_pay_rec_rent` FOREIGN KEY (`rent_payment_id`) REFERENCES `rent_payments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_rec_user` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_rec_verif` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `utility_bills` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NOT NULL,
  `agreement_id` INT UNSIGNED NULL,
  `bill_type` ENUM('KSEB Electricity', 'Water', 'Internet', 'Gas', 'Maintenance', 'Other') NOT NULL,
  `billing_month` CHAR(7) NOT NULL,
  `amount` DECIMAL(10, 2) NOT NULL,
  `due_date` DATE NOT NULL,
  `status` ENUM('pending', 'paid') NOT NULL DEFAULT 'pending',
  `bill_reference` VARCHAR(80) NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_util_agr` (`agreement_id`, `billing_month`),
  CONSTRAINT `fk_util_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_util_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_util_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `roommates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `agreement_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NULL,
  `phone` VARCHAR(20) NULL,
  `rent_share_percent` DECIMAL(5, 2) NOT NULL DEFAULT 50.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_roommates_agr` (`agreement_id`),
  CONSTRAINT `fk_roommates_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `roommate_expenses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `agreement_id` INT UNSIGNED NOT NULL,
  `roommate_id` INT UNSIGNED NOT NULL,
  `expense_title` VARCHAR(150) NOT NULL,
  `category` ENUM('Rent', 'KSEB Electricity', 'Water', 'Internet', 'Groceries', 'Other') NOT NULL DEFAULT 'Other',
  `billing_month` CHAR(7) NOT NULL,
  `total_amount` DECIMAL(10, 2) NOT NULL,
  `share_amount` DECIMAL(10, 2) NOT NULL,
  `is_paid` TINYINT(1) NOT NULL DEFAULT 0,
  `paid_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rm_exp_agr` (`agreement_id`, `billing_month`),
  CONSTRAINT `fk_rm_exp_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rm_exp_rm` FOREIGN KEY (`roommate_id`) REFERENCES `roommates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. MAINTENANCE & CONDITION INSPECTIONS
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `maintenance_tickets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_number` VARCHAR(25) NOT NULL,
  `property_id` INT UNSIGNED NOT NULL,
  `tenant_id` INT UNSIGNED NOT NULL,
  `category` ENUM('Electrical', 'Plumbing', 'Water supply', 'Internet', 'Structural damage', 'Cleaning', 'Security', 'Other') NOT NULL,
  `priority` ENUM('Low', 'Medium', 'High') NOT NULL DEFAULT 'Medium',
  `is_emergency` TINYINT(1) NOT NULL DEFAULT 0,
  `title` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `photo_path` VARCHAR(255) NULL,
  `status` ENUM('Open', 'In Progress', 'Resolved', 'Rejected') NOT NULL DEFAULT 'Open',
  `technician_name` VARCHAR(120) NULL,
  `technician_phone` VARCHAR(20) NULL,
  `estimated_cost` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `actual_cost` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `resolution_notes` TEXT NULL,
  `tenant_feedback` TEXT NULL,
  `tenant_rating` TINYINT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ticket_number` (`ticket_number`),
  KEY `idx_maint_prop_status` (`property_id`, `status`),
  CONSTRAINT `fk_maint_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_maint_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `maintenance_updates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `note` TEXT NOT NULL,
  `attachment_path` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mu_ticket` (`ticket_id`),
  CONSTRAINT `fk_mu_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `maintenance_tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mu_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `property_inspections` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `agreement_id` INT UNSIGNED NOT NULL,
  `property_id` INT UNSIGNED NOT NULL,
  `inspection_type` ENUM('move_in', 'move_out') NOT NULL,
  `conducted_by` INT UNSIGNED NOT NULL,
  `inspector_role` ENUM('owner', 'tenant') NOT NULL,
  `inspection_date` DATE NOT NULL,
  `summary_notes` TEXT NULL,
  `deduction_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `deduction_notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_insp_agr` (`agreement_id`, `inspection_type`),
  CONSTRAINT `fk_insp_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_insp_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_insp_user` FOREIGN KEY (`conducted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inspection_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inspection_id` INT UNSIGNED NOT NULL,
  `item_name` VARCHAR(80) NOT NULL,
  `condition_status` ENUM('Good', 'Fair', 'Damaged', 'Missing') NOT NULL DEFAULT 'Good',
  `remarks` TEXT NULL,
  `estimated_repair_cost` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_ii_insp` (`inspection_id`),
  CONSTRAINT `fk_ii_insp` FOREIGN KEY (`inspection_id`) REFERENCES `property_inspections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inspection_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inspection_id` INT UNSIGNED NOT NULL,
  `item_id` INT UNSIGNED NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(150) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_img_insp` (`inspection_id`),
  CONSTRAINT `fk_img_insp` FOREIGN KEY (`inspection_id`) REFERENCES `property_inspections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_img_item` FOREIGN KEY (`item_id`) REFERENCES `inspection_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. COMMUNICATION, FAVORITES, NOTIFICATIONS, LOCALITY & REPORTS
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `conversations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NOT NULL,
  `owner_id` INT UNSIGNED NOT NULL,
  `tenant_id` INT UNSIGNED NOT NULL,
  `is_blocked` TINYINT(1) NOT NULL DEFAULT 0,
  `blocked_by` INT UNSIGNED NULL,
  `last_message_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_conv_prop_tenant` (`property_id`, `tenant_id`),
  KEY `idx_conv_owner` (`owner_id`),
  KEY `idx_conv_tenant` (`tenant_id`),
  CONSTRAINT `fk_conv_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_conv_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_conv_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `message_text` TEXT NOT NULL,
  `attachment_path` VARCHAR(255) NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `is_flagged_spam` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_msg_conv` (`conversation_id`, `created_at`),
  CONSTRAINT `fk_msg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `favorites` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `property_id` INT UNSIGNED NOT NULL,
  `saved_rent` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fav_user_prop` (`user_id`, `property_id`),
  CONSTRAINT `fk_fav_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fav_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `saved_searches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `search_name` VARCHAR(120) NOT NULL,
  `filters_json` JSON NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_saved_search_user` (`user_id`),
  CONSTRAINT `fk_saved_search_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `type` VARCHAR(50) NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `link` VARCHAR(255) NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`, `is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notification_preferences` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `notify_messages` TINYINT(1) NOT NULL DEFAULT 1,
  `notify_visits` TINYINT(1) NOT NULL DEFAULT 1,
  `notify_applications` TINYINT(1) NOT NULL DEFAULT 1,
  `notify_rent` TINYINT(1) NOT NULL DEFAULT 1,
  `notify_maintenance` TINYINT(1) NOT NULL DEFAULT 1,
  `notify_watchlist` TINYINT(1) NOT NULL DEFAULT 1,
  `notify_expiry` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_np_user` (`user_id`),
  CONSTRAINT `fk_np_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `locality_information` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `district` VARCHAR(80) NOT NULL,
  `locality` VARCHAR(120) NOT NULL,
  `flood_risk` ENUM('Low', 'Moderate', 'High', 'Unknown') NOT NULL DEFAULT 'Unknown',
  `landslide_risk` ENUM('Low', 'Moderate', 'High', 'Unknown') NOT NULL DEFAULT 'Unknown',
  `summer_water_scarcity` ENUM('Low', 'Moderate', 'High', 'Unknown') NOT NULL DEFAULT 'Unknown',
  `primary_water_source` VARCHAR(120) NULL,
  `road_condition` VARCHAR(120) NULL,
  `public_transport` VARCHAR(255) NULL,
  `nearby_hospitals` TEXT NULL,
  `nearby_schools` TEXT NULL,
  `nearby_supermarkets` TEXT NULL,
  `nearby_bus_stops` TEXT NULL,
  `landmarks` TEXT NULL,
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `updated_by` INT UNSIGNED NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_loc_dist_area` (`district`, `locality`),
  CONSTRAINT `fk_loc_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `property_reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NOT NULL,
  `reported_by` INT UNSIGNED NOT NULL,
  `reason` ENUM('Duplicate Listing', 'Suspicious Rent', 'Fake Photos', 'Fraud/Scam', 'Inappropriate Content', 'Other') NOT NULL,
  `details` TEXT NULL,
  `status` ENUM('open', 'reviewed', 'resolved', 'dismissed') NOT NULL DEFAULT 'open',
  `admin_notes` TEXT NULL,
  `reviewed_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reports_status` (`status`),
  CONSTRAINT `fk_rep_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rep_user` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rep_admin` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. ANALYTICS, ML LOGS, AUDIT & SYSTEM SETTINGS
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `property_views` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `viewed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pv_prop` (`property_id`, `viewed_at`),
  KEY `idx_pv_user` (`user_id`, `viewed_at`),
  CONSTRAINT `fk_pv_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `search_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `district` VARCHAR(80) NULL,
  `locality` VARCHAR(120) NULL,
  `property_type` VARCHAR(40) NULL,
  `min_rent` DECIMAL(12, 2) NULL,
  `max_rent` DECIMAL(12, 2) NULL,
  `bhk` TINYINT UNSIGNED NULL,
  `filters_json` JSON NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sl_loc` (`district`, `locality`, `created_at`),
  KEY `idx_sl_user` (`user_id`),
  CONSTRAINT `fk_sl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rent_prediction_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NULL,
  `user_id` INT UNSIGNED NULL,
  `input_json` JSON NOT NULL,
  `predicted_rent` DECIMAL(12, 2) NOT NULL,
  `min_range` DECIMAL(12, 2) NOT NULL,
  `max_range` DECIMAL(12, 2) NOT NULL,
  `confidence` VARCHAR(30) NOT NULL,
  `model_source` VARCHAR(50) NOT NULL DEFAULT 'ml_api',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rpl_prop` (`property_id`),
  CONSTRAINT `fk_rpl_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rpl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `recommendation_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `recommended_ids_json` JSON NOT NULL,
  `algorithm_used` VARCHAR(60) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_recl_user` (`user_id`),
  CONSTRAINT `fk_recl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `target_type` VARCHAR(60) NULL,
  `target_id` INT UNSIGNED NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_admin` (`admin_id`, `created_at`),
  CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sys_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

