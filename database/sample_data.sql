-- ============================================================================
-- SMART HOME – Sample Seed Data
-- Demo Password for all accounts: password
-- ============================================================================

USE `smart_home_db`;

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

