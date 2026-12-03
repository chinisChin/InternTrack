<p align="center">
  <img src="./assets/img/logo-mark.svg" width="72" alt="InternTrack logo" />
</p>

<h1 align="center">InternTrack</h1>

<p align="center">Internship & OJT Application Tracker</p>

<p align="center">COMP 016 Web Development · PUP CCIS · Group 2</p>

---

Students browse open positions, apply with a PDF resume, and track their applications.
Employers post positions, review applicants, and move applications through the status flow.

## Requirements

- **XAMPP** with **Apache**, **MySQL/MariaDB**, and **PHP 8.x**
- PHP extensions: `mysqli`, `mbstring`, `fileinfo`
- Bootstrap 5.3 and Bootstrap Icons are bundled locally — **no Composer, npm, CDN, or internet connection needed** for the app

## AI setup prompt (copy-paste for your AI assistant)

> **Tip for teammates:** If setup feels confusing, copy the prompt below and paste it into your AI assistant (ChatGPT, Copilot, Gemini, etc.). It will guide you step-by-step based on your machine/XAMPP setup. You can also find this in [`docs/SETUP_AI_PROMPT.md`](docs/SETUP_AI_PROMPT.md).

```text
I need to set up a PHP/MySQL web app called InternTrack (from a GitHub/project folder) on my local machine. Please give me super detailed, beginner-friendly instructions tailored to my system.

Project facts (from README/config):
- Stack: PHP 8.x, MySQL/MariaDB (MySQLi), no Composer/npm/CDN required (Bootstrap/vendor are local).
- Folder should live in XAMPP htdocs as `interntrack` so the URL is http://localhost/interntrack/.
- Database: name `interntrack_db`, import from `database/interntrack_db.sql`.
- Config file: `includes/config.php` (defines DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME, BASE_URL, etc.). Default in repo may be DB_PORT 3307 — I must match my actual MySQL port.
- One-time seed: open http://localhost/interntrack/database/seed.php in browser after DB is imported (refuses if accounts exist). After success delete or rename seed.php.
- PHP extensions required: mysqli, mbstring, fileinfo.

Please ask me these questions first (if I haven’t answered): OS (Windows/macOS/Linux), whether I use XAMPP/WAMP/MAMP or another stack, whether I have PHP 8.x/MySQL installed, and what MySQL port I think I use (or help me find it). Then provide:

1. **Place the project** in the correct web root and confirm the expected URL.
2. **Find and set MySQL port**: explain how to locate it (XAMPP: Config → my.ini, look for `[client] port=` and `[mysqld] port=`). Tell me to Ctrl+F for `port=` and to set both to the same value, then edit `includes/config.php` so `DB_PORT` matches exactly (`DB_HOST` usually 127.0.0.1, `DB_USER` root, `DB_PASS` empty unless changed).
5. **Create/import database**: how to open phpMyAdmin (note custom port if any), create/select `interntrack_db` if needed, import `database/interntrack_db.sql`, and what success looks like.
6. **Run the app**: start Apache/MySQL, open http://localhost/interntrack/, expected redirect to login.
7. **Seed demo data**: visit seed URL, what output means, why to delete/rename seed.php after.
8. **Common errors and fixes**: cannot connect to DB (wrong port/host/creds), 404 or broken CSS (wrong folder/Base URL), seed “accounts already exist”, missing PHP extensions, file upload issues with `storage/resumes`, blank page (how to temporarily enable errors safely).
9. **Security/submission note**: remind me to set `APP_DEBUG = false` in `includes/config.php` before final submission/demo if appropriate.

Give commands/paths for my OS when relevant. Be explicit about files to edit (`includes/config.php`) and values to change. End with a short checklist I can tick off.
```

## Setup (manual)

1. **Copy the project folder**
   - Place this `interntrack` folder in `C:\xampp\htdocs\`.
   - The app should open at: `http://localhost/interntrack/`.

2. **Start XAMPP services**
   - Open XAMPP Control Panel and start **Apache** and **MySQL**.

3. **Check your MySQL port and update config if needed** *(most common setup issue)*
   - Default XAMPP MySQL port is usually **3306**. Some machines use **3307**.
   - In XAMPP, open MySQL **Config** → `my.ini` (or `C:\xampp\mysql\bin\my.ini`). Press **Ctrl+F** and search for `port=` (or `port=3307`).
   - Check these two lines match your MySQL port:
     ```ini
     [client]
     port=3306   # or 3307, depending on your XAMPP setup

     [mysqld]
     port=3306   # must match the [client] port
     ```
   - Then open `includes/config.php` and make the app config match your local setup:
     - `DB_HOST` — usually `127.0.0.1`
     - `DB_PORT` — **must match** your `my.ini` MySQL port (`3306`, `3307`, etc.)
     - `DB_USER` / `DB_PASS` — default XAMPP is usually `root` / empty password
     - `DB_NAME` — `interntrack_db`
     - `BASE_URL` — keep `/interntrack` if the folder is `htdocs/interntrack`
   - Rule: **`my.ini` port = XAMPP MySQL port = `DB_PORT` in `includes/config.php`**.

4. **Import the database**
   - Open phpMyAdmin: `http://localhost/phpmyadmin` (use your MySQL port if needed).
   - Import `database/interntrack_db.sql`.
   - This creates `interntrack_db` and the required tables.

5. **Run the app**
   - Open `http://localhost/interntrack/`.
   - You should be redirected to the login page.

6. **Seed demo data (one time only)**
   - Open `http://localhost/interntrack/database/seed.php`.
   - If it says accounts already exist, the DB was already seeded. To reseed, reset the DB and import `database/interntrack_db.sql` again.
   - After successful seeding, **delete or rename `database/seed.php`**.

