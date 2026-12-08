# PROJECT SPECIFICATION: Government Records Management System (Universal RMS)

## 1. Project Overview & Goal
Build a production-grade, security-hardened, high-concurrency **Government Records Management System (RMS)** designed for universal deployment across any Local Government Unit (LGU), municipality, or public agency.
- **Branding & UI Neutrality:** Keep all titles, headers, office names, and layouts **strictly universal and logo-free**. Do NOT include any city-specific seals, logos, SVG emblems, external image icons, or municipality-specific names in the UI or seed data (e.g., use generic names like *"Government Records Management System"*, *"Office of the Chief Executive"*, *"General Services & Records Office"*, *"Information Technology Division"*, *"Budget & Finance Office"*, *"Engineering & Public Works Office"*).
- **Target Stack:** Vanilla PHP 8+, MySQL 8 / MariaDB (`ENGINE=InnoDB` via phpMyAdmin / PDO), HTML5, CSS3, Vanilla JavaScript (ES6+ Fetch API / AJAX / JSON).
- **No Heavy Frameworks:** Do NOT use Laravel, React, Vue, Bootstrap, or external CDN scripts (prevents supply-chain / CDN tampering and aligns with standard government web stacks).
- **Compliance Alignment:**
  - **Records Retention & Archival Standards (e.g., R.A. 9470):** Enforces document classification, retention schedules (`retention_until`), and archival/disposal status flags.
  - **Data Privacy & Access Standards (e.g., R.A. 10173):** Enforces strict Role-Based Access Control (RBAC), confidentiality levels, private file streaming, and tamper-evident audit trails.

---

## 2. Directory Structure
Generate and strictly maintain this exact modular folder layout:

```text
rms-system/
├── index.php                  # Redirects to pages/public_search.php or pages/login.php
├── database.sql               # Complete InnoDB MySQL schema + composite indexes + universal seed data
├── PROJECT_SPEC.md            # This architectural, security, and concurrency rulebook
├── README.md                  # Setup guide (XAMPP & InfinityFree) + test credentials
├── config/
│   ├── database.php           # Strict PDO connection (emulate prepares = false)
│   ├── security.php           # Security headers, CSRF helpers, IP rate limiter, XSS sanitizers
│   └── auth_check.php         # Session validation, timeout enforcement, and RBAC middleware
├── api/
│   ├── search_records.php     # Authenticated JSON search & pagination endpoint
│   ├── public_records.php     # Cached + rate-limited public JSON search ('Public' records only)
│   ├── upload_record.php      # Multipart file upload + binary MIME verification + DB transaction
│   └── route_record.php       # GET routing timeline & POST optimistic-locked transfer handler
├── pages/
│   ├── login.php              # Brute-force protected login with CSRF & session regeneration
│   ├── logout.php             # Full session & cookie destruction
│   ├── dashboard.php          # Internal employee portal (search, upload, route modals)
│   ├── view_file.php          # Authorized private file streamer + audit logger
│   ├── audit_logs.php         # Admin-only paginated compliance & activity trail viewer
│   └── public_search.php      # Citizen-facing portal (Public Ordinances/Resolutions only)
├── uploads/
│   └── .htaccess              # MUST block direct web access and script execution
├── cache/
│   └── .htaccess              # MUST block direct web access to temporary JSON cache files
└── assets/
    ├── css/style.css          # Responsive, logo-free civic UI (CSS Grid/Flexbox)
    └── js/
        ├── app.js             # Internal dashboard AJAX, 300ms debounce, XSS-safe DOM rendering
        └── public.js          # Citizen portal AJAX search logic
```

---

## 3. Non-Negotiable Security Rules (Zero-Hole Policy)
Antigravity MUST implement every single security control below across all files:

### A. SQL Injection Prevention
1. **100% PDO Prepared Statements:** Never concatenate variables into SQL strings.
2. **Disable Emulated Prepares:** Set `PDO::ATTR_EMULATE_PREPARES => false` and `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` in `config/database.php`.
3. **Strict Integer Casting:** Cast `LIMIT`, `OFFSET`, `version`, and IDs explicitly with `(int)` before binding or interpolating pagination bounds.

### B. Password Hashing, Brute-Force Defense & Session Hardening
1. **Strong Password Hashing & Policy:**
   - Hash all passwords using `password_hash($pw, PASSWORD_DEFAULT, ['cost' => 12])` (or `PASSWORD_ARGON2ID` if supported). NEVER use `md5()`, `sha1()`, or custom salting.
   - Verify logins strictly with `password_verify()` and call `password_needs_rehash()` on login to upgrade outdated hashes automatically.
   - Enforce strong password validation (minimum 10 characters, at least 1 uppercase, 1 lowercase, 1 number, 1 special character) on any user creation/password update.
