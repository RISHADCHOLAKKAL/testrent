-- ============================================================================
-- SMART HOME â€“ AI-POWERED PROPERTY RENTAL & MANAGEMENT SYSTEM
-- Complete Normalized MySQL Database Schema (InnoDB, utf8mb4)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `smart_home_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;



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


-- ============================================================================
-- SMART HOME â€“ Sample Seed Data
-- Demo Password for all accounts: password
-- ============================================================================



-- 1. System Settings
INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'Smart Home'),
('listing_expiry_days', '15'),
('max_compare_properties', '4'),
('ml_api_url', 'http://127.0.0.1:5001'),
('default_notice_period_days', '30'),
('allow_demo_ml_training', '1');

-- 2. Amenities
INSERT IGNORE INTO `amenities` (`id`, `name`, `icon`, `category`) VALUES
(1, 'Wi-Fi / Fiber Internet', 'fa-wifi', 'Connectivity'),
(2, 'Air Conditioning', 'fa-snowflake', 'Comfort'),
(3, 'Car Parking', 'fa-car', 'Parking'),
(4, '24x7 Water Supply', 'fa-tint', 'Utilities'),
(5, 'Power Backup / Inverter', 'fa-bolt', 'Utilities'),
(6, 'CCTV Security', 'fa-video', 'Security'),
(7, 'Modular Kitchen', 'fa-utensils', 'Interior'),
(8, 'Washing Machine', 'fa-tshirt', 'Appliances'),
(9, 'Refrigerator', 'fa-cube', 'Appliances'),
(10, 'Solar Water Heater', 'fa-sun', 'Utilities'),
(11, 'Gym / Fitness Area', 'fa-dumbbell', 'Lifestyle'),
(12, 'Lift / Elevator', 'fa-building', 'Access');

-- 3. Users (password = "password" -> standard bcrypt hash)
INSERT IGNORE INTO `users` (`id`, `full_name`, `email`, `mobile`, `password_hash`, `role`, `can_be_owner`, `can_be_tenant`, `status`, `is_verified_email`, `is_verified_mobile`, `is_verified_owner`, `last_active_at`) VALUES
(1, 'System Administrator', 'admin@smarthome.local', '9800000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, 1, 'active', 1, 1, 1, NOW()),
(2, 'Rajesh Nair', 'rajesh.owner@smarthome.local', '9847000002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner', 1, 1, 'active', 1, 1, 1, NOW()),
(3, 'Priya Menon', 'priya.dual@smarthome.local', '9847000003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner', 1, 1, 'active', 1, 1, 1, NOW()),
(4, 'Arjun Krishnan', 'arjun.tenant@smarthome.local', '9847000004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tenant', 0, 1, 'active', 1, 1, 0, NOW()),
(5, 'Sneha Varghese', 'sneha.tenant@smarthome.local', '9847000005', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tenant', 0, 1, 'active', 1, 1, 0, NOW());

INSERT IGNORE INTO `user_profiles` (`user_id`, `address`, `district`, `locality`, `pincode`, `occupation`, `bio`) VALUES
(1, 'Smart Home HQ, Infopark', 'Ernakulam', 'Kakkanad', '682030', 'Platform Administrator', 'Managing Smart Home platform operations.'),
(2, 'Rose Garden Villa, Edappally', 'Ernakulam', 'Edappally', '682024', 'Property Investor', 'Verified property owner with residential flats and villas in Kochi.'),
(3, 'Skyline Residency, Kowdiar', 'Thiruvananthapuram', 'Kowdiar', '695003', 'Software Architect', 'Dual-role user: owns a villa in Trivandrum and rents an apartment in Kochi.'),
(4, 'Technopark Phase 1', 'Thiruvananthapuram', 'Kazhakkoottam', '695582', 'Senior Engineer', 'Looking for peaceful family-friendly apartments.'),
(5, 'Cyberpark Road', 'Kozhikode', 'Nellikkode', '673016', 'Data Analyst', 'Looking for safe, well-connected flats near IT parks.');

INSERT IGNORE INTO `notification_preferences` (`user_id`) VALUES (1),(2),(3),(4),(5);

-- 4. Locality Information
INSERT IGNORE INTO `locality_information` (`id`, `district`, `locality`, `flood_risk`, `landslide_risk`, `summer_water_scarcity`, `primary_water_source`, `road_condition`, `public_transport`, `nearby_hospitals`, `nearby_schools`, `nearby_supermarkets`, `nearby_bus_stops`, `landmarks`, `is_verified`, `updated_by`) VALUES
(1, 'Ernakulam', 'Kakkanad', 'Low', 'Low', 'Low', 'KWA Pipeline & Borewell', '4-Lane Tar Road', 'KSRTC, Private Buses, Water Metro nearby', 'Sunrise Hospital, Kusumagiri Hospital', 'Rajagiri Public School, Bhavans', 'Lulu Daily, Reliance Smart', 'Infopark Bus Stop, Civil Station', 'Infopark, SmartCity, Collectorate', 1, 1),
(2, 'Ernakulam', 'Edappally', 'Moderate', 'Low', 'Low', 'KWA Pipeline & Open Well', 'NH-66 Highway', 'Kochi Metro Edappally Station, Buses', 'Amrita Hospital, Renai Medicity', 'Campion School, Toc H', 'Lulu Mall Hypermarket', 'Edappally Toll, Metro Station', 'Lulu Mall, Edappally Church', 1, 1),
(3, 'Thiruvananthapuram', 'Kazhakkoottam', 'Low', 'Low', 'Moderate', 'Pipeline & Borewell', 'NH-66 Bypass', 'KSRTC Swift, City Buses, Railway Station', 'KIMS Health, CSI Mission Hospital', 'Sainik School, Marian Engineering', 'Mall of Travancore, Margin Free', 'Technopark Main Gate', 'Technopark, Greenfield Stadium', 1, 1),
(4, 'Thiruvananthapuram', 'Kowdiar', 'Low', 'Low', 'Low', 'KWA Pipeline', 'Wide Tar Road', 'Frequent City Buses', 'SUT Hospital, Cosmopolitan', 'Christ Nagar, Holy Angels', 'More Supermarket, Ramachandran', 'Kowdiar Square', 'Kowdiar Palace, Golf Links', 1, 1),
(5, 'Kozhikode', 'Nellikkode', 'Low', 'Low', 'Low', 'Well & Pipeline', 'Tar Road', 'City Buses & Auto Stand', 'Aster MIMS, Baby Memorial', 'Presentation HSS, NIT nearby', 'Focus Mall, HiLITE Mall', 'Thondayad Bypass', 'Cyberpark, HiLITE Mall', 1, 1),
(6, 'Thrissur', 'Punkunnam', 'Low', 'Low', 'Low', 'Well & Municipal Pipeline', 'Tar Road', 'KSRTC, Punkunnam Railway Station', 'Jubilee Mission, Westfort', 'Hari Sri Vidya Nidhi', 'Sobha City, Selex Mall', 'Punkunnam Junction', 'Vadakkunnathan Temple, Punkunnam', 1, 1);

-- 5. Properties (with unique 13-digit KSEB consumer numbers)
INSERT IGNORE INTO `properties` (
  `id`, `owner_id`, `title`, `description`, `listing_type`, `property_type`,
  `full_address`, `district`, `municipality`, `panchayat`, `locality`, `pincode`,
  `latitude`, `longitude`, `monthly_rent`, `advance_amount`, `bedrooms`, `bathrooms`, `balconies`,
  `floor_number`, `total_floors`, `built_up_area`, `land_area`, `furnishing_status`, `parking_availability`,
  `car_parking_accessible`, `available_date`, `property_rules`, `contact_preference`, `visiting_hours`,
  `kseb_consumer_number`, `kseb_verified`, `water_source`, `summer_water_availability`,
  `flood_risk`, `landslide_risk`, `road_accessibility`, `electricity_backup`, `internet_availability`,
  `solar_power`, `pet_policy`, `bachelor_policy`, `family_only_policy`, `student_policy`,
  `gate_closing_time`, `security_facilities`, `lifecycle_status`, `approval_status`,
  `last_confirmed_at`, `expires_at`, `views_count`
) VALUES
(1, 2, 'Modern 3BHK Skyline Apartment near Infopark',
 'Spacious 3BHK semi-furnished apartment with modular kitchen, inverter backup, covered car parking, and 24x7 security just 1.5 km from Infopark Phase 1.',
 'rent', 'Apartment', 'Skyline Crest, Tower B, Seaport-Airport Road, Kakkanad', 'Ernakulam', 'Thrikkakara', NULL, 'Kakkanad', '682030',
 10.0159000, 76.3419000, 24000.00, 75000.00, 3, 3, 2, 5, 12, 1450, NULL, 'Semi-Furnished', 'Car',
 1, CURDATE(), 'No smoking indoors. Society rules apply.', 'Chat & Phone', '10:00 AM - 6:30 PM',
 '1156789012341', 1, 'Pipeline', 'Adequate', 'Low', 'Low', 'Tar Road', 'Inverter', 1,
 0, 1, 1, 0, 0, '11:00 PM', '24x7 Security Guard, CCTV, Access Card', 'AVAILABLE', 'approved',
 NOW(), DATE_ADD(NOW(), INTERVAL 15 DAY), 142),

(2, 2, '2BHK Independent House with Garden in Edappally',
 'Peaceful 2BHK ground-floor independent house with open well water, spacious sit-out, and car porch near Lulu Mall.',
 'rent', 'House', 'House No 14, Rose Lane, Edappally North', 'Ernakulam', 'Kochi Corp', NULL, 'Edappally', '682024',
 10.0261000, 76.3125000, 16500.00, 50000.00, 2, 2, 1, 0, 1, 1100, 5.50, 'Unfurnished', 'Both',
 1, CURDATE(), 'Families or working professionals preferred.', 'Chat & Phone', '9:30 AM - 5:30 PM',
 '1156789012342', 1, 'Well', 'Adequate', 'Moderate', 'Low', 'Concrete Road', 'Inverter', 1,
 1, 1, 1, 0, 1, NULL, 'Compound Wall, Gate Lock', 'VISIT_SCHEDULED', 'approved',
 NOW(), DATE_ADD(NOW(), INTERVAL 15 DAY), 98),

(3, 3, 'Premium 3BHK Fully-Furnished Villa in Kowdiar',
 'Luxury 3BHK gated villa with solar power, AC in all bedrooms, modular kitchen, and landscaped lawn in prime Kowdiar.',
 'rent', 'Villa', 'Villa 7, Palm Meadows, Kowdiar', 'Thiruvananthapuram', 'Trivandrum Corp', NULL, 'Kowdiar', '695003',
 8.5241000, 76.9602000, 35000.00, 100000.00, 3, 3, 2, 0, 2, 2100, 7.00, 'Fully-Furnished', 'Both',
 1, CURDATE(), 'Family preferred. No loud parties after 10 PM.', 'Chat & Phone', '10:00 AM - 6:00 PM',
 '1145123456783', 1, 'Multiple', 'Adequate', 'Low', 'Low', 'Tar Road', 'Solar + Inverter', 1,
 1, 1, 0, 1, 0, '10:30 PM', 'Gated Community, CCTV, Security Cabin', 'OCCUPIED', 'approved',
 NOW(), DATE_ADD(NOW(), INTERVAL 15 DAY), 215),

(4, 3, 'Cozy 1BHK Studio Flat near Technopark',
 'Ideal for IT professionals & students. Fully furnished 1BHK flat with high-speed Wi-Fi, washing machine, and two-wheeler parking.',
 'rent', 'Flat', 'Flat 3A, TechNest Enclave, Kazhakkoottam', 'Thiruvananthapuram', 'Trivandrum Corp', NULL, 'Kazhakkoottam', '695582',
 8.5686000, 76.8731000, 11500.00, 30000.00, 1, 1, 1, 3, 4, 620, NULL, 'Fully-Furnished', 'Two-Wheeler',
 0, DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'Bachelors & students welcome.', 'Chat Only', '11:00 AM - 7:00 PM',
 '1145123456784', 1, 'Borewell', 'Moderate', 'Low', 'Low', 'Tar Road', 'Inverter', 1,
 0, 0, 1, 0, 1, '11:30 PM', 'CCTV, Biometric Main Door', 'AVAILABLE', 'approved',
 NOW(), DATE_ADD(NOW(), INTERVAL 15 DAY), 176),

(5, 2, '2BHK Budget Apartment near Cyberpark Kozhikode',
 'Well-ventilated 2BHK flat on 2nd floor with lift, CCTV, and KWA water connection near HiLITE Mall & Cyberpark.',
 'rent', 'Apartment', 'Green Valley Apts, 2C, Nellikkode', 'Kozhikode', 'Kozhikode Corp', NULL, 'Nellikkode', '673016',
 11.2588000, 75.8342000, 14000.00, 40000.00, 2, 2, 1, 2, 5, 1020, NULL, 'Semi-Furnished', 'Car',
 1, CURDATE(), 'Quiet residential apartment.', 'Chat & Phone', '10:00 AM - 6:00 PM',
 '1167123456785', 1, 'Pipeline', 'Adequate', 'Low', 'Low', 'Tar Road', 'Generator', 1,
 0, 0, 1, 0, 1, '10:30 PM', 'CCTV, Caretaker', 'AVAILABLE', 'approved',
 NOW(), DATE_ADD(NOW(), INTERVAL 15 DAY), 84),

(6, 2, 'Executive PG / Single Room in Punkunnam',
 'Clean, safe single/shared room with attached bathroom, Wi-Fi, and home-cooked meal option near Punkunnam Railway Station.',
 'rent', 'PG', 'Sree Nilayam, Temple Road, Punkunnam', 'Thrissur', 'Thrissur Corp', NULL, 'Punkunnam', '680002',
 10.5333000, 76.2000000, 6500.00, 15000.00, 1, 1, 0, 1, 2, 280, NULL, 'Fully-Furnished', 'Two-Wheeler',
 0, CURDATE(), 'Gate closes at 10 PM. ID proof mandatory.', 'Phone Only', '9:00 AM - 7:00 PM',
 '1155123456786', 1, 'Well', 'Adequate', 'Low', 'Low', 'Tar Road', 'Inverter', 1,
 0, 0, 1, 0, 1, '10:00 PM', 'Warden, CCTV', 'AVAILABLE', 'approved',
 NOW(), DATE_ADD(NOW(), INTERVAL 15 DAY), 67);

-- 6. Property Amenities
INSERT IGNORE INTO `property_amenities` (`property_id`, `amenity_id`) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,12),
(2,1),(2,3),(2,4),(2,5),
(3,1),(3,2),(3,3),(3,4),(3,5),(3,6),(3,7),(3,8),(3,9),(3,10),
(4,1),(4,2),(4,4),(4,5),(4,6),(4,8),(4,9),
(5,1),(5,3),(5,4),(5,5),(5,6),(5,12),
(6,1),(6,4),(6,5),(6,6);

-- 7. Property Status History
INSERT IGNORE INTO `property_status_history` (`property_id`, `old_status`, `new_status`, `changed_by`, `reason`) VALUES
(1, NULL, 'AVAILABLE', 2, 'Initial property listing published'),
(2, 'AVAILABLE', 'VISIT_SCHEDULED', 2, 'Approved visit request for tenant'),
(3, 'AVAILABLE', 'OCCUPIED', 3, 'Rental agreement AGR-2026-0001 activated');

-- 8. Visits, Applications, Agreements, Rent & Maintenance
INSERT IGNORE INTO `property_visits` (`id`, `property_id`, `tenant_id`, `visit_date`, `time_slot`, `visitor_notes`, `status`) VALUES
(1, 2, 4, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '11:00 AM - 12:00 PM', 'Interested in long-term family stay.', 'approved'),
(2, 1, 5, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '04:00 PM - 05:00 PM', 'Checking distance to Infopark.', 'pending');

INSERT IGNORE INTO `rental_applications` (`id`, `property_id`, `tenant_id`, `employment_info`, `monthly_income`, `occupants_count`, `family_or_roommate_details`, `expected_move_in_date`, `message_to_owner`, `status`) VALUES
(1, 3, 4, 'Senior Software Engineer at UST Global', 95000.00, 3, 'Family of 3 (Spouse & 1 child)', DATE_SUB(CURDATE(), INTERVAL 60 DAY), 'We take great care of properties and pay rent on time.', 'approved'),
(2, 1, 5, 'Data Analyst at TCS', 68000.00, 2, 'Sharing with colleague Sneha', DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'Looking for a 11-month lease.', 'pending');

INSERT IGNORE INTO `rental_agreements` (`id`, `agreement_code`, `property_id`, `owner_id`, `tenant_id`, `application_id`, `monthly_rent`, `advance_amount`, `security_deposit`, `start_date`, `end_date`, `notice_period_days`, `rent_due_day`, `rules_and_conditions`, `status`, `move_in_date`) VALUES
(1, 'AGR-2026-0001', 3, 3, 4, 1, 35000.00, 100000.00, 100000.00, DATE_SUB(CURDATE(), INTERVAL 60 DAY), DATE_ADD(CURDATE(), INTERVAL 270 DAY), 30, 5, 'Standard 11-month residential lease. Rent due on 5th of every month.', 'active', DATE_SUB(CURDATE(), INTERVAL 60 DAY));

INSERT IGNORE INTO `tenants` (`agreement_id`, `property_id`, `user_id`, `move_in_date`, `status`) VALUES
(1, 3, 4, DATE_SUB(CURDATE(), INTERVAL 60 DAY), 'active');

INSERT IGNORE INTO `rent_payments` (`id`, `agreement_id`, `property_id`, `tenant_id`, `billing_month`, `due_date`, `amount`, `late_fee`, `status`, `paid_at`) VALUES
(1, 1, 3, 4, DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-05'), 35000.00, 0.00, 'paid', DATE_SUB(NOW(), INTERVAL 28 DAY)),
(2, 1, 3, 4, DATE_FORMAT(CURDATE(), '%Y-%m'), DATE_FORMAT(CURDATE(), '%Y-%m-05'), 35000.00, 0.00, 'pending', NULL);

INSERT IGNORE INTO `payment_records` (`rent_payment_id`, `submitted_by`, `amount`, `payment_method`, `transaction_ref`, `notes`, `status`, `verified_by`, `verified_at`) VALUES
(1, 4, 35000.00, 'UPI', 'UPI609812345678', 'Paid via GPay', 'verified', 3, DATE_SUB(NOW(), INTERVAL 28 DAY));

INSERT IGNORE INTO `roommates` (`id`, `agreement_id`, `name`, `email`, `phone`, `rent_share_percent`) VALUES
(1, 1, 'Arjun Krishnan', 'arjun.tenant@smarthome.local', '9847000004', 60.00),
(2, 1, 'Karthik Krishnan', 'karthik@smarthome.local', '9847000099', 40.00);

INSERT IGNORE INTO `roommate_expenses` (`agreement_id`, `roommate_id`, `expense_title`, `category`, `billing_month`, `total_amount`, `share_amount`, `is_paid`, `paid_at`) VALUES
(1, 1, 'Monthly KSEB Electricity Bill', 'KSEB Electricity', DATE_FORMAT(CURDATE(), '%Y-%m'), 2400.00, 1440.00, 1, NOW()),
(1, 2, 'Monthly KSEB Electricity Bill', 'KSEB Electricity', DATE_FORMAT(CURDATE(), '%Y-%m'), 2400.00, 960.00, 0, NULL);

INSERT IGNORE INTO `maintenance_tickets` (`id`, `ticket_number`, `property_id`, `tenant_id`, `category`, `priority`, `is_emergency`, `title`, `description`, `status`, `technician_name`, `estimated_cost`) VALUES
(1, 'TKT-2026-0001', 3, 4, 'Plumbing', 'Medium', 0, 'Kitchen sink tap minor leak', 'The mixer tap in the main kitchen is dripping slowly.', 'In Progress', 'Suresh Plumber', 450.00);

INSERT IGNORE INTO `favorites` (`user_id`, `property_id`, `saved_rent`) VALUES
(4, 1, 24000.00),
(5, 1, 24000.00),
(5, 4, 11500.00);

INSERT IGNORE INTO `notifications` (`user_id`, `type`, `title`, `message`, `link`) VALUES
(2, 'visit', 'New Visit Request', 'Sneha Varghese requested a visit for Modern 3BHK Skyline Apartment near Infopark.', 'owner/visits.php'),
(4, 'rent', 'Rent Due Reminder', 'Your monthly rent of Rs. 35,000 is due this month.', 'tenant/rent.php');


-- ============================================================================
-- SMART HOME v2.0 UPGRADE MIGRATION
-- Adds columns & tables for Razorpay/HRA Receipts, E-Signatures, 360Â° Tours,
-- Service Providers, Digital Notice Board, and Tenant Trust Score.
-- ============================================================================



-- 1. Owner PAN & User Language/Theme support
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `pan_number` VARCHAR(15) NULL AFTER `mobile`,
  ADD COLUMN IF NOT EXISTS `preferred_lang` ENUM('en', 'ml') NOT NULL DEFAULT 'en' AFTER `is_verified_owner`;

-- 2. 360Â° Virtual Tour & Video Reel support on properties
ALTER TABLE `properties`
  ADD COLUMN IF NOT EXISTS `panorama_360_url` VARCHAR(255) NULL AFTER `video_tour_url`,
  ADD COLUMN IF NOT EXISTS `video_reel_path` VARCHAR(255) NULL AFTER `panorama_360_url`;

-- 3. Razorpay / UPI Gateway & HRA Receipt tracking on payment_records
ALTER TABLE `payment_records`
  ADD COLUMN IF NOT EXISTS `gateway_payment_id` VARCHAR(100) NULL AFTER `transaction_ref`,
  ADD COLUMN IF NOT EXISTS `receipt_number` VARCHAR(40) NULL AFTER `gateway_payment_id`;

-- 4. Interactive E-Signature fields on rental_agreements
ALTER TABLE `rental_agreements`
  ADD COLUMN IF NOT EXISTS `owner_signature_data` LONGTEXT NULL AFTER `rules_and_conditions`,
  ADD COLUMN IF NOT EXISTS `owner_signed_at` DATETIME NULL AFTER `owner_signature_data`,
  ADD COLUMN IF NOT EXISTS `tenant_signature_data` LONGTEXT NULL AFTER `owner_signed_at`,
  ADD COLUMN IF NOT EXISTS `tenant_signed_at` DATETIME NULL AFTER `tenant_signature_data`,
  ADD COLUMN IF NOT EXISTS `police_verification_generated_at` DATETIME NULL AFTER `tenant_signed_at`;

-- 5. Local Service Provider Directory
CREATE TABLE IF NOT EXISTS `service_providers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `category` ENUM('Plumber', 'Electrician', 'Movers & Packers', 'Cleaner', 'Carpenter', 'AC Technician', 'Internet/CCTV') NOT NULL,
  `district` VARCHAR(80) NOT NULL,
  `locality` VARCHAR(120) NULL,
  `phone` VARCHAR(20) NOT NULL,
  `rate_info` VARCHAR(100) NULL DEFAULT 'â‚¹300 visit charge',
  `rating` DECIMAL(3, 2) NOT NULL DEFAULT 4.50,
  `is_verified` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sp_cat_dist` (`category`, `district`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Landlord-to-Tenant Digital Notice Board
CREATE TABLE IF NOT EXISTS `notice_board` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_id` INT UNSIGNED NOT NULL,
  `property_id` INT UNSIGNED NULL COMMENT 'NULL means all properties of this owner',
  `title` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `priority` ENUM('Normal', 'Important', 'Urgent') NOT NULL DEFAULT 'Normal',
  `expires_on` DATE NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_nb_owner` (`owner_id`),
  KEY `idx_nb_prop` (`property_id`),
  CONSTRAINT `fk_nb_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_nb_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Seed sample v2 data
