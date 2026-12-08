-- ============================================================================
-- SMART HOME v3.0 MASTER UPGRADE MIGRATION
-- Preserves all existing tables & records; adds Service Provider role,
-- Tenant/Owner Document Verification, Ask Information Q&A, Visit-to-Apply,
-- and Owner Complaint -> Provider Assignment -> Quotation -> Razorpay -> Review.
-- ============================================================================

USE `smart_home_db`;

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

