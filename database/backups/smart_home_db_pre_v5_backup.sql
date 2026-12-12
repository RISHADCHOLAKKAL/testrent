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
-- Table structure for table `admin_audit_logs`
--

DROP TABLE IF EXISTS `admin_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_audit_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `target_type` varchar(60) DEFAULT NULL,
  `target_id` int(10) unsigned DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_admin` (`admin_id`,`created_at`),
  CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_audit_logs`
--

LOCK TABLES `admin_audit_logs` WRITE;
/*!40000 ALTER TABLE `admin_audit_logs` DISABLE KEYS */;
INSERT INTO `admin_audit_logs` VALUES (1,1,'user_status_active','user',2,'Admin changed user status to active','::1','2026-12-05 02:50:58'),(2,8,'account_deletion_requested','user',8,'User requested account deletion','::1','2026-12-07 11:51:59'),(3,1,'owner_verification_approved','owner_verification',1,'','::1','2026-12-07 11:54:12'),(4,1,'owner_verification_approved','owner_verification',1,'','::1','2026-12-07 12:02:53'),(5,1,'user_status_active','user',9,'Admin changed user status to active','::1','2026-12-08 14:24:56'),(6,1,'service_provider_approved','service_provider',7,'','::1','2026-12-08 14:25:34'),(7,1,'user_verification_verified','user_verification',2,'','::1','2026-12-08 15:23:53'),(8,1,'user_verification_verified','user_verification',2,'','::1','2026-12-08 15:23:54'),(9,1,'user_verification_verified','user_verification',1,'','::1','2026-12-08 15:23:57'),(10,1,'user_status_active','user',11,'Admin changed user status to active','::1','2026-12-08 15:40:20'),(11,1,'user_status_active','user',11,'Admin changed user status to active','::1','2026-12-08 15:40:25'),(12,1,'user_verification_verified','user_verification',2,'','::1','2026-12-08 15:40:34'),(13,1,'property_moderation_approved','property',11,'Approval status set to approved','::1','2026-12-08 15:41:15'),(14,1,'property_moderation_approved','property',9,'Approval status set to approved','::1','2026-12-08 15:41:18'),(15,1,'property_moderation_approved','property',9,'Approval status set to approved','::1','2026-12-08 15:41:19'),(16,1,'assign_service_provider','owner_complaint',1,'Assigned provider #1','::1','2026-12-08 15:41:22'),(17,1,'property_moderation_rejected','property',11,'Approval status set to rejected','::1','2026-12-08 15:42:16'),(18,1,'report_resolved','property_report',1,'Report status updated','::1','2026-12-08 15:42:49'),(19,1,'kseb_verified','property',7,'Admin verified KSEB consumer number','::1','2026-12-08 15:42:56'),(20,1,'kseb_verified','property',8,'Admin verified KSEB consumer number','::1','2026-12-08 15:42:59'),(21,1,'report_resolved','property_report',2,'Report status updated','::1','2026-12-08 15:43:05'),(22,1,'property_moderation_rejected','property',11,'Approval status set to rejected','::1','2026-12-08 15:43:06'),(23,1,'report_resolved','property_report',2,'Report status updated','::1','2026-12-08 15:43:33'),(24,1,'user_verification_verified','user_verification',3,'','::1','2026-12-09 12:14:53');
/*!40000 ALTER TABLE `admin_audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `agreement_documents`
--

