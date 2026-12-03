# InternTrack — Build Specification (v1)

Internship & OJT Application Tracker · COMP 016 Web Development · PUP CCIS · Group 2

---

## 0. How to use this file

This file is the single source of truth for the build. When using it with an AI coding assistant:

- Paste or attach this whole file at the start of every session.
- Build **one slice at a time** (see Section 14), and test it in XAMPP before moving to the next.
- Do not add features, tables, or columns that are not in this file. If something here conflicts or is unclear, ask first.
- The code must be **simple and readable**: plain PHP, procedural pages plus small helper functions, and comments explaining *why* on each security-relevant line. The group has to explain this code in the documentation and defend it, so no frameworks, no Composer, no ORM, and no clever abstractions.

---

## 1. Project summary

InternTrack connects students and employers for voluntary and required internships. Employers register a company, post internship positions, and review applicants. Students browse open positions, apply with a PDF resume, and track every application in one place. Employers are verified outside the system, and verified employers display a **Verified Employer** badge.

Roles: **Student** and **Employer** (chosen at registration). There is no admin interface; verification is set in the database via seed data.

---

## 2. Tech stack and constraints (from the course brief)

| Area | Requirement |
|---|---|
| Server | XAMPP (Apache + MySQL/MariaDB), PHP 8.x |
| Frontend | HTML5 (semantic tags), CSS3, **Bootstrap 5.3**, vanilla JavaScript (DOM + Fetch API) |
| Backend | PHP, **MySQLi object-oriented with prepared statements** (not PDO) |
| Database | MySQL/MariaDB, InnoDB, `utf8mb4`, database name `interntrack_db` |
| State | PHP sessions |
| Security | Prepared statements everywhere, output escaping, `password_hash` / `password_verify` |
| Forbidden | Composer, frameworks, ORMs, npm build steps, Node |
| Deliverables | `htdocs/interntrack` folder (zipped) + exported `.sql` (schema **and** seed data) |

Environment defaults: `localhost`, user `root`, empty password, project path `htdocs/interntrack`, URL `http://localhost/interntrack/`.

Bootstrap and Bootstrap Icons are **bundled locally** in `assets/vendor/` (no CDN) so the demo works offline.

---

## 3. Branding

- **Name:** InternTrack
- **Tone:** trustworthy, clean, SaaS-like. Lots of white space, soft borders, subtle shadows, rounded corners (`0.5rem`).
- **UI typography:** still undecided. Use the system font stack (Bootstrap default) for the interface.
- **Logo, lockup, favicon:** decided (see "Logo assets" below).

### Logo assets (supplied files; do not redraw or modify)

The group supplies three SVG files. Place them in `assets/img/`:

| File | Use |
|---|---|
| `logo-mark.svg` | The square mark alone (512×512 viewBox). For compact spots such as the login card header, an empty state, or an app icon |
| `logo-lockup.svg` | Horizontal lockup: mark + "InternTrack" wordmark (about 509×112). Use in the **navbar** at about 36–40px tall, and on the login and register pages |
| `favicon.svg` | Simplified mark for browser tabs (64×64 viewBox, bolder shapes for 16–32px) |

**Design of the mark:** a rounded-square tile (corner radius ≈ 23% of the width) filled with a diagonal blue gradient (`#3B82F6` → `#2563EB` → `#1E40AF`). On it sits a white "i": a circle for the dot and, for the stem, a bookmark-ribbon shape (a rectangle with a V-notch cut into its bottom edge) that represents a tracked application.

**Wordmark:** "InternTrack" in Inter SemiBold, already converted to outlines inside the lockup SVG (so no font needs to be installed). "Intern" is Navy 900 `#0F172A` and "Track" is Primary 600 `#2563EB`.

**Rules:**
- Do not stretch, recolor, rotate, or add effects to the logo. Scale it proportionally only.
- Keep clear space around the lockup of at least the height of the "i" dot.
- Use the lockup on light backgrounds only. A white-text version for dark backgrounds does not exist yet. If a dark footer or navbar is needed, use `logo-mark.svg` alone there.
- Put all brand output in one partial, `includes/brand.php`, which prints the lockup `<img>` with `alt="InternTrack"`, so it can be changed in one place. Pages call `brand.php`; they never reference the SVG files directly.
- In `includes/header.php`, link the favicon:

