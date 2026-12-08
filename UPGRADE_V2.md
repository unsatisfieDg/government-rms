# UPGRADE SPECIFICATION (V2): Government RMS Analytics, Reporting & Admin Modules

## 1. Overview & Inheritance Rule
This specification upgrades the existing **Universal Government Records Management System (`rms-system`)** defined in `PROJECT_SPEC.md` by adding **5 new modules**:
1. **Visual Analytics & Date-Range Dashboard** (Zero-CDN HTML5 Canvas bar & line charts + date/source filters)
2. **Endorsement & Transmittal Monitoring Reports** (Print-to-PDF `@media print` layout + `.csv` Spreadsheet Export)
3. **Expanded Government Intake Fields** (Incoming/outgoing transmittal dates, registration numbers, and mail tracking)
4. **Admin User Management Module** (Create users, reset passwords, and soft-deactivate accounts)
5. **Dynamic System Settings Module** (Browser-configurable system name, organization info, prefix, and rules)

**Mandatory Rule:** Antigravity MUST preserve **100% of the V1 security, RBAC, and high-concurrency rules** from `PROJECT_SPEC.md` (PDO prepared statements, `session_write_close()`, optimistic locking, CSRF validation on all POST requests, strict CSP headers, and immutable audit logging).

---

## 2. Database Migration SQL (Run on Existing `gov_rms_db`)
Execute these non-destructive `ALTER TABLE` and `CREATE TABLE` statements on `gov_rms_db` (`ENGINE=InnoDB`):

```sql
USE gov_rms_db;

-- 1. Add Soft-Deactivation Flag to Users (Never hard-delete users to preserve audit integrity)
ALTER TABLE users
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER office_id;

-- 2. Add Transmittal, Endorsement & Mail Tracking Columns to Records
ALTER TABLE records
    ADD COLUMN source_agency VARCHAR(150) NULL AFTER doc_type,
    ADD COLUMN registration_no VARCHAR(80) NULL AFTER source_agency,
    ADD COLUMN date_received_source DATE NULL AFTER current_office_id,
    ADD COLUMN date_forwarded DATE NULL AFTER date_received_source,
    ADD COLUMN endorsement_date DATE NULL AFTER date_forwarded,
    ADD COLUMN date_mailed DATE NULL AFTER endorsement_date,
    ADD COLUMN tracking_no VARCHAR(80) NULL AFTER date_mailed,
    ADD COLUMN remarks TEXT NULL AFTER tracking_no,
    ADD INDEX idx_source_created (source_agency, created_at);

-- 3. Dynamic System Settings Table
CREATE TABLE IF NOT EXISTS system_settings (
    setting_key VARCHAR(64) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_by INT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Seed Default Universal Settings
INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES
('system_name', 'Government Records Management System'),
('org_name', 'Public Administration & Records Office'),
('office_division', 'Records Management Division'),
('report_title', 'Endorsement & Document Monitoring Report'),
('doc_code_prefix', 'RMS'),
('max_upload_mb', '10'),
('allowed_sources', 'Internal Office,Municipality / LGU,National Agency,External Contractor,Citizen / Public'),
('workflow_statuses', 'Received,For Checking,For Review,For Signature,Approved,Mailed / Released,Returned,Archived');
```

---

## 3. New & Updated Directory Structure
Add these files to your existing `rms-system/` directory:

```text
rms-system/
├── UPGRADE_V2.md              # This V2 specification
├── api/
│   ├── dashboard_stats.php    # GET JSON KPIs + status counts + monthly trend data (date/source filtered)
│   ├── export_report.php      # GET filtered CSV spreadsheet stream (formula-injection protected)
│   ├── manage_users.php       # POST create user, toggle is_active, reset password (Admin only)
│   └── manage_settings.php    # POST update whitelisted system_settings keys (Admin only)
├── pages/
│   ├── dashboard.php          # UPDATED: Date/source filter bar + Canvas charts + expanded intake modal
│   ├── reports.php            # NEW: Endorsement Monitoring Report + Print-to-PDF + CSV download
│   ├── users.php              # NEW: Admin-only User Management UI
│   └── settings.php           # NEW: Admin-only Dynamic System Settings UI
└── assets/
    ├── css/
    │   ├── style.css          # UPDATED: Chart containers, navigation tabs, toast notifications
    │   └── print.css          # NEW: @media print rules for clean official PDF/hardcopy reports
    └── js/
        ├── charts.js          # NEW: Dependency-free HTML5 <canvas> Bar & Line chart renderer
        ├── reports.js         # NEW: Report filtering + Print trigger + CSV export link builder
        └── admin.js           # NEW: User Management & Settings AJAX handlers
```

---

## 4. V2 Security & Concurrency Rules (Zero-Hole Additions)
1. **CSV Formula Injection Defense (`api/export_report.php`):**
   - Before writing any cell to `fputcsv()`, check if the string starts with `=`, `+`, `-`, `@`, `\t`, or `\r`. If so, prefix it with a single quote (`'`) so Microsoft Excel/Calc never executes formulas.
   - Prepend UTF-8 BOM (`\xEF\xBB\xBF`) so Excel renders special characters cleanly.
   - Enforce RBAC inside `export_report.php` so `staff` users can ONLY export `Public` records or records assigned to their own `office_id`.