LOCK TABLES `agreement_documents` WRITE;
/*!40000 ALTER TABLE `agreement_documents` DISABLE KEYS */;
INSERT INTO `agreement_documents` VALUES (1,4,2,'signed_agreement','t1','uploads/documents/4b18f35cf2b1a6e89931ce106cc22620.pdf','2026-12-09 12:35:03'),(2,4,2,'signed_agreement','sadf','uploads/documents/9caae8a7ff67c4c167acbb63fb828a18.pdf','2026-12-09 12:40:02');
/*!40000 ALTER TABLE `agreement_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `amenities`
--

DROP TABLE IF EXISTS `amenities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amenities` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `icon` varchar(50) DEFAULT 'fa-check-circle',
  `category` varchar(60) DEFAULT 'General',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_amenities_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `amenities`
--

LOCK TABLES `amenities` WRITE;
/*!40000 ALTER TABLE `amenities` DISABLE KEYS */;
INSERT INTO `amenities` VALUES (1,'Wi-Fi / Fiber Internet','fa-wifi','Connectivity'),(2,'Air Conditioning','fa-snowflake','Comfort'),(3,'Car Parking','fa-car','Parking'),(4,'24x7 Water Supply','fa-tint','Utilities'),(5,'Power Backup / Inverter','fa-bolt','Utilities'),(6,'CCTV Security','fa-video','Security'),(7,'Modular Kitchen','fa-utensils','Interior'),(8,'Washing Machine','fa-tshirt','Appliances'),(9,'Refrigerator','fa-cube','Appliances'),(10,'Solar Water Heater','fa-sun','Utilities'),(11,'Gym / Fitness Area','fa-dumbbell','Lifestyle'),(12,'Lift / Elevator','fa-building','Access');
/*!40000 ALTER TABLE `amenities` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `conversations`
--

LOCK TABLES `conversations` WRITE;
/*!40000 ALTER TABLE `conversations` DISABLE KEYS */;
INSERT INTO `conversations` VALUES (1,8,2,8,0,NULL,'2026-12-08 20:34:37','2026-12-08 14:35:00'),(2,7,8,2,0,NULL,'2026-12-12 07:47:16','2026-12-12 02:17:12');
/*!40000 ALTER TABLE `conversations` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `favorites`
--

LOCK TABLES `favorites` WRITE;
/*!40000 ALTER TABLE `favorites` DISABLE KEYS */;
INSERT INTO `favorites` VALUES (1,4,1,24000.00,'2026-12-05 02:41:11'),(2,5,1,24000.00,'2026-12-05 02:41:11'),(3,5,4,11500.00,'2026-12-05 02:41:11'),(6,11,8,10000.00,'2026-12-08 15:23:22'),(7,8,11,5000.00,'2026-12-08 15:41:48'),(8,8,9,10000.00,'2026-12-08 15:41:51'),(9,1,9,10000.00,'2026-12-09 11:55:08'),(11,13,4,11500.00,'2026-12-09 12:15:07');
/*!40000 ALTER TABLE `favorites` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `final_quality_checks`
--

LOCK TABLES `final_quality_checks` WRITE;
/*!40000 ALTER TABLE `final_quality_checks` DISABLE KEYS */;
INSERT INTO `final_quality_checks` VALUES (1,3,8,2,'owner','2026-12-10','[{\"item\":\"Walls & Paint\",\"status\":\"Fair\",\"notes\":\"\"},{\"item\":\"Doors & Windows\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Electricals, Fans & Lights\",\"status\":\"Fair\",\"notes\":\"\"},{\"item\":\"Plumbing & Taps\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Water Supply & Motor\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Kitchen & Appliances\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Keys, Locks & Security\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Cleanliness & Surroundings\",\"status\":\"Fair\",\"notes\":\"\"}]','','pending_confirmation',NULL,NULL,NULL,'2026-12-10 14:14:11','2026-12-10 14:16:39'),(2,2,1,2,'owner','2026-12-10','[{\"item\":\"Walls & Paint\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Doors & Windows\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Electricals, Fans & Lights\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Plumbing & Taps\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Water Supply & Motor\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Kitchen & Appliances\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Keys, Locks & Security\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Cleanliness & Surroundings\",\"status\":\"Good\",\"notes\":\"\"}]','','pending_confirmation',NULL,NULL,NULL,'2026-12-10 14:17:29','2026-12-10 14:17:29'),(3,4,6,2,'owner','2026-12-10','[{\"item\":\"Walls & Paint\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Doors & Windows\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Electricals, Fans & Lights\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Plumbing & Taps\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Water Supply & Motor\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Kitchen & Appliances\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Keys, Locks & Security\",\"status\":\"Good\",\"notes\":\"\"},{\"item\":\"Cleanliness & Surroundings\",\"status\":\"Good\",\"notes\":\"\"}]','good','pending_confirmation',NULL,NULL,NULL,'2026-12-10 14:21:57','2026-12-10 14:24:42');
/*!40000 ALTER TABLE `final_quality_checks` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `inspection_images`
--

LOCK TABLES `inspection_images` WRITE;
/*!40000 ALTER TABLE `inspection_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `inspection_images` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `inspection_items`
--

LOCK TABLES `inspection_items` WRITE;
/*!40000 ALTER TABLE `inspection_items` DISABLE KEYS */;
INSERT INTO `inspection_items` VALUES (1,1,'Walls','Good','',0.00),(2,1,'Doors','Good','',0.00),(3,1,'Windows','Good','',0.00),(4,1,'Fans','Good','',0.00),(5,1,'Lights','Good','',0.00),(6,1,'Switches','Good','',0.00),(7,1,'Taps','Good','',0.00),(8,1,'Bathroom','Good','',0.00),(9,1,'Kitchen','Good','',0.00),(10,1,'Electrical Equipment','Good','',0.00),(11,1,'Furniture','Good','',0.00),(12,1,'Other Damages','Good','',0.00),(13,2,'Walls','Good','',0.00),(14,2,'Doors','Good','',0.00),(15,2,'Windows','Good','',0.00),(16,2,'Fans','Good','',0.00),(17,2,'Lights','Good','',0.00),(18,2,'Switches','Good','',0.00),(19,2,'Taps','Good','',0.00),(20,2,'Bathroom','Good','',0.00),(21,2,'Kitchen','Good','',0.00),(22,2,'Electrical Equipment','Good','',0.00),(23,2,'Furniture','Good','',0.00),(24,2,'Other Damages','Good','',0.00);
/*!40000 ALTER TABLE `inspection_items` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `locality_information`
--

LOCK TABLES `locality_information` WRITE;
/*!40000 ALTER TABLE `locality_information` DISABLE KEYS */;
INSERT INTO `locality_information` VALUES (1,'Ernakulam','Kakkanad','Low','Low','Low','KWA Pipeline & Borewell','4-Lane Tar Road','KSRTC, Private Buses, Water Metro nearby','Sunrise Hospital, Kusumagiri Hospital','Rajagiri Public School, Bhavans','Lulu Daily, Reliance Smart','Infopark Bus Stop, Civil Station','Infopark, SmartCity, Collectorate',1,1,'2026-12-05 02:41:11'),(2,'Ernakulam','Edappally','Moderate','Low','Low','KWA Pipeline & Open Well','NH-66 Highway','Kochi Metro Edappally Station, Buses','Amrita Hospital, Renai Medicity','Campion School, Toc H','Lulu Mall Hypermarket','Edappally Toll, Metro Station','Lulu Mall, Edappally Church',1,1,'2026-12-05 02:41:11'),(3,'Thiruvananthapuram','Kazhakkoottam','Low','Low','Moderate','Pipeline & Borewell','NH-66 Bypass','KSRTC Swift, City Buses, Railway Station','KIMS Health, CSI Mission Hospital','Sainik School, Marian Engineering','Mall of Travancore, Margin Free','Technopark Main Gate','Technopark, Greenfield Stadium',1,1,'2026-12-05 02:41:11'),(4,'Thiruvananthapuram','Kowdiar','Low','Low','Low','KWA Pipeline','Wide Tar Road','Frequent City Buses','SUT Hospital, Cosmopolitan','Christ Nagar, Holy Angels','More Supermarket, Ramachandran','Kowdiar Square','Kowdiar Palace, Golf Links',1,1,'2026-12-05 02:41:11'),(5,'Kozhikode','Nellikkode','Low','Low','Low','Well & Pipeline','Tar Road','City Buses & Auto Stand','Aster MIMS, Baby Memorial','Presentation HSS, NIT nearby','Focus Mall, HiLITE Mall','Thondayad Bypass','Cyberpark, HiLITE Mall',1,1,'2026-12-05 02:41:11'),(6,'Thrissur','Punkunnam','Low','Low','Low','Well & Municipal Pipeline','Tar Road','KSRTC, Punkunnam Railway Station','Jubilee Mission, Westfort','Hari Sri Vidya Nidhi','Sobha City, Selex Mall','Punkunnam Junction','Vadakkunnathan Temple, Punkunnam',1,1,'2026-12-05 02:41:11');
/*!40000 ALTER TABLE `locality_information` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_history`
--

DROP TABLE IF EXISTS `login_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `email_attempted` varchar(160) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `status` enum('success','failed','blocked') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_login_hist_user` (`user_id`),
  KEY `idx_login_hist_ip` (`ip_address`,`created_at`),
  CONSTRAINT `fk_login_hist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_history`
--

LOCK TABLES `login_history` WRITE;
/*!40000 ALTER TABLE `login_history` DISABLE KEYS */;
INSERT INTO `login_history` VALUES (1,6,'rishad@gamil.com','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-05 02:43:34'),(2,1,'admin@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-05 02:50:34'),(3,2,'rajesh.owner@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','failed','2026-12-05 02:51:51'),(4,2,'rajesh.owner@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-05 02:52:03'),(5,7,'rishad2@gamil.com','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-05 02:58:03'),(6,4,'arjun.tenant@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-05 03:29:02'),(7,2,'rajesh.owner@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','success','2026-12-05 03:31:10'),(8,4,'arjun.tenant@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-07 11:31:39'),(9,1,'admin@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-07 11:33:41'),(10,8,'dual@gmail.com','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','failed','2026-12-07 11:47:23'),(11,8,'dual@gmail.com','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','failed','2026-12-07 11:47:27'),(12,8,'dual@gmail.com','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-07 11:47:33'),(13,1,'admin@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','success','2026-12-07 11:53:55'),(14,9,'udayip@gmail.com','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-08 14:22:33'),(15,1,'admin@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','success','2026-12-08 14:24:42'),(16,4,'arjun.tenant@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-08 14:25:47'),(17,2,'rajesh.owner@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-08 14:26:13'),(18,8,'dual@gmail.com','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-08 14:34:48'),(19,2,'rajesh.owner@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-08 14:45:45'),(20,4,'arjun.tenant@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-08 14:46:38'),(21,10,'ashon@gmail.com','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','success','2026-12-08 15:13:18'),(22,11,'ashon69@gmail.com','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-08 15:13:31'),(23,1,'admin@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','success','2026-12-08 15:23:41'),(24,1,'admin@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-08 15:38:38'),(25,1,'admin@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-09 11:52:57'),(26,2,'rajesh.owner@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-09 11:54:52'),(27,2,'rajesh.owner@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-09 11:56:00'),(28,2,'rajesh.owner@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-09 12:06:56'),(29,12,'user@smartpark.com','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-09 12:12:19'),(30,13,'admin@edusys.com','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-09 12:14:02'),(31,1,'admin@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-09 12:14:41'),(32,2,'rajesh.owner@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-09 12:15:05'),(33,2,'rajesh.owner@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','success','2026-12-10 14:12:39'),(34,2,'rajesh.owner@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','success','2026-12-10 14:13:44'),(35,2,'rajesh.owner@smarthome.local','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','success','2026-12-12 02:16:17');
/*!40000 ALTER TABLE `login_history` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `maintenance_tickets`
--

LOCK TABLES `maintenance_tickets` WRITE;
/*!40000 ALTER TABLE `maintenance_tickets` DISABLE KEYS */;
INSERT INTO `maintenance_tickets` VALUES (1,'TKT-2026-0001',3,4,'Plumbing','Medium',0,'Kitchen sink tap minor leak','The mixer tap in the main kitchen is dripping slowly.',NULL,'In Progress','Suresh Plumber',NULL,450.00,0.00,NULL,NULL,NULL,'2026-12-05 02:41:11','2026-12-05 02:41:11');
/*!40000 ALTER TABLE `maintenance_tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `maintenance_updates`
--

DROP TABLE IF EXISTS `maintenance_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `maintenance_updates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `note` text NOT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_mu_ticket` (`ticket_id`),
  KEY `fk_mu_user` (`user_id`),
  CONSTRAINT `fk_mu_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `maintenance_tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mu_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `maintenance_updates`
--

LOCK TABLES `maintenance_updates` WRITE;
/*!40000 ALTER TABLE `maintenance_updates` DISABLE KEYS */;
/*!40000 ALTER TABLE `maintenance_updates` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES (1,1,8,'hi',NULL,1,0,'2026-12-08 14:35:04'),(2,1,8,'hi',NULL,1,0,'2026-12-08 14:35:50'),(3,1,8,'ith vanno',NULL,1,0,'2026-12-08 14:35:53'),(4,1,8,'da',NULL,1,0,'2026-12-08 14:35:55'),(5,1,8,'da',NULL,1,0,'2026-12-08 14:35:56'),(6,1,8,'da',NULL,1,0,'2026-12-08 14:35:57'),(7,1,8,'halooo',NULL,1,0,'2026-12-08 15:03:55'),(8,1,2,'alow',NULL,1,0,'2026-12-08 15:04:07'),(9,1,8,'mewo',NULL,1,0,'2026-12-08 15:04:14'),(10,1,2,'alow',NULL,1,0,'2026-12-08 15:04:18'),(11,1,8,'mewo',NULL,1,0,'2026-12-08 15:04:27'),(12,1,8,'mewo',NULL,1,0,'2026-12-08 15:04:29'),(13,1,8,'mr ashone baiju',NULL,1,0,'2026-12-08 15:04:37'),(14,2,2,'hi',NULL,0,0,'2026-12-12 02:17:16');
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `notice_board`
--

LOCK TABLES `notice_board` WRITE;
/*!40000 ALTER TABLE `notice_board` DISABLE KEYS */;
INSERT INTO `notice_board` VALUES (1,3,3,'Overhead Water Tank Cleaning Scheduled','Annual overhead water tank sanitization will take place this Sunday from 9:00 AM to 12:00 PM. Please store water in advance.','Important','2026-12-21','2026-12-07 11:30:44'),(2,2,NULL,'Monsoon Drain & Roof Inspection','All tenants are requested to report any roof seepage or balcony drain blockages immediately via the Maintenance Tracker.','Normal','2027-01-06','2026-12-07 11:30:44');
/*!40000 ALTER TABLE `notice_board` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification_preferences`
--

DROP TABLE IF EXISTS `notification_preferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification_preferences` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `notify_messages` tinyint(1) NOT NULL DEFAULT 1,
  `notify_visits` tinyint(1) NOT NULL DEFAULT 1,
  `notify_applications` tinyint(1) NOT NULL DEFAULT 1,
  `notify_rent` tinyint(1) NOT NULL DEFAULT 1,
  `notify_maintenance` tinyint(1) NOT NULL DEFAULT 1,
  `notify_watchlist` tinyint(1) NOT NULL DEFAULT 1,
  `notify_expiry` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_np_user` (`user_id`),
  CONSTRAINT `fk_np_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification_preferences`
--

LOCK TABLES `notification_preferences` WRITE;
/*!40000 ALTER TABLE `notification_preferences` DISABLE KEYS */;
INSERT INTO `notification_preferences` VALUES (1,1,1,1,1,1,1,1,1),(2,2,1,1,1,1,1,1,1),(3,3,1,1,1,1,1,1,1),(4,4,1,1,1,1,1,1,1),(5,5,1,1,1,1,1,1,1),(6,6,1,1,1,1,1,1,1),(7,7,1,1,1,1,1,1,1),(8,8,1,1,1,1,1,1,1),(9,9,1,1,1,1,1,1,1),(10,10,1,1,1,1,1,1,1),(11,11,1,1,1,1,1,1,1),(12,12,1,1,1,1,1,1,1),(13,13,1,1,1,1,1,1,1);
/*!40000 ALTER TABLE `notification_preferences` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,2,'visit','New Visit Request','Sneha Varghese requested a visit for Modern 3BHK Skyline Apartment near Infopark.','owner/visits.php',0,'2026-12-05 02:41:11'),(2,4,'rent','Rent Due Reminder','Your monthly rent of Rs. 35,000 is due this month.','tenant/rent.php',0,'2026-12-05 02:41:11'),(3,6,'system','Welcome to Smart Home!','Complete your profile and verify your email/mobile from Account Settings.','auth/profile.php',0,'2026-12-05 02:43:22'),(4,2,'visit','New Visit Request','rishad requested a visit for Modern 3BHK Skyline Apartment near Infopark on 2026-12-06','owner/visits.php',0,'2026-12-05 02:50:01'),(5,6,'visit','Visit Approved','Your visit for Modern 3BHK Skyline Apartment near Infopark on 2026-12-06 was approved','tenant/visits.php',0,'2026-12-05 02:52:36'),(6,6,'visit','Visit Approved','Your visit for Modern 3BHK Skyline Apartment near Infopark on 2026-12-06 was approved','tenant/visits.php',0,'2026-12-05 02:52:42'),(7,5,'application','Application Update','Your application for Modern 3BHK Skyline Apartment near Infopark status: info_requested','tenant/applications.php',0,'2026-12-05 02:52:50'),(8,7,'system','Welcome to Smart Home!','Complete your profile and verify your email/mobile from Account Settings.','auth/profile.php',0,'2026-12-05 02:57:57'),(9,3,'notice','Move-Out Notice Submitted','Arjun Krishnan submitted a move-out notice for 2027-01-04','owner/agreements.php',0,'2026-12-05 03:29:39'),(10,2,'visit','New Visit Request','Arjun Krishnan requested a visit for Modern 3BHK Skyline Apartment near Infopark on 2026-12-05','owner/visits.php',0,'2026-12-05 03:30:28'),(11,5,'application','Application Approved!','Your rental application for Modern 3BHK Skyline Apartment near Infopark was approved. Agreement AGR-2026-0002 is active.','tenant/agreements.php',0,'2026-12-05 03:31:27'),(12,3,'rent','Rent Paid Online','Arjun Krishnan paid ₹35,000 via UPI/Gateway (pay_9D11ECD8E8ED).','owner/rent.php',0,'2026-12-07 11:33:13'),(13,8,'system','Welcome to Smart Home!','Complete your profile and verify your email/mobile from Account Settings.','auth/profile.php',1,'2026-12-07 11:47:12'),(14,8,'system','Owner Verification Approved','Your verification request was approved','owner/verification.php',1,'2026-12-07 11:54:12'),(15,8,'system','Owner Verification Approved','Your verification request was approved','owner/verification.php',1,'2026-12-07 12:02:53'),(16,1,'system','New Service Provider Registration','udayip (Electrician) registered and awaits approval.','admin/service_providers.php',0,'2026-12-08 14:22:22'),(17,9,'system','Service Provider Approved!','Your service provider account has been verified and activated.','service_provider/index.php',0,'2026-12-08 14:25:34'),(18,2,'message','New Message from rishad cm','hi','owner/messages.php?conv_id=1',1,'2026-12-08 14:35:04'),(19,2,'message','New Message from rishad cm','halooo','owner/messages.php?conv_id=1',1,'2026-12-08 15:03:55'),(20,8,'message','New Message from Rajesh Nair','alow','tenant/messages.php?conv_id=1',1,'2026-12-08 15:04:07'),(21,2,'message','New Message from rishad cm','mewo','owner/messages.php?conv_id=1',0,'2026-12-08 15:04:14'),(22,10,'system','Welcome to Smart Home!','Complete your profile and verify your email/mobile from Account Settings.','auth/profile.php',1,'2026-12-08 15:13:14'),(23,11,'system','Welcome to Smart Home!','Complete your profile and verify your email/mobile from Account Settings.','auth/profile.php',1,'2026-12-08 15:13:17'),(24,1,'verification','New Document Verification','ashon (tenant) submitted ID documents for verification.','admin/verifications.php',0,'2026-12-08 15:13:33'),(25,11,'verification','Document Verification: Verified','Your identity documents have been verified!','auth/verification.php',0,'2026-12-08 15:23:53'),(26,10,'verification','Document Verification: Verified','Your identity documents have been verified!','auth/verification.php',0,'2026-12-08 15:23:57'),(27,11,'verification','Document Verification: Verified','Your identity documents have been verified!','auth/verification.php',0,'2026-12-08 15:40:34'),(28,1,'complaint','New Owner Complaint CMP-2026-2CF6','wwww submitted a AC Technician complaint.','admin/complaints.php',0,'2026-12-08 15:41:10'),(29,8,'property','Property Approved','Your property \"ashonte kindi\" was approved by Admin.','owner/properties.php',0,'2026-12-08 15:41:15'),(30,11,'property','Property Approved','Your property \"fgdfg\" was approved by Admin.','owner/properties.php',0,'2026-12-08 15:41:18'),(31,11,'service','Provider Assigned','Suresh K. Plumbing Works was assigned to your complaint CMP-2026-2CF6','owner/complaints.php',1,'2026-12-08 15:41:22'),(32,8,'property','Property Rejected','Your property \"ashonte kindi\" was rejected by Admin.','owner/properties.php',0,'2026-12-08 15:42:16'),(33,2,'visit','New Visit Request','Rajesh Nair requested a visit for 2BHK Independent House with Garden in Edappally on 2026-12-09','owner/visits.php',0,'2026-12-09 11:57:11'),(34,2,'visit','New Visit Request','Rajesh Nair requested a visit for test1 on 2026-12-09','owner/visits.php',0,'2026-12-09 12:05:23'),(35,2,'visit','Visit Approved','Your visit for test1 on 2026-12-09 was approved','tenant/visits.php',0,'2026-12-09 12:05:52'),(36,2,'application','New Rental Application','Rajesh Nair applied for test1 (Visit #6)','owner/applications.php',0,'2026-12-09 12:07:45'),(37,2,'application','Application Submitted','Your rental application for test1 was sent to Rajesh Nair','tenant/applications.php',0,'2026-12-09 12:07:45'),(38,2,'application','Application Approved!','Your rental application for test1 was approved. Agreement AGR-2026-0003 is active.','tenant/agreements.php',0,'2026-12-09 12:08:04'),(39,2,'agreement','Agreement Signed by Owner','Owner signed agreement AGR-2026-0003','public/agreement_esign.php?id=3',0,'2026-12-09 12:09:04'),(40,2,'rent','Rent Paid Online','Rajesh Nair paid ₹10,000 via UPI/Gateway (pay_68848B8C83D3).','owner/rent.php',1,'2026-12-09 12:10:34'),(41,12,'system','Welcome to Smart Home!','Complete your profile and verify your email/mobile from Account Settings.','auth/profile.php',0,'2026-12-09 12:12:09'),(42,13,'system','Welcome to Smart Home!','Complete your profile and verify your email/mobile from Account Settings.','auth/profile.php',0,'2026-12-09 12:13:44'),(43,1,'verification','New Document Verification','t1 (tenant) submitted ID documents for verification.','admin/verifications.php',0,'2026-12-09 12:14:20'),(44,13,'verification','Document Verification: Verified','Your identity documents have been verified!','auth/verification.php',0,'2026-12-09 12:14:53'),(45,2,'question','New Property Question','t1 asked about Executive PG / Single Room in Punkunnam: kookgyvkhvhg hjkh','owner/questions.php',1,'2026-12-09 12:16:12'),(46,13,'question','Owner Replied to Your Question','Reply on Executive PG / Single Room in Punkunnam: helo','public/property_details.php?id=6',0,'2026-12-09 12:16:31'),(47,2,'visit','New Visit Request','t1 requested a visit for Executive PG / Single Room in Punkunnam on 2026-12-09','owner/visits.php',0,'2026-12-09 12:17:53'),(48,13,'visit','Visit Approved','Your visit for Executive PG / Single Room in Punkunnam on 2026-12-09 was approved','tenant/visits.php',0,'2026-12-09 12:18:18'),(49,13,'visit','Visit Completed','Your visit for Executive PG / Single Room in Punkunnam on 2026-12-09 was completed','tenant/visits.php',0,'2026-12-09 12:18:29'),(50,2,'application','New Rental Application','t1 applied for Executive PG / Single Room in Punkunnam (Visit #7)','owner/applications.php',0,'2026-12-09 12:20:27'),(51,13,'application','Application Submitted','Your rental application for Executive PG / Single Room in Punkunnam was sent to Rajesh Nair','tenant/applications.php',0,'2026-12-09 12:20:27'),(52,13,'application','Application Update','Your application for Executive PG / Single Room in Punkunnam status: info_requested','tenant/applications.php',1,'2026-12-09 12:20:55'),(53,13,'application','Application Approved!','Your rental application for Executive PG / Single Room in Punkunnam was approved. Agreement AGR-2026-0004 is active.','tenant/agreements.php',0,'2026-12-09 12:23:41'),(54,13,'application','Application Update','Your application for Executive PG / Single Room in Punkunnam status: info_requested','tenant/applications.php',0,'2026-12-09 12:23:45'),(55,2,'application','Tenant Replied to Info Request','t1 replied on Executive PG / Single Room in Punkunnam: alow','owner/applications.php',1,'2026-12-09 12:24:38'),(56,2,'agreement','Agreement Signed by Tenant','Tenant signed agreement AGR-2026-0004','public/agreement_esign.php?id=4',0,'2026-12-09 12:30:20'),(57,13,'agreement','Agreement Signed by Owner','Owner signed agreement AGR-2026-0004','public/agreement_esign.php?id=4',0,'2026-12-09 12:30:22'),(58,2,'notice','Move-Out Notice Submitted','t1 submitted a move-out notice for 2027-01-08','owner/agreements.php',0,'2026-12-09 12:34:48'),(59,5,'rent','New Rent Invoice','Rent for 2027-01 (₹24,000) is due on 2027-01-05','tenant/rent.php',0,'2026-12-09 12:43:08'),(60,13,'rent','New Rent Invoice','Rent for 2027-02 (₹6,500) is due on 2027-02-05','tenant/rent.php',1,'2026-12-09 12:43:29'),(61,2,'rent','Rent Paid Online','t1 paid ₹6,500 via UPI/Gateway (pay_A8596CDF0980).','owner/rent.php',1,'2026-12-09 12:44:12'),(62,2,'notice','Move-Out Notice Submitted','t1 submitted a move-out notice for 2027-01-08','owner/agreements.php',0,'2026-12-09 12:44:50'),(63,2,'agreement','Confirm Final Visit & Quality Check','Rajesh Nair submitted the final quality/items check for test1. Please confirm before signing the agreement.','public/final_quality_check.php?agreement_id=3',1,'2026-12-10 14:14:11'),(64,5,'agreement','Confirm Final Visit & Quality Check','Rajesh Nair submitted the final quality/items check for Modern 3BHK Skyline Apartment near Infopark. Please confirm before signing the agreement.','public/final_quality_check.php?agreement_id=2',0,'2026-12-10 14:17:29'),(65,13,'agreement','Confirm Final Visit & Quality Check','Rajesh Nair submitted the final quality/items check for Executive PG / Single Room in Punkunnam. Please confirm before signing.','public/final_quality_check.php?agreement_id=4',0,'2026-12-10 14:21:57'),(66,8,'message','New Message from Rajesh Nair','hi','owner/messages.php?conv_id=2',0,'2026-12-12 02:17:16');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `owner_complaints`
--

LOCK TABLES `owner_complaints` WRITE;
/*!40000 ALTER TABLE `owner_complaints` DISABLE KEYS */;
INSERT INTO `owner_complaints` VALUES (1,'CMP-2026-2CF6',11,9,'AC Technician','aaaaaaaaaaaaaaaaaaaaaa','uploads/maintenance/1d01af0724d53860f34c0ce249cc76af.jpg','8590443675',1,'Assigned',NULL,'2026-12-08 15:41:10','2026-12-08 15:41:22');
/*!40000 ALTER TABLE `owner_complaints` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `owner_verifications`
--

DROP TABLE IF EXISTS `owner_verifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `owner_verifications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `id_type` enum('aadhaar','pan','passport','voter_id','driving_license') NOT NULL,
  `id_number_masked` varchar(40) NOT NULL,
  `document_path` varchar(255) NOT NULL,
  `ownership_proof_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `reviewed_by` int(10) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_owner_verif_user` (`user_id`),
  KEY `idx_owner_verif_status` (`status`),
  KEY `fk_owner_verif_admin` (`reviewed_by`),
  CONSTRAINT `fk_owner_verif_admin` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_owner_verif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `owner_verifications`
--

LOCK TABLES `owner_verifications` WRITE;
/*!40000 ALTER TABLE `owner_verifications` DISABLE KEYS */;
INSERT INTO `owner_verifications` VALUES (1,8,'pan','XXXXXXXXXX2321','uploads/documents/ebe971386689640aa5d7cb45c617b44f.jpg','uploads/documents/0f0d08e930277fccf41e524df35a3408.jpg','approved','',1,'2026-12-07 17:32:53','2026-12-07 11:53:16');
/*!40000 ALTER TABLE `owner_verifications` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `password_resets`
--

LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
INSERT INTO `password_resets` VALUES (1,11,'32659db1c4927960344470c9aff06a6575af80290286bb9007cfc747a4e55e41','2026-12-09 18:28:22',NULL,'2026-12-09 11:58:22'),(2,12,'89872f363427e427f8fe637b18794c4151421db1bb67f014d8c84311065225b3','2026-12-09 18:58:30',NULL,'2026-12-09 12:28:30');
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `payment_records`
--

LOCK TABLES `payment_records` WRITE;
/*!40000 ALTER TABLE `payment_records` DISABLE KEYS */;
INSERT INTO `payment_records` VALUES (1,1,4,35000.00,'UPI','UPI609812345678',NULL,'HRA-2026-0001',NULL,'Paid via GPay','verified',3,'2026-11-07 08:11:11','2026-12-05 02:41:11'),(2,2,4,35000.00,'UPI','UPI-20261207-1195','pay_9D11ECD8E8ED','HRA-2026-0002',NULL,'Instant Razorpay/UPI Checkout','verified',3,'2026-12-07 17:03:13','2026-12-07 11:33:13'),(3,4,2,10000.00,'UPI','UPI-20261209-4865','pay_68848B8C83D3','HRA-2026-0004',NULL,'Instant Razorpay/UPI Checkout','verified',2,'2026-12-09 17:40:34','2026-12-09 12:10:34'),(4,4,2,10000.00,'UPI','UPI-20261209-9035','pay_4DC6251837BA','HRA-2026-0004',NULL,'Instant Razorpay/UPI Checkout','verified',2,'2026-12-09 17:40:35','2026-12-09 12:10:35'),(5,9,13,6500.00,'UPI','UPI-20261209-1260','pay_A8596CDF0980','HRA-2026-0009',NULL,'Instant Razorpay/UPI Checkout','verified',2,'2026-12-09 18:14:12','2026-12-09 12:44:12'),(6,5,13,6500.00,'UPI','UPI-20261209-4602','pay_54BA38436A7C','HRA-2026-0005',NULL,'Instant Razorpay/UPI Checkout','verified',2,'2026-12-09 18:14:15','2026-12-09 12:44:15');
/*!40000 ALTER TABLE `payment_records` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `properties`
--

LOCK TABLES `properties` WRITE;
/*!40000 ALTER TABLE `properties` DISABLE KEYS */;
INSERT INTO `properties` VALUES (1,2,'Modern 3BHK Skyline Apartment near Infopark','Spacious 3BHK semi-furnished apartment with modular kitchen, inverter backup, covered car parking, and 24x7 security just 1.5 km from Infopark Phase 1.','rent','Apartment','Skyline Crest, Tower B, Seaport-Airport Road, Kakkanad','Ernakulam','Thrikkakara',NULL,'Kakkanad','682030',10.0159000,76.3419000,24000.00,75000.00,NULL,3,3,2,5,12,1450,NULL,'Semi-Furnished','Car',1,NULL,'https://pannellum.org/images/alma.jpg',NULL,'2026-12-05',NULL,'No smoking indoors. Society rules apply.','Chat & Phone','10:00 AM - 6:30 PM','1156789012341',1,0,NULL,'Pipeline','Adequate','Low','Low','Tar Road','Inverter',1,'Haritha Karma Sena / Municipal',0,1,1,0,0,'11:00 PM','24x7 Security Guard, CCTV, Access Card','OCCUPIED','approved',0,NULL,0,NULL,0,'2026-12-05 08:11:11','2026-12-20 08:11:11',143,'2026-12-05 02:41:11','2026-12-07 11:30:44'),(2,2,'2BHK Independent House with Garden in Edappally','Peaceful 2BHK ground-floor independent house with open well water, spacious sit-out, and car porch near Lulu Mall.','rent','House','House No 14, Rose Lane, Edappally North','Ernakulam','Kochi Corp',NULL,'Edappally','682024',10.0261000,76.3125000,16500.00,50000.00,NULL,2,2,1,0,1,1100,5.50,'Unfurnished','Both',1,NULL,NULL,NULL,'2026-12-05',NULL,'Families or working professionals preferred.','Chat & Phone','9:30 AM - 5:30 PM','1156789012342',1,0,NULL,'Well','Adequate','Moderate','Low','Concrete Road','Inverter',1,'Haritha Karma Sena / Municipal',1,1,1,0,1,NULL,'Compound Wall, Gate Lock','VISIT_SCHEDULED','approved',0,NULL,0,NULL,0,'2026-12-05 08:11:11','2026-12-20 08:11:11',102,'2026-12-05 02:41:11','2026-12-08 15:05:41'),(3,3,'Premium 3BHK Fully-Furnished Villa in Kowdiar','Luxury 3BHK gated villa with solar power, AC in all bedrooms, modular kitchen, and landscaped lawn in prime Kowdiar.','rent','Villa','Villa 7, Palm Meadows, Kowdiar','Thiruvananthapuram','Trivandrum Corp',NULL,'Kowdiar','695003',8.5241000,76.9602000,35000.00,100000.00,NULL,3,3,2,0,2,2100,7.00,'Fully-Furnished','Both',1,NULL,'https://pannellum.org/images/alma.jpg',NULL,'2026-12-05','2027-01-04','Family preferred. No loud parties after 10 PM.','Chat & Phone','10:00 AM - 6:00 PM','1145123456783',1,0,NULL,'Multiple','Adequate','Low','Low','Tar Road','Solar + Inverter',1,'Haritha Karma Sena / Municipal',1,1,0,1,0,'10:30 PM','Gated Community, CCTV, Security Cabin','NOTICE_PERIOD','approved',0,NULL,0,NULL,0,'2026-12-05 08:11:11','2026-12-20 08:11:11',216,'2026-12-05 02:41:11','2026-12-07 11:30:44'),(4,3,'Cozy 1BHK Studio Flat near Technopark','Ideal for IT professionals & students. Fully furnished 1BHK flat with high-speed Wi-Fi, washing machine, and two-wheeler parking.','rent','Flat','Flat 3A, TechNest Enclave, Kazhakkoottam','Thiruvananthapuram','Trivandrum Corp',NULL,'Kazhakkoottam','695582',8.5686000,76.8731000,11500.00,30000.00,NULL,1,1,1,3,4,620,NULL,'Fully-Furnished','Two-Wheeler',0,NULL,NULL,NULL,'2026-12-15',NULL,'Bachelors & students welcome.','Chat Only','11:00 AM - 7:00 PM','1145123456784',1,0,NULL,'Borewell','Moderate','Low','Low','Tar Road','Inverter',1,'Haritha Karma Sena / Municipal',0,0,1,0,1,'11:30 PM','CCTV, Biometric Main Door','AVAILABLE','approved',0,NULL,0,NULL,0,'2026-12-05 08:11:11','2026-12-20 08:11:11',181,'2026-12-05 02:41:11','2026-12-08 15:42:37'),(5,2,'2BHK Budget Apartment near Cyberpark Kozhikode','Well-ventilated 2BHK flat on 2nd floor with lift, CCTV, and KWA water connection near HiLITE Mall & Cyberpark.','rent','Apartment','Green Valley Apts, 2C, Nellikkode','Kozhikode','Kozhikode Corp',NULL,'Nellikkode','673016',11.2588000,75.8342000,14000.00,40000.00,NULL,2,2,1,2,5,1020,NULL,'Semi-Furnished','Car',1,NULL,NULL,NULL,'2026-12-05',NULL,'Quiet residential apartment.','Chat & Phone','10:00 AM - 6:00 PM','1167123456785',1,0,NULL,'Pipeline','Adequate','Low','Low','Tar Road','Generator',1,'Haritha Karma Sena / Municipal',0,0,1,0,1,'10:30 PM','CCTV, Caretaker','AVAILABLE','approved',0,NULL,0,NULL,0,'2026-12-05 08:11:11','2026-12-20 08:11:11',87,'2026-12-05 02:41:11','2026-12-10 14:37:05'),(6,2,'Executive PG / Single Room in Punkunnam','Clean, safe single/shared room with attached bathroom, Wi-Fi, and home-cooked meal option near Punkunnam Railway Station.','rent','PG','Sree Nilayam, Temple Road, Punkunnam','Thrissur','Thrissur Corp',NULL,'Punkunnam','680002',10.5333000,76.2000000,6500.00,15000.00,NULL,1,1,0,1,2,280,NULL,'Fully-Furnished','Two-Wheeler',0,NULL,NULL,NULL,'2026-12-05','2027-01-08','Gate closes at 10 PM. ID proof mandatory.','Phone Only','9:00 AM - 7:00 PM','1155123456786',1,0,NULL,'Well','Adequate','Low','Low','Tar Road','Inverter',1,'Haritha Karma Sena / Municipal',0,0,1,0,1,'10:00 PM','Warden, CCTV','NOTICE_PERIOD','approved',0,NULL,0,NULL,0,'2026-12-05 08:11:11','2026-12-20 08:11:11',71,'2026-12-05 02:41:11','2026-12-09 12:44:50'),(7,8,'cheeral','Spacious 2BHK unfurnished house offering 1000 sq.ft of comfortable living space in , Thiruvananthapuram. Equipped with reliable pipeline water availability, none parking, and easy access to nearby schools, hospitals, and public transport. Listed with verified KSEB connection and transparent rental terms.','rent','House','cholakkal','Wayanad','sulthan bathery','nenmeni','cheeral','673592',NULL,NULL,4000.00,10000.00,NULL,4,2,0,1,1,1250,10.00,'Semi-Furnished','Two-Wheeler',0,'','','uploads/properties/55d4fedb297f31384a7a1233df003fdf.mp4','2026-12-07',NULL,'','Chat & Phone','10:00 AM - 6:00 PM','0923803945820',1,0,NULL,'Multiple','Adequate','Low','Low','Tar Road','None',1,'',0,0,1,0,1,'','','AVAILABLE','approved',0,NULL,0,NULL,0,'2026-12-07 17:29:44','2026-12-22 17:29:44',10,'2026-12-07 11:58:33','2026-12-12 02:17:10'),(8,2,'test1','Spacious 2BHK unfurnished house offering 1000 sq.ft of comfortable living space in Kakkanad, Thiruvananthapuram. Equipped with reliable pipeline water availability, none parking, and easy access to nearby schools, hospitals, and public transport. Listed with verified KSEB connection and transparent rental terms.','rent','House','fdd dfdfd fddfd dfdf dfdfdfd dfdfdf fdfdfdf  fdfdfdf','Thiruvananthapuram','','','Kakkanad','122334',11.6102780,76.0828100,10000.00,30000.00,NULL,2,2,1,0,1,1000,NULL,'Unfurnished','None',1,'','',NULL,'2026-12-08',NULL,'','Chat & Phone','10:00 AM - 6:00 PM','1111111111111',1,0,NULL,'Pipeline','Adequate','Unknown','Unknown','Tar Road','None',1,'',0,0,1,0,1,'','','SOLD_OUT','approved',0,NULL,0,NULL,0,'2026-12-08 19:57:57','2026-12-23 19:57:57',14,'2026-12-08 14:27:57','2026-12-09 12:12:41'),(9,11,'fgdfg','Spacious 2BHK unfurnished house offering 1000 sq.ft of comfortable living space in , Thiruvananthapuram. Equipped with reliable pipeline water availability, none parking, and easy access to nearby schools, hospitals, and public transport. Listed with verified KSEB connection and transparent rental terms.','rent','House','fghd fgh hfgh','Thiruvananthapuram','','','Kakkanad','454545',11.6102780,76.0828100,10000.00,30000.00,NULL,2,2,1,0,1,1000,NULL,'Unfurnished','None',1,'','','uploads/properties/f52211b963a37b8808b5bc7240952097.mp4','2026-12-08',NULL,'','Chat & Phone','10:00 AM - 6:00 PM','5645654645645',0,0,NULL,'Pipeline','Adequate','Unknown','Unknown','Tar Road','None',1,'',0,0,1,0,1,'','','AVAILABLE','approved',1,'Repeated property description detected',0,NULL,0,'2026-12-08 20:48:19','2026-12-23 20:48:19',4,'2026-12-08 15:17:52','2026-12-10 14:34:22'),(10,8,'halo halo halo','Spacious 2BHK unfurnished house offering 1000 sq.ft of comfortable living space in , Thiruvananthapuram. Equipped with reliable pipeline water availability, none parking, and easy access to nearby schools, hospitals, and public transport. Listed with verified KSEB connection and transparent rental terms.','rent','House','Cheeral, Sulthanbathery, Wayanad, Kerala, India','Thiruvananthapuram','','','Cheeral','673592',11.5915760,76.3041243,7000.00,0.00,NULL,2,2,1,0,1,1000,10.00,'Unfurnished','None',1,'','',NULL,'2026-12-08',NULL,'','Chat & Phone','10:00 AM - 6:00 PM','1234567890234',0,0,NULL,'Pipeline','Adequate','Unknown','Unknown','Tar Road','None',1,'',0,0,1,0,1,'','','AVAILABLE','flagged',1,'Repeated property description detected',0,NULL,0,'2026-12-08 20:56:19','2026-12-23 20:56:19',1,'2026-12-08 15:26:19','2026-12-08 15:26:45'),(11,8,'ashonte kindi','Spacious 2BHK unfurnished house offering 1000 sq.ft of comfortable living space in , Thiruvananthapuram. Equipped with reliable pipeline water availability, none parking, and easy access to nearby schools, hospitals, and public transport. Listed with verified KSEB connection and transparent rental terms.','rent','House','Kochi, Ernakulam, Kanayannur, Ernakulam, Kerala, India','Thiruvananthapuram','','','Ernakulam','698544',9.9711453,76.2846380,5000.00,0.00,NULL,2,2,1,0,1,1000,10.00,'Unfurnished','None',1,'','',NULL,'2026-12-08',NULL,'','Chat & Phone','10:00 AM - 6:00 PM','0998237492874',0,0,NULL,'Pipeline','Adequate','Unknown','Unknown','Tar Road','None',1,'',0,0,1,0,1,'','','AVAILABLE','rejected',1,'Repeated property description detected',0,NULL,0,'2026-12-08 21:06:42','2026-12-23 21:06:42',2,'2026-12-08 15:36:42','2026-12-08 15:42:43');
/*!40000 ALTER TABLE `properties` ENABLE KEYS */;
UNLOCK TABLES;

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
  KEY `fk_pa_amenity` (`amenity_id`),
  CONSTRAINT `fk_pa_amenity` FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pa_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `property_amenities`
