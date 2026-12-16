# Web-Based Gym Management System

Final year project (BSIT, The Islamia University of Bahawalpur).
A web application that lets a gym administrator manage members, membership plans,
daily attendance and fee payments from one dashboard.

**Release 1.0** · PHP 8 · MySQL / MariaDB · Bootstrap 5.3.3 · plain JavaScript

## Features

- Secure admin login (bcrypt password hash, session check on every page, 30-minute inactivity timeout)
- Members: add, update, search, delete (members with attendance or payment history are kept and set Inactive instead)
- Membership plans: Monthly, Quarterly or Yearly with a fee in PKR
- Attendance: one check-in per member per day, active members only
- Payments: plan fee filled in automatically, monthly payment list with total
- Dashboard: total members, active memberships, fees up to date, fee due, collected this month, today's attendance, and the list of members whose fee is due

A member's fee is **up to date** when the latest payment plus the plan duration (1, 3 or 12 months) is later than today.

## Run it on XAMPP (Windows)

1. Install XAMPP (PHP 8.0 or later) and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy this folder to `C:\xampp\htdocs\gym`.
3. Open <http://localhost/phpmyadmin>, create a database named `gym_db` (collation `utf8mb4_general_ci`).
4. Select `gym_db`, open **Import**, and import `database/schema.sql`.
   Optionally import `database/demo_data.sql` for ten fictional members.
5. Open <http://localhost/gym> and log in with **admin / Admin@123**.
6. Change the password straight away:

   ```
   cd C:\xampp\htdocs\gym
   C:\xampp\php\php.exe tools\set_password.php admin "YourNewPassword"
   ```

Database settings are in `config/database.php` (defaults: host 127.0.0.1, user root, empty password, database gym_db).
They can also be set with the environment variables `GYM_DB_HOST`, `GYM_DB_PORT`, `GYM_DB_NAME`, `GYM_DB_USER` and `GYM_DB_PASS`.

## Tests and evidence

Run from the project folder while MySQL is running. Each script creates and removes its own temporary database.

| Command | What it checks | Output |
|---|---|---|
| `php tests/run_tests.php` | 23 acceptance cases over real HTTP requests | `evidence/tests.json` |
| `php tests/measure_performance.php` | Page load times with 500 members | `evidence/performance.json` |
| `php tests/backup_restore_drill.php` | Backup with mysqldump and restore into a separate database | `evidence/backup-restore.json` |

On XAMPP, use `C:\xampp\php\php.exe` and, for the drill, first run
`set GYM_MYSQLDUMP=C:\xampp\mysql\bin\mysqldump.exe` and `set GYM_MYSQL=C:\xampp\mysql\bin\mysql.exe`.

## Back up the data

phpMyAdmin → `gym_db` → **Export** → Quick → SQL, or:

```
C:\xampp\mysql\bin\mysqldump.exe -u root gym_db > D:\backup\gym_backup.sql
```

Keep the backup file on a USB or cloud drive. To restore, create an empty database and import the file.

## Folder layout

```
index.php, dashboard.php, members.php, plans.php, attendance.php, payments.php, logout.php   pages (views)
controllers/   AuthController, MemberController, PlanController, AttendanceController, PaymentController, DashboardController
config/        database.php (shared Database class, PDO)
includes/      header, footer and helper functions
database/      schema.sql, demo_data.sql
assets/        Bootstrap 5.3.3, style.css, app.js
tools/         set_password.php
tests/         acceptance, performance and backup scripts
evidence/      recorded test results, screenshots and report diagrams
```
