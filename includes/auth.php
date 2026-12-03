<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php'; // redirect(), flash_set(), abort(), json_response()
require_once __DIR__ . '/db.php';      // current_user() reads the account from the DB

/**
 * Sessions and guards. Every protected page requires this file at the very top.
 * The role and account id live only in the session (set at login from the DB),
 * never in a URL or form field.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('interntrack_sid');

    session_set_cookie_params([
        'lifetime' => 0,                 // Session cookie: gone when the browser closes.
        'path'     => BASE_URL . '/',    // Only sent to this application.
        'domain'   => '',
        'secure'   => false,             // XAMPP runs on http locally; use true only on HTTPS.
        'httponly' => true,              // JavaScript cannot read the session cookie.
        'samesite' => 'Lax',             // Blocks cross-site POSTs, keeps normal links working.
    ]);

    // Reject session IDs the server did not create (session fixation defence).
    ini_set('session.use_strict_mode', '1');
    session_start();
}

/** True when this session holds a logged-in account id. */
function is_logged_in(): bool
{
    return isset($_SESSION['account_id']) && (int)$_SESSION['account_id'] > 0;
}

/** Return the logged-in account plus its display name, or null when logged out. */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    static $user = null;
    if ($user !== null) {
        return $user;
    }

    // Ownership: look up ONLY the id from the session, never one from the URL.
    $stmt = db()->prepare(
        'SELECT a.account_id, a.email, a.role,
                COALESCE(s.first_name, e.first_name) AS first_name,
                COALESCE(s.last_name,  e.last_name)  AS last_name
         FROM accounts a
         LEFT JOIN students  s ON s.account_id = a.account_id
         LEFT JOIN employers e ON e.account_id = a.account_id
         WHERE a.account_id = ? LIMIT 1'
    );
    $id = (int)$_SESSION['account_id'];
    $stmt->bind_param('i', $id); // Bind as an integer; no values are concatenated into SQL.
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $user = $row ?: null;
    return $user;
}

/** Require a login. Also disable caching so Back after logout cannot show private pages. */
function require_login(): void
{
    // These headers apply to protected pages even when the user is logged in.
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    if (is_logged_in()) {
        return;
    }

    flash_set('warning', 'Please log in to continue.');
    redirect('login.php');
}

/** Require one of the two roles. The role is read from the trusted session. */
function require_role(string $role): void
{
    if (($_SESSION['role'] ?? '') !== $role) {
        abort(403, 'You do not have permission to view this page.');
    }
}

/** Keep logged-in users away from the login and register pages. */
function require_guest(): void
{
    if (is_logged_in()) {
        redirect('dashboard.php');
    }
}

/** API variant of require_login(): JSON 401 instead of a redirect. */
function api_require_login(): void
{
    if (!is_logged_in()) {
        json_response(401, ['success' => false, 'message' => 'Please log in to continue.']);
    }
}

/** API variant of require_role(): JSON 403 instead of an HTML error page. */
function api_require_role(string $role): void
{
    if (($_SESSION['role'] ?? '') !== $role) {
        json_response(403, ['success' => false, 'message' => 'You do not have permission to do that.']);
    }
}