--

LOCK TABLES `property_amenities` WRITE;
/*!40000 ALTER TABLE `property_amenities` DISABLE KEYS */;
/*!40000 ALTER TABLE `property_amenities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `property_availability_confirmations`
--

DROP TABLE IF EXISTS `property_availability_confirmations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_availability_confirmations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` int(10) unsigned NOT NULL,
  `confirmed_by` int(10) unsigned NOT NULL,
  `confirmed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `next_expiry_at` datetime NOT NULL,
  `action_type` enum('confirmed','auto_expired','reactivated') NOT NULL DEFAULT 'confirmed',
  PRIMARY KEY (`id`),
  KEY `idx_pac_prop` (`property_id`),
  KEY `fk_pac_user` (`confirmed_by`),
  CONSTRAINT `fk_pac_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pac_user` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `property_availability_confirmations`
--

LOCK TABLES `property_availability_confirmations` WRITE;
/*!40000 ALTER TABLE `property_availability_confirmations` DISABLE KEYS */;
INSERT INTO `property_availability_confirmations` VALUES (1,7,8,'2026-12-07 17:29:43','2026-12-22 17:29:43','confirmed'),(2,7,8,'2026-12-07 17:29:44','2026-12-22 17:29:44','confirmed'),(3,9,11,'2026-12-08 20:48:19','2026-12-23 20:48:19','confirmed');
/*!40000 ALTER TABLE `property_availability_confirmations` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `property_images`
--

LOCK TABLES `property_images` WRITE;
/*!40000 ALTER TABLE `property_images` DISABLE KEYS */;
INSERT INTO `property_images` VALUES (1,7,'uploads/properties/2cd4e43b511c46b9a91fe0edd0f02947.jpg',NULL,1,'2026-12-07 11:58:33'),(2,8,'uploads/properties/a1d3906be432dc5f728d61e1521cddde.webp',NULL,1,'2026-12-08 14:32:58'),(3,9,'uploads/properties/2a0689965b123060ee720b408ddb1bad.jpg',NULL,1,'2026-12-08 15:17:52'),(4,9,'uploads/properties/21f85d7c1baee8a44b8a33c9d046df6f.png',NULL,0,'2026-12-08 15:17:52'),(5,10,'uploads/properties/349feed432af103b2843f750d3fec729.jpg',NULL,1,'2026-12-08 15:26:19');
/*!40000 ALTER TABLE `property_images` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `property_inspections`
--

LOCK TABLES `property_inspections` WRITE;
/*!40000 ALTER TABLE `property_inspections` DISABLE KEYS */;
INSERT INTO `property_inspections` VALUES (1,3,8,'move_in',2,'tenant','2026-12-09','',0.00,'','2026-12-09 12:10:27'),(2,2,1,'move_in',2,'owner','2026-12-09','',0.00,'','2026-12-09 12:40:32');
/*!40000 ALTER TABLE `property_inspections` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `property_questions`
--

LOCK TABLES `property_questions` WRITE;
/*!40000 ALTER TABLE `property_questions` DISABLE KEYS */;
INSERT INTO `property_questions` VALUES (1,6,13,2,'kookgyvkhvhg hjkh','helo','2026-12-09 17:46:31','answered','2026-12-09 12:16:12');
/*!40000 ALTER TABLE `property_questions` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `property_reports`
--

LOCK TABLES `property_reports` WRITE;
/*!40000 ALTER TABLE `property_reports` DISABLE KEYS */;
INSERT INTO `property_reports` VALUES (1,4,11,'Duplicate Listing','','resolved',NULL,1,'2026-12-08 15:42:37'),(2,11,1,'Duplicate Listing','','resolved',NULL,1,'2026-12-08 15:42:43');
/*!40000 ALTER TABLE `property_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `property_status_history`
--

DROP TABLE IF EXISTS `property_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_status_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` int(10) unsigned NOT NULL,
  `old_status` varchar(40) DEFAULT NULL,
  `new_status` varchar(40) NOT NULL,
  `changed_by` int(10) unsigned DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_psh_prop` (`property_id`),
  KEY `fk_psh_user` (`changed_by`),
  CONSTRAINT `fk_psh_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_psh_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `property_status_history`
--

LOCK TABLES `property_status_history` WRITE;
/*!40000 ALTER TABLE `property_status_history` DISABLE KEYS */;
INSERT INTO `property_status_history` VALUES (1,1,NULL,'AVAILABLE',2,'Initial property listing published','2026-12-05 02:41:11'),(2,2,'AVAILABLE','VISIT_SCHEDULED',2,'Approved visit request for tenant','2026-12-05 02:41:11'),(3,3,'AVAILABLE','OCCUPIED',3,'Rental agreement AGR-2026-0001 activated','2026-12-05 02:41:11'),(4,1,'AVAILABLE','VISIT_SCHEDULED',2,'Visit approved','2026-12-05 02:52:36'),(5,3,'OCCUPIED','NOTICE_PERIOD',4,'Tenant submitted move-out notice for 2027-01-04','2026-12-05 03:29:39'),(6,1,'VISIT_SCHEDULED','OCCUPIED',2,'Rental application approved','2026-12-05 03:31:27'),(7,7,NULL,'AVAILABLE',8,'Initial listing created','2026-12-07 11:58:33'),(8,8,NULL,'AVAILABLE',2,'Initial listing created','2026-12-08 14:27:57'),(9,9,NULL,'AVAILABLE',11,'Initial listing created','2026-12-08 15:17:52'),(10,10,NULL,'AVAILABLE',8,'Initial listing created','2026-12-08 15:26:19'),(11,11,NULL,'AVAILABLE',8,'Initial listing created','2026-12-08 15:36:42'),(12,11,'AVAILABLE','AVAILABLE',8,'Owner updated status','2026-12-08 15:37:46'),(13,8,'AVAILABLE','VISIT_SCHEDULED',2,'Visit approved','2026-12-09 12:05:52'),(14,8,'VISIT_SCHEDULED','OCCUPIED',2,'Rental application approved','2026-12-09 12:08:04'),(15,8,'OCCUPIED','SOLD_OUT',2,'Owner updated status','2026-12-09 12:12:41'),(16,6,'AVAILABLE','VISIT_SCHEDULED',2,'Visit approved','2026-12-09 12:18:18'),(17,6,'VISIT_SCHEDULED','OCCUPIED',2,'Application approved (OCCUPIED)','2026-12-09 12:23:41'),(18,6,'OCCUPIED','NOTICE_PERIOD',13,'Tenant submitted move-out notice for 2027-01-08','2026-12-09 12:34:48'),(19,6,'NOTICE_PERIOD','AVAILABLE',2,'Owner confirmed tenant move-out','2026-12-09 12:39:31'),(20,6,'OCCUPIED','NOTICE_PERIOD',13,'Tenant submitted move-out notice for 2027-01-08','2026-12-09 12:44:50');
/*!40000 ALTER TABLE `property_status_history` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `property_views`
--

LOCK TABLES `property_views` WRITE;
/*!40000 ALTER TABLE `property_views` DISABLE KEYS */;
INSERT INTO `property_views` VALUES (1,2,6,'::1','2026-12-05 02:46:24'),(2,1,6,'::1','2026-12-05 02:49:40'),(3,3,4,'::1','2026-12-05 03:30:06'),(4,2,4,'::1','2026-12-07 11:32:18'),(5,7,8,'::1','2026-12-07 12:01:03'),(6,7,8,'::1','2026-12-07 12:03:10'),(7,7,NULL,'::1','2026-12-08 14:25:26'),(8,7,1,'::1','2026-12-08 14:26:28'),(9,7,NULL,'::1','2026-12-08 14:26:30'),(10,5,NULL,'::1','2026-12-08 14:26:30'),(11,4,NULL,'::1','2026-12-08 14:26:30'),(12,2,NULL,'::1','2026-12-08 14:26:30'),(13,8,2,'::1','2026-12-08 14:28:30'),(14,7,2,'::1','2026-12-08 14:28:33'),(15,4,2,'::1','2026-12-08 14:28:56'),(16,8,2,'::1','2026-12-08 14:29:33'),(17,8,2,'::1','2026-12-08 14:30:03'),(18,8,2,'::1','2026-12-08 14:33:16'),(19,8,2,'::1','2026-12-08 14:33:29'),(20,8,8,'::1','2026-12-08 14:34:58'),(21,8,2,'::1','2026-12-08 14:35:03'),(22,8,2,'::1','2026-12-08 14:35:09'),(23,8,8,'::1','2026-12-08 14:35:37'),(24,7,NULL,'::1','2026-12-08 15:05:41'),(25,5,NULL,'::1','2026-12-08 15:05:41'),(26,4,NULL,'::1','2026-12-08 15:05:41'),(27,2,NULL,'::1','2026-12-08 15:05:41'),(28,8,10,'::1','2026-12-08 15:14:07'),(29,8,8,'::1','2026-12-08 15:18:11'),(30,8,NULL,'::1','2026-12-08 15:21:28'),(31,10,8,'::1','2026-12-08 15:26:45'),(32,11,1,'::1','2026-12-08 15:42:22'),(33,4,11,'::1','2026-12-08 15:42:34'),(34,4,11,'::1','2026-12-08 15:42:37'),(35,11,1,'::1','2026-12-08 15:42:43'),(36,9,NULL,'::1','2026-12-09 11:51:17'),(37,8,2,'::1','2026-12-09 12:05:06'),(38,8,2,'::1','2026-12-09 12:05:31'),(39,9,2,'::1','2026-12-09 12:11:33'),(40,6,13,'::1','2026-12-09 12:15:59'),(41,6,13,'::1','2026-12-09 12:16:13'),(42,6,13,'::1','2026-12-09 12:16:39'),(43,6,2,'::1','2026-12-09 12:17:54'),(44,9,2,'::1','2026-12-10 14:34:08'),(45,9,2,'::1','2026-12-10 14:34:22'),(46,7,2,'::1','2026-12-10 14:34:25'),(47,7,2,'::1','2026-12-10 14:36:56'),(48,5,2,'::1','2026-12-10 14:37:05'),(49,7,2,'::1','2026-12-12 02:17:10');
/*!40000 ALTER TABLE `property_views` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `property_visits`
--

LOCK TABLES `property_visits` WRITE;
/*!40000 ALTER TABLE `property_visits` DISABLE KEYS */;
INSERT INTO `property_visits` VALUES (1,2,4,'2026-12-07','11:00 AM - 12:00 PM','Interested in long-term family stay.',NULL,'approved',NULL,NULL,'2026-12-05 02:41:11','2026-12-05 02:41:11'),(2,1,5,'2026-12-08','04:00 PM - 05:00 PM','Checking distance to Infopark.',NULL,'pending',NULL,NULL,'2026-12-05 02:41:11','2026-12-05 02:41:11'),(3,1,6,'2026-12-06','10:00 AM - 11:00 AM','','','approved',NULL,NULL,'2026-12-05 02:50:01','2026-12-05 02:52:36'),(4,1,4,'2026-12-05','10:00 AM - 11:00 AM','',NULL,'pending',NULL,NULL,'2026-12-05 03:30:28','2026-12-05 03:30:28'),(5,2,2,'2026-12-09','10:00 AM - 11:00 AM','aloww',NULL,'pending',NULL,NULL,'2026-12-09 11:57:11','2026-12-09 11:57:11'),(6,8,2,'2026-12-09','10:00 AM - 11:00 AM','','','approved',NULL,NULL,'2026-12-09 12:05:23','2026-12-09 12:05:52'),(7,6,13,'2026-12-09','10:00 AM - 11:00 AM','','','approved',NULL,NULL,'2026-12-09 12:17:53','2026-12-09 12:18:40');
/*!40000 ALTER TABLE `property_visits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recommendation_logs`
--

DROP TABLE IF EXISTS `recommendation_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recommendation_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `recommended_ids_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`recommended_ids_json`)),
  `algorithm_used` varchar(60) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_recl_user` (`user_id`),
  CONSTRAINT `fk_recl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recommendation_logs`
--

LOCK TABLES `recommendation_logs` WRITE;
/*!40000 ALTER TABLE `recommendation_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `recommendation_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rent_increase_history`
--

DROP TABLE IF EXISTS `rent_increase_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rent_increase_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` int(10) unsigned NOT NULL,
  `old_rent` decimal(12,2) NOT NULL,
  `new_rent` decimal(12,2) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `effective_date` date NOT NULL,
  `changed_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rih_prop` (`property_id`),
  KEY `fk_rih_user` (`changed_by`),
  CONSTRAINT `fk_rih_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rih_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rent_increase_history`
--

LOCK TABLES `rent_increase_history` WRITE;
/*!40000 ALTER TABLE `rent_increase_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `rent_increase_history` ENABLE KEYS */;
UNLOCK TABLES;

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
  `billing_month` char(7) NOT NULL COMMENT 'YYYY-MM',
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
-- Dumping data for table `rent_payments`
--

