-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: smart_home_db
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `agreement_documents`
--

DROP TABLE IF EXISTS `agreement_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `agreement_documents` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `agreement_id` int(10) unsigned NOT NULL,
  `uploaded_by` int(10) unsigned NOT NULL,
  `document_type` enum('draft_agreement','signed_agreement','tenant_id','property_doc','other') NOT NULL DEFAULT 'signed_agreement',
  `title` varchar(150) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_agr_docs_agr` (`agreement_id`),
  KEY `fk_agr_docs_user` (`uploaded_by`),
  CONSTRAINT `fk_agr_docs_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_agr_docs_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `conversations`
--

DROP TABLE IF EXISTS `conversations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `conversations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` int(10) unsigned NOT NULL,
  `owner_id` int(10) unsigned NOT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `is_blocked` tinyint(1) NOT NULL DEFAULT 0,
  `blocked_by` int(10) unsigned DEFAULT NULL,
  `last_message_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_conv_prop_tenant` (`property_id`,`tenant_id`),
  KEY `idx_conv_owner` (`owner_id`),
  KEY `idx_conv_tenant` (`tenant_id`),
  CONSTRAINT `fk_conv_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_conv_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_conv_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `favorites`
--

DROP TABLE IF EXISTS `favorites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `favorites` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `property_id` int(10) unsigned NOT NULL,
  `saved_rent` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fav_user_prop` (`user_id`,`property_id`),
  KEY `fk_fav_prop` (`property_id`),
  CONSTRAINT `fk_fav_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fav_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `final_quality_checks`
--

DROP TABLE IF EXISTS `final_quality_checks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `final_quality_checks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `agreement_id` int(10) unsigned NOT NULL,
  `property_id` int(10) unsigned NOT NULL,
  `submitted_by` int(10) unsigned NOT NULL,
  `submitted_role` enum('owner','tenant') NOT NULL,
  `visit_date` date NOT NULL,
  `items_json` text NOT NULL,
  `overall_notes` text DEFAULT NULL,
  `status` enum('pending_confirmation','confirmed','revision_requested') NOT NULL DEFAULT 'pending_confirmation',
  `confirmed_by` int(10) unsigned DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `opposite_remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fqc_agr` (`agreement_id`),
  KEY `fk_fqc_prop` (`property_id`),
  KEY `fk_fqc_sub` (`submitted_by`),
  KEY `fk_fqc_conf` (`confirmed_by`),
  CONSTRAINT `fk_fqc_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fqc_conf` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_fqc_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fqc_sub` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `inspection_images`
--

DROP TABLE IF EXISTS `inspection_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inspection_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `inspection_id` int(10) unsigned NOT NULL,
  `item_id` int(10) unsigned DEFAULT NULL,
  `image_path` varchar(255) NOT NULL,
  `caption` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_img_insp` (`inspection_id`),
  KEY `fk_img_item` (`item_id`),
  CONSTRAINT `fk_img_insp` FOREIGN KEY (`inspection_id`) REFERENCES `property_inspections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_img_item` FOREIGN KEY (`item_id`) REFERENCES `inspection_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `inspection_items`
--

DROP TABLE IF EXISTS `inspection_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inspection_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `inspection_id` int(10) unsigned NOT NULL,
  `item_name` varchar(80) NOT NULL,
  `condition_status` enum('Good','Fair','Damaged','Missing') NOT NULL DEFAULT 'Good',
  `remarks` text DEFAULT NULL,
  `estimated_repair_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_ii_insp` (`inspection_id`),
  CONSTRAINT `fk_ii_insp` FOREIGN KEY (`inspection_id`) REFERENCES `property_inspections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `locality_information`
--