```html
<link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/img/favicon.svg">
```

Logo options that were considered and **not** chosen (a stages-style stem and a check-badge dot) are discarded and must not be used.

### Palette

| Token | Hex | Use |
|---|---|---|
| Primary 500 | `#3B82F6` | Logo gradient start; light highlights only |
| Primary 600 | `#2563EB` | Buttons, links, active states |
| Primary 700 | `#1D4ED8` | Hover |
| Primary 800 | `#1E40AF` | Pressed, heading accents |
| Primary 100 | `#DBEAFE` | Soft backgrounds, selected rows |
| Primary 50 | `#EFF6FF` | Page sections, hero tint |
| Navy 900 | `#0F172A` | Headings, dark UI elements |
| Slate 800 | `#1E293B` | Body text |
| Slate 500 | `#64748B` | Muted text |
| Border | `#E2E8F0` | Borders, dividers |
| Background | `#F8FAFC` | Page background |
| Surface | `#FFFFFF` | Cards, navbar |
| Danger | `#DC2626` | Destructive actions, errors |

### Status badge colors (soft background + dark text)

| Status | Background | Text |
|---|---|---|
| Applied | `#DBEAFE` | `#1E40AF` |
| Interview/Exam | `#FEF3C7` | `#92400E` |
| Accepted | `#DCFCE7` | `#166534` |
| Rejected | `#FEE2E2` | `#991B1B` |
| Withdrawn | `#F1F5F9` | `#475569` |

**Verified Employer badge:** solid `#2563EB` background, white text, check-circle icon. This is deliberately different from the soft status badges.

### Bootstrap overrides (`assets/css/app.css`)

```css
:root {
  --bs-primary: #2563EB;
  --bs-primary-rgb: 37, 99, 235;
  --bs-link-color: #2563EB;
  --bs-link-color-rgb: 37, 99, 235;
  --bs-link-hover-color: #1D4ED8;
  --bs-link-hover-color-rgb: 29, 78, 216;
  --bs-body-bg: #F8FAFC;
  --bs-body-color: #1E293B;
  --bs-border-color: #E2E8F0;
  --bs-border-radius: 0.5rem;
  --bs-focus-ring-color: rgba(37, 99, 235, 0.25);
}
.btn-primary {
  --bs-btn-bg: #2563EB; --bs-btn-border-color: #2563EB;
  --bs-btn-hover-bg: #1D4ED8; --bs-btn-hover-border-color: #1D4ED8;
  --bs-btn-active-bg: #1E40AF; --bs-btn-active-border-color: #1E40AF;
  --bs-btn-disabled-bg: #2563EB; --bs-btn-disabled-border-color: #2563EB;
}
.btn-outline-primary {
  --bs-btn-color: #2563EB; --bs-btn-border-color: #2563EB;
  --bs-btn-hover-bg: #2563EB; --bs-btn-hover-border-color: #2563EB;
  --bs-btn-active-bg: #1D4ED8; --bs-btn-active-border-color: #1D4ED8;
}
```

Status badges are implemented as custom classes (`.status-applied`, `.status-interview`, etc.) using the table above.

---

## 4. Roles and access

Every page except `register.php` and `login.php` requires login (Rule 13). Wrong role gets a 403 page.

| Capability | Student | Employer |
|---|---|---|
| Register / log in / log out | ✅ | ✅ |
| Edit own profile | ✅ (name, phone, course, year level) | ✅ (name, job title, phone, company details) |
| Delete own account | ✅ (also removes their applications) | ✅ (also removes all their positions and every application to them) |
| Browse open positions + view employer details | ✅ | ❌ |
| Apply to a position (PDF resume) | ✅ | ❌ |
| View / edit notes on own applications | ✅ (own only) | ❌ never |
| Withdraw own application | ✅ (only while Applied) | ❌ |
| Create / edit / close / delete own positions | ❌ | ✅ |
| View applicants to own positions | ❌ | ✅ |
| Update status of applications to own positions | ❌ | ✅ (Rule 4 transitions) |
| View a resume | ✅ own application only | ✅ applications to own positions only |
| Change `is_verified` | ❌ | ❌ |

