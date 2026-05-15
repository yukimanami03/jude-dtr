# DTR System - Deployment Guide

## Quick Setup (3 Steps)

### Step 1 — Set up the Database
1. Open **phpMyAdmin** (or MySQL Workbench)
2. Run the file: `setup.sql`
   - This creates the `dtr_system` database and all tables
   - Includes 3 sample employees to get you started

### Step 2 — Configure Database Connection
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Your MySQL username
define('DB_PASS', '');           // Your MySQL password
define('DB_NAME', 'dtr_system');
```

### Step 3 — Upload Files
- Copy the entire `dtr-system/` folder to your server's web root:
  - **XAMPP/WAMP (local):** `htdocs/dtr-system/`
  - **cPanel hosting:** `public_html/dtr-system/`
- Open browser: `http://localhost/dtr-system/`

---

## Folder Structure
```
dtr-system/
├── index.php              # Dashboard
├── setup.sql              # Run once to create DB
├── config/
│   └── database.php       # DB credentials
├── includes/
│   └── functions.php      # Shared functions
├── pages/
│   ├── employees.php      # Manage employees
│   ├── time_in_out.php    # Record time in/out
│   ├── records.php        # View/filter records
│   └── generate_dtr.php   # Print DTR (CS Form 48)
└── assets/css/
    └── style.css          # Styling
```

## Features
- Add/manage employees with custom official hours
- Record AM/PM time-in and time-out per day
- Auto-computes undertime
- View and filter records by employee and month
- Generate & print DTR in Civil Service Form No. 48 format
- Highlights Saturdays and Sundays automatically