DROP TABLE IF EXISTS `locality_information`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `locality_information` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `district` varchar(80) NOT NULL,
  `locality` varchar(120) NOT NULL,
  `flood_risk` enum('Low','Moderate','High','Unknown') NOT NULL DEFAULT 'Unknown',
  `landslide_risk` enum('Low','Moderate','High','Unknown') NOT NULL DEFAULT 'Unknown',
  `summer_water_scarcity` enum('Low','Moderate','High','Unknown') NOT NULL DEFAULT 'Unknown',
  `primary_water_source` varchar(120) DEFAULT NULL,
  `road_condition` varchar(120) DEFAULT NULL,
  `public_transport` varchar(255) DEFAULT NULL,
  `nearby_hospitals` text DEFAULT NULL,
  `nearby_schools` text DEFAULT NULL,
  `nearby_supermarkets` text DEFAULT NULL,
  `nearby_bus_stops` text DEFAULT NULL,
  `landmarks` text DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_loc_dist_area` (`district`,`locality`),
  KEY `fk_loc_user` (`updated_by`),
  CONSTRAINT `fk_loc_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lookup_categories`
--

DROP TABLE IF EXISTS `lookup_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lookup_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `group_type` enum('amenity','service_category') NOT NULL,
  `name` varchar(80) NOT NULL,
  `icon` varchar(50) DEFAULT 'fa-check-circle',
  `category_group` varchar(60) DEFAULT 'General',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lc_group_name` (`group_type`,`name`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `maintenance_tickets`
--

DROP TABLE IF EXISTS `maintenance_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `maintenance_tickets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_number` varchar(25) NOT NULL,
  `property_id` int(10) unsigned NOT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `category` enum('Electrical','Plumbing','Water supply','Internet','Structural damage','Cleaning','Security','Other') NOT NULL,
  `priority` enum('Low','Medium','High') NOT NULL DEFAULT 'Medium',
  `is_emergency` tinyint(1) NOT NULL DEFAULT 0,
  `title` varchar(160) NOT NULL,
  `description` text NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('Open','In Progress','Resolved','Rejected') NOT NULL DEFAULT 'Open',
  `technician_name` varchar(120) DEFAULT NULL,
  `technician_phone` varchar(20) DEFAULT NULL,
  `estimated_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `actual_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `resolution_notes` text DEFAULT NULL,
  `tenant_feedback` text DEFAULT NULL,
  `tenant_rating` tinyint(3) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ticket_number` (`ticket_number`),
  KEY `idx_maint_prop_status` (`property_id`,`status`),
  KEY `fk_maint_tenant` (`tenant_id`),
  CONSTRAINT `fk_maint_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_maint_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` int(10) unsigned NOT NULL,
  `sender_id` int(10) unsigned NOT NULL,
  `message_text` text NOT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `is_flagged_spam` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_msg_conv` (`conversation_id`,`created_at`),
  KEY `fk_msg_sender` (`sender_id`),
  CONSTRAINT `fk_msg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ml_logs`
--

DROP TABLE IF EXISTS `ml_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ml_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `log_type` enum('rent_prediction','recommendation','hazard_prediction') NOT NULL,
  `property_id` int(10) unsigned DEFAULT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `payload_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`payload_json`)),
  `predicted_value` decimal(12,2) DEFAULT NULL,
  `min_range` decimal(12,2) DEFAULT NULL,
  `max_range` decimal(12,2) DEFAULT NULL,
  `confidence` varchar(60) DEFAULT NULL,
  `model_source` varchar(60) NOT NULL DEFAULT 'ml_api',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_mll_type_prop` (`log_type`,`property_id`),
  KEY `idx_mll_user` (`user_id`),
  KEY `fk_mll_prop` (`property_id`),
  CONSTRAINT `fk_mll_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_mll_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `notice_board`
--

