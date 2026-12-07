-- ============================================================================
-- SMART HOME v2.0 UPGRADE MIGRATION
-- Adds columns & tables for Razorpay/HRA Receipts, E-Signatures, 360° Tours,
-- Service Providers, Digital Notice Board, and Tenant Trust Score.
-- ============================================================================

USE `smart_home_db`;

-- 1. Owner PAN & User Language/Theme support
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `pan_number` VARCHAR(15) NULL AFTER `mobile`,
  ADD COLUMN IF NOT EXISTS `preferred_lang` ENUM('en', 'ml') NOT NULL DEFAULT 'en' AFTER `is_verified_owner`;

-- 2. 360° Virtual Tour & Video Reel support on properties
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
  `rate_info` VARCHAR(100) NULL DEFAULT '₹300 visit charge',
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
(1, 'Suresh K. Plumbing Works', 'Plumber', 'Ernakulam', 'Kakkanad', '9847112233', '₹300 visit + parts', 4.80, 1),
(2, 'Kerala Volt Electricians', 'Electrician', 'Ernakulam', 'Edappally', '9847223344', '₹350 visit charge', 4.70, 1),
(3, 'Cochin Safe Movers', 'Movers & Packers', 'Ernakulam', 'Vyttila', '9847334455', 'From ₹3,500/shift', 4.90, 1),
(4, 'Trivandrum CoolCare AC', 'AC Technician', 'Thiruvananthapuram', 'Kowdiar', '9847445566', '₹500 service', 4.65, 1),
(5, 'SparkClean Home Services', 'Cleaner', 'Thiruvananthapuram', 'Kazhakkoottam', '9847556677', '₹1,200 deep clean', 4.75, 1),
(6, 'Malabar FixIt Carpentry', 'Carpenter', 'Kozhikode', 'Nellikkode', '9847667788', '₹400 visit charge', 4.60, 1);

INSERT IGNORE INTO `notice_board` (`id`, `owner_id`, `property_id`, `title`, `message`, `priority`, `expires_on`) VALUES
(1, 3, 3, 'Overhead Water Tank Cleaning Scheduled', 'Annual overhead water tank sanitization will take place this Sunday from 9:00 AM to 12:00 PM. Please store water in advance.', 'Important', DATE_ADD(CURDATE(), INTERVAL 14 DAY)),
(2, 2, NULL, 'Monsoon Drain & Roof Inspection', 'All tenants are requested to report any roof seepage or balcony drain blockages immediately via the Maintenance Tracker.', 'Normal', DATE_ADD(CURDATE(), INTERVAL 30 DAY));

