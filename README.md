# InternTrack

Internship & OJT Application Tracker — COMP 016 Web Development, PUP CCIS, Group 2.

Students browse open positions, apply with a PDF resume, and track their applications.
Employers post positions, review applicants, and move applications through the status flow.

## Requirements

- XAMPP with **Apache**, **MySQL/MariaDB** and **PHP 8.x**
- PHP extensions: `mysqli`, `mbstring`, `fileinfo`
- Bootstrap 5.3 and Bootstrap Icons are already bundled locally — **no Composer, npm, CDN or internet connection is needed**

> This project's MySQL runs on **port 3307** (`127.0.0.1:3307`), not the default 3306.

## Setup

1. Copy this `interntrack` folder into `C:\xampp\htdocs\` (so the URL is `http://localhost/interntrack/`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel. Make sure MySQL listens on port **3307**.
3. Import `database/interntrack_db.sql` through phpMyAdmin (or MySQL CLI). This creates `interntrack_db` and its five tables.
4. Open <http://localhost/interntrack/> in a browser. You will be redirected to `login.php`.
5. **One time only:** open <http://localhost/interntrack/database/seed.php> to create the demo accounts, positions and applications. It refuses to run if the accounts table is not empty.
6. After seeding, **delete or rename `database/seed.php`**.
7. For submission, set `APP_DEBUG` to `false` in `includes/config.php` so errors are logged but never displayed.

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
├── student/    positions.php  position_view.php  apply.php  applications.php
├── employer/   positions.php  position_form.php  position_close.php
│               position_delete.php  applicants.php
├── api/        check_email.php  withdraw_application.php
│               save_notes.php  update_status.php
├── includes/   config.php  db.php  auth.php  csrf.php  helpers.php
│               validation.php  status.php  pagination.php  brand.php
│               header.php  footer.php
├── assets/     css/app.css  js/*.js
│               vendor/bootstrap/  vendor/bootstrap-icons/  img/
├── storage/    resumes/  .htaccess   (never web-accessible)
├── database/   interntrack_db.sql  seed.php  (delete seed.php after use)
└── README.md
```

## Security notes

- Every query containing a variable uses MySQLi prepared statements; `LIMIT`/`OFFSET` are bound as integers.
- All HTML output passes through `e()`; JavaScript uses `textContent`, never `innerHTML`.
- Every POST form has a CSRF token, and every Fetch sends `X-CSRF-Token`.
- Authorization is enforced in SQL with the logged-in account id from `$_SESSION`.
- Resumes are PDF-only, 2 MB max, stored under random names in `storage/resumes/`, and served only through `resume.php`.
