# Government Records Management System (Universal RMS)

A security-hardened, high-concurrency **Government Records Management System (RMS)** built with **Vanilla PHP 8+**, **MySQL 8 / MariaDB (`InnoDB`)**, **HTML5**, **CSS3**, and **Vanilla JavaScript (ES6+ Fetch API / AJAX / JSON)**—with zero external CDNs or heavy frameworks.

## Core Modules
- **Role-Based Access Control (RBAC):** Scoped permissions for `admin`, `records_officer`, and `staff` across agency offices.
- **Document Intake & Retention:** Record registration with binary MIME inspection, 10MB upload limit, configurable reference prefixes, and R.A. 9470 retention tracking.
- **Inter-Office Routing & File Versioning:** Optimistic-locked (`version` column) document transfers with optional revised/signed file attachments preserved in routing history.
- **Zero-CDN Canvas Analytics:** High-DPI HTML5 `<canvas>` Bar & Line charts with date-range/source filters, interactive hover tooltips, and click-to-filter support.
- **Print-to-PDF & CSV Reports:** Official `@media print` monitoring reports (single-record or full-report) and UTF-8 BOM `.csv` exports with formula-injection defense.
- **Public Search Portal:** Optional citizen-facing portal (`pages/public_search.php`) with 60-second JSON caching and 30 req/min IP rate limiting.
- **Admin User Management & Dynamic Settings:** Soft-deactivation (`is_active`), strong password enforcement, browser-configurable system settings, and Admin SQL database backup.

## Security Controls
- **SQL Injection Defense:** 100% PDO prepared statements with `PDO::ATTR_EMULATE_PREPARES => false`.
- **Authentication & Session Hardening:** Bcrypt (`cost = 12`), database-backed brute-force lockout (`login_attempts`, 5 attempts / 15 min), `session_regenerate_id(true)`, User-Agent binding, 30-minute inactivity timeout, and single active session lock (`active_session_id`).
- **CSRF & XSS:** `hash_equals()` CSRF validation on all `POST` requests, `htmlspecialchars()` / `escapeHtml()` output encoding, and strict CSP headers (`script-src 'self'`).
- **File & Audit Integrity:** `finfo_file()` binary MIME checks, private `uploads/` streaming via `pages/view_file.php`, SHA-256 file integrity verification, and tamper-evident SHA-256 hash-chained `audit_logs`.

## Folder Structure
```text
├── index.php                  # Entry redirect
├── database.sql               # InnoDB schema + indexes + seed data
├── config/                    # DB connection, security helpers, RBAC, sidebar
├── api/                       # JSON endpoints, CSV export, SQL backup
├── pages/                     # Login, Dashboard, Reports, Users, Settings, Audit Logs, Viewer
├── uploads/                   # Private document storage (.htaccess protected)
├── cache/                     # Public search JSON cache (.htaccess protected)
└── assets/                    # CSS (style.css, print.css) & Vanilla JS
```

## XAMPP Setup Instructions
1. Clone or place this repository inside `C:\xampp\htdocs\rms-practice`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) and import `database.sql`.
4. Visit `http://localhost/rms-practice/` in your browser.

### Demo Login Credentials
All seeded accounts use the password: `GovRms@2026!`

| Role | Email | Office |
| :--- | :--- | :--- |
| `admin` | `admin@gov-rms.local` | Information Technology Division (`ITD`) |
| `records_officer` | `records@gov-rms.local` | General Services & Records Office (`GSO`) |
| `staff` | `staff@gov-rms.local` | Budget & Finance Office (`FIN`) |