LOCK TABLES `rent_payments` WRITE;
/*!40000 ALTER TABLE `rent_payments` DISABLE KEYS */;
INSERT INTO `rent_payments` VALUES (1,1,3,4,'2026-11','2026-11-05',35000.00,0.00,'paid','2026-11-07 08:11:11','2026-12-05 02:41:11'),(2,1,3,4,'2026-12','2026-12-05',35000.00,0.00,'paid','2026-12-07 17:03:13','2026-12-05 02:41:11'),(3,2,1,5,'2026-12','2026-12-05',24000.00,0.00,'pending',NULL,'2026-12-05 03:31:27'),(4,3,8,2,'2026-12','2026-12-05',10000.00,0.00,'paid','2026-12-09 17:40:35','2026-12-09 12:08:04'),(5,4,6,13,'2026-12','2026-12-05',6500.00,0.00,'paid','2026-12-09 18:14:15','2026-12-09 12:23:41'),(7,2,1,5,'2027-01','2027-01-05',24000.00,0.00,'pending',NULL,'2026-12-09 12:43:08'),(9,4,6,13,'2027-02','2027-02-05',6500.00,0.00,'paid','2026-12-09 18:14:12','2026-12-09 12:43:29');
/*!40000 ALTER TABLE `rent_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rent_prediction_logs`
--

DROP TABLE IF EXISTS `rent_prediction_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rent_prediction_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` int(10) unsigned DEFAULT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `input_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`input_json`)),
  `predicted_rent` decimal(12,2) NOT NULL,
  `min_range` decimal(12,2) NOT NULL,
  `max_range` decimal(12,2) NOT NULL,
  `confidence` varchar(30) NOT NULL,
  `model_source` varchar(50) NOT NULL DEFAULT 'ml_api',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rpl_prop` (`property_id`),
  KEY `fk_rpl_user` (`user_id`),
  CONSTRAINT `fk_rpl_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rpl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rent_prediction_logs`
--

LOCK TABLES `rent_prediction_logs` WRITE;
/*!40000 ALTER TABLE `rent_prediction_logs` DISABLE KEYS */;
INSERT INTO `rent_prediction_logs` VALUES (1,2,6,'{\"district\":\"Ernakulam\",\"locality\":\"Edappally\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1100,\"furnishing_status\":\"Unfurnished\",\"parking\":\"Both\",\"water_source\":\"Well\",\"amenities_count\":4,\"owner_rent\":16500}',20700.00,18200.00,23200.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-05 02:46:26'),(2,NULL,6,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1100,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Car\",\"water_source\":\"Pipeline\",\"amenities_count\":5,\"owner_rent\":0}',23100.00,20300.00,25900.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-05 02:47:53'),(3,NULL,6,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1100,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Car\",\"water_source\":\"Pipeline\",\"amenities_count\":5,\"owner_rent\":0}',23100.00,20300.00,25900.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-05 02:49:02'),(4,1,6,'{\"district\":\"Ernakulam\",\"locality\":\"Kakkanad\",\"property_type\":\"Apartment\",\"bedrooms\":3,\"bathrooms\":3,\"built_up_area\":1450,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Car\",\"water_source\":\"Pipeline\",\"amenities_count\":8,\"owner_rent\":24000}',30700.00,27000.00,34400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-05 02:49:42'),(5,3,4,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kowdiar\",\"property_type\":\"Villa\",\"bedrooms\":3,\"bathrooms\":3,\"built_up_area\":2100,\"furnishing_status\":\"Fully-Furnished\",\"parking\":\"Both\",\"water_source\":\"Multiple\",\"amenities_count\":10,\"owner_rent\":35000}',39600.00,34800.00,44400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-05 03:30:08'),(6,2,4,'{\"district\":\"Ernakulam\",\"locality\":\"Edappally\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1100,\"furnishing_status\":\"Unfurnished\",\"parking\":\"Both\",\"water_source\":\"Well\",\"amenities_count\":4,\"owner_rent\":16500}',20700.00,18200.00,23200.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-07 11:32:20'),(7,7,8,'{\"district\":\"Wayanad\",\"locality\":\"cheeral\",\"property_type\":\"House\",\"bedrooms\":4,\"bathrooms\":2,\"built_up_area\":1250,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Multiple\",\"amenities_count\":2,\"owner_rent\":4000}',34300.00,30200.00,38400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-07 12:01:05'),(8,7,8,'{\"district\":\"Wayanad\",\"locality\":\"cheeral\",\"property_type\":\"House\",\"bedrooms\":4,\"bathrooms\":2,\"built_up_area\":1250,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Multiple\",\"amenities_count\":2,\"owner_rent\":4000}',34300.00,30200.00,38400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-07 12:03:12'),(9,7,NULL,'{\"district\":\"Wayanad\",\"locality\":\"cheeral\",\"property_type\":\"House\",\"bedrooms\":4,\"bathrooms\":2,\"built_up_area\":1250,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Multiple\",\"amenities_count\":2,\"owner_rent\":4000}',34300.00,30200.00,38400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:25:26'),(10,7,1,'{\"district\":\"Wayanad\",\"locality\":\"cheeral\",\"property_type\":\"House\",\"bedrooms\":4,\"bathrooms\":2,\"built_up_area\":1250,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Multiple\",\"amenities_count\":2,\"owner_rent\":4000}',34300.00,30200.00,38400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:26:28'),(11,7,NULL,'{\"district\":\"Wayanad\",\"locality\":\"cheeral\",\"property_type\":\"House\",\"bedrooms\":4,\"bathrooms\":2,\"built_up_area\":1250,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Multiple\",\"amenities_count\":2,\"owner_rent\":4000}',34300.00,30200.00,38400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:26:30'),(12,5,NULL,'{\"district\":\"Kozhikode\",\"locality\":\"Nellikkode\",\"property_type\":\"Apartment\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1020,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Car\",\"water_source\":\"Pipeline\",\"amenities_count\":6,\"owner_rent\":14000}',22500.00,19800.00,25200.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:26:30'),(13,4,NULL,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kazhakkoottam\",\"property_type\":\"Flat\",\"bedrooms\":1,\"bathrooms\":1,\"built_up_area\":620,\"furnishing_status\":\"Fully-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Borewell\",\"amenities_count\":7,\"owner_rent\":11500}',16300.00,14300.00,18300.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:26:30'),(14,2,NULL,'{\"district\":\"Ernakulam\",\"locality\":\"Edappally\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1100,\"furnishing_status\":\"Unfurnished\",\"parking\":\"Both\",\"water_source\":\"Well\",\"amenities_count\":4,\"owner_rent\":16500}',20700.00,18200.00,23200.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:26:30'),(15,8,2,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',20000.00,17600.00,22400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:28:30'),(16,7,2,'{\"district\":\"Wayanad\",\"locality\":\"cheeral\",\"property_type\":\"House\",\"bedrooms\":4,\"bathrooms\":2,\"built_up_area\":1250,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Multiple\",\"amenities_count\":2,\"owner_rent\":4000}',34300.00,30200.00,38400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:28:33'),(17,4,2,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kazhakkoottam\",\"property_type\":\"Flat\",\"bedrooms\":1,\"bathrooms\":1,\"built_up_area\":620,\"furnishing_status\":\"Fully-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Borewell\",\"amenities_count\":7,\"owner_rent\":11500}',16300.00,14300.00,18300.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:28:56'),(18,8,2,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',20000.00,17600.00,22400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:29:33'),(19,8,2,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',20000.00,17600.00,22400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:30:03'),(20,8,2,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',20000.00,17600.00,22400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:33:16'),(21,8,2,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',20000.00,17600.00,22400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:33:29'),(22,8,8,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',20000.00,17600.00,22400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:34:58'),(23,8,2,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',20000.00,17600.00,22400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:35:03'),(24,8,2,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',20000.00,17600.00,22400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:35:09'),(25,8,8,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',20000.00,17600.00,22400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 14:35:37'),(26,5,NULL,'{\"district\":\"Kozhikode\",\"locality\":\"Nellikkode\",\"property_type\":\"Apartment\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1020,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Car\",\"water_source\":\"Pipeline\",\"amenities_count\":6,\"owner_rent\":14000}',22500.00,19800.00,25200.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 15:05:41'),(27,4,NULL,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kazhakkoottam\",\"property_type\":\"Flat\",\"bedrooms\":1,\"bathrooms\":1,\"built_up_area\":620,\"furnishing_status\":\"Fully-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Borewell\",\"amenities_count\":7,\"owner_rent\":11500}',16300.00,14300.00,18300.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 15:05:41'),(28,7,NULL,'{\"district\":\"Wayanad\",\"locality\":\"cheeral\",\"property_type\":\"House\",\"bedrooms\":4,\"bathrooms\":2,\"built_up_area\":1250,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Multiple\",\"amenities_count\":2,\"owner_rent\":4000}',34300.00,30200.00,38400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 15:05:41'),(29,2,NULL,'{\"district\":\"Ernakulam\",\"locality\":\"Edappally\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1100,\"furnishing_status\":\"Unfurnished\",\"parking\":\"Both\",\"water_source\":\"Well\",\"amenities_count\":4,\"owner_rent\":16500}',20700.00,18200.00,23200.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 15:05:41'),(30,8,10,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',20000.00,17600.00,22400.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 15:14:07'),(31,8,8,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',10000.00,8800.00,11200.00,'Preliminary (DB Statistical Ba','php_statistical_baseline','2026-12-08 15:18:11'),(32,8,NULL,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',10000.00,8800.00,11200.00,'Preliminary (DB Statistical Ba','php_statistical_baseline','2026-12-08 15:21:28'),(33,10,8,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Cheeral\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":7000}',9000.00,7900.00,10100.00,'Preliminary (DB Statistical Ba','php_statistical_baseline','2026-12-08 15:26:45'),(34,11,1,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Ernakulam\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":5000}',8000.00,7000.00,9000.00,'Preliminary (DB Statistical Ba','php_statistical_baseline','2026-12-08 15:42:22'),(35,4,11,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kazhakkoottam\",\"property_type\":\"Flat\",\"bedrooms\":1,\"bathrooms\":1,\"built_up_area\":620,\"furnishing_status\":\"Fully-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Borewell\",\"amenities_count\":7,\"owner_rent\":11500}',16300.00,14300.00,18300.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 15:42:34'),(36,4,11,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kazhakkoottam\",\"property_type\":\"Flat\",\"bedrooms\":1,\"bathrooms\":1,\"built_up_area\":620,\"furnishing_status\":\"Fully-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Borewell\",\"amenities_count\":7,\"owner_rent\":11500}',16300.00,14300.00,18300.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-08 15:42:37'),(37,11,1,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Ernakulam\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":5000}',8000.00,7000.00,9000.00,'Preliminary (DB Statistical Ba','php_statistical_baseline','2026-12-08 15:42:43'),(38,9,NULL,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',8000.00,7000.00,9000.00,'Preliminary (DB Statistical Ba','php_statistical_baseline','2026-12-09 11:51:17'),(39,8,2,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',8000.00,7000.00,9000.00,'Preliminary (DB Statistical Ba','php_statistical_baseline','2026-12-09 12:05:06'),(40,8,2,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',8000.00,7000.00,9000.00,'Preliminary (DB Statistical Ba','php_statistical_baseline','2026-12-09 12:05:31'),(41,9,2,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',8000.00,7000.00,9000.00,'Preliminary (DB Statistical Ba','php_statistical_baseline','2026-12-09 12:11:33'),(42,6,13,'{\"district\":\"Thrissur\",\"locality\":\"Punkunnam\",\"property_type\":\"PG\",\"bedrooms\":1,\"bathrooms\":1,\"built_up_area\":280,\"furnishing_status\":\"Fully-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Well\",\"amenities_count\":4,\"owner_rent\":6500}',13500.00,11900.00,15100.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-09 12:15:59'),(43,6,13,'{\"district\":\"Thrissur\",\"locality\":\"Punkunnam\",\"property_type\":\"PG\",\"bedrooms\":1,\"bathrooms\":1,\"built_up_area\":280,\"furnishing_status\":\"Fully-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Well\",\"amenities_count\":4,\"owner_rent\":6500}',13500.00,11900.00,15100.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-09 12:16:13'),(44,6,13,'{\"district\":\"Thrissur\",\"locality\":\"Punkunnam\",\"property_type\":\"PG\",\"bedrooms\":1,\"bathrooms\":1,\"built_up_area\":280,\"furnishing_status\":\"Fully-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Well\",\"amenities_count\":4,\"owner_rent\":6500}',13500.00,11900.00,15100.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-09 12:16:39'),(45,6,2,'{\"district\":\"Thrissur\",\"locality\":\"Punkunnam\",\"property_type\":\"PG\",\"bedrooms\":1,\"bathrooms\":1,\"built_up_area\":280,\"furnishing_status\":\"Fully-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Well\",\"amenities_count\":4,\"owner_rent\":6500}',13500.00,11900.00,15100.00,'Preliminary (Insufficient Loca','php_statistical_baseline','2026-12-09 12:17:54'),(46,9,2,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',16700.00,15000.00,18400.00,'Dataset Baseline (25,000 Keral','dataset_25k_baseline','2026-12-10 14:34:08'),(47,9,2,'{\"district\":\"Thiruvananthapuram\",\"locality\":\"Kakkanad\",\"property_type\":\"House\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1000,\"furnishing_status\":\"Unfurnished\",\"parking\":\"None\",\"water_source\":\"Pipeline\",\"amenities_count\":0,\"owner_rent\":10000}',16700.00,15000.00,18400.00,'Dataset Baseline (25,000 Keral','dataset_25k_baseline','2026-12-10 14:34:22'),(48,7,2,'{\"district\":\"Wayanad\",\"locality\":\"cheeral\",\"property_type\":\"House\",\"bedrooms\":4,\"bathrooms\":2,\"built_up_area\":1250,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Multiple\",\"amenities_count\":2,\"owner_rent\":4000}',14400.00,13000.00,15800.00,'Dataset Baseline (25,000 Keral','dataset_25k_baseline','2026-12-10 14:34:25'),(49,7,2,'{\"district\":\"Wayanad\",\"locality\":\"cheeral\",\"property_type\":\"House\",\"bedrooms\":4,\"bathrooms\":2,\"built_up_area\":1250,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Multiple\",\"amenities_count\":2,\"owner_rent\":4000}',14400.00,13000.00,15800.00,'Dataset Baseline (25,000 Keral','dataset_25k_baseline','2026-12-10 14:36:56'),(50,5,2,'{\"district\":\"Kozhikode\",\"locality\":\"Nellikkode\",\"property_type\":\"Apartment\",\"bedrooms\":2,\"bathrooms\":2,\"built_up_area\":1020,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Car\",\"water_source\":\"Pipeline\",\"amenities_count\":6,\"owner_rent\":14000}',25300.00,22800.00,27800.00,'Dataset Baseline (25,000 Keral','dataset_25k_baseline','2026-12-10 14:37:05'),(51,7,2,'{\"district\":\"Wayanad\",\"locality\":\"cheeral\",\"property_type\":\"House\",\"bedrooms\":4,\"bathrooms\":2,\"built_up_area\":1250,\"furnishing_status\":\"Semi-Furnished\",\"parking\":\"Two-Wheeler\",\"water_source\":\"Multiple\",\"amenities_count\":0,\"owner_rent\":4000}',14100.00,12700.00,15500.00,'Dataset Baseline (25,000 Keral','dataset_25k_baseline','2026-12-12 02:17:10');
/*!40000 ALTER TABLE `rent_prediction_logs` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `rental_agreements`
--

LOCK TABLES `rental_agreements` WRITE;
/*!40000 ALTER TABLE `rental_agreements` DISABLE KEYS */;
INSERT INTO `rental_agreements` VALUES (1,'AGR-2026-0001',3,3,4,1,35000.00,100000.00,100000.00,'2026-10-06','2027-09-01',30,5,'Standard 11-month residential lease. Rent due on 5th of every month.',NULL,NULL,NULL,NULL,NULL,'notice_period','2026-10-06',NULL,'2026-12-05 02:41:11','2026-12-05 03:29:39'),(2,'AGR-2026-0002',1,2,5,2,24000.00,75000.00,75000.00,'2026-12-20','2027-11-20',30,5,'No smoking indoors. Society rules apply.',NULL,NULL,NULL,NULL,'2026-12-09 17:27:43','active','2026-12-20',NULL,'2026-12-05 03:31:27','2026-12-09 11:57:43'),(3,'AGR-2026-0003',8,2,2,3,10000.00,30000.00,30000.00,'2026-12-09','2027-11-09',30,5,'','data:image/png;base64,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','2026-12-09 17:39:48',NULL,NULL,'2026-12-10 20:04:16','active','2026-12-09',NULL,'2026-12-09 12:08:04','2026-12-10 14:34:16'),(4,'AGR-2026-0004',6,2,13,4,6500.00,15000.00,15000.00,'2026-12-09','2028-10-09',30,5,'Gate closes at 10 PM. ID proof mandatory.','data:image/png;base64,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','2026-12-09 18:00:22','data:image/png;base64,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','2026-12-09 18:04:24','2026-12-09 18:30:42','notice_period','2026-12-09','2026-12-09','2026-12-09 12:23:41','2026-12-09 13:00:42');
/*!40000 ALTER TABLE `rental_agreements` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `rental_applications`
--

LOCK TABLES `rental_applications` WRITE;
/*!40000 ALTER TABLE `rental_applications` DISABLE KEYS */;
INSERT INTO `rental_applications` VALUES (1,3,4,NULL,'Senior Software Engineer at UST Global',95000.00,3,'Family of 3 (Spouse & 1 child)','2026-10-06',11,NULL,NULL,'We take great care of properties and pay rent on time.',NULL,NULL,'approved','2026-12-05 02:41:11','2026-12-05 02:41:11'),(2,1,5,NULL,'Data Analyst at TCS',68000.00,2,'Sharing with colleague Sneha','2026-12-20',11,NULL,NULL,'Looking for a 11-month lease.',NULL,'','approved','2026-12-05 02:41:11','2026-12-05 03:31:27'),(3,8,2,6,'at wayanad',34000.00,1,'shamshad','2026-12-09',24,'uploads/documents/3156ad7316c673e18a76ea5a79e9e4db.pdf','uploads/documents/9bae5205bdd9a253c8bb4f3e87c3bafa.pdf','','','','approved','2026-12-09 12:07:45','2026-12-09 12:08:04'),(4,6,13,7,'aaaaaaaa',200000.00,1,'ughyg 4644864564564 n\r\nihguyhguyg','2026-12-09',12,'uploads/documents/f6a50f38b7bdf3a92aba108328b9f44f.png','uploads/documents/fb320825454c12ca536c3b2bbe025658.png','alow','manthiii\n[Tenant Reply 2026-12-09 17:54]: alow','helo','pending','2026-12-09 12:20:27','2026-12-09 12:24:38');
/*!40000 ALTER TABLE `rental_applications` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `roommate_expenses`
--

LOCK TABLES `roommate_expenses` WRITE;
/*!40000 ALTER TABLE `roommate_expenses` DISABLE KEYS */;
INSERT INTO `roommate_expenses` VALUES (1,1,1,'Monthly KSEB Electricity Bill','KSEB Electricity','2026-12',2400.00,1440.00,1,'2026-12-05 08:11:11','2026-12-05 02:41:11'),(2,1,2,'Monthly KSEB Electricity Bill','KSEB Electricity','2026-12',2400.00,960.00,1,'2026-12-05 09:04:18','2026-12-05 02:41:11');
/*!40000 ALTER TABLE `roommate_expenses` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `roommates`
--

LOCK TABLES `roommates` WRITE;
/*!40000 ALTER TABLE `roommates` DISABLE KEYS */;
INSERT INTO `roommates` VALUES (1,1,'Arjun Krishnan','arjun.tenant@smarthome.local','9847000004',60.00,'2026-12-05 02:41:11'),(2,1,'Karthik Krishnan','karthik@smarthome.local','9847000099',40.00,'2026-12-05 02:41:11'),(3,1,'sf','','',50.00,'2026-12-05 03:34:04');
/*!40000 ALTER TABLE `roommates` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `saved_searches`
--

LOCK TABLES `saved_searches` WRITE;
/*!40000 ALTER TABLE `saved_searches` DISABLE KEYS */;
/*!40000 ALTER TABLE `saved_searches` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `search_logs`
--

LOCK TABLES `search_logs` WRITE;
/*!40000 ALTER TABLE `search_logs` DISABLE KEYS */;
INSERT INTO `search_logs` VALUES (1,6,'Wayanad',NULL,NULL,NULL,NULL,NULL,'{\"district\":\"Wayanad\",\"sort\":\"newest\",\"page\":\"1\"}','2026-12-05 02:46:08'),(2,6,NULL,NULL,'Room',NULL,NULL,1,'{\"property_type\":\"Room\",\"bedrooms\":\"1\",\"sort\":\"newest\",\"page\":\"1\"}','2026-12-05 02:47:18'),(3,6,NULL,NULL,'Room',NULL,NULL,1,'{\"property_type\":\"Room\",\"bedrooms\":\"1\",\"sort\":\"newest\",\"page\":\"1\"}','2026-12-05 02:47:22'),(4,6,NULL,NULL,'Room',NULL,NULL,1,'{\"property_type\":\"Room\",\"bedrooms\":\"1\",\"sort\":\"newest\",\"page\":\"1\"}','2026-12-05 02:47:23'),(5,6,NULL,NULL,'Room',NULL,NULL,1,'{\"property_type\":\"Room\",\"bedrooms\":\"1\",\"sort\":\"newest\",\"page\":\"1\"}','2026-12-05 02:47:24'),(6,6,NULL,NULL,'Room',NULL,NULL,1,'{\"property_type\":\"Room\",\"bedrooms\":\"1\",\"sort\":\"newest\",\"page\":\"1\"}','2026-12-05 02:47:29');
/*!40000 ALTER TABLE `search_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_categories`
--

DROP TABLE IF EXISTS `service_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sc_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_categories`
--

LOCK TABLES `service_categories` WRITE;
/*!40000 ALTER TABLE `service_categories` DISABLE KEYS */;
INSERT INTO `service_categories` VALUES (1,'Electrician',1),(2,'Plumber',1),(3,'Carpenter',1),(4,'Painter',1),(5,'AC Technician',1),(6,'Cleaning Service',1),(7,'Pest Control',1),(8,'Appliance Repair',1),(9,'Other Maintenance Services',1);
/*!40000 ALTER TABLE `service_categories` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `service_payments`
--

LOCK TABLES `service_payments` WRITE;
/*!40000 ALTER TABLE `service_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `service_payments` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `service_providers`
--

LOCK TABLES `service_providers` WRITE;
/*!40000 ALTER TABLE `service_providers` DISABLE KEYS */;
INSERT INTO `service_providers` VALUES (1,NULL,'Suresh K. Plumbing Works',NULL,'Plumber','Ernakulam','Kakkanad','9847112233',NULL,1,NULL,NULL,'₹300 visit + parts',4.80,1,'approved',1,NULL,'2026-12-07 11:30:44'),(2,NULL,'Kerala Volt Electricians',NULL,'Electrician','Ernakulam','Edappally','9847223344',NULL,1,NULL,NULL,'₹350 visit charge',4.70,1,'approved',1,NULL,'2026-12-07 11:30:44'),(3,NULL,'Cochin Safe Movers',NULL,'Movers & Packers','Ernakulam','Vyttila','9847334455',NULL,1,NULL,NULL,'From ₹3,500/shift',4.90,1,'approved',1,NULL,'2026-12-07 11:30:44'),(4,NULL,'Trivandrum CoolCare AC',NULL,'AC Technician','Thiruvananthapuram','Kowdiar','9847445566',NULL,1,NULL,NULL,'₹500 service',4.65,1,'approved',1,NULL,'2026-12-07 11:30:44'),(5,NULL,'SparkClean Home Services',NULL,'Cleaner','Thiruvananthapuram','Kazhakkoottam','9847556677',NULL,1,NULL,NULL,'₹1,200 deep clean',4.75,1,'approved',1,NULL,'2026-12-07 11:30:44'),(6,NULL,'Malabar FixIt Carpentry',NULL,'Carpenter','Kozhikode','Nellikkode','9847667788',NULL,1,NULL,NULL,'₹400 visit charge',4.60,1,'approved',1,NULL,'2026-12-07 11:30:44'),(7,9,'udayip','udayip@gmail.com','Electrician','Wayanad','cheeral','9912222220','uploads/profiles/0f5f0239fa7e61f472a59835c90b6c16.png',2,'mbbs','storage/verifications/7cdbcf623ff58754166b43906d237b1d.png','₹200 visit charge',4.50,1,'approved',1,NULL,'2026-12-08 14:22:22');
/*!40000 ALTER TABLE `service_providers` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `service_quotations`
--

LOCK TABLES `service_quotations` WRITE;
/*!40000 ALTER TABLE `service_quotations` DISABLE KEYS */;
/*!40000 ALTER TABLE `service_quotations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_reviews`
--

DROP TABLE IF EXISTS `service_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_reviews` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `complaint_id` int(10) unsigned NOT NULL,
  `provider_id` int(10) unsigned NOT NULL,
  `owner_id` int(10) unsigned NOT NULL,
  `rating` tinyint(3) unsigned NOT NULL,
  `review_text` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sr_comp` (`complaint_id`),
  KEY `fk_sr_prov` (`provider_id`),
  CONSTRAINT `fk_sr_comp` FOREIGN KEY (`complaint_id`) REFERENCES `owner_complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sr_prov` FOREIGN KEY (`provider_id`) REFERENCES `service_providers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_reviews`
--

LOCK TABLES `service_reviews` WRITE;
/*!40000 ALTER TABLE `service_reviews` DISABLE KEYS */;
/*!40000 ALTER TABLE `service_reviews` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES (1,'site_name','Smart Home','2026-12-05 02:41:11'),(2,'listing_expiry_days','15','2026-12-05 02:41:11'),(3,'max_compare_properties','4','2026-12-05 02:41:11'),(4,'ml_api_url','http://127.0.0.1:5001','2026-12-05 02:41:11'),(5,'default_notice_period_days','30','2026-12-05 02:41:11'),(6,'allow_demo_ml_training','1','2026-12-05 02:41:11'),(7,'razorpay_key_id','rzp_test_SmartHomeDemoKey','2026-12-08 14:20:47'),(8,'razorpay_key_secret','rzp_test_SmartHomeDemoSecret','2026-12-08 14:20:47');
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tenants`
--

DROP TABLE IF EXISTS `tenants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tenants` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `agreement_id` int(10) unsigned NOT NULL,
  `property_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `move_in_date` date NOT NULL,
  `move_out_date` date DEFAULT NULL,
  `notice_submitted_at` datetime DEFAULT NULL,
  `expected_move_out_date` date DEFAULT NULL,
  `notice_reason` text DEFAULT NULL,
  `status` enum('active','notice_period','moved_out') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tenants_prop_status` (`property_id`,`status`),
  KEY `fk_tenants_agr` (`agreement_id`),
  KEY `fk_tenants_user` (`user_id`),
  CONSTRAINT `fk_tenants_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tenants_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tenants_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tenants`
--

LOCK TABLES `tenants` WRITE;
/*!40000 ALTER TABLE `tenants` DISABLE KEYS */;
INSERT INTO `tenants` VALUES (1,1,3,4,'2026-10-06',NULL,'2026-12-05 08:59:39','2027-01-04','','notice_period','2026-12-05 02:41:11'),(2,2,1,5,'2026-12-20',NULL,NULL,NULL,NULL,'active','2026-12-05 03:31:27'),(3,3,8,2,'2026-12-09',NULL,NULL,NULL,NULL,'active','2026-12-09 12:08:04'),(4,4,6,13,'2026-12-09','2026-12-09','2026-12-09 18:14:50','2027-01-08','','notice_period','2026-12-09 12:23:41');
/*!40000 ALTER TABLE `tenants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_profiles`
--

DROP TABLE IF EXISTS `user_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_profiles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `district` varchar(80) DEFAULT NULL,
  `locality` varchar(120) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `occupation` varchar(120) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `emergency_contact_name` varchar(120) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_profiles_user_id` (`user_id`),
  CONSTRAINT `fk_user_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_profiles`
--

LOCK TABLES `user_profiles` WRITE;
/*!40000 ALTER TABLE `user_profiles` DISABLE KEYS */;
INSERT INTO `user_profiles` VALUES (1,1,NULL,'Smart Home HQ, Infopark','Ernakulam','Kakkanad','682030','Platform Administrator','Managing Smart Home platform operations.',NULL,NULL,'2026-12-05 02:41:11'),(2,2,NULL,'Rose Garden Villa, Edappally','Ernakulam','Edappally','682024','Property Investor','Verified property owner with residential flats and villas in Kochi.',NULL,NULL,'2026-12-05 02:41:11'),(3,3,NULL,'Skyline Residency, Kowdiar','Thiruvananthapuram','Kowdiar','695003','Software Architect','Dual-role user: owns a villa in Trivandrum and rents an apartment in Kochi.',NULL,NULL,'2026-12-05 02:41:11'),(4,4,NULL,'Technopark Phase 1','Thiruvananthapuram','Kazhakkoottam','695582','Senior Engineer','Looking for peaceful family-friendly apartments.',NULL,NULL,'2026-12-05 02:41:11'),(5,5,NULL,'Cyberpark Road','Kozhikode','Nellikkode','673016','Data Analyst','Looking for safe, well-connected flats near IT parks.',NULL,NULL,'2026-12-05 02:41:11'),(6,6,'uploads/profiles/60715ab91a4aa9c13d5544a0bbc05bc8.jpg','','','','','','',NULL,NULL,'2026-12-05 02:45:31'),(7,7,NULL,'','','','','','',NULL,NULL,'2026-12-05 02:58:50'),(8,8,'uploads/profiles/f2545854d41675e54d8d844b92ca0340.jpg','asdfa asdf asd fa a\r\na sdas','Wayanad','cheeral','673592','se','asdkfjasdf',NULL,NULL,'2026-12-07 11:51:37'),(9,9,'uploads/profiles/0f5f0239fa7e61f472a59835c90b6c16.png',NULL,'Wayanad','cheeral',NULL,'Electrician',NULL,NULL,NULL,'2026-12-08 14:22:22'),(10,10,NULL,'','','','','verthe iripp','',NULL,NULL,'2026-12-08 15:15:03'),(11,11,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-08 15:13:17'),(12,12,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-09 12:12:09'),(13,13,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-09 12:13:44');
/*!40000 ALTER TABLE `user_profiles` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `user_sessions`
--

LOCK TABLES `user_sessions` WRITE;
/*!40000 ALTER TABLE `user_sessions` DISABLE KEYS */;
INSERT INTO `user_sessions` VALUES (1,6,'ouoqan6m4bk25bdqj3hadle08d','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-05 08:20:19',1,'2026-12-05 02:43:34'),(2,1,'3ma332lav22mj25k6nkc9qlbqi','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-05 08:21:32',1,'2026-12-05 02:50:34'),(3,2,'sobf3r5m9bdnd8lnld90bun93l','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-05 08:23:31',1,'2026-12-05 02:52:03'),(4,7,'ltrbdag50cemhg5rdr9t8v2b28','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-05 08:58:43',1,'2026-12-05 02:58:03'),(5,4,'6ml6boib3hmt2h419a8lrnj2ds','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-05 09:04:23',0,'2026-12-05 03:29:02'),(6,2,'p7j8nfsqnjq41q91vcg545p3du','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-07 17:23:41',1,'2026-12-05 03:31:10'),(7,4,'l4k0ve7i8s6jiof51sgm7otdvd','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-07 17:03:29',1,'2026-12-07 11:31:39'),(8,1,'u493mltbnc6hc052vslkg3guo8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-07 17:16:00',1,'2026-12-07 11:33:41'),(9,8,'i4r0p8st5fte60bbqav7dfmp97','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-07 17:34:04',0,'2026-12-07 11:47:33'),(10,1,'lvva94nucute7ca243nvnflfci','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-07 17:32:53',0,'2026-12-07 11:53:55'),(11,9,'vq09p4434jehomfgu3j7va2v05','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-08 19:57:00',1,'2026-12-08 14:22:33'),(12,1,'v8j4l78fdkj6d6t08t8tlr42lb','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-08 20:42:37',1,'2026-12-08 14:24:42'),(13,4,'49815r3a6iart234i7ovbu13g5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-08 19:55:48',1,'2026-12-08 14:25:47'),(14,2,'qlj7s14deqg19asbstni6b3emv','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-08 20:07:07',1,'2026-12-08 14:26:13'),(15,8,'a1pu8otipt707eo4cjd62st0qc','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-08 21:11:51',0,'2026-12-08 14:34:48'),(16,2,'l7kjlevm4nhjl6hf54shgqr9mf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-08 20:42:30',1,'2026-12-08 14:45:45'),(17,4,'6gtidmsdki6src6q1a2tabt72a','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-08 21:08:03',1,'2026-12-08 14:46:38'),(18,10,'m26o00e2g0fc6ncr5918f85gr2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-08 20:53:27',1,'2026-12-08 15:13:18'),(19,11,'nt4al60rqu0fagjicjuv8muohd','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-08 21:13:27',0,'2026-12-08 15:13:31'),(20,1,'3kputi1fne5kjihmlr7bsbcg2l','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-08 21:13:06',0,'2026-12-08 15:23:41'),(21,1,'856nu4h93je0mhvdu61qa9ik11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-08 21:17:11',0,'2026-12-08 15:38:38'),(22,1,'hufk5egpebch0bmplorkvntn16','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-09 17:25:28',1,'2026-12-09 11:52:57'),(23,2,'pab38gtp4boavfvdad118butg4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-09 17:28:08',1,'2026-12-09 11:54:52'),(24,2,'q8434t4vu4auhgi8g13q8s5s1g','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-09 17:44:36',1,'2026-12-09 11:56:00'),(25,2,'77dh6ptps9imm5tsbl8oqbcu27','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-09 17:40:34',1,'2026-12-09 12:06:56'),(26,12,'l86984evohs3r5fjm8n2m3ehgh','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-09 17:42:36',1,'2026-12-09 12:12:19'),(27,13,'uk6jo1k91k7p7hhki4u7s39iji','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-09 18:31:55',0,'2026-12-09 12:14:02'),(28,1,'gtki2afekj2to5s3nq48hktpra','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-09 17:44:53',1,'2026-12-09 12:14:41'),(29,2,'uhj2v0891a5dmkt3ogn00t770o','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-09 18:34:42',0,'2026-12-09 12:15:05'),(30,2,'o7dlgeaq873misohms6p1qu1s3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-10 20:07:05',0,'2026-12-10 14:12:39'),(31,2,'14bvt2f807uhr7kg6o47p6gqad','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-10 20:04:08',0,'2026-12-10 14:13:44'),(32,2,'tk6pcbf4qhfo4r4gvsk3ji93jf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-12 07:47:21',0,'2026-12-12 02:16:17');
/*!40000 ALTER TABLE `user_sessions` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_verifications`
--

LOCK TABLES `user_verifications` WRITE;
/*!40000 ALTER TABLE `user_verifications` DISABLE KEYS */;
INSERT INTO `user_verifications` VALUES (1,10,'tenant','voter_id','XXXXX8567','storage/verifications/721e1392616cc3f273f458028f36331b.jpg',NULL,'verified',NULL,1,'2026-12-08 20:53:57','2026-12-08 15:13:33'),(2,11,'owner','aadhaar','XXXXXXXXXXXXXXXXXXXXXXXXX4234','storage/verifications/7f05a0c735eef97ecb42328d39c0cbf7.png','storage/verifications/759606b9e0f56765e78912014263c7b7.jpg','verified',NULL,1,'2026-12-08 21:10:34','2026-12-08 15:14:17'),(3,13,'tenant','aadhaar','XXXXXXXXXXXXXXXXXXXXXXXXX4234','storage/verifications/8bf5bd4b83358646f257ee1897d1d75f.png',NULL,'verified',NULL,1,'2026-12-09 17:44:53','2026-12-09 12:14:20');
/*!40000 ALTER TABLE `user_verifications` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'System Administrator','admin@smarthome.local','9800000001',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin',1,1,'active',1,1,1,'verified','en',NULL,NULL,0,NULL,'2026-12-09 17:44:53','2026-12-05 02:41:11','2026-12-09 12:14:53'),(2,'Rajesh Nair','rajesh.owner@smarthome.local','9847000002','ABCPN1234K','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','owner',1,1,'active',1,1,1,'verified','en',NULL,NULL,0,NULL,'2026-12-12 07:47:21','2026-12-05 02:41:11','2026-12-12 02:17:21'),(3,'Priya Menon','priya.dual@smarthome.local','9847000003','DEFPM5678L','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','owner',1,1,'active',1,1,1,'verified','en',NULL,NULL,0,NULL,'2026-12-05 08:11:11','2026-12-05 02:41:11','2026-12-08 14:20:47'),(4,'Arjun Krishnan','arjun.tenant@smarthome.local','9847000004',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','tenant',0,1,'active',1,1,0,'not_submitted','en',NULL,NULL,0,NULL,'2026-12-08 21:08:03','2026-12-05 02:41:11','2026-12-08 15:38:03'),(5,'Sneha Varghese','sneha.tenant@smarthome.local','9847000005',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','tenant',0,1,'active',1,1,0,'not_submitted','en',NULL,NULL,0,NULL,'2026-12-05 08:11:11','2026-12-05 02:41:11','2026-12-05 02:41:11'),(6,'rishad','rishad@gamil.com','9947045566',NULL,'$2y$10$oeVxFtmJgMoFLpk9sqtyvu2Gok.1LsuQmPASCT7dBi8xeW1HyZ2S2','tenant',0,1,'active',0,0,0,'not_submitted','en','351319a82ad62227ac0ce6ee846df9d67a06c456aeb9f674','485915',0,NULL,'2026-12-05 08:20:19','2026-12-05 02:43:22','2026-12-05 02:50:19'),(7,'rishad','rishad2@gamil.com','9912222222',NULL,'$2y$10$xd6J2NmlAi5gz1H8q4Qt2OPW2tyTvUMbukl8MPzOfDxkqNcPsC//S','tenant',1,1,'active',0,0,0,'not_submitted','en','33a48ddcf08be999365a8a496e360c3f6e15d8aef8903efd','297163',0,NULL,'2026-12-05 08:58:43','2026-12-05 02:57:57','2026-12-05 03:28:43'),(8,'rishad cm','dual@gmail.com','7765465464','A784628SAD','$2y$10$52pMHOaVPVakuRTMxz5auO/GoJgAUn9jOEwydlemFNoRfB2XJm82O','tenant',1,1,'deletion_requested',1,1,1,'verified','en','24e69901bc02d0cc9f70ddf791c4160325b28a2264e28f86','264912',0,NULL,'2026-12-08 21:11:51','2026-12-07 11:47:12','2026-12-08 15:41:51'),(9,'udayip','udayip@gmail.com','9912222220',NULL,'$2y$10$kznY2jzMVTH/UWVehRD1oOEi3MjYiwFY7KhAI/ivdnelo7amvGgi6','service_provider',0,0,'active',1,1,0,'verified','en',NULL,NULL,0,NULL,'2026-12-08 19:57:00','2026-12-08 14:22:22','2026-12-08 14:27:00'),(10,'ashon','ashon@gmail.com','9900000000','','$2y$10$PODTr5phjURVNeXcCpA/D.eJIL2a3MFQ8S.xNNVQGDL/6Eh2tF0/u','tenant',0,1,'active',1,1,0,'verified','en','3b9d04f8b971d81c2528bb988292e6097cd33fcbf56563f3','816928',0,NULL,'2026-12-08 20:53:27','2026-12-08 15:13:14','2026-12-08 15:23:57'),(11,'wwww','ashon69@gmail.com','8590443675',NULL,'$2y$10$ye//yxgTjm3X3Fs//qWGIepVRHs7aWmMH0tyvml6TlahDT7fpPI4u','tenant',1,1,'active',0,0,1,'verified','en','f51957ffbb29c2055c2073cd31d26aa10e6a09f7c59473e6','236998',0,NULL,'2026-12-08 21:13:27','2026-12-08 15:13:17','2026-12-08 15:43:27'),(12,'t1','user@smartpark.com','8590443672',NULL,'$2y$10$Zct7.CgZ0omVSvOIyXpnbeggvWjOlG3qcAzp2rDuyEE7qM6gtUazG','owner',1,0,'active',0,0,0,'not_submitted','en','6074f75f4c94daab4eacd69f03730016e639df8b80f82086','202267',0,NULL,'2026-12-09 17:42:36','2026-12-09 12:12:09','2026-12-09 12:12:36'),(13,'t1','admin@edusys.com','8590443622',NULL,'$2y$10$X57jdyzrW.AoEuIw3UgA0.q05enmGzrNACLmvAUpMpzFoJT0HyYjK','tenant',0,1,'active',0,0,0,'verified','en','0b898bfc9282947a41e12a063ab4630f10174aa1eb689503','310490',0,NULL,'2026-12-09 18:31:55','2026-12-09 12:13:44','2026-12-09 13:01:55');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `utility_bills`
--

DROP TABLE IF EXISTS `utility_bills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `utility_bills` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` int(10) unsigned NOT NULL,
  `agreement_id` int(10) unsigned DEFAULT NULL,
  `bill_type` enum('KSEB Electricity','Water','Internet','Gas','Maintenance','Other') NOT NULL,
  `billing_month` char(7) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `due_date` date NOT NULL,
  `status` enum('pending','paid') NOT NULL DEFAULT 'pending',
  `bill_reference` varchar(80) DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_util_agr` (`agreement_id`,`billing_month`),
  KEY `fk_util_prop` (`property_id`),
  KEY `fk_util_user` (`created_by`),
  CONSTRAINT `fk_util_agr` FOREIGN KEY (`agreement_id`) REFERENCES `rental_agreements` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_util_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_util_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `utility_bills`
--

LOCK TABLES `utility_bills` WRITE;
/*!40000 ALTER TABLE `utility_bills` DISABLE KEYS */;
/*!40000 ALTER TABLE `utility_bills` ENABLE KEYS */;
UNLOCK TABLES;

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

-- Dump completed on 2026-12-12  8:02:24
