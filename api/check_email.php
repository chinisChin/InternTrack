<?php
/**
 * Public, read-only advisory check used by register.js while the user types.
 * It never changes state, so no login or CSRF token is required here.
 * Registration itself always re-checks the email on the server.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/db.php';

$email = mb_strtolower(trim((string)($_GET['email'] ?? '')), 'UTF-8');

if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    json_response(400, ['success' => false, 'message' => 'Enter a valid email address.']);
}

// The email is bound as a string; no user input is concatenated into the SQL.
$stmt = db()->prepare('SELECT 1 FROM accounts WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();
$available = ($stmt->num_rows === 0);
$stmt->close();

json_response(200, ['success' => true, 'data' => ['available' => $available]]);
