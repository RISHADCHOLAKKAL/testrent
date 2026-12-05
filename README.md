# SMART HOME – AI-Powered Property Rental & Management System

A complete, production-style Property Rental & Management Web Application built with **PHP 8+ (PDO)**, **MySQL**, **HTML5/CSS3/Vanilla JS**, **Chart.js**, **Leaflet.js**, and a **Python Flask + Scikit-learn** Machine Learning microservice.

---

## Features Implemented
- **3 User Roles + Dual-Role Support**: Administrator, Property Owner, Tenant/Property Seeker (users can act as both owner & tenant).
- **Security**: PDO prepared statements, `password_hash()`/`password_verify()`, CSRF tokens, XSS escaping, login rate limiting, active session management, login history, secure file upload validation, sensitive KSEB number masking, and admin audit logs.
- **KSEB Consumer Number Duplicate Blocker**: 13-digit validation + MySQL `UNIQUE` constraint + friendly duplicate warning + admin verification/exception workflow.
- **4-Stage Property Lifecycle**: `AVAILABLE` → `VISIT_SCHEDULED` → `OCCUPIED` → `NOTICE_PERIOD` (+ `AVAILABLE_SOON`, `TEMPORARILY_UNAVAILABLE`, `SOLD_OUT`) with full status history.
- **Automatic 15-Day Listing Expiry**: Scheduled cron script + one-click "Still Available" reconfirmation + reactivation.
- **Advanced AJAX Search & Filtering**: 20+ filters, sorting, pagination, Leaflet map view, saved searches, search history, recently viewed.
- **Property Comparison**: Side-by-side comparison of up to 4 properties with difference highlighting.
- **Direct Owner-Tenant Chat**: AJAX polling, attachments, read/unread, online status, block/report, spam detection.
- **Visit Booking & Rental Applications**: Slot overlap prevention, document uploads, transactional approval.
- **Digital Rental Agreements & Condition Inspections**: Agreement generation, signed PDF upload, move-in vs. move-out damage comparison.
- **Rent Ledger & Roommate Splitting**: Manual payment verification, receipts, rent increase history, roommate rent & utility split.
- **Maintenance & Complaint Tracker**: Priority tickets, emergency flag, technician assignment, cost tracking, tenant feedback.
- **Locality & Risk Module**: Flood/landslide/water scarcity info with verified/unverified distinction.
- **Python ML Microservice**: Fair Rent Predictor (RandomForest/GradientBoosting) & Smart Property Recommender (TF-IDF + cosine similarity) + Rental Demand Analytics + Duplicate & Suspicious Listing Detection.
- **Financial & Investment Calculators**: Affordability, Advance/Deposit, and Property Investment Yield calculators.
- **Admin Dashboard**: Chart.js analytics, CSV export, printable reports, user/property/verification/report moderation.

---

## Installation Instructions (XAMPP on Windows)

### 1. Start XAMPP Services
1. Open **XAMPP Control Panel**.
2. Start **Apache** and **MySQL**.

### 2. Place Project Files
Ensure the project is located at:
```text
C:\xampp\htdocs\rental_project\
```

### 3. Import the Database
1. Open **phpMyAdmin** at `http://localhost/phpmyadmin`.
2. Create a database named `smart_home_db` (or import directly; the SQL file creates it).
3. Import `database/smart_home.sql`.
4. Import `database/sample_data.sql` for realistic test data.

### 4. Configure Database (if needed)
Check `config/database.php`:
- Host: `127.0.0.1`
- Database: `smart_home_db`
- Username: `root`
- Password: `""` (default XAMPP empty password)

### 5. Set Up & Run Python ML Microservice (Optional but Recommended)
Open a terminal in `C:\xampp\htdocs\rental_project\ml\`:
```powershell
python -m venv venv
.\venv\Scripts\activate
pip install -r requirements.txt
python train_model.py
python app.py
```
The Flask ML API will run at `http://127.0.0.1:5001`.  
*(Note: If the Python service is not running, the PHP app gracefully falls back to a statistical baseline and clearly notifies the user.)*

### 6. Set Up 15-Day Listing Expiry & Rent Cron (Windows Task Scheduler)
Run daily via Windows Task Scheduler or manually in browser/CLI:
```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\rental_project\cron\daily_tasks.php
```

### 7. Access the Application
Open your browser and visit:
- **Public Site**: `http://localhost/rental_project/`

### Default Demo Accounts (from `sample_data.sql`)
All demo accounts use password: **`password`**
- **Admin**: `admin@smarthome.local`
- **Owner**: `rajesh.owner@smarthome.local` (Verified Owner, multiple properties)
- **Dual-Role (Owner + Tenant)**: `priya.dual@smarthome.local`
- **Tenant**: `arjun.tenant@smarthome.local`