---

## 5. Database

The group's exported `.sql` file is the final source of truth. The DDL below mirrors the proposal, with `date_applied` as `DATETIME` and indexes added. If it differs from the group's file, use the group's file.

```sql
CREATE DATABASE IF NOT EXISTS interntrack_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE interntrack_db;

CREATE TABLE accounts (
  account_id    INT NOT NULL AUTO_INCREMENT,
  email         VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('Student','Employer') NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (account_id),
  UNIQUE KEY uq_accounts_email (email)
) ENGINE=InnoDB;

CREATE TABLE students (
  account_id INT NOT NULL,
  first_name VARCHAR(50) NOT NULL,
  last_name  VARCHAR(50) NOT NULL,
  phone      VARCHAR(20) NULL,
  course     VARCHAR(10) NOT NULL,
  year_level ENUM('1st','2nd','3rd','4th','5th') NOT NULL,
  PRIMARY KEY (account_id),
  CONSTRAINT fk_students_account FOREIGN KEY (account_id)
    REFERENCES accounts(account_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE employers (
  account_id   INT NOT NULL,
  first_name   VARCHAR(50)  NOT NULL,
  last_name    VARCHAR(50)  NOT NULL,
  job_title    VARCHAR(80)  NULL,
  phone        VARCHAR(20)  NULL,
  company_name VARCHAR(100) NOT NULL,
  industry     VARCHAR(60)  NULL,
  location     VARCHAR(100) NULL,
  website      VARCHAR(150) NULL,
  is_verified  BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (account_id),
  CONSTRAINT fk_employers_account FOREIGN KEY (account_id)
    REFERENCES accounts(account_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE positions (
  position_id          INT NOT NULL AUTO_INCREMENT,
  employer_id          INT NOT NULL,
  position_title       VARCHAR(70) NOT NULL,
  position_type        ENUM('Voluntary Internship','Required Internship')
                       NOT NULL DEFAULT 'Required Internship',
  description          TEXT NULL,
  allowance            DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  work_setup           ENUM('On-site','Remote','Hybrid') NOT NULL DEFAULT 'On-site',
  application_deadline DATE NULL,
  is_open              BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (position_id),
  CONSTRAINT chk_allowance_nonneg CHECK (allowance >= 0),
  CONSTRAINT fk_positions_employer FOREIGN KEY (employer_id)
    REFERENCES employers(account_id) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_positions_browse (is_open, application_deadline)
) ENGINE=InnoDB;

CREATE TABLE applications (
  application_id INT NOT NULL AUTO_INCREMENT,
  student_id     INT NOT NULL,
  position_id    INT NOT NULL,
  resume_path    VARCHAR(255) NOT NULL,
  date_applied   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  current_status ENUM('Applied','Interview/Exam','Accepted','Rejected','Withdrawn')
                 NOT NULL DEFAULT 'Applied',
  notes          TEXT NULL,
  PRIMARY KEY (application_id),
  CONSTRAINT uq_student_position UNIQUE (student_id, position_id),
  CONSTRAINT fk_applications_student FOREIGN KEY (student_id)
    REFERENCES students(account_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_applications_position FOREIGN KEY (position_id)
    REFERENCES positions(position_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
```

Relationships: accounts 1—1 students (CASCADE), accounts 1—1 employers (CASCADE), employers 1—N positions (CASCADE), students 1—N applications (CASCADE), positions 1—N applications (CASCADE). All foreign keys are now CASCADE, so deleting an employer account cascades through employers → positions → applications in one statement.

Notes:
- Positions have no `created_at`. "Newest first" means `ORDER BY position_id DESC`.
- Do not add columns or tables beyond this.
- `mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT)` is on, so DB errors throw `mysqli_sql_exception`. Catch them at the page level and show a friendly message, never raw SQL errors.
- The MySQL connection sets `SET time_zone = '+08:00'` and PHP calls `date_default_timezone_set('Asia/Manila')`, so `CURDATE()` and PHP dates agree.

