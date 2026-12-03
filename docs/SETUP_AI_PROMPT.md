# Setup AI prompt (copy and paste to your AI assistant)

Use this prompt if you want step-by-step, detailed help setting up **InternTrack** on your own computer. Paste the whole block into your AI assistant (ChatGPT, Copilot, etc.) and answer any questions it asks.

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

1. **Install prerequisites** (XAMPP recommended for Windows) with download links guidance and how to verify versions.
2. **Place the project** in the correct web root and confirm the expected URL.
3. **Find and set MySQL port**: explain how to locate it (XAMPP: Config → my.ini, look for `[client] port=` and `[mysqld] port=`). Tell me to Ctrl+F for `port=` and to set both to the same value, then edit `includes/config.php` so `DB_PORT` matches exactly (`DB_HOST` usually 127.0.0.1, `DB_USER` root, `DB_PASS` empty unless changed).
4. **Create/import database**: how to open phpMyAdmin (note custom port if any), create/select `interntrack_db` if needed, import `database/interntrack_db.sql`, and what success looks like.
5. **Run the app**: start Apache/MySQL, open http://localhost/interntrack/, expected redirect to login.
6. **Seed demo data**: visit seed URL, what output means, why to delete/rename seed.php after.
7. **Common errors and fixes**: cannot connect to DB (wrong port/host/creds), 404 or broken CSS (wrong folder/Base URL), seed “accounts already exist”, missing PHP extensions, file upload issues with `storage/resumes`, blank page (how to temporarily enable errors safely).
8. **Security/submission note**: remind me to set `APP_DEBUG = false` in `includes/config.php` before final submission/demo if appropriate.

Give commands/paths for my OS when relevant. Be explicit about files to edit (`includes/config.php`) and values to change. End with a short checklist I can tick off.
```