2. **Database-Backed Brute-Force Lockout (Cookie-Bypass Proof):**
   - Create a `login_attempts` table (`id`, `ip_address`, `email`, `attempted_at`, `INDEX idx_ip_email_time (ip_address, email, attempted_at)`) in `database.sql`.
   - Before running `password_verify()`, count failed attempts in the last **15 minutes** matching either `ip_address` OR `email`.
   - If count >= **5**, block the login attempt immediately with HTTP `429 Too Many Requests` (`"Too many failed attempts. Try again in 15 minutes."`) and log `LOCKOUT_TRIGGERED` in `audit_logs`.
   - Add `usleep(400000)` (400ms delay) on failed logins to throttle automated credential stuffing.
   - Never reveal whether the email exists or the password was wrong—always return `"Invalid email or password."`
   - On successful login, delete failed records for that `email` + `ip_address` from `login_attempts`.
3. **Session Fixation & Hijacking Defense:**
   - Call `session_regenerate_id(true)` immediately upon successful login.
   - Set strict cookie parameters: `httponly => true`, `samesite => 'Strict'`, and `secure` when HTTPS is active.
   - Bind the active session to a SHA-256 hash of `$_SERVER['HTTP_USER_AGENT']` and enforce a **30-minute inactivity timeout** in `config/auth_check.php`.

### C. CSRF (Cross-Site Request Forgery) Protection
1. Generate a cryptographically secure token (`bin2hex(random_bytes(32))`) stored in `$_SESSION['csrf_token']`.
2. Every state-changing `POST` request (`login.php`, `upload_record.php`, `route_record.php`) MUST validate the submitted `csrf_token` using `hash_equals()` and return `403 Forbidden` if missing or invalid.

### D. XSS (Cross-Site Scripting) & HTTP Header Hardening
1. **Output Encoding:** Escape all dynamic PHP output with `htmlspecialchars($val, ENT_QUOTES, 'UTF-8')`.
2. **DOM Safety:** In JavaScript (`app.js`, `public.js`), NEVER insert unescaped user data into `.innerHTML`. Use `.textContent` or a strict `escapeHtml()` helper on every field.
3. **HTTP Security Headers (`config/security.php`):** Send these headers on every page response:
   - `X-Frame-Options: DENY` (prevents Clickjacking)
   - `X-Content-Type-Options: nosniff` (prevents MIME-sniffing)
   - `Referrer-Policy: strict-origin-when-cross-origin`
   - `Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self'; object-src 'self';`

### E. File Upload & Storage Isolation (Critical)
1. **Block Direct Access:** Both `uploads/.htaccess` and `cache/.htaccess` MUST contain:
   ```apache
   Deny from all
   <FilesMatch "\.(php|phtml|php3|php4|php5|pl|py|jsp|asp|sh|cgi|json)$">
       Order Allow,Deny
       Deny from all
   </FilesMatch>
   ```
2. **Real MIME Inspection:** Never trust `$_FILES['document']['type']` or file extensions. Inspect binary headers using `new finfo(FILEINFO_MIME_TYPE)` and allow ONLY `application/pdf`, `image/jpeg`, and `image/png`.
3. **File Size Limit:** Enforce a strict `10MB` maximum upload size.
4. **Filename Randomization & Path Traversal Prevention:** Save files using `bin2hex(random_bytes(16)) . '.' . $ext`. Never pass user-supplied filenames into file paths. When streaming in `view_file.php`, sanitize with `basename()` and verify `realpath()` stays inside `uploads/`.

### F. Database Transactions & Tamper-Evident Audit Logging
1. Wrap multi-step writes (uploading a record + logging audit; routing a record + updating status + logging audit) inside `$pdo->beginTransaction()` and `$pdo->commit()` with `$pdo->rollBack()` on failure.
2. **Audit Log Integrity:** Never build an `UPDATE` or `DELETE` endpoint for `audit_logs`. Every `LOGIN`, `FAILED_LOGIN`, `LOCKOUT_TRIGGERED`, `UPLOADED`, `VIEWED`, `PUBLIC_VIEWED`, and `ROUTED` action must insert an immutable row with `user_id` (nullable for public views), `record_id`, `action`, `details`, and `ip_address`.

---

