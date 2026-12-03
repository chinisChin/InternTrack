<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php'; // e(), abort(), json_response()

/**
 * CSRF protection. The session is started by auth.php, which every page loads first.
 * A token tied to the session proves a request came from a page we actually served.
 */

/** Create the token once per session and return it. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        // 32 random bytes = 64 hex characters; an attacker cannot guess it.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Print the hidden field that every POST form must include. */
function csrf_field(): void
{
    echo '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Validate a normal POST form. Stop with 403 if the token is missing or wrong. */
function csrf_check(): void
{
    $token = $_POST['csrf_token'] ?? '';

    // hash_equals compares in constant time, so a timing attack cannot guess the token
    // one character at a time.
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        abort(403, 'Your security token is missing or invalid. Reload the page and try again.');
    }
}

/** Validate the X-CSRF-Token header sent by Fetch. APIs answer with JSON, not HTML. */
function csrf_check_header(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token)) {
        $token = '';
    }

    // Same constant-time comparison as csrf_check(), but a JSON 403 on failure.
    if (!hash_equals(csrf_token(), $token)) {
        json_response(403, ['success' => false, 'message' => 'Invalid security token.']);
    }
}
