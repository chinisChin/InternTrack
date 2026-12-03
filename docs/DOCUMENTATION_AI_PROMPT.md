# Documentation AI prompt (for Final Project Documentation)

Use this prompt to help your group produce the final project documentation. Paste it into an AI assistant along with the project template ([docs/Final Project Documentation - Template.docx (1).pdf](Final%20Project%20Documentation%20-%20Template.docx%20(1).pdf)) and, if possible, access to the repository files.

```text
You are helping a student group write their Final Project Documentation for a PHP/MySQL web app called InternTrack (Internship & OJT Application Tracker). Produce detailed, accurate, submission-ready documentation content that matches the group's final project documentation template/layout.

## Context you must use
- Project: InternTrack — students browse open positions, apply with PDF resume, track applications; employers post positions, review applicants, update application status.
- Stack: PHP 8.x, MySQLi (object-oriented, prepared statements, NO PDO), MySQL/MariaDB, Bootstrap 5.3 (local), Bootstrap Icons (local), vanilla JS, no Composer/frameworks/npm/CDN.
- Key files/folders: README.md, SPEC.md, database/interntrack_db.sql, database/seed.php, includes/*.php, student/*.php, employer/*.php, api/*.php, assets/js/*.js, storage/resumes (protected), docs/.
- Roles: Student, Employer. Auth/session guards, CSRF, ownership checks in SQL, resume upload/streaming via resume.php.

## What to produce (align to the template sections)
Generate content for each section below. Where the template has placeholders, replace them with concrete InternTrack details. Be honest and specific; do not invent features that do not exist.

### 1. Project Overview
- **Project Name:** InternTrack (Internship & OJT Application Tracker)
- **Project Objectives:** 2–3 clear goals (e.g., streamline student internship application tracking, give employers a simple applicant workflow, enforce secure role-based access and resume handling).
- **System Description:** 1–2 paragraphs describing purpose, target users (students, employers), and main workflow.
- **Proposed Features:** bullet list of core capabilities actually implemented (registration/login/logout, role-based dashboards/landing pages, profile management, employer position CRUD/close/delete, student browse/filter/view positions, apply with PDF resume, student my applications + notes + withdraw, employer applicants + status updates, resume gatekeeper, delete account with cascade/file cleanup, seed data, security controls).

### 2. Project Roles
Create a table with team member names (ask me for names if unknown) and responsibilities (Scrum Master, Developer, QA Tester, Documentation, UI/Designer etc.). Make responsibilities realistic for this project.

### 3. System/Technical Details (if template includes them)
- **Technology Stack:** PHP 8, MySQL/MariaDB, MySQLi prepared statements, Bootstrap 5 local, vanilla JS Fetch, XAMPP/Apache local deployment.
- **Architecture/Structure:** explain folder map (includes, student, employer, api, assets, storage, database, docs), request flow (page -> includes/auth/csrf/db/helpers -> prepared SQL), and why storage/resumes is protected.
- **Database Design:** describe tables (accounts, students, employers, positions, applications), key relationships/FKs/cascades, important constraints (unique email, unique student+position application, status enum, is_verified default false).
- **Key Workflows:** registration, login/session, browse/apply, resume upload/validation/storage, status transitions, withdraw rules, delete account cleanup.

### 4. Security Features (important for assessment)
Document security controls with “what it does” and “where implemented” (file names). Include at minimum:
- Password hashing: `password_hash()` / `password_verify()`; no plain text passwords.
- Prepared statements: every SQL with variables uses MySQLi prepared statements; LIMIT/OFFSET bound as integers.
- Output escaping: `e()` / `htmlspecialchars` for HTML output; JS uses `textContent`, not `innerHTML`.
- CSRF: `csrf_field()` in POST forms, `X-CSRF-Token` for Fetch, server-side checks (`csrf_check`, `csrf_check_header`).
- Auth/session hardening: session cookie params, strict mode, session regeneration on login, role guards (`require_login`, `require_role`, `require_guest`), cache-control on protected pages.
- Authorization in SQL: ownership filtered by `$_SESSION['account_id']`; never trust URL/form IDs alone.
- Resume security: PDF-only, 2MB max, extension/MIME/magic-bytes checks, random filenames, stored outside web-accessible flow, served through `resume.php` ownership gate, `storage/.htaccess` denies direct access.
- File cleanup: resume files deleted only after successful DB commit/cascade where applicable.
- Safe errors: friendly messages, raw SQL/errors not shown to users (`APP_DEBUG` off for submission).

### 5. Features / UI / Functional Assessment
Map implemented features to what assessors can verify. For each major feature, include: user role, page/file, expected behavior, validation/security rule, and test case. Cover: registration, login/logout, profile, employer position CRUD, student browse/filter, apply/upload, my applications/notes/withdraw, employer applicants/status update, delete account, responsive navbar/cards/tables, empty states.

### 6. Testing / QA
Provide a test checklist table (test case, steps, expected result, pass/fail). Include negative/security tests: invalid login, CSRF missing, role access denied, duplicate apply, invalid upload, ownership bypass attempt, direct resume URL blocked.

### 7. Deployment and Execution Status
Explain how it runs locally (XAMPP, Apache, MySQL, PHP 8, import SQL, configure `includes/config.php` DB_PORT/BASE_URL, seed once). State that it compiles/runs locally and note any environment-specific config (MySQL port may be 3306 or 3307 depending on machine). Be honest about any deferred/out-of-scope items (see SPEC out-of-scope).

### 8. Final Conclusion & Lessons Learned
Write a reflective paragraph: what was achieved, what was learned (security, prepared statements, file handling, role-based access, UI revisions), limitations/out-of-scope, and future improvements.

## Output format requirements
- Use clear headings matching the template.
- Be detailed but factual; mark assumptions if something is not visible in the repo.
- Include file/path references where useful.
- Do not claim features not present (no email notifications, no admin verification UI, no password reset, no messaging, etc. — per SPEC out of scope).
- If you need missing info (team member names, screenshots, exact test dates/results), ask me a short list of questions at the end.
```