7. **Before submission/demo polish**
   - Set `APP_DEBUG = false` in `includes/config.php` so errors are logged but not displayed.

## Troubleshooting

- **Cannot connect to database / DB errors:** MySQL not started, or `DB_PORT` / `DB_HOST` / `DB_USER` / `DB_PASS` in `includes/config.php` does not match your XAMPP setup.
- **404 / broken CSS/links:** project folder is not `htdocs/interntrack`, or `BASE_URL` in `includes/config.php` does not match the URL path.
- **Seed page refuses to run:** `accounts` table is not empty. Drop/recreate `interntrack_db`, import `database/interntrack_db.sql`, then run seed again.
- **Resume upload/view issues:** confirm PHP extensions `fileinfo`, `mysqli`, and `mbstring` are enabled; `storage/resumes/` should be writable.
- **Blank page:** temporarily set `APP_DEBUG = true` in `includes/config.php` to debug locally, then set back to `false`.

## Documentation prompts (for final project report)

> **For groupmates doing documentation:** use [`docs/DOCUMENTATION_AI_PROMPT.md`](docs/DOCUMENTATION_AI_PROMPT.md). Copy-paste that prompt into your AI assistant together with the project template ([docs/Final Project Documentation - Template.docx (1).pdf](docs/Final%20Project%20Documentation%20-%20Template.docx%20(1).pdf)) and repo context. It generates detailed, template-aligned content for features, security, workflows, testing, deployment/execution status, and conclusions.

## Demo accounts

All demo accounts share the password:

```
Password123!
```

| Role | Email | Details |
|---|---|---|
| Employer | hr.megaworld@example.test | MEGAWORLD CORPORATION (verified) |
| Employer | careers.globe@example.test | GLOBE TELECOM INC. (verified) |
| Employer | hr.smart@example.test | SMART COMMUNICATIONS INC. (verified) |
| Employer | jobs.jollibee@example.test | JOLLIBEE FOODS CORPORATION (verified) |
| Employer | hr.accenture@example.test | ACCENTURE PHILIPPINES (verified) |
| Employer | hr.ayala@example.test | AYALA LAND INC. (verified) |
| Employer | hr.meralco@example.test | MERALCO (verified) |
| Employer | hr.sanmiguel@example.test | SAN MIGUEL CORPORATION (not verified) |
| Employer | hr.bdo@example.test | BDO UNIBANK INC. (not verified) |
| Employer | hr.unionbank@example.test | UNIONBANK OF THE PHILIPPINES (not verified) |
| Student | juan.cruz@example.test | JUAN CRUZ |
| Student | maria.santos@example.test | MARIA SANTOS |
| Student | ana.reyes@example.test | ANA REYES |
| Student | ben.delosantos@example.test | BEN DELOS SANTOS |
| Student | chris.yap@example.test | CHRIS YAP |
| Student | lea.torres@example.test | LEA TORRES |
| Student | miguel.ramos@example.test | MIGUEL RAMOS |
| Student | sofia.lim@example.test | SOFIA LIM |
| Student | kyle.garcia@example.test | KYLE GARCIA |
| Student | patricia.ong@example.test | PATRICIA ONG |

## Folder map

```
interntrack/
├── index.php  login.php  register.php  logout.php
├── profile.php  delete_account.php  resume.php
├── student/                  # Student pages
│   ├── positions.php         # Browse/filter open positions
│   ├── position_view.php     # Position details + apply
│   ├── apply.php             # POST: apply with PDF resume
│   └── applications.php      # My applications, notes, withdraw
├── employer/                 # Employer pages
│   ├── positions.php         # My positions list
│   ├── position_form.php     # Create/edit position
│   ├── position_close.php    # POST: close position
│   ├── position_delete.php   # POST: delete position
│   └── applicants.php        # Review applicants / update status
├── api/                      # JSON endpoints (Fetch + CSRF header)
│   ├── check_email.php
│   ├── withdraw_application.php
│   ├── save_notes.php
│   └── update_status.php
├── includes/                 # Shared config/auth/security/helpers
│   ├── config.php            # DB/BASE_URL/APP_DEBUG/constants
│   ├── db.php  auth.php  csrf.php  helpers.php
│   ├── validation.php  status.php  pagination.php
│   ├── brand.php  header.php  footer.php  page_greeting.php
├── assets/
│   ├── css/app.css
│   ├── js/app.js  apply.js  applications.js  applicants.js  register.js
│   ├── vendor/bootstrap/  vendor/bootstrap-icons/
│   └── img/
├── storage/
│   ├── resumes/              # PDF resumes (random names, not web-accessible)
│   └── .htaccess
├── database/
│   ├── interntrack_db.sql    # Schema import
│   ├── seed.php              # One-time demo seeder (delete after use)
│   └── description_builder.php
├── docs/
│   ├── SETUP_AI_PROMPT.md
│   ├── DOCUMENTATION_AI_PROMPT.md
│   └── Final Project Documentation - Template.docx (1).pdf
└── README.md
```

## Security notes

- Every query containing a variable uses MySQLi prepared statements; `LIMIT`/`OFFSET` are bound as integers.
- All HTML output passes through `e()`; JavaScript uses `textContent`, never `innerHTML`.
- Every POST form has a CSRF token, and every Fetch sends `X-CSRF-Token`.
- Authorization is enforced in SQL with the logged-in account id from `$_SESSION`.
- Resumes are PDF-only, 2 MB max, stored under random names in `storage/resumes/`, and served only through `resume.php`.
