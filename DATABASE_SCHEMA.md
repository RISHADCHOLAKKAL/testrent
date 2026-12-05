# SMART HOME – Database Schema Documentation

Database Engine: **MySQL 8.0 / MariaDB 10.4+** (InnoDB, `utf8mb4_unicode_ci`)  
Database Name: `smart_home_db`

---

## Core Entity Groups & Tables (38 Tables)

### 1. Users, Profiles & Authentication
| Table | Purpose | Key Constraints / Notes |
|---|---|---|
| `users` | Core user accounts (Admin, Owner, Tenant) | `email` UNIQUE, `mobile` UNIQUE, `can_be_owner`, `can_be_tenant` (dual-role), `status` (`active`, `suspended`, `pending_approval`, `deletion_requested`), `is_verified_email`, `is_verified_mobile`, `failed_login_attempts`, `locked_until` |
| `user_profiles` | Extended personal, address, bio, photo | `user_id` FK -> `users.id` (UNIQUE) |
| `owner_verifications` | Owner ID proof & verification workflow | `user_id` FK -> `users.id`, `id_type`, `id_number_masked`, `document_path`, `status` (`pending`, `approved`, `rejected`) |
| `password_resets` | Secure password reset tokens | `token_hash`, `expires_at`, `used_at` |
| `login_history` | Audit trail of login attempts | `user_id`, `ip_address`, `user_agent`, `status` (`success`, `failed`, `blocked`) |
| `user_sessions` | Active session management | `session_id` UNIQUE, `user_id` FK, `last_activity`, `is_revoked` |

### 2. Properties, Lifecycle & KSEB Duplicate Blocker
| Table | Purpose | Key Constraints / Notes |
|---|---|---|
| `properties` | Master property listings | `owner_id` FK -> `users.id`, `kseb_consumer_number` CHAR(13) **UNIQUE**, `listing_type` (`rent`, `sale`), `property_type`, `lifecycle_status` (`AVAILABLE`, `VISIT_SCHEDULED`, `OCCUPIED`, `NOTICE_PERIOD`, `AVAILABLE_SOON`, `TEMPORARILY_UNAVAILABLE`, `SOLD_OUT`), `approval_status` (`pending`, `approved`, `rejected`, `flagged`), `expires_at` |
| `property_images` | Property gallery images | `property_id` FK, `image_path`, `is_primary` |
| `amenities` | Master amenity lookup | `name` UNIQUE, `icon`, `category` |
| `property_amenities` | M:N property-amenity mapping | Composite PK `(property_id, amenity_id)` |
| `property_status_history` | Complete lifecycle state transitions | `property_id` FK, `old_status`, `new_status`, `changed_by` FK, `reason` |
| `property_availability_confirmations` | 15-day "Still Available" confirmations | `property_id` FK, `confirmed_by` FK, `confirmed_at`, `next_expiry_at` |
| `rent_increase_history` | Historical rent changes & reasons | `property_id` FK, `old_rent`, `new_rent`, `reason`, `effective_date` |

### 3. Visits, Applications & Agreements
| Table | Purpose | Key Constraints / Notes |
|---|---|---|
| `property_visits` | Visit booking & slot management | `property_id` FK, `tenant_id` FK, `visit_date`, `time_slot`, `status` (`pending`, `approved`, `rejected`, `rescheduled`, `cancelled`, `completed`), `feedback` |
| `rental_applications` | Tenant rental applications | `property_id` FK, `tenant_id` FK, `employment_info`, `family_details`, `move_in_date`, `id_document_path`, `status` (`pending`, `approved`, `rejected`, `info_requested`, `withdrawn`) |
| `rental_agreements` | Digital rental agreement records | `property_id` FK, `owner_id` FK, `tenant_id` FK, `application_id` FK, `monthly_rent`, `advance_amount`, `start_date`, `end_date`, `notice_period_days`, `rent_due_day`, `status` (`active`, `notice_period`, `expired`, `terminated`, `renewed`) |
| `agreement_documents` | Uploaded signed agreement & vault docs | `agreement_id` FK, `uploaded_by` FK, `document_type`, `file_path` |
| `tenants` | Active/past tenancy records | `agreement_id` FK, `property_id` FK, `user_id` FK, `move_in_date`, `move_out_date`, `notice_submitted_at`, `expected_move_out_date`, `status` |

