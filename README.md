# Kalsada Watch Mamburao

A road damage reporting and monitoring system for Mamburao, Occidental Mindoro.
Residents report damaged roads with a photo and location. The Barangay Administrator
receives each report, verifies it, assigns it to an agency, and tracks the repair
until it is completed.

**Repository:** https://github.com/1C-FUENTES/kalsada-watch

## System Links

Run the system on XAMPP first (see [Setup](#setup)). These are the links to use:

| Page | Link | Who uses it |
|---|---|---|
| Report Damaged Road | http://localhost/kalsada-watch/report_damage.php | Residents (no login) |
| Admin Login | http://localhost/kalsada-watch/ | Barangay Administrator |
| Admin Dashboard | http://localhost/kalsada-watch/dashboard.php | Barangay Administrator |
| All Reports (search & filter) | http://localhost/kalsada-watch/reports.php | Barangay Administrator |
| New Reports (Admin Receives Report) | http://localhost/kalsada-watch/receive_report.php | Barangay Administrator |
| Verify Road | http://localhost/kalsada-watch/verify_road.php | Barangay Administrator |
| Report Status (timeline) | http://localhost/kalsada-watch/report_status.php | Barangay Administrator |
| Add Report | http://localhost/kalsada-watch/add_report.php | Barangay Administrator |
| phpMyAdmin (database) | http://localhost/phpmyadmin | Developer |

The admin pages need a login. If you are not logged in, they send you to the Admin Login page.

## Report Workflow

```
Resident submits report  ->  Pending
Admin receives report    ->  Verified      (New Reports > Proceed to Verification)
Admin verifies road      ->  In Progress   (Verify Road > assign agency)
                         ->  Rejected      (Verify Road > invalid or duplicate)
Repair is finished       ->  Completed
```

The Report Status page shows the date and time of each step.

## Features

- Public report form with photo upload (JPG, PNG, WEBP, max 10MB) and GPS auto-detect
- Automatic report codes (for example `RW-2026-004`)
- Admin login with hashed passwords (`password_hash` / `password_verify`)
- Dashboard with report counts per status
- Reports list with search and status filter, plus photo thumbnails
- Receive, verify, reject, and assign reports to agencies
- Status timeline for each report
- Add, edit, and delete reports

## Built With

- PHP 8 with PDO (prepared statements)
- MySQL / MariaDB
- HTML, CSS, Tailwind CSS (CDN), Font Awesome
- XAMPP (Apache + MySQL)

## Setup

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy this folder to `C:\xampp\htdocs\kalsada-watch`.
3. Open http://localhost/phpmyadmin, click **Import**, and import `database/kalsada_watch.sql`.
   This creates the `kalsada_watch` database, the tables, a default admin account, and sample reports.
4. Open http://localhost/kalsada-watch/ and log in with username `admin`.

The database connection is in `config/database.php`. It uses the XAMPP defaults
(host `localhost`, user `root`, no password). You can change them there, or set the
`DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` environment variables.

## Folder Structure

```
kalsada-watch/
├── config/
│   ├── database.php        Database connection (PDO)
│   └── schema.php          Adds new columns to older databases automatically
├── database/
│   └── kalsada_watch.sql   Database, tables, and sample data
├── uploads/                Photos uploaded by residents
├── index.php               Admin login
├── dashboard.php           Admin dashboard
├── reports.php             All reports (search, filter, photos)
├── receive_report.php      Admin receives new reports
├── verify_road.php         Verify road damage and assign agency
├── report_status.php       Report status timeline
├── report_damage.php       Public report form for residents
├── add_report.php          Add a report (admin)
├── edit_report.php         Edit a report (admin)
├── delete_report.php       Delete a report (admin)
├── form.php                Shared add/edit form
└── logout.php              Sign out
```

## Note

This is a PHP project, so it must run on a PHP server such as XAMPP. GitHub only stores
the code. Opening the files directly on GitHub or with GitHub Pages will not run the system.
