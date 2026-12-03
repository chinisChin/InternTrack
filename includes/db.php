<?php
require_once __DIR__ . '/config.php';

/**
 * Return the one shared MySQLi connection for the whole request.
 *
 * MySQLi is used in object-oriented style with prepared statements (never PDO).
 */
function db(): mysqli
{
    static $mysqli = null; // One connection per request, reused by every query.

    if ($mysqli instanceof mysqli) {
        return $mysqli;
    }

    try {
        // The 5th argument is the port and is required here: MySQL listens on 3307.
        $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

        // Names contain Ñ and other UTF-8 characters, so the connection must be utf8mb4.
        $mysqli->set_charset('utf8mb4');

        // Match PHP's Asia/Manila timezone so CURDATE() and date() agree.
        $mysqli->query("SET time_zone = '+08:00'");
    } catch (Throwable $e) {
        // Log the real reason privately; the user must never see a connection string or SQL.
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
           . '<meta name="viewport" content="width=device-width, initial-scale=1">'
           . '<title>Temporarily unavailable</title></head><body>'
           . '<h1>Temporarily unavailable</h1>'
           . '<p>InternTrack cannot reach the database right now. Please try again later.</p>'
           . '</body></html>';
        exit;
    }

    return $mysqli;
}