### 4. Rent, Payments & Roommate Splitting
| Table | Purpose | Key Constraints / Notes |
|---|---|---|
| `rent_payments` | Monthly rent ledger | `agreement_id` FK, `tenant_id` FK, `billing_month`, `due_date`, `amount`, `late_fee`, `status` (`pending`, `verification_pending`, `paid`, `overdue`) |
| `payment_records` | Manual payment references & verification | `rent_payment_id` FK, `transaction_ref`, `payment_method`, `amount`, `receipt_path`, `verified_by` FK, `verified_at`, `status` (`submitted`, `verified`, `rejected`) |
| `utility_bills` | Property utility bills (KSEB, Water, Internet) | `property_id` FK, `agreement_id` FK, `bill_type`, `billing_month`, `amount`, `due_date`, `status` |
| `roommates` | Roommates linked to an agreement | `agreement_id` FK, `name`, `email`, `phone`, `rent_share_percent` |
| `roommate_expenses` | Shared expenses & individual settlements | `agreement_id` FK, `roommate_id` FK, `expense_title`, `category`, `total_amount`, `share_amount`, `is_paid`, `paid_at` |

### 5. Maintenance & Condition Inspections
| Table | Purpose | Key Constraints / Notes |
|---|---|---|
| `maintenance_tickets` | Tenant maintenance & complaint tickets | `ticket_number` UNIQUE, `property_id` FK, `tenant_id` FK, `category`, `priority`, `is_emergency`, `status` (`open`, `in_progress`, `resolved`, `rejected`), `technician_name`, `estimated_cost`, `actual_cost`, `tenant_rating` |
| `maintenance_updates` | Ticket comments, status notes & attachments | `ticket_id` FK, `user_id` FK, `note`, `attachment_path` |
| `property_inspections` | Move-in / Move-out inspection headers | `agreement_id` FK, `property_id` FK, `inspection_type` (`move_in`, `move_out`), `conducted_by` FK, `inspection_date`, `summary_notes` |
| `inspection_items` | Checklist items (Walls, Doors, Fans, etc.) | `inspection_id` FK, `item_name`, `condition_status` (`good`, `fair`, `damaged`, `missing`), `remarks`, `estimated_deduction` |
| `inspection_images` | Inspection photo evidence | `inspection_id` FK, `item_id` FK, `image_path` |

### 6. Communication, Notifications, Favorites & Locality
| Table | Purpose | Key Constraints / Notes |
|---|---|---|
| `conversations` | Owner-Tenant chat threads | `property_id` FK, `owner_id` FK, `tenant_id` FK, `is_blocked`, `blocked_by` |
| `messages` | Chat messages with attachments & read status | `conversation_id` FK, `sender_id` FK, `message_text`, `attachment_path`, `is_read`, `is_flagged_spam` |
| `favorites` | Saved properties & watchlist price tracking | `user_id` FK, `property_id` FK, `saved_rent` (for price-drop detection) |
| `saved_searches` | Saved filter criteria for alerts | `user_id` FK, `search_name`, `filters_json` |
| `notifications` | In-app notifications | `user_id` FK, `type`, `title`, `message`, `link`, `is_read` |
| `notification_preferences` | Per-user notification toggles | `user_id` FK UNIQUE |
| `locality_information` | Flood/landslide/water/landmark locality data | `district`, `locality`, `flood_risk`, `landslide_risk`, `summer_scarcity`, `is_verified`, `updated_by` |
| `property_reports` | User reports for suspicious/duplicate listings | `property_id` FK, `reported_by` FK, `reason`, `details`, `status` |

### 7. Analytics, ML Logs & Admin Audit
| Table | Purpose | Key Constraints / Notes |
|---|---|---|
| `property_views` | Property view tracking for demand & history | `property_id` FK, `user_id` FK (nullable), `ip_address` |
| `search_logs` | Search query & filter logs for ML/demand | `user_id` FK (nullable), `district`, `locality`, `max_rent`, `bhk`, `property_type` |
| `rent_prediction_logs` | Fair Rent Predictor API call logs | `property_id` FK (nullable), `user_id` FK, `input_json`, `predicted_rent`, `confidence` |
| `recommendation_logs` | Smart Recommender logs | `user_id` FK, `recommended_ids_json`, `algorithm_used` |
| `admin_audit_logs` | Immutable admin & security action log | `admin_id` FK, `action`, `target_type`, `target_id`, `details`, `ip_address` |
| `system_settings` | Configurable platform settings | `setting_key` UNIQUE, `setting_value` |