UPDATE `users` SET `pan_number` = 'ABCPN1234K' WHERE `id` = 2 AND `pan_number` IS NULL;
UPDATE `users` SET `pan_number` = 'DEFPM5678L' WHERE `id` = 3 AND `pan_number` IS NULL;

UPDATE `properties`
SET `panorama_360_url` = 'https://pannellum.org/images/alma.jpg'
WHERE `id` IN (1, 3) AND `panorama_360_url` IS NULL;

UPDATE `payment_records`
SET `receipt_number` = CONCAT('HRA-', DATE_FORMAT(NOW(), '%Y'), '-', LPAD(id, 4, '0'))
WHERE `receipt_number` IS NULL;

INSERT IGNORE INTO `service_providers` (`id`, `name`, `category`, `district`, `locality`, `phone`, `rate_info`, `rating`, `is_verified`) VALUES
(1, 'Suresh K. Plumbing Works', 'Plumber', 'Ernakulam', 'Kakkanad', '9847112233', 'â‚¹300 visit + parts', 4.80, 1),
(2, 'Kerala Volt Electricians', 'Electrician', 'Ernakulam', 'Edappally', '9847223344', 'â‚¹350 visit charge', 4.70, 1),
(3, 'Cochin Safe Movers', 'Movers & Packers', 'Ernakulam', 'Vyttila', '9847334455', 'From â‚¹3,500/shift', 4.90, 1),
(4, 'Trivandrum CoolCare AC', 'AC Technician', 'Thiruvananthapuram', 'Kowdiar', '9847445566', 'â‚¹500 service', 4.65, 1),
(5, 'SparkClean Home Services', 'Cleaner', 'Thiruvananthapuram', 'Kazhakkoottam', '9847556677', 'â‚¹1,200 deep clean', 4.75, 1),
(6, 'Malabar FixIt Carpentry', 'Carpenter', 'Kozhikode', 'Nellikkode', '9847667788', 'â‚¹400 visit charge', 4.60, 1);