DROP TABLE IF EXISTS `notice_board`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notice_board` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `owner_id` int(10) unsigned NOT NULL,
  `property_id` int(10) unsigned DEFAULT NULL COMMENT 'NULL means all properties of this owner',
  `title` varchar(160) NOT NULL,
  `message` text NOT NULL,
  `priority` enum('Normal','Important','Urgent') NOT NULL DEFAULT 'Normal',
  `expires_on` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_nb_owner` (`owner_id`),
  KEY `idx_nb_prop` (`property_id`),
  CONSTRAINT `fk_nb_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_nb_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(160) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`,`is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=68 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `owner_complaints`
--

DROP TABLE IF EXISTS `owner_complaints`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `owner_complaints` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `complaint_code` varchar(30) NOT NULL,
  `owner_id` int(10) unsigned NOT NULL,
  `property_id` int(10) unsigned NOT NULL,
  `category` varchar(80) NOT NULL,
  `description` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `contact_phone` varchar(20) NOT NULL,
  `assigned_provider_id` int(10) unsigned DEFAULT NULL,
  `job_status` enum('Pending','Assigned','Accepted','In Progress','Completed','Rejected') NOT NULL DEFAULT 'Pending',
  `provider_notes` text DEFAULT NULL,
  `owner_rating` tinyint(3) unsigned DEFAULT NULL,
  `owner_review` text DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_oc_code` (`complaint_code`),
  KEY `idx_oc_owner` (`owner_id`),
  KEY `idx_oc_provider` (`assigned_provider_id`),
  KEY `fk_oc_prop` (`property_id`),
  CONSTRAINT `fk_oc_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oc_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oc_prov` FOREIGN KEY (`assigned_provider_id`) REFERENCES `service_providers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_resets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pw_reset_user` (`user_id`),
  CONSTRAINT `fk_pw_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `payment_records`
--

DROP TABLE IF EXISTS `payment_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_records` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `rent_payment_id` int(10) unsigned NOT NULL,
  `submitted_by` int(10) unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` enum('UPI','Bank Transfer','Cash','Cheque') NOT NULL DEFAULT 'UPI',
  `transaction_ref` varchar(100) NOT NULL,
  `gateway_payment_id` varchar(100) DEFAULT NULL,
  `receipt_number` varchar(40) DEFAULT NULL,
  `receipt_path` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('submitted','verified','rejected') NOT NULL DEFAULT 'submitted',
  `verified_by` int(10) unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pay_rec_rent` (`rent_payment_id`),
  KEY `fk_pay_rec_user` (`submitted_by`),
  KEY `fk_pay_rec_verif` (`verified_by`),
  CONSTRAINT `fk_pay_rec_rent` FOREIGN KEY (`rent_payment_id`) REFERENCES `rent_payments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_rec_user` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_rec_verif` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `properties`
--

DROP TABLE IF EXISTS `properties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `properties` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `owner_id` int(10) unsigned NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `listing_type` enum('rent','sale') NOT NULL DEFAULT 'rent',
  `property_type` enum('House','Apartment','Villa','Flat','Room','PG','Hostel') NOT NULL,
  `full_address` text NOT NULL,
  `district` varchar(80) NOT NULL,
  `municipality` varchar(100) DEFAULT NULL,
  `panchayat` varchar(100) DEFAULT NULL,
  `locality` varchar(120) NOT NULL,
  `pincode` varchar(10) NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `monthly_rent` decimal(12,2) NOT NULL DEFAULT 0.00,
  `advance_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `sale_price` decimal(14,2) DEFAULT NULL,
  `bedrooms` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `bathrooms` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `balconies` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `floor_number` int(11) DEFAULT 0,
  `total_floors` int(11) DEFAULT 1,
  `built_up_area` int(10) unsigned NOT NULL DEFAULT 500,
  `land_area` decimal(10,2) DEFAULT NULL,
  `furnishing_status` enum('Unfurnished','Semi-Furnished','Fully-Furnished') NOT NULL DEFAULT 'Unfurnished',
  `parking_availability` enum('None','Two-Wheeler','Car','Both') NOT NULL DEFAULT 'None',
  `car_parking_accessible` tinyint(1) NOT NULL DEFAULT 0,
  `video_tour_url` varchar(255) DEFAULT NULL,
  `panorama_360_url` varchar(255) DEFAULT NULL,
  `video_reel_path` varchar(255) DEFAULT NULL,
  `available_date` date NOT NULL,
  `expected_vacancy_date` date DEFAULT NULL,
  `property_rules` text DEFAULT NULL,
  `contact_preference` enum('Chat & Phone','Chat Only','Phone Only') NOT NULL DEFAULT 'Chat & Phone',
  `visiting_hours` varchar(120) DEFAULT '10:00 AM - 6:00 PM',
  `kseb_consumer_number` char(13) NOT NULL,
  `kseb_verified` tinyint(1) NOT NULL DEFAULT 0,
  `kseb_exception_approved` tinyint(1) NOT NULL DEFAULT 0,
  `kseb_exception_reason` varchar(255) DEFAULT NULL,
  `water_source` enum('Well','Borewell','Pipeline','Multiple') NOT NULL DEFAULT 'Pipeline',
  `summer_water_availability` enum('Adequate','Moderate','Scarce') NOT NULL DEFAULT 'Adequate',
  `flood_risk` enum('Low','Moderate','High','Unknown') NOT NULL DEFAULT 'Unknown',
  `landslide_risk` enum('Low','Moderate','High','Unknown') NOT NULL DEFAULT 'Unknown',
  `road_accessibility` enum('Tar Road','Concrete Road','Mud Road','Narrow Lane') NOT NULL DEFAULT 'Tar Road',
  `electricity_backup` enum('None','Inverter','Generator','Solar + Inverter') NOT NULL DEFAULT 'None',
  `internet_availability` tinyint(1) NOT NULL DEFAULT 1,
  `waste_management` varchar(120) DEFAULT 'Haritha Karma Sena / Municipal',
  `solar_power` tinyint(1) NOT NULL DEFAULT 0,
  `pet_policy` tinyint(1) NOT NULL DEFAULT 0,
  `bachelor_policy` tinyint(1) NOT NULL DEFAULT 1,
  `family_only_policy` tinyint(1) NOT NULL DEFAULT 0,
  `student_policy` tinyint(1) NOT NULL DEFAULT 1,
  `gate_closing_time` varchar(40) DEFAULT NULL,
  `security_facilities` varchar(255) DEFAULT NULL,
  `lifecycle_status` enum('AVAILABLE','VISIT_SCHEDULED','OCCUPIED','NOTICE_PERIOD','AVAILABLE_SOON','TEMPORARILY_UNAVAILABLE','SOLD_OUT') NOT NULL DEFAULT 'AVAILABLE',
  `approval_status` enum('pending','approved','rejected','flagged') NOT NULL DEFAULT 'approved',
  `is_suspicious` tinyint(1) NOT NULL DEFAULT 0,
  `suspicious_reason` varchar(255) DEFAULT NULL,
  `is_duplicate_flagged` tinyint(1) NOT NULL DEFAULT 0,
  `duplicate_of_id` int(10) unsigned DEFAULT NULL,
  `is_expired_hidden` tinyint(1) NOT NULL DEFAULT 0,
  `last_confirmed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `views_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_properties_kseb` (`kseb_consumer_number`),
  KEY `idx_properties_owner` (`owner_id`),
  KEY `idx_properties_search` (`district`,`locality`,`property_type`,`lifecycle_status`,`monthly_rent`),
  KEY `idx_properties_expiry` (`is_expired_hidden`,`expires_at`),
  CONSTRAINT `fk_properties_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `property_amenities`