2. **Zero-CDN Native Canvas Charts (`assets/js/charts.js`):**
   - Render the **Document Status Bar Chart** and **Monthly Document Trend Line Chart** using native HTML5 `<canvas>` 2D context in Vanilla JavaScript. Do NOT load Chart.js or any external CDN script so `Content-Security-Policy: script-src 'self'` stays unbroken.
3. **Soft-Deactivation & Immediate Session Revocation (`config/auth_check.php` & `api/manage_users.php`):**
   - Never execute `DELETE FROM users`. Only toggle `is_active` (`1` or `0`).
   - Update `requireLogin()` in `config/auth_check.php` to verify the logged-in user still has `is_active = 1` in MySQL; if deactivated, destroy their session immediately and redirect to `login.php`.
   - Enforce the strong password rule (min 10 chars, uppercase, lowercase, number, special char) when creating users or resetting passwords.
4. **Whitelisted Settings Validation (`api/manage_settings.php`):**
   - Only allow updating the 8 seeded `setting_key` names.
   - Validate `max_upload_mb` as an integer strictly between `1` and `50`, and strip HTML tags (`strip_tags()`) from all text settings.
5. **Expanded Audit Logging (`audit_logs`):**
   - Every V2 action MUST insert an immutable row into `audit_logs`: `EXPORTED_REPORT`, `CREATED_USER`, `TOGGLED_USER_STATUS`, `RESET_PASSWORD`, and `UPDATED_SETTINGS`.
   - Call `session_write_close()` right after `requireLogin()` in `api/dashboard_stats.php` and `api/export_report.php` to prevent session locking.

---

## 5. Module Specifications

### Module A: Visual Analytics & Date-Range Dashboard (`pages/dashboard.php` + `api/dashboard_stats.php`)
- Add a filter bar at the top of `dashboard.php` with **Date From**, **Date To**, **Source / Agency**, and **Apply Filter** button.
- Display 4 KPI Cards: **Total Documents**, **Pending / For Review**, **Mailed / Released**, and **Returned / Due for Archive**.
- Display two responsive `<canvas>` charts side-by-side:
  1. **Document Status Breakdown** (Bar Chart)
  2. **Monthly Document Trend** (Line Chart across the last 6–12 months)
- Update dynamically via `fetch('../api/dashboard_stats.php?...')` whenever filters are applied.

### Module B: Endorsement Monitoring Reports (`pages/reports.php` + `api/export_report.php`)
- Filter records by **Date From**, **Date To**, **Source/Office**, and **Workflow Status**.
- Render a clean official summary table with **Print / Save as PDF** (`window.print()`) and **Download Sheet Report (.CSV)** buttons.
- `assets/css/print.css` MUST hide navigation sidebars, buttons, and filter inputs when printing, displaying an official header (`org_name`, `report_title`, date range generated, and a "Prepared By / Certified Correct By" signature footer).

### Module C: Expanded Intake Fields (`pages/dashboard.php` & `api/upload_record.php`)
- Expand the **New Document Entry** modal and `api/upload_record.php` to accept the optional transmittal fields: `source_agency`, `registration_no`, `date_received_source`, `date_forwarded`, `endorsement_date`, `date_mailed`, `tracking_no`, and `remarks`.
- Auto-generate `reference_no` using the configurable `doc_code_prefix` from `system_settings` (default `RMS-YYYY-0001`).

### Module D: Admin User Management (`pages/users.php` + `api/manage_users.php`)
- Accessible strictly to `role === 'admin'`.
- Form to create a new employee (`full_name`, `email`, `password`, `role`, `office_id`).
- User table showing all accounts with **Activate / Deactivate** toggle button and **Reset Password** modal (all protected by CSRF token).

### Module E: Dynamic System Settings (`pages/settings.php` + `api/manage_settings.php`)
- Accessible strictly to `role === 'admin'`.
- Typography-only, logo-free settings form allowing the Admin to edit `system_name`, `org_name`, `office_division`, `report_title`, `doc_code_prefix`, `max_upload_mb`, `allowed_sources`, and `workflow_statuses`.
- Display the configured `system_name` and `org_name` dynamically in the top navigation bar across all pages.

---

## 6. Execution & Self-Audit Instructions for Antigravity
1. Build the V2 additions in order: `api/dashboard_stats.php` -> `api/export_report.php` -> `api/manage_users.php` -> `api/manage_settings.php` -> update `config/auth_check.php` & `api/upload_record.php` -> `assets/css/print.css` & `assets/js/charts.js`, `reports.js`, `admin.js` -> `pages/reports.php`, `users.php`, `settings.php`, and update `pages/dashboard.php`.
2. Verify all 5 V2 security checks:
   - CSV cells starting with `=cmd|...` are prefixed with `'` in downloaded `.csv` files.
   - `staff` users receive `403 Forbidden` on `pages/users.php`, `pages/settings.php`, `api/manage_users.php`, and `api/manage_settings.php`.
   - Deactivated users (`is_active = 0`) are blocked from logging in and immediately logged out if already active.
   - Charts render via local `<canvas>` JS with zero external CDN requests.
   - Printing `pages/reports.php` produces a clean, header-and-signature formatted layout suitable for PDF export.