INSERT IGNORE INTO `notice_board` (`id`, `owner_id`, `property_id`, `title`, `message`, `priority`, `expires_on`) VALUES
(1, 3, 3, 'Overhead Water Tank Cleaning Scheduled', 'Annual overhead water tank sanitization will take place this Sunday from 9:00 AM to 12:00 PM. Please store water in advance.', 'Important', DATE_ADD(CURDATE(), INTERVAL 14 DAY)),
(2, 2, NULL, 'Monsoon Drain & Roof Inspection', 'All tenants are requested to report any roof seepage or balcony drain blockages immediately via the Maintenance Tracker.', 'Normal', DATE_ADD(CURDATE(), INTERVAL 30 DAY));


-- ============================================================================
-- SMART HOME v3.0 MASTER UPGRADE MIGRATION
-- Preserves all existing tables & records; adds Service Provider role,
-- Tenant/Owner Document Verification, Ask Information Q&A, Visit-to-Apply,
-- and Owner Complaint -> Provider Assignment -> Quotation -> Razorpay -> Review.
-- ============================================================================



-- 1. Add 'service_provider' role & verification_status to users
ALTER TABLE `users`
  MODIFY COLUMN `role` ENUM('admin', 'owner', 'tenant', 'service_provider') NOT NULL DEFAULT 'tenant',
  ADD COLUMN IF NOT EXISTS `verification_status` ENUM('not_submitted', 'pending', 'verified', 'rejected') NOT NULL DEFAULT 'not_submitted' AFTER `is_verified_owner`;

