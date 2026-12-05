# SMART HOME – AI-Powered Property Rental & Management System
## Development Plan

### Overview
Smart Home is a production-style, modular PHP 8+ / MySQL (PDO) + Python (Flask, Pandas, Scikit-learn) Property Rental & Management Web Application designed to run locally on **XAMPP for Windows** (`http://localhost/rental_project/`).

---

### Architecture & Folder Structure
```text
rental_project/
├── index.php                  # Public landing page
├── config/                    # DB connection, app constants, CSRF/session/helpers
├── includes/                  # Reusable header, navbar, footer, sidebar, alerts
├── classes/                   # Modular OOP services (Auth, Property, Search, MLClient, etc.)
├── auth/                      # Login, register, forgot/reset password, verify, logout
├── public/                    # Browse, property details, compare, about, contact, FAQ, legal
├── owner/                     # Owner dashboard, add/edit property, visits, apps, agreements, rent, maintenance
├── tenant/                    # Tenant dashboard, favorites, watchlist, chat, visits, apps, rent, roommates, tickets
├── admin/                     # Admin dashboard, users, verifications, properties, reports, locality, audit logs
├── api/                       # AJAX JSON endpoints (search, chat polling, favorites, notifications, ML proxy)
├── cron/                      # Scheduled CLI/HTTP jobs (15-day expiry, rent generation, reminders)
├── ml/                        # Python Flask ML microservice (Fair Rent Predictor & Smart Recommender)
│   ├── app.py
│   ├── train_model.py
│   ├── predict.py
│   ├── recommend.py
│   ├── requirements.txt
│   └── models/
├── database/
│   ├── smart_home.sql         # Full normalized MySQL schema (38+ tables)
│   └── sample_data.sql        # Realistic Kerala/India sample data for testing
├── uploads/                   # Securely validated uploads (properties, profiles, documents, inspections, maintenance)
├── assets/
│   ├── css/style.css          # Modern responsive design system
│   ├── js/app.js              # AJAX search, chat polling, comparison, charts
│   └── images/
├── DEVELOPMENT_PLAN.md
├── DATABASE_SCHEMA.md
└── README.md
```

---

### Phased Implementation Plan

#### Phase 1: Foundation, Database & Authentication
- Design normalized 38-table MySQL schema (`database/smart_home.sql`) with foreign keys, indexes, and `UNIQUE` constraint on `properties.kseb_consumer_number`.
- Seed realistic sample data (`database/sample_data.sql`) covering districts, amenities, localities, users (Admin, Owners, Tenants, Dual-role), properties, visits, applications, agreements, rent payments, and tickets.
- Core infrastructure: `config/database.php` (PDO), `config/config.php`, `includes/security.php` (CSRF, XSS escaping, rate limiting, secure file upload validation, audit logging), `includes/auth_guard.php` (RBAC supporting dual-role owner+tenant).
- Auth workflows: Register (with role selection & dual-role capability), Login (rate-limited + login history + active sessions), Forgot/Reset Password, Profile Management, Photo Upload, Change Password, Owner Identity Verification, Account Suspension/Deletion Requests.

#### Phase 2: Property Management, KSEB Blocker, Lifecycle & Search
- Owner Property CRUD (`owner/add_property.php`, `owner/edit_property.php`, `owner/properties.php`) with multi-image upload, video tour URL, full Kerala locality attributes (District, Municipality/Panchayat, PIN, coordinates), and advanced attributes (water source, flood/landslide risk, policies).
- **KSEB Consumer Number Duplicate Blocker**: 13-digit regex validation + DB `UNIQUE` constraint + friendly duplicate warning + admin exception/verification workflow + public masking (`XXXX-XXXX-X1234`).
- **Four-Stage Property Lifecycle**: `AVAILABLE`, `VISIT_SCHEDULED`, `OCCUPIED`, `NOTICE_PERIOD`, plus `AVAILABLE_SOON`, `TEMPORARILY_UNAVAILABLE`, `SOLD_OUT`, with `property_status_history` tracking.
- **Automatic 15-Day Listing Expiry**: `cron/check_listing_expiry.php` + one-click "Still Available" reconfirmation + reactivation.
- **Advanced AJAX Search & Filtering**: `public/browse.php` + `api/search.php` with 20+ filters, sorting, pagination, saved searches, search history, recently viewed, and interactive Leaflet map view.

