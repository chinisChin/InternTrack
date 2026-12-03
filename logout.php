<?php
/** Logout is POST-only: a GET must never end the session. */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';   // starts the session
require_once __DIR__ . '/includes/csrf.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    // A bookmark, link prefetch or accidental GET just returns to the dashboard.
    redirect('dashboard.php');
}

// Logging out changes state, so it needs the same CSRF token as every other POST.
csrf_check();

$_SESSION = []; // Remove all application data from the session.

// Expire the cookie in the browser too; otherwise the old id would still be sent.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'],
        'domain'   => $params['domain'],
        'secure'   => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => 'Lax',
    ]);
}
session_destroy();

// Start one fresh session only to carry the one-time goodbye flash message.
session_start();
flash_set('success', 'You have been logged out.');
redirect('login.php');