---

## 6. Business rules (with the group's decisions) and where each is enforced

| # | Rule | Enforced in |
|---|---|---|
| 1 | Unique IDs; unique email per account; company names not unique | DB (PK, UNIQUE) + friendly duplicate-email message (errno 1062) |
| 2 | Every profile, position and application links to a valid parent | DB foreign keys |
| 3 | One application per student per position, **including after withdrawing** (no reapply). The Apply button is replaced by the existing status badge. | DB `uq_student_position` + PHP pre-check |
| 4 | Status flow (see below). Final states: Accepted, Rejected, Withdrawn | PHP only |
| 5 | Resume is required to apply, PDF only, max 2 MB, attached once, never replaced. Viewable only by the owning student and the position's employer | PHP (upload validation + `resume.php` gatekeeper) |
| 6 | Apply only if `is_open = 1` AND (`application_deadline IS NULL` OR `application_deadline >= CURDATE()`). **Deadline day is inclusive.** Closing a position does not affect existing applications | PHP (checked again on the server, even if the UI hides the button) |
| 7 | Deletion rules (see below). Position, student, and employer deletions all cascade to applications | DB cascades + PHP file cleanup |
| 8 | Valid values: allowance ≥ 0 (0 = none), ENUM values, valid dates | DB (ENUM, CHECK) + PHP validation |
| 9 | Fields marked `*` are mandatory | HTML `required` + PHP validation (PHP is authoritative) |
| 10 | Role-based access (Section 4) | PHP guards + ownership filters in SQL |
| 11 | **UPPERCASE** names: first name, last name, company name, position title, and course. Not emails, websites, location, industry, or description | PHP `mb_strtoupper(trim($v), 'UTF-8')` before saving (+ live uppercase in the form via JS). Use `mb_*` functions because Filipino names contain characters like Ñ |
| 12 | `is_verified` defaults FALSE, is set only through seed data / SQL, and is not editable in any UI | DB default; no UI or endpoint writes it |
| 13 | Login with email + password; hashed passwords only; every other page requires login; logout destroys the session | PHP sessions |

### Rule 4: status transitions

```php
const TRANSITIONS = [
    'Applied'        => ['Interview/Exam', 'Accepted', 'Rejected'],
    'Interview/Exam' => ['Accepted', 'Rejected'],
];  // Accepted, Rejected, Withdrawn: final, no further changes
```

- **Employer** moves applications of their own positions using TRANSITIONS only. The status dropdown shows only the valid next statuses, and final-status rows show a read-only badge.
- **Student** may only set Applied → Withdrawn on their own application.
- Both use an atomic conditional update and check `affected_rows === 1`, so double-clicks and stale pages cannot break the rules:

```sql
-- Employer status change
UPDATE applications a
JOIN positions p ON p.position_id = a.position_id
SET a.current_status = ?
WHERE a.application_id = ? AND p.employer_id = ? AND a.current_status = ?;

-- Student withdraw
UPDATE applications SET current_status = 'Withdrawn'
WHERE application_id = ? AND student_id = ? AND current_status = 'Applied';
```

### Rule 7: deletion behavior (decisions)

- **Employer deletes a position:** all its applications are removed (DB cascade). PHP must first collect the `resume_path` of those applications, run the delete in a transaction, then **delete the PDF files from disk** after commit.
- **Employer closes a position:** `is_open = 0`, one-way. **Positions cannot be reopened.** The edit form has no `is_open` field, and new positions always start open.
- **Student deletes their account (decision: yes, feature required):** the account deletion cascades to the student profile and applications. PHP collects and deletes their resume files too.
- **Employer deletes their account (decision: yes, feature required, allowed even with positions):** the account deletion cascades to the employer profile, all their positions, and every application to those positions. There is **no blocking check** and no RESTRICT anywhere in the schema.
- **Resume cleanup for any deletion that cascades to applications** (delete position, delete student account, delete employer account): before deleting, run a SELECT to collect every affected `resume_path` (for an employer account: `applications JOIN positions WHERE positions.employer_id = ?`). Then run the DELETE inside a transaction, and unlink the files only after the commit succeeds. Put this in one shared helper (for example `delete_resume_files(array $paths)`) so all three flows behave the same. If an unlink fails, log it and continue.
- **Delete-account UX:** a Bootstrap confirmation modal that warns what will be removed, requires the user's current password, and requires typing `DELETE`. For employers, the warning must state the counts, for example "This will permanently delete your account, N positions, and M applications from students." After success, destroy the session and redirect to login with a flash message.
- A student **cannot delete a single application**; withdrawing is the only option.

