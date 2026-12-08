# InfinityFree Hosting Deployment Guide (Smart Home v2.0)

Follow these steps to host **Smart Home** on InfinityFree:

### Step 1: Create MySQL Database in InfinityFree
1. Log in to your **InfinityFree Control Panel** (VistaPanel).
2. Go to **MySQL Databases** and create a new database (e.g., `if0_XXXXXXXX_smarthome`).
3. Note down your:
   - **MySQL Hostname** (e.g., `sql305.infinityfree.com`)
   - **Database Name** (e.g., `if0_XXXXXXXX_smarthome`)
   - **MySQL Username** (e.g., `if0_XXXXXXXX`)
   - **MySQL Password**

### Step 2: Import the Database
1. Open **phpMyAdmin** from InfinityFree Control Panel and click on your newly created database.
2. Click **Import** and upload `database/infinityfree_import.sql`.
   *(This single file contains all tables, v2.0 upgrades, and sample data without `CREATE DATABASE` or `USE` statements, so it imports cleanly on InfinityFree.)*

### Step 3: Update `config/database.php`
Open `config/database.php` and update the `else` block (InfinityFree Production Credentials) with your actual InfinityFree DB details:
```php
define('DB_HOST', 'sqlXXX.infinityfree.com');
define('DB_NAME', 'if0_XXXXXXXX_smarthome');
define('DB_USER', 'if0_XXXXXXXX');
define('DB_PASS', 'YOUR_INFINITYFREE_DB_PASSWORD');
```
*(Do not worry about `BASE_URL` — `config/config.php` auto-detects `/` on InfinityFree and `/rental_project` on XAMPP.)*

### Step 4: Upload Files
1. Connect via **FileZilla (FTP)** or InfinityFree **Online File Manager**.
2. Upload all project files **inside the `htdocs/` folder** (do not upload `ml/venv/`).
3. Ensure `uploads/` and its subfolders (`properties/`, `profiles/`, `documents/`, `inspections/`, `maintenance/`) have write permissions (`755`).

### Step 5: Test Your Live Site
Visit your InfinityFree domain (e.g. `https://yoursite.infinityfreeapp.com/`).
- **Demo Accounts (Password: `password`)**:
  - Admin: `admin@smarthome.local`
  - Owner: `rajesh.owner@smarthome.local`
  - Tenant: `arjun.tenant@smarthome.local`
- **Note on Python ML**: Since InfinityFree is PHP/MySQL only, `MLClient` automatically uses the built-in PHP statistical baseline & NLP search fallback with zero timeout delay.