#### Phase 3: Comparison, Favorites, Chat, Visits & Applications
- **Property Comparison** (`public/compare.php`): Compare up to 4 properties side-by-side with difference highlighting.
- **Favorites & Watchlist** (`tenant/favorites.php`, `api/favorites.php`): Track rent changes and availability alerts.
- **Direct Owner-Tenant Chat** (`api/chat.php`, `tenant/messages.php`, `owner/messages.php`): AJAX polling, attachments, read/unread, online indicator, block/report, spam detection.
- **Visit Booking** (`owner/visits.php`, `tenant/visits.php`): Slot booking, overlap prevention, accept/reject/reschedule/cancel, feedback.
- **Rental Applications** (`tenant/apply.php`, `owner/applications.php`): Document upload, family/roommate/employment details, approve/reject/request info, auto-transition property to `OCCUPIED` in a DB transaction, prevent multiple approved apps.

#### Phase 4: Agreements, Inspections, Rent, Roommates & Maintenance
- **Digital Rental Agreements** (`owner/agreements.php`, `tenant/agreements.php`): Generate agreement records, upload signed PDFs, renewal, expiry reminders, move-out notice workflow.
- **Move-In / Move-Out Condition Log** (`owner/inspections.php`, `tenant/inspections.php`): Room/fixture checklist (walls, doors, windows, fans, lights, switches, taps, bathroom, kitchen, electrical, furniture), photos, side-by-side damage comparison report.
- **Rent & Payment Management** (`owner/rent.php`, `tenant/rent.php`): Monthly rent ledger, Paid/Pending/Overdue, manual payment recording with transaction reference + owner/admin verification, downloadable printable receipts & statements, rent increase history.
- **Roommate Rent & Utility Split** (`tenant/roommates.php`): Equal or custom % split for rent, KSEB, water, internet, shared expenses, individual payment tracking & settlement summary.
- **Maintenance & Complaint Tracker** (`tenant/maintenance.php`, `owner/maintenance.php`): Tickets with category, priority, emergency flag, photos, technician assignment, cost tracking, status workflow, tenant feedback.

#### Phase 5: Python Machine Learning Microservice
- **Flask API (`ml/app.py`)** running on `http://127.0.0.1:5001`.
- **Fair Rent Predictor (`ml/predict.py`, `ml/train_model.py`)**: Scikit-learn `RandomForestRegressor` / `GradientBoostingRegressor` pipeline trained on DB properties (with clear preliminary/demonstration indicator when data is small), returning estimated rent, range, confidence, and owner-rent comparison.
- **Smart Property Recommender (`ml/recommend.py`)**: Content-based TF-IDF + cosine similarity & feature weighting over user search history, favorites, budget, BHK, and locality, with fallback popular/recent recommendations.
- **Intelligent Modules**: Rental Demand Analytics (High/Moderate/Low by locality), Duplicate Property Detection, Suspicious Listing Detection, Affordability Calculator, Advance/Deposit Calculator, Property Investment Yield Calculator.

#### Phase 6: Admin Dashboard, Analytics, Security & Testing
- **Admin Dashboard (`admin/index.php`)**: Real-time MySQL KPIs, Chart.js visualizations (monthly income, availability, demand, district stats, registrations, payment status, maintenance), CSV export, printable reports.
- **Admin Moderation**: User management, owner verification, KSEB exception review, duplicate/suspicious listing review, complaint moderation, locality information management, audit logs, system settings.

