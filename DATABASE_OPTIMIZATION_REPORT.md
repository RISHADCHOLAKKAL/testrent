# Smart Home – MySQL Database Optimization, Table Merging & Normalization Report (1NF–5NF)

## 1. Table Count Summary
- **Original Database Table Count:** **52 tables**
- **Final Optimized Table Count:** **40 tables**
- **Net Reduction:** **12 tables eliminated** (`23%` reduction) with **0 data loss** and **0 feature loss**.

---

## 2. Exact List of Merged / Consolidated Tables & Justification

| # | Original Tables | Target Table | Why Merge Was Safe & Beneficial |
|---|---|---|---|
| 1 | `users` + `user_profiles` + `notification_preferences` | `users` | Strict **1:1** (`UNIQUE(user_id)`). Every profile & preference column depends functionally only on `users.id`. Eliminates unnecessary 3-way JOINs on every request. |
| 2 | `owner_verifications` + `user_verifications` | `user_verifications` | Overlapping entity storing user identity & ownership documents. Unified via `user_role ENUM('owner','tenant')`. |
| 3 | `tenants` + `rental_agreements` | `rental_agreements` | Strict **1:1** (`tenants.agreement_id` -> `rental_agreements.id`). Eliminated duplicated `property_id`, `user_id`/`tenant_id`, `move_in_date`, `move_out_date`, and `status` columns (fixing a 3NF/BCNF redundancy). |
| 4 | `property_status_history` + `property_availability_confirmations` + `rent_increase_history` | `property_history_logs` | All 3 are append-only property lifecycle/audit logs keyed by `property_id`. Consolidated cleanly with `event_type ENUM('status_change','availability_confirm','rent_change')`. |
| 5 | `rent_prediction_logs` + `recommendation_logs` | `ml_logs` | Both store ML telemetry (`property_id`, `user_id`, JSON payload, `model_source`, `created_at`). Unified with `log_type ENUM('rent_prediction','recommendation','hazard_prediction')`. |
| 6 | `admin_audit_logs` + `login_history` | `security_audit_logs` | Both record security/audit events (`actor_id`, `ip_address`, `created_at`, `action_or_status`). Unified with `event_type ENUM('login','admin_action')` and composite rate-limit index `idx_sal_ip_rate`. |
| 7 | `amenities` + `service_categories` | `lookup_categories` | Both are admin-managed lookup dictionaries (`name`, `is_active`). Consolidated with `group_type ENUM('amenity','service_category')` and `UNIQUE(group_type, name)`, preserving `property_amenities` native FK. |
| 8 | `service_reviews` + `owner_complaints` | `owner_complaints` | Strict **1:1** (`UNIQUE(complaint_id)`). Removed transitive duplication of `owner_id` & `provider_id` by storing `owner_rating`, `owner_review`, `reviewed_at` on `owner_complaints`. |
| 9 | `maintenance_updates` + `maintenance_tickets` | `maintenance_tickets` | `maintenance_updates` had `0` rows & `0` codebase refs; resolution notes live cleanly on `maintenance_tickets.resolution_notes`. |
| 10 | `utility_bills` + `rent_payments` | `rent_payments` | `utility_bills` had `0` rows & `0` codebase refs; absorbed via `billing_type ENUM('rent','advance','utility')` and `bill_reference`. |

---

## 3. Tables Kept Separate & Why
- **`properties`, `property_images`, `property_amenities`, `property_visits`, `property_questions`, `property_reports`, `property_views`**: Core property entity and its distinct 1:N / M:N child entities requiring native MySQL Foreign Keys (`ON DELETE CASCADE`).
- **`user_sessions`, `password_resets`**: 1:N per user (multiple active device sessions and reset tokens cannot be placed in `users` without violating 1NF).
- **`rental_applications`, `agreement_documents`, `final_quality_checks`**: Distinct workflow stages/artifacts with independent lifecycles and FKs.
- **`payment_records`**: 1:N to `rent_payments` (supports multiple rejected payment attempts before verification without violating 1NF).
- **`roommates`, `roommate_expenses`**: Separate 1:N (`agreement` -> `roommates` -> `roommate_expenses`).
- **`property_inspections`, `inspection_items`, `inspection_images`**: Hierarchical 1:N checklist & photo evidence.
- **`conversations`, `messages`, `notifications`, `favorites`, `saved_searches`, `search_logs`**: Distinct cardinality & access patterns.
- **`locality_information`**: Keyed by `(district, locality)` (3NF separation from `properties` to avoid regional attribute duplication).
- **`service_providers`, `service_quotations`, `service_payments`, `notice_board`, `system_settings`**: Distinct domain entities/config.