--

DROP TABLE IF EXISTS `property_amenities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_amenities` (
  `property_id` int(10) unsigned NOT NULL,
  `amenity_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`property_id`,`amenity_id`),
  KEY `fk_pa_lookup` (`amenity_id`),
  CONSTRAINT `fk_pa_lookup` FOREIGN KEY (`amenity_id`) REFERENCES `lookup_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pa_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `property_history_logs`
--

DROP TABLE IF EXISTS `property_history_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_history_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` int(10) unsigned NOT NULL,
  `event_type` enum('status_change','availability_confirm','rent_change') NOT NULL,
  `actor_id` int(10) unsigned DEFAULT NULL,
  `old_value` varchar(80) DEFAULT NULL,
  `new_value` varchar(80) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `effective_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_phl_prop_type` (`property_id`,`event_type`,`created_at`),
  KEY `fk_phl_actor` (`actor_id`),
  CONSTRAINT `fk_phl_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_phl_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `property_images`
--

DROP TABLE IF EXISTS `property_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` int(10) unsigned NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `caption` varchar(150) DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_prop_images_prop` (`property_id`),
  CONSTRAINT `fk_prop_images_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `property_inspections`
--

DROP TABLE IF EXISTS `property_inspections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_inspections` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `agreement_id` int(10) unsigned NOT NULL,
  `property_id` int(10) unsigned NOT NULL,
  `inspection_type` enum('move_in','move_out') NOT NULL,
  `conducted_by` int(10) unsigned NOT NULL,
  `inspector_role` enum('owner','tenant') NOT NULL,
  `inspection_date` date NOT NULL,
  `summary_notes` text DEFAULT NULL,
  `deduction_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `deduction_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_insp_agr` (`agreement_id`,`inspection_type`),
  KEY `fk_insp_prop` (`property_id`),
  KEY `fk_insp_user` (`conducted_by`),
  CONSTRAINT `fk_insp_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_insp_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_insp_user` FOREIGN KEY (`conducted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `property_questions`
--

DROP TABLE IF EXISTS `property_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_questions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` int(10) unsigned NOT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `owner_id` int(10) unsigned NOT NULL,
  `question_text` text NOT NULL,
  `reply_text` text DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `status` enum('open','answered') NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pq_prop` (`property_id`),
  KEY `idx_pq_owner` (`owner_id`,`status`),
  KEY `idx_pq_tenant` (`tenant_id`),
  CONSTRAINT `fk_pq_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pq_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pq_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `property_reports`
--

DROP TABLE IF EXISTS `property_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_reports` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` int(10) unsigned NOT NULL,
  `reported_by` int(10) unsigned NOT NULL,
  `reason` enum('Duplicate Listing','Suspicious Rent','Fake Photos','Fraud/Scam','Inappropriate Content','Other') NOT NULL,
  `details` text DEFAULT NULL,
  `status` enum('open','reviewed','resolved','dismissed') NOT NULL DEFAULT 'open',
  `admin_notes` text DEFAULT NULL,
  `reviewed_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_reports_status` (`status`),
  KEY `fk_rep_prop` (`property_id`),
  KEY `fk_rep_user` (`reported_by`),
  KEY `fk_rep_admin` (`reviewed_by`),
  CONSTRAINT `fk_rep_admin` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rep_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rep_user` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `property_views`
--

DROP TABLE IF EXISTS `property_views`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_views` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pv_prop` (`property_id`,`viewed_at`),
  KEY `idx_pv_user` (`user_id`,`viewed_at`),
  CONSTRAINT `fk_pv_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `property_visits`
--

DROP TABLE IF EXISTS `property_visits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_visits` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` int(10) unsigned NOT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `visit_date` date NOT NULL,
  `time_slot` varchar(40) NOT NULL,
  `visitor_notes` text DEFAULT NULL,
  `owner_notes` text DEFAULT NULL,
  `status` enum('pending','approved','rejected','rescheduled','cancelled','completed') NOT NULL DEFAULT 'pending',
  `visit_feedback` text DEFAULT NULL,
  `rating` tinyint(3) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_visits_prop_date` (`property_id`,`visit_date`,`status`),
  KEY `idx_visits_tenant` (`tenant_id`),
  CONSTRAINT `fk_visits_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_visits_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `rent_payments`
--

DROP TABLE IF EXISTS `rent_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rent_payments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `agreement_id` int(10) unsigned NOT NULL,
  `property_id` int(10) unsigned NOT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `billing_type` enum('rent','advance','utility') NOT NULL DEFAULT 'rent',
  `billing_month` char(7) NOT NULL COMMENT 'YYYY-MM',
  `bill_reference` varchar(80) DEFAULT NULL,
  `due_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `late_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','verification_pending','paid','overdue') NOT NULL DEFAULT 'pending',
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rent_agr_month` (`agreement_id`,`billing_month`),
  KEY `idx_rent_tenant_status` (`tenant_id`,`status`),
  KEY `fk_rent_prop` (`property_id`),
  CONSTRAINT `fk_rent_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rent_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rent_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `rental_agreements`
--

DROP TABLE IF EXISTS `rental_agreements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rental_agreements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `agreement_code` varchar(30) NOT NULL,
  `property_id` int(10) unsigned NOT NULL,
  `owner_id` int(10) unsigned NOT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `application_id` int(10) unsigned DEFAULT NULL,
  `monthly_rent` decimal(12,2) NOT NULL,
  `advance_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `security_deposit` decimal(12,2) NOT NULL DEFAULT 0.00,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `notice_period_days` int(11) NOT NULL DEFAULT 30,
  `rent_due_day` tinyint(3) unsigned NOT NULL DEFAULT 5,
  `rules_and_conditions` text DEFAULT NULL,
  `owner_signature_data` longtext DEFAULT NULL,
  `owner_signed_at` datetime DEFAULT NULL,
  `tenant_signature_data` longtext DEFAULT NULL,
  `tenant_signed_at` datetime DEFAULT NULL,
  `police_verification_generated_at` datetime DEFAULT NULL,
  `status` enum('active','notice_period','expired','terminated','renewed') NOT NULL DEFAULT 'active',
  `move_in_date` date DEFAULT NULL,
  `move_out_date` date DEFAULT NULL,
  `notice_submitted_at` datetime DEFAULT NULL,
  `expected_move_out_date` date DEFAULT NULL,
  `notice_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_agreement_code` (`agreement_code`),
  KEY `idx_agreements_prop` (`property_id`,`status`),
  KEY `idx_agreements_tenant` (`tenant_id`),
  KEY `fk_agr_owner` (`owner_id`),
  KEY `fk_agr_app` (`application_id`),
  CONSTRAINT `fk_agr_app` FOREIGN KEY (`application_id`) REFERENCES `rental_applications` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_agr_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_agr_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_agr_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `rental_applications`
--

DROP TABLE IF EXISTS `rental_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rental_applications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` int(10) unsigned NOT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `visit_id` int(10) unsigned DEFAULT NULL,
  `employment_info` varchar(200) NOT NULL,
  `monthly_income` decimal(12,2) DEFAULT NULL,
  `occupants_count` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `family_or_roommate_details` text DEFAULT NULL,
  `expected_move_in_date` date NOT NULL,
  `rental_duration_months` int(10) unsigned NOT NULL DEFAULT 11,
  `id_document_path` varchar(255) DEFAULT NULL,
  `supporting_doc_path` varchar(255) DEFAULT NULL,
  `message_to_owner` text DEFAULT NULL,
  `additional_info` text DEFAULT NULL,
  `owner_remarks` text DEFAULT NULL,
  `status` enum('pending','approved','rejected','info_requested','withdrawn') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_apps_prop_status` (`property_id`,`status`),
  KEY `idx_apps_tenant` (`tenant_id`),
  CONSTRAINT `fk_apps_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_apps_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `roommate_expenses`
--

DROP TABLE IF EXISTS `roommate_expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roommate_expenses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `agreement_id` int(10) unsigned NOT NULL,
  `roommate_id` int(10) unsigned NOT NULL,
  `expense_title` varchar(150) NOT NULL,
  `category` enum('Rent','KSEB Electricity','Water','Internet','Groceries','Other') NOT NULL DEFAULT 'Other',
  `billing_month` char(7) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `share_amount` decimal(10,2) NOT NULL,
  `is_paid` tinyint(1) NOT NULL DEFAULT 0,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rm_exp_agr` (`agreement_id`,`billing_month`),
  KEY `fk_rm_exp_rm` (`roommate_id`),
  CONSTRAINT `fk_rm_exp_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rm_exp_rm` FOREIGN KEY (`roommate_id`) REFERENCES `roommates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `roommates`
--

DROP TABLE IF EXISTS `roommates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roommates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `agreement_id` int(10) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(160) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `rent_share_percent` decimal(5,2) NOT NULL DEFAULT 50.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_roommates_agr` (`agreement_id`),
  CONSTRAINT `fk_roommates_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `saved_searches`
--

DROP TABLE IF EXISTS `saved_searches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `saved_searches` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `search_name` varchar(120) NOT NULL,
  `filters_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`filters_json`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_saved_search_user` (`user_id`),
  CONSTRAINT `fk_saved_search_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `search_logs`
--

DROP TABLE IF EXISTS `search_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `search_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `district` varchar(80) DEFAULT NULL,
  `locality` varchar(120) DEFAULT NULL,
  `property_type` varchar(40) DEFAULT NULL,
  `min_rent` decimal(12,2) DEFAULT NULL,
  `max_rent` decimal(12,2) DEFAULT NULL,
  `bhk` tinyint(3) unsigned DEFAULT NULL,
  `filters_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`filters_json`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sl_loc` (`district`,`locality`,`created_at`),
  KEY `idx_sl_user` (`user_id`),
  CONSTRAINT `fk_sl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `security_audit_logs`
--

DROP TABLE IF EXISTS `security_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `security_audit_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_type` enum('login','admin_action') NOT NULL,
  `actor_id` int(10) unsigned DEFAULT NULL,
  `email_attempted` varchar(160) DEFAULT NULL,
  `action_or_status` varchar(100) NOT NULL,
  `target_type` varchar(60) DEFAULT NULL,
  `target_id` int(10) unsigned DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sal_actor` (`actor_id`,`event_type`,`created_at`),
  KEY `idx_sal_ip_rate` (`ip_address`,`event_type`,`action_or_status`,`created_at`),
  CONSTRAINT `fk_sal_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=95 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `service_payments`
--

DROP TABLE IF EXISTS `service_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_payments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `complaint_id` int(10) unsigned NOT NULL,
  `quotation_id` int(10) unsigned NOT NULL,
  `owner_id` int(10) unsigned NOT NULL,
  `provider_id` int(10) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `razorpay_order_id` varchar(100) DEFAULT NULL,
  `razorpay_payment_id` varchar(100) DEFAULT NULL,
  `razorpay_signature` varchar(255) DEFAULT NULL,
  `payment_status` enum('pending','paid','failed') NOT NULL DEFAULT 'pending',
  `receipt_number` varchar(40) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_spay_comp` (`complaint_id`),
  KEY `fk_spay_quot` (`quotation_id`),
  CONSTRAINT `fk_spay_comp` FOREIGN KEY (`complaint_id`) REFERENCES `owner_complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_spay_quot` FOREIGN KEY (`quotation_id`) REFERENCES `service_quotations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `service_providers`
--

DROP TABLE IF EXISTS `service_providers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_providers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(160) DEFAULT NULL,
  `category` varchar(80) NOT NULL,
  `district` varchar(80) NOT NULL,
  `locality` varchar(120) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `experience_years` int(10) unsigned NOT NULL DEFAULT 1,
  `qualification` varchar(160) DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `rate_info` varchar(100) DEFAULT '₹300 visit charge',
  `rating` decimal(3,2) NOT NULL DEFAULT 4.50,
  `is_verified` tinyint(1) NOT NULL DEFAULT 1,
  `approval_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `rejection_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sp_cat_dist` (`category`,`district`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `service_quotations`
--

DROP TABLE IF EXISTS `service_quotations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_quotations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `complaint_id` int(10) unsigned NOT NULL,
  `provider_id` int(10) unsigned NOT NULL,
  `estimated_amount` decimal(10,2) NOT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sq_comp` (`complaint_id`),
  KEY `fk_sq_prov` (`provider_id`),
  CONSTRAINT `fk_sq_comp` FOREIGN KEY (`complaint_id`) REFERENCES `owner_complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sq_prov` FOREIGN KEY (`provider_id`) REFERENCES `service_providers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sys_setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `user_sessions`
--

DROP TABLE IF EXISTS `user_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_sessions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `last_activity` datetime NOT NULL,
  `is_revoked` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_sessions_sid` (`session_id`),
  KEY `idx_user_sessions_user` (`user_id`),
  CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `user_verifications`
--

DROP TABLE IF EXISTS `user_verifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_verifications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `user_role` enum('owner','tenant') NOT NULL,
  `id_type` enum('aadhaar','voter_id','passport','driving_license','other') NOT NULL,
  `id_number_masked` varchar(40) NOT NULL,
  `id_document_path` varchar(255) NOT NULL,
  `ownership_doc_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `rejection_reason` text DEFAULT NULL,
  `reviewed_by` int(10) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uv_user` (`user_id`),
  KEY `idx_uv_status` (`status`),
  KEY `fk_uv_admin` (`reviewed_by`),
  CONSTRAINT `fk_uv_admin` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_uv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(160) NOT NULL,
  `mobile` varchar(20) NOT NULL,
  `pan_number` varchar(15) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','owner','tenant','service_provider') NOT NULL DEFAULT 'tenant',
  `can_be_owner` tinyint(1) NOT NULL DEFAULT 0,
  `can_be_tenant` tinyint(1) NOT NULL DEFAULT 1,
  `status` enum('active','suspended','pending_approval','deletion_requested','deleted') NOT NULL DEFAULT 'active',
  `is_verified_email` tinyint(1) NOT NULL DEFAULT 0,
  `is_verified_mobile` tinyint(1) NOT NULL DEFAULT 0,
  `is_verified_owner` tinyint(1) NOT NULL DEFAULT 0,
  `verification_status` enum('not_submitted','pending','verified','rejected') NOT NULL DEFAULT 'not_submitted',
  `profile_photo` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `district` varchar(80) DEFAULT NULL,
  `locality` varchar(120) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `occupation` varchar(120) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `emergency_contact_name` varchar(120) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `notify_messages` tinyint(1) NOT NULL DEFAULT 1,
  `notify_visits` tinyint(1) NOT NULL DEFAULT 1,
  `notify_applications` tinyint(1) NOT NULL DEFAULT 1,
  `notify_rent` tinyint(1) NOT NULL DEFAULT 1,
  `notify_maintenance` tinyint(1) NOT NULL DEFAULT 1,
  `notify_watchlist` tinyint(1) NOT NULL DEFAULT 1,
  `notify_expiry` tinyint(1) NOT NULL DEFAULT 1,
  `preferred_lang` enum('en','ml') NOT NULL DEFAULT 'en',
  `email_verification_token` varchar(128) DEFAULT NULL,
  `mobile_otp` varchar(10) DEFAULT NULL,
  `failed_login_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_active_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_mobile` (`mobile`),
  KEY `idx_users_role_status` (`role`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping routines for database 'smart_home_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-12  8:25:00