### Other decisions

- **Closed or past-deadline positions are hidden from the student browse page.** But a student who already applied still sees that application in My Applications, with the position title and company, regardless of the position's state. The position detail page is viewable by a student only if the position is currently open **or** the student has an application to it. Otherwise show a "no longer available" page.
- **Notes:** the student can add and edit notes at any time (at apply time and anytime afterward, regardless of status, including Withdrawn). Employers never see notes (never select the `notes` column in employer queries).
- **Course** is free text with a hint: "Use the abbreviation (e.g., BSIT)". Stored uppercase.
- Employers can edit a position (title, type, description, allowance, work setup, deadline) even after it is closed or has applicants.

---

## 7. Pages and features

All lists are **paginated, 10 per page** (Section 9), and filters live in the query string.

### Shared

| Page | Behavior |
|---|---|
| `index.php` | Redirect: logged in to their role landing page (`student/positions.php` or `employer/positions.php`), otherwise `login.php` |
| `register.php` | One form. A role toggle (Student / Employer) shows or hides role-specific fields via JS (DOM requirement). Fields marked `*` are required. Live email-availability check via Fetch. Password min 8 characters + confirm. Show/hide password toggle |
| `login.php` | Email + password. On any failure show the generic message **"Invalid credentials"**. On success: `session_regenerate_id(true)`, set `$_SESSION['account_id']` and `$_SESSION['role']`, redirect to the role landing page |
| `logout.php` | POST + CSRF. Clear `$_SESSION`, expire the cookie, `session_destroy()`, redirect to login |
| `profile.php` | Student: edit first name, last name, phone, course, year level. Employer: edit name, job title, phone, and company details (name, industry, location, website). Email and verification are read-only. Includes the **Danger zone → Delete account** |
| `resume.php?id=` | Gatekeeper that streams the PDF. See Section 8 |

**Landing pages** (dashboard removed by UI revision):

- Student lands on **Browse Positions** and sees a compact greeting header.
- Employer lands on **My Positions** and sees a compact greeting header with a Post a position action.

### Student pages (`/student/`)

| Page | Behavior |
|---|---|
| `positions.php` | Browse open, non-expired positions. Filters: keyword (position title or company name), position type, work setup, "has allowance", "verified employers only". Each card shows title, company, **Verified Employer badge** if applicable, type, setup, allowance (or "No allowance"), deadline, and whether the student has already applied (status badge in place of the Apply button). Newest first |
| `position_view.php?id=` | Full details and **employer details** (company name, industry, location, website, verified badge; no personal phone or email). Description (which lists the other documents to arrange outside the system). Apply form, if eligible |
| `apply.php` (POST) | Server-side checks, in order: CSRF → role → position exists → Rule 6 window → no existing application → resume present, PDF, ≤ 2 MB → save file → insert application (status Applied, optional notes). If the insert fails, delete the saved file. Redirect to My Applications with a flash message |
| `applications.php` | The student's own applications, filterable by status. Shows position title, company (+ verified badge), date applied, status badge, notes (inline edit, saved via Fetch), a "View resume" link, and a **Withdraw** button only when the status is Applied (confirmation modal, then Fetch) |

### Employer pages (`/employer/`)

| Page | Behavior |
|---|---|
| `positions.php` | The employer's own positions with status (Open / Closed / Past deadline), applicant count, and actions: Edit, Close (if open), Delete (modal; warns that applications will be removed), View applicants |
| `position_form.php` | Create and edit (same form). Fields: title*, type*, description, allowance (≥ 0, default 0), work setup*, deadline (optional; must be a valid date; on create it must not be in the past) |
| `position_close.php` / `position_delete.php` (POST) | Close and delete with CSRF, ownership checked in SQL (`WHERE position_id = ? AND employer_id = ?`) |
| `applicants.php` | Applicants to **only this employer's** positions, filterable by position and status. Columns: student name, course, year level, position, date applied, resume link, status. Status can be changed via a dropdown that shows only valid next statuses (Fetch). No email, phone, or notes shown |