## 4. High-Concurrency & Multi-User Scaling Rules
To ensure the system supports simultaneous agency staff and heavy public resident traffic without freezes or race conditions:
1. **Prevent PHP Session File Locking:** Call `session_write_close()` immediately after `requireLogin()` in read-only endpoints (`api/search_records.php`, `pages/view_file.php`, and `GET` requests in `api/route_record.php`) so a user downloading a large PDF in one tab never freezes their search or routing tabs.
2. **InnoDB Row-Level Locking & Optimistic Concurrency:**
   - Explicitly declare `ENGINE=InnoDB` on all MySQL tables.
   - Include a `version INT NOT NULL DEFAULT 1` column on `records`. In `api/route_record.php`, check `WHERE id = :id AND version = :expected_version` and increment `version = version + 1`. If `rowCount() === 0`, return HTTP `409 Conflict` (`"Another user just updated this record. Please refresh."`) so two clerks never silently overwrite each other's transfers.
3. **Public Portal Caching & IP Rate Limiting (`api/public_records.php`):**
   - Cache public search results as JSON files inside `cache/` (`pub_<md5>.json`) with a **60-second TTL** so thousands of citizens searching public records read from disk instead of hitting MySQL repeatedly.
   - Enforce a **30-requests-per-minute per IP rate limit** on `api/public_records.php` (returning HTTP `429 Too Many Requests` when exceeded).
4. **Composite Indexes & Paginated Queries:**
   - Never run `SELECT *` on `records` or `audit_logs`—select only required columns.
   - Enforce `LIMIT` and `OFFSET` pagination on all list views (`15` rows per page for records; `50` rows per page for `pages/audit_logs.php`).

---

## 5. Front-End UX, Accessibility & Client-Side Rules
Antigravity MUST implement a clean, responsive, logo-free, and user-friendly interface across all HTML, CSS, and Vanilla JS files:

1. **Universal Typography-Only Design System (`assets/css/style.css`):**
   - **Strictly NO Logos or Emblems:** Use clean typography-only headers (e.g., `<h1>Government Records Management System</h1>`) without `<img>` logos, seals, or decorative SVG icons.
   - Use neutral, authoritative CSS Custom Properties (`--primary: #1e3a5f`, `--primary-light: #2c5282`, `--surface: #ffffff`, `--bg: #f4f6f8`, `--text: #102a43`, `--danger: #991b1b`, `--warning: #92400e`).
   - Build responsive layouts using **CSS Grid and Flexbox** (no external CSS libraries or CDNs) that work cleanly on both 1080p office desktops and 375px mobile screens.
   - Style distinct color-coded status badges for Security Levels (`Public` = green, `Internal` = blue, `Confidential` = red) and Retention Alerts (`Due for Archive` = amber warning badge).

2. **Interactive UX & Zero-Reload Workflows (`assets/js/app.js` & `public.js`):**
   - **Toast Notifications:** Replace browser `alert()` dialogs with a clean, auto-dismissing top-right toast banner for success/error feedback (e.g., `"Record RMS-2026-0004 registered successfully"`).
   - **Double-Submit Prevention:** Automatically disable submit buttons and change text to `"Processing..."` while any `fetch()` POST request is in flight, re-enabling them upon completion.
   - **In-Browser Document Preview Modal:** Clicking "View" opens a large modal with an embedded `<iframe sandbox="allow-same-origin">` pointing to `view_file.php?id=...` so staff can inspect PDFs/images without leaving the dashboard.
   - **Keyboard & Modal Accessibility:** Allow closing any active modal by pressing the `Escape` key or clicking the dark backdrop overlay.

3. **Client-Side Pre-Validation (Bandwidth Saver):**
   - Before sending `uploadForm` via `fetch()`, validate in JavaScript that the selected file is `<= 10MB` and matches `.pdf`, `.jpg`, `.jpeg`, or `.png`—displaying an immediate inline warning if invalid (while keeping server-side `finfo_file()` validation as the primary defense).

4. **Summary KPI Cards on `dashboard.php`:**
   - Display 4 lightweight summary cards above the search toolbar showing: **Total Accessible Records**, **Pending Review**, **Routed to My Office**, and **Due for Archiving**.

---

## 6. Role-Based Access Control (RBAC) Matrix

| Feature / Endpoint | Public Citizen (No Login) | `staff` (Dept. Employee) | `records_officer` (Records Unit) | `admin` (System Admin) |
| :--- | :---: | :---: | :---: | :---: |
| Search & View `Public` Records | Yes (Cached) | Yes | Yes | Yes |
| Search & View `Internal` / `Confidential` Records | **No** | Only if `current_office_id == user.office_id` | Yes (All Offices) | Yes (All Offices) |
| Upload & Register New Records | **No** | **No** | Yes | Yes |
| Route / Transfer Records (Optimistic Locked) | **No** | Only records currently in their office | Yes | Yes |
| View Routing History Timeline | **No** | Only authorized records | Yes | Yes |
| View System Audit Logs (`audit_logs.php`) | **No** | **No** | **No** | Yes |

