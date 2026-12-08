<?php
/**
 * Central configuration. Every other include reads its settings from here.
 * There is no Composer autoloader, so each file requires what it needs with require_once.
 */

// PHP and MySQL must agree on "today" for the deadline rule (CURDATE() >= deadline).
date_default_timezone_set('Asia/Manila');

// Throw mysqli_sql_exception on DB errors instead of silently returning false,
// so pages can catch problems and show a friendly message instead of raw SQL.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;                    // This XAMPP MySQL runs on 3307, NOT the default 3306.
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'interntrack_db';

const BASE_URL = '/interntrack';         // Prefix for every internal link and asset URL.
const MAX_RESUME_BYTES = 2 * 1024 * 1024; // Upload cap from Spec rule 5 (2 MB).
const PAGE_SIZE = 10;                    // Every paginated list shows 10 rows.

// Absolute filesystem path, built from this file's location rather than the current URL,
// so file cleanup works no matter which page triggered it.
define('RESUME_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'resumes');

const APP_DEBUG = true;                  // Set to false for submission: log errors, display none.

// Always log errors; only show them on screen while developing (Spec §8.8).
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('display_errors', APP_DEBUG ? '1' : '0');