### Navbar (top, Bootstrap, role-aware)

- Brand (the lockup, via `brand.php`) on the left, linking to the role landing page (or `login.php` when logged out).
- Student links: Browse Positions, My Applications.
- Employer links: My Positions, Applicants. All nav links and the user dropdown form one right-aligned group.
- Right side: a user dropdown with name, Profile, and Log out.
- Use semantic structure on every page: `<header>` with `<nav>`, `<main>`, `<footer>`.

---

## 8. Security requirements

1. **Passwords:** `password_hash($pw, PASSWORD_DEFAULT)` on registration, `password_verify()` on login. Never store or log plain text.
2. **SQL injection:** every query that includes any variable uses a MySQLi prepared statement (`$mysqli->prepare()`, `bind_param()`). That includes `LIMIT ?` / `OFFSET ?` (bound as integers) and `LIKE ?` filters. No string concatenation into SQL, ever.
3. **XSS:** every value printed into HTML goes through a helper `e($v)` = `htmlspecialchars($v, ENT_QUOTES, 'UTF-8')`. Website URLs are shown as links only if they start with `http://` or `https://` (this blocks `javascript:` URLs), with `rel="noopener noreferrer"`. When JavaScript inserts server data into the DOM, use `textContent`, not `innerHTML`.
4. **CSRF:** `csrf_token()` stores a random token (`bin2hex(random_bytes(32))`) in the session. Every POST form has a hidden `csrf_token` field, and every Fetch request sends it in an `X-CSRF-Token` header. The server compares with `hash_equals()` and rejects mismatches with 403. Applies to all state-changing actions, including logout and delete.
5. **Sessions:**
   - `session_start()` in one shared include, with the cookie set to `HttpOnly` and `SameSite=Lax`.
   - `session_regenerate_id(true)` on login.
   - Full destroy on logout.
   - Guard helpers: `require_login()` and `require_role('Student'|'Employer')` at the top of every protected page.
6. **Authorization = ownership in SQL.** There is no Supabase-style RLS here, so the *queries* must enforce ownership. Every read or write of an application, position, or profile includes the logged-in user's ID in the `WHERE` clause. Never trust an ID from the URL or form without that filter. Test by editing IDs in the URL.
7. **Resume uploads:**
   - Validate with `$_FILES['resume']['error']`, size ≤ 2,097,152 bytes, extension `.pdf`, real MIME via `finfo` = `application/pdf`, and the file starts with `%PDF`.
   - Save as `storage/resumes/<random 32 hex>.pdf` using `move_uploaded_file()`. Never use the original filename.
   - `storage/` has an `.htaccess` containing `Require all denied`, so files cannot be opened by direct URL.
   - `resume.php?id=<application_id>` is the only way to view them: it checks login, then that the user is the owning student or the employer of that application's position, then sends `Content-Type: application/pdf` and `Content-Disposition: inline`.
   - `resume_path` stores the relative path.
8. **Errors:** never show raw PHP or SQL errors to users. Log them with `error_log()` and show a friendly message.
9. **Validation:** validate on the server even when the client validates. Email via `filter_var(FILTER_VALIDATE_EMAIL)` and normalized to lowercase. Phone (optional) allows digits, spaces, `+`, `-`, `()`, 7–20 characters. Website (optional) must be a valid `http(s)` URL.

---

## 9. Pagination

A shared `includes/pagination.php` provides:

- `paginate($total, $perPage = 10)` — reads `?page=`, clamps it to 1..last page, and returns `[$page, $offset, $totalPages]`.
- `render_pagination($page, $totalPages)` — outputs a Bootstrap `pagination` nav (Prev, numbered pages with an ellipsis for long ranges, Next), **preserving all other query-string filters** (`http_build_query` on `$_GET` minus `page`).
- Each list runs a `COUNT(*)` query with the same filters, then the main query with `LIMIT ? OFFSET ?`.