-- Mark already-verified owners as 'verified'
UPDATE `users` SET `verification_status` = 'verified' WHERE `is_verified_owner` = 1;

-- 2. Unified Tenant & Owner Document Verification table (secure storage outside public webroot)
CREATE TABLE IF NOT EXISTS `user_verifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `user_role` ENUM('owner', 'tenant') NOT NULL,
  `id_type` ENUM('aadhaar', 'voter_id', 'passport', 'driving_license', 'other') NOT NULL,
  `id_number_masked` VARCHAR(40) NOT NULL,
  `id_document_path` VARCHAR(255) NOT NULL,
  `ownership_doc_path` VARCHAR(255) NULL,
  `status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
  `rejection_reason` TEXT NULL,
  `reviewed_by` INT UNSIGNED NULL,
  `reviewed_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_uv_user` (`user_id`),
  KEY `idx_uv_status` (`status`),
  CONSTRAINT `fk_uv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_uv_admin` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Service Categories (Admin-managed)
CREATE TABLE IF NOT EXISTS `service_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sc_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `service_categories` (`name`) VALUES
('Electrician'), ('Plumber'), ('Carpenter'), ('Painter'),
('AC Technician'), ('Cleaning Service'), ('Pest Control'),
('Appliance Repair'), ('Other Maintenance Services');

-- 4. Upgrade service_providers table to link with users & support full registration/approval
ALTER TABLE `service_providers`
  MODIFY COLUMN `category` VARCHAR(80) NOT NULL,
  ADD COLUMN IF NOT EXISTS `user_id` INT UNSIGNED NULL AFTER `id`,
  ADD COLUMN IF NOT EXISTS `email` VARCHAR(160) NULL AFTER `name`,
  ADD COLUMN IF NOT EXISTS `profile_image` VARCHAR(255) NULL AFTER `phone`,
  ADD COLUMN IF NOT EXISTS `experience_years` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `profile_image`,
  ADD COLUMN IF NOT EXISTS `qualification` VARCHAR(160) NULL AFTER `experience_years`,
  ADD COLUMN IF NOT EXISTS `document_path` VARCHAR(255) NULL AFTER `qualification`,
  ADD COLUMN IF NOT EXISTS `approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved' AFTER `is_verified`,
  ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `approval_status`,
  ADD COLUMN IF NOT EXISTS `rejection_reason` VARCHAR(255) NULL AFTER `is_active`;