---

## 4. Normalization Analysis (1NF to 5NF)
- **1NF**: All 40 tables have atomic column values, primary keys, and no repeating groups (1:N entities like `user_sessions`, `property_images`, `payment_records`, `inspection_items`, `messages` remain separate).
- **2NF**: Every composite-key table (`property_amenities(property_id, amenity_id)`) has no non-key attributes partially dependent on part of the key. Single-column surrogate PK tables automatically satisfy 2NF.
- **3NF**: Non-key attributes depend only on candidate keys. Merging `tenants` into `rental_agreements` and `service_reviews` into `owner_complaints` eliminated duplicated foreign attributes (`property_id`, `owner_id`, `provider_id`). Regional data remains separated in `locality_information(district, locality)`.
- **BCNF**: Every determinant (`id`, `email`, `mobile`, `kseb_consumer_number`, `agreement_code`, `(group_type, name)`, `(district, locality)`) is a candidate key/superkey. *(Documented deliberate performance exception: `properties.views_count` is cached alongside `property_views`, and `property_questions.owner_id` / `rent_payments.property_id, tenant_id` are indexed denormalized FKs for direct owner/tenant dashboard queries).*
- **4NF**: Independent multi-valued facts (`property_amenities`, `property_images`, `roommates`, `favorites`) are stored in separate tables keyed by `(parent_id, value_id)`, avoiding non-trivial MVDs.
- **5NF**: M:N relationships (`property_amenities`, `favorites`) are binary projections and cannot be further decomposed without lossy joins.

---

## 5. SQL Files, Backup & Rollback
- **Pre-Migration Backup:** `database/backups/smart_home_db_pre_v5_backup.sql` (181,503 bytes via `mysqldump`).
- **Live Migration Script:** [optimize_v5_migrate.sql](file:///c:/xampp/htdocs/rental_project/database/optimize_v5_migrate.sql)
- **Optimized 40-Table Schema (Fresh Install):** [smart_home_optimized.sql](file:///c:/xampp/htdocs/rental_project/database/smart_home_optimized.sql)
- **InfinityFree Combined Import (40 Tables + Data):** [infinityfree_import.sql](file:///c:/xampp/htdocs/rental_project/database/infinityfree_import.sql)
- **Rollback Procedure:**
  ```powershell
  C:\xampp\mysql\bin\mysql.exe -u root -e "DROP DATABASE smart_home_db; CREATE DATABASE smart_home_db;"
  Get-Content c:\xampp\htdocs\rental_project\database\backups\smart_home_db_pre_v5_backup.sql -Raw | C:\xampp\mysql\bin\mysql.exe -u root smart_home_db
  ```

---

## 6. Modified PHP Files & Updated Queries
- `includes/auth_guard.php`, `includes/security.php`, `includes/chat_view.php`
- `auth/register.php`, `auth/login.php`, `auth/profile.php`, `auth/notifications.php`
- `api/chat.php`, `classes/MLClient.php`, `cron/daily_tasks.php`
- `owner/add_property.php`, `owner/edit_property.php`, `owner/properties.php`, `owner/visits.php`, `owner/applications.php`, `owner/agreements.php`, `owner/complaints.php`, `owner/verification.php`
- `tenant/agreements.php`
- `service_provider/register.php`, `service_provider/profile.php`, `service_provider/index.php`, `service_provider/reviews.php`
- `admin/service_providers.php`, `admin/audit_logs.php`
- `public/property_details.php`, `public/compare.php`, `public/smart_recommend.php`, `public/rental_flow.php`

---

## 7. Verification & Testing Results
- **Live Table Count:** Verified `40` tables in `smart_home_db` (`SHOW TABLES` & `information_schema.tables`).
- **Migrated Row Counts:** `users=13`, `properties=11`, `lookup_categories=21`, `property_history_logs=24`, `security_audit_logs=59`, `ml_logs=51`, `rental_agreements=4`, `user_verifications=4`, `owner_complaints=1`, `rent_payments=7`.
- **PHP Syntax Lint:** `C:\xampp\php\php.exe -l` across all `.php` files → **0 syntax errors**.
- **Live Integration & Page Smoke Tests:** Passed `api/search.php`, `public/property_details.php`, `public/compare.php`, `public/services.php`, `public/smart_recommend.php`, `MLClient::predictFairRent`, `MLClient::predictHazardRisk`, `TrustScore::calculate`, and `log_audit`.