Used on: browse positions, my applications, my positions, applicants.

---

## 10. JavaScript (DOM and Fetch)

All JavaScript is vanilla and lives in `assets/js/`. The Fetch endpoints are in `api/`, take JSON or form data, send the `X-CSRF-Token` header, and return JSON `{ "success": bool, "message": string, "data": {...} }` with proper HTTP codes (200, 400, 401, 403, 404, 409, 422).

**Fetch API uses:**
1. **Registration:** live email-availability check (`api/check_email.php`), debounced while the user types.
2. **Withdraw application** (`api/withdraw_application.php`): after the confirmation modal, update the row's badge and remove the button with no page reload.
3. **Save notes** (`api/save_notes.php`): save and show a "Saved" confirmation inline.
4. **Employer status change** (`api/update_status.php`): update the badge and the dropdown's remaining options.

**DOM manipulation uses:**
1. Registration role toggle shows or hides the student or employer fields and toggles their `required` attributes.
2. Live uppercase of name, company, title, and course inputs.
3. Client-side resume check (type and size) before submit, with an inline error message.
4. Show/hide password; character counter for the description and notes.
5. Bootstrap modals for delete, withdraw, and confirmation dialogs.

---

## 11. Project structure

```
interntrack/
├── index.php  register.php  login.php  logout.php
├── profile.php  delete_account.php  resume.php
├── student/    positions.php  position_view.php  apply.php  applications.php
├── employer/   positions.php  position_form.php  position_close.php
│               position_delete.php  applicants.php
├── api/        check_email.php  withdraw_application.php
│               save_notes.php  update_status.php
├── includes/   config.php  db.php  auth.php  csrf.php  helpers.php
│               pagination.php  status.php  brand.php
│               header.php  footer.php  flash.php
├── assets/     css/app.css   js/*.js   vendor/bootstrap/  vendor/bootstrap-icons/
│               img/  logo-mark.svg  logo-lockup.svg  favicon.svg
├── storage/    resumes/  .htaccess
└── database/   interntrack_db.sql  seed.php
```

`includes/` files are loaded with `require_once`. They are the "Modularity" list for the documentation. `config.php` holds `DB_*`, `MAX_RESUME_BYTES`, `PAGE_SIZE = 10`, and `BASE_URL = '/interntrack'`. `status.php` holds `TRANSITIONS` and the badge helper.

Flash messages use the session with a Post/Redirect/Get pattern and display as Bootstrap alerts.

---

## 12. Seed data (`database/seed.php`, run once manually)

A PHP script, run once in the browser, because passwords must be hashed with `password_hash()`. It creates:

- **6 employers:** 4 verified, 2 not verified, each with realistic Philippine company names (uppercase), industries, and locations.
- **About 25 positions:** a mix of open, closed, past-deadline, no-deadline, with and without allowance, all three work setups, both types. This is enough to demonstrate pagination and the "hidden" rule.
- **4–5 students**, and **applications covering all five statuses**, including a withdrawn one.
- Resume files: copy one small placeholder PDF to `storage/resumes/` under random names so "View resume" works for seeded rows.
- All demo accounts use one documented password, `Password123!`. Document the demo emails at the end of the seed output.
- After seeding, **export the final `.sql` from phpMyAdmin including data**, and delete or lock `seed.php`.

---

## 13. Must-pass test cases

These feed the QA table (Section VII of the documentation):