---

## 7. Database Schema (`database.sql`)
Create `gov_rms_db` (`CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`) with `ENGINE=InnoDB` on every table:
- `offices` (`id`, `code` UNIQUE, `name`) — Seed universal departments:
  - `EXEC` — `Office of the Chief Executive`
  - `GSO` — `General Services & Records Office`
  - `ITD` — `Information Technology Division`
  - `FIN` — `Budget & Finance Office`
  - `ENG` — `Engineering & Public Works Office`
- `users` (`id`, `full_name`, `email` UNIQUE, `password_hash`, `role` ENUM, `office_id`, `created_at`) — Use universal emails like `admin@gov-rms.local`, `records@gov-rms.local`, `staff@gov-rms.local`.
- `login_attempts` (`id`, `ip_address`, `email`, `attempted_at`) — `INDEX idx_ip_email_time (ip_address, email, attempted_at)`.
- `records` (`id`, `reference_no` UNIQUE, `title`, `doc_type` ENUM, `security_level` ENUM, `file_path`, `original_filename`, `status` ENUM, `origin_office_id`, `current_office_id`, `retention_until` DATE, `version` INT DEFAULT 1, `created_by`, `created_at`) — Use `RMS-2026-0001` reference formatting.
  - **Required Indexes:**
    - `INDEX idx_public_search (security_level, doc_type, created_at)`
    - `INDEX idx_office_status (current_office_id, status, created_at)`
    - `INDEX idx_retention (retention_until)`
    - `FULLTEXT INDEX ft_title_ref (title, reference_no)`
- `record_routings` (`id`, `record_id`, `from_office_id`, `to_office_id`, `status_assigned`, `remarks`, `routed_by`, `routed_at`) — `INDEX idx_record_route (record_id, routed_at)`.
- `audit_logs` (`id`, `user_id` NULL, `record_id` NULL, `action`, `details`, `ip_address`, `created_at`) — `INDEX idx_audit_created (created_at)`.

---

## 8. Post-Build Verification Checklist (Mandatory Self-Audit)
After generating all files, verify that the codebase passes all 10 security & concurrency checks:
1. **Direct File Access:** Requesting `/uploads/<filename>` or `/cache/<filename>` directly returns `403 Forbidden`.
2. **MIME Spoofing:** Uploading a `.php` script renamed to `.pdf` is rejected by `finfo_file()`.
3. **RBAC / IDOR:** A `staff` user cannot view or route a `Confidential` record belonging to another office (`403 Forbidden`).
4. **SQL Injection:** `' OR '1'='1` in login or search inputs is neutralized by PDO prepared statements.
5. **Stored XSS:** `<script>alert(1)</script>` in a record title renders strictly as escaped text.
6. **CSRF Protection:** `POST` requests missing a valid `csrf_token` fail with `403 Forbidden`.
7. **Path Traversal:** `view_file.php?id=../../config/database.php` fails safely via `(int)` casting and `basename()`.
8. **Brute-Force & Session Fixation:** 5 failed logins in `login_attempts` trigger a 15-minute `429` lockout; valid login rotates `PHPSESSID`.
9. **Concurrency & Locking:** `session_write_close()` is present on read endpoints; `version` optimistic locking prevents conflicting simultaneous routes (`409 Conflict`).
10. **Immutable Audit Trail:** Every login, lockout, upload, view, and route writes a non-deletable row in `audit_logs`.

---

## 9. Execution Instructions for Antigravity
1. Build all files in modular order: `database.sql` -> `config/*` -> `uploads/.htaccess` & `cache/.htaccess` -> `pages/login.php` & `logout.php` -> `api/*` -> `pages/dashboard.php`, `view_file.php`, `audit_logs.php`, `public_search.php` -> `assets/*` -> `README.md`.
2. Ensure every JSON API returns accurate HTTP status codes (`200`, `400`, `401`, `403`, `404`, `409`, `429`, `500`) and `Content-Type: application/json`.
3. Keep the entire interface strictly **logo-free and universal**, seeding generic government offices, 3 test user accounts (`admin`, `records_officer`, `staff`), and sample public/internal records in `database.sql` so the app is immediately testable after import.
