<?php
require_once __DIR__ . '/config.php';

/**
 * Small shared helpers used by every page. No framework, no clever abstractions.
 */

/** Escape a value before it is printed into HTML (Spec §8.3). */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Send the user to a path inside this app and stop the script immediately. */
function redirect(string $path): void
{
    // Prefix BASE_URL so links work from any subfolder (student/, employer/, api/).
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

/** Role-aware landing page. Guests fall back to login. */
function home_path(): string
{
    if (($_SESSION['role'] ?? '') === 'Student') {
        return 'student/positions.php';
    }
    if (($_SESSION['role'] ?? '') === 'Employer') {
        return 'employer/positions.php';
    }
    return 'login.php';
}

/** Queue a one-time Bootstrap alert in the session (Post/Redirect/Get pattern). */
function flash_set(string $type, string $message): void
{
    // Whitelist the type so session data can never inject an arbitrary CSS class.
    $allowed = ['primary', 'success', 'info', 'warning', 'danger', 'light', 'dark'];
    $_SESSION['flash'][] = [
        'type'     => in_array($type, $allowed, true) ? $type : 'info',
        'message'  => $message,
    ];
}

/** Print queued alerts and clear them, so each message is shown exactly once. */
function flash_render(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }

    echo '<div class="container pt-3">';
    foreach ($_SESSION['flash'] as $flash) {
        // The message may come from user input, so escape it before printing.
        echo '<div class="alert alert-' . e($flash['type']) . ' alert-dismissible fade show" role="alert">'
           . e($flash['message'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
           . '</div>';
    }
    echo '</div>';

    unset($_SESSION['flash']);
}

/** Return an escaped sticky form value. Pages store raw values in $_SESSION['old']. */
function old(string $key): string
{
    // Escaped here because old() is always echoed straight into an HTML attribute.
    return e($_SESSION['old'][$key] ?? '');
}

/** Uppercase a name/title/course, keeping Filipino characters such as Ñ intact (Rule 11). */
function upper(string $s): string
{
    return mb_strtoupper(trim($s), 'UTF-8');
}

/** Send a JSON API response with the right HTTP status and stop. */
function json_response(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Decode a JSON request body into an array; bad or empty bodies become []. */
function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/** Format a stored date for display. Empty dates show an em dash. */
function format_date(?string $value, string $format = 'M j, Y'): string
{
    if ($value === null || trim($value) === '') {
        return '—';
    }
    $timestamp = strtotime($value);
    return $timestamp === false ? '—' : date($format, $timestamp);
}

/**
 * Render a simple, safe subset of description formatting.
 * Escapes first, then allows only "## " headings and "- " bullet lists.
 */
function render_description(string $text): string
{
    $escaped = e($text);
    $lines = preg_split('/\r\n|\r|\n/', $escaped);
    $html = '';
    $inList = false;

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '') {
            if ($inList) {
                $html .= '</ul>';
                $inList = false;
            }
            continue;
        }

        if (strpos($trimmed, '## ') === 0) {
            if ($inList) {
                $html .= '</ul>';
                $inList = false;
            }
            $html .= '<h6 class="fw-semibold mt-3 mb-1">' . substr($trimmed, 3) . '</h6>';
            continue;
        }

        if (strpos($trimmed, '- ') === 0) {
            if (!$inList) {
                $html .= '<ul class="mb-2">';
                $inList = true;
            }
            $html .= '<li>' . substr($trimmed, 2) . '</li>';
            continue;
        }

        if ($inList) {
            $html .= '</ul>';
            $inList = false;
        }
        $html .= '<p class="mb-2">' . $trimmed . '</p>';
    }

    if ($inList) {
        $html .= '</ul>';
    }

    return $html;
}

/** Stop with a friendly 403/404 page rendered with the site's own header and footer. */
function abort(int $code, string $message = ''): void
{
    http_response_code($code);

    $titles = [403 => 'Forbidden', 404 => 'Not found'];
    $pageTitle = $titles[$code] ?? 'Error';

    if ($message === '') {
        $message = $code === 404
            ? 'The page you are looking for does not exist.'
            : 'You do not have permission to view this page.';
    }

    // Render through the normal layout so the error page looks like the rest of the site.
    require_once __DIR__ . '/header.php';

    echo '<div class="row justify-content-center"><div class="col-lg-8 col-xl-7">'
       . '<div class="card shadow-sm"><div class="card-body text-center py-5">'
       . '<div class="mb-3 d-flex justify-content-center">';
    // Use the shared brand partial so the error page carries the same lockup as every page.
    require __DIR__ . '/brand.php';
    echo '</div>'
       . '<p class="display-6 fw-bold text-primary mb-2">' . $code . '</p>'
       . '<h1 class="h4 mb-3">' . e($pageTitle) . '</h1>'
       . '<p class="text-secondary mb-4">' . e($message) . '</p>'
       . '<div class="d-flex flex-wrap justify-content-center gap-2">'
       . '<a class="btn btn-primary" href="' . e(BASE_URL . '/' . home_path()) . '">'
       . '<i class="bi bi-house me-1" aria-hidden="true"></i>Back to home</a>'
       . '<a class="btn btn-outline-secondary" href="' . e(BASE_URL . '/index.php') . '">'
       . '<i class="bi bi-arrow-right-circle me-1" aria-hidden="true"></i>Go to start</a>'
       . '</div></div></div></div></div>';

    require_once __DIR__ . '/footer.php';
    exit;
}

/**
 * Delete resume files after a cascade delete.
 * Only files physically inside RESUME_DIR may be unlinked.
 */
function delete_resume_files(array $relPaths): void
{
    $base = realpath(RESUME_DIR);
    if ($base === false) {
        error_log('Cannot resolve RESUME_DIR: ' . RESUME_DIR);
        return;
    }

    foreach ($relPaths as $relPath) {
        // basename() strips any directory part from a stored path (path-traversal defence).
        $name = basename((string)$relPath);
        if ($name === '' || $name === '.' || $name === '..') {
            continue;
        }

        $candidate = $base . DIRECTORY_SEPARATOR . $name;
        $real = realpath($candidate);
        if ($real === false) {
            continue; // Already gone; nothing to clean up.
        }

        // A second check catches symlinks that point outside the resume folder.
        if (dirname($real) !== $base) {
            error_log('Refusing to delete file outside RESUME_DIR: ' . $relPath);
            continue;
        }

        // Log failures and keep going: cleanup must never break a completed DB delete.
        if (!@unlink($real)) {
            error_log('Could not delete resume file: ' . $real);
        }
    }
}