1. Register as Student and as Employer (valid data).
2. Register with a duplicate email → error.
3. Register with a missing required field → blocked.
4. Login with valid credentials → role landing page.
5. Login with invalid credentials → "Invalid credentials".
6. Open a protected page while logged out → redirected to login.
7. Student opens an employer page (and the reverse) → 403.
8. Logout, then press Back → cannot access protected pages.
9. Apply with a valid PDF → success.
10. Apply with a non-PDF, a file over 2 MB, or no file → rejected.
11. Apply twice to the same position → blocked; apply after withdrawing → blocked.
12. Apply to a closed or past-deadline position (by direct URL) → rejected.
13. Employer changes Applied → Interview/Exam → Accepted; trying to go backward or change a final status → rejected.
14. Student withdraws while Applied → works; withdraw at Interview/Exam → rejected.
15. Student edits another student's application ID in the URL or request → denied.
16. Employer views a resume of another employer's applicant → denied. Direct URL to a file in `storage/` → 403.
17. Employer deletes a position with applicants → rows and files removed.
18. Employer with positions and applicants deletes their account → account, profile, positions, applications, and resume files all removed; the affected students no longer see those applications. Student deletes their account → profile, applications, and files removed.
19. `<script>` typed into a name, title, or notes field → displayed as plain text.
20. Pagination keeps filters on page 2; page numbers out of range are clamped.

---

## 14. Build order (vertical slices)

Test each slice in XAMPP before starting the next.

| # | Slice | Done when |
|---|---|---|
| 0 | Folder structure, `includes/` (config, db, helpers `e()`, csrf, auth, header/footer, brand), `app.css` with the palette, logo files copied to `assets/img/` and shown via `brand.php` and the favicon link, schema `.sql` imported | A blank page renders the navbar with correct styling; DB connects |
| 1 | Register + login + logout + session guards + email-check Fetch | Test cases 1–8 pass |
| 2 | Profile edit (both roles) + landing page greeting | Profile saves with uppercase rules; greeting shows updated name |
| 3 | Employer positions: CRUD, close, delete, pagination | Create/edit/close/delete work; ownership enforced |
| 4 | Student browse + position view + filters + pagination | Hidden rules work; verified badge shows |
| 5 | Apply with upload + resume gatekeeper | Test cases 9–12, 16 pass |
| 6 | Student My Applications + withdraw + notes (Fetch) | Test cases 14–15 pass |
| 7 | Employer applicants + status update (Fetch) | Test case 13 passes |
| 8 | Delete account (both roles) + file cleanup | Test cases 17–18 pass |
| 9 | Seed script, polish, empty states, responsive check, full test pass, export `.sql`, zip | Test cases 1–20 pass |

If the template's sprint dates stand (today is Dec 2, Sprint 3 ends Dec 5), aim for slices 0–3 by Dec 5, slices 4–8 by Dec 12, and Sprint 5 for testing, screenshots, and the documentation.

---

## 15. Out of scope

Email notifications, admin panel or UI for verification, status history log, messaging, reopening positions, password reset or change, email change, resume replacement, per-application deletion by students, file types other than PDF, social login, and any JavaScript framework.

---

## 16. Assumptions made (confirm or change)

1. Course is also stored uppercase (Rule 11 does not list it).
2. Bootstrap and Bootstrap Icons are bundled locally for offline demos.
3. Resumes are stored under `storage/` inside the project, protected by `.htaccess`.
4. Employers do **not** see a student's email or phone (Rule 10 lists name, course, year level, resume, date applied, and status only). Contact is arranged outside the system.
5. Students see company details (name, industry, location, website, verified badge) but not the employer contact person's personal details.
6. CSRF and session hardening are included in the build.
7. Page size is 10 on every list.
8. Deleting an employer account removes students' application history for that employer's positions. This matches what already happens when a position is deleted, but students get no warning or notification (notifications are out of scope).

---

## 17. UI revisions (group decisions)

- **Dashboard removed.** There is no `dashboard.php`. After login, students land on **Browse Positions** (`student/positions.php`) and employers land on **My Positions** (`employer/positions.php`). `home_path()` in `includes/helpers.php` resolves the role-aware landing page.
- **Notes removed from the apply form.** Students add/edit notes only on **My Applications**; new applications store `notes = NULL`.
- **Landing page greeting.** Both landing pages share `includes/page_greeting.php`: "Welcome, {display_name}" with a "Signed in as {role}" badge on the same line and a muted subtitle below. No hero banner.
- **Position descriptions.** Descriptions use simple formatting rendered by `render_description()`: `## ` lines become headings, `- ` lines become bullets, other non-empty lines become paragraphs. No raw HTML passes through. One-time scripts `database/description_builder.php` and `database/update_descriptions.php` generate/refresh detailed internship-post descriptions.