-- 5. Ask Information (Property Q&A between Tenant & Owner)
CREATE TABLE IF NOT EXISTS `property_questions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NOT NULL,
  `tenant_id` INT UNSIGNED NOT NULL,
  `owner_id` INT UNSIGNED NOT NULL,
  `question_text` TEXT NOT NULL,
  `reply_text` TEXT NULL,
  `replied_at` DATETIME NULL,
  `status` ENUM('open', 'answered') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pq_prop` (`property_id`),
  KEY `idx_pq_owner` (`owner_id`, `status`),
  KEY `idx_pq_tenant` (`tenant_id`),
  CONSTRAINT `fk_pq_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pq_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pq_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Extend rental_applications for Visit-to-Apply & Rental Duration
ALTER TABLE `rental_applications`
  ADD COLUMN IF NOT EXISTS `visit_id` INT UNSIGNED NULL AFTER `tenant_id`,
  ADD COLUMN IF NOT EXISTS `rental_duration_months` INT UNSIGNED NOT NULL DEFAULT 11 AFTER `expected_move_in_date`,
  ADD COLUMN IF NOT EXISTS `additional_info` TEXT NULL AFTER `message_to_owner`;

-- 7. Owner Complaints -> Service Provider Assignment -> Quotation -> Razorpay -> Review
CREATE TABLE IF NOT EXISTS `owner_complaints` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_code` VARCHAR(30) NOT NULL,
  `owner_id` INT UNSIGNED NOT NULL,
  `property_id` INT UNSIGNED NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `description` TEXT NOT NULL,
  `image_path` VARCHAR(255) NULL,
  `contact_phone` VARCHAR(20) NOT NULL,
  `assigned_provider_id` INT UNSIGNED NULL,
  `job_status` ENUM('Pending', 'Assigned', 'Accepted', 'In Progress', 'Completed', 'Rejected') NOT NULL DEFAULT 'Pending',
  `provider_notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_oc_code` (`complaint_code`),
  KEY `idx_oc_owner` (`owner_id`),
  KEY `idx_oc_provider` (`assigned_provider_id`),
  CONSTRAINT `fk_oc_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oc_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oc_prov` FOREIGN KEY (`assigned_provider_id`) REFERENCES `service_providers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_quotations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `provider_id` INT UNSIGNED NOT NULL,
  `estimated_amount` DECIMAL(10, 2) NOT NULL,
  `notes` TEXT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sq_comp` (`complaint_id`),
  CONSTRAINT `fk_sq_comp` FOREIGN KEY (`complaint_id`) REFERENCES `owner_complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sq_prov` FOREIGN KEY (`provider_id`) REFERENCES `service_providers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `quotation_id` INT UNSIGNED NOT NULL,
  `owner_id` INT UNSIGNED NOT NULL,
  `provider_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10, 2) NOT NULL,
  `razorpay_order_id` VARCHAR(100) NULL,
  `razorpay_payment_id` VARCHAR(100) NULL,
  `razorpay_signature` VARCHAR(255) NULL,
  `payment_status` ENUM('pending', 'paid', 'failed') NOT NULL DEFAULT 'pending',
  `receipt_number` VARCHAR(40) NULL,
  `paid_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_spay_comp` (`complaint_id`),
  CONSTRAINT `fk_spay_comp` FOREIGN KEY (`complaint_id`) REFERENCES `owner_complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_spay_quot` FOREIGN KEY (`quotation_id`) REFERENCES `service_quotations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `provider_id` INT UNSIGNED NOT NULL,
  `owner_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `review_text` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sr_comp` (`complaint_id`),
  CONSTRAINT `fk_sr_comp` FOREIGN KEY (`complaint_id`) REFERENCES `owner_complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sr_prov` FOREIGN KEY (`provider_id`) REFERENCES `service_providers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Razorpay Test Mode & Geocoding Settings
INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('razorpay_key_id', 'rzp_test_SmartHomeDemoKey'),
('razorpay_key_secret', 'rzp_test_SmartHomeDemoSecret');


-- ============================================================================
-- SMART HOME v4.0 â€“ FINAL VISIT & QUALITY / ITEMS CHECK BEFORE AGREEMENT
-- ============================================================================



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

