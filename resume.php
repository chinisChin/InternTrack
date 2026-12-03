<?php
/**
 * The ONLY way to open a resume. storage/ itself is blocked by .htaccess.
 * A missing file and a forbidden id both look identical: a 404.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

require_login();

$rawId = $_GET['id'] ?? 0;
$applicationId = is_numeric($rawId) ? (int)$rawId : 0;
if ($applicationId <= 0) {
    abort(404, 'Resume not found.');
}

$accountId = (int)$_SESSION['account_id']; // Ownership always comes from the session.
$role = $_SESSION['role'] ?? '';

if ($role === 'Student') {
    $stmt = db()->prepare(
        'SELECT resume_path FROM applications
         WHERE application_id = ? AND student_id = ? LIMIT 1'
    );
} elseif ($role === 'Employer') {
    $stmt = db()->prepare(
        'SELECT a.resume_path FROM applications a
         JOIN positions p ON p.position_id = a.position_id
         WHERE a.application_id = ? AND p.employer_id = ? LIMIT 1'
    );
} else {
    abort(404, 'Resume not found.');
}
// Both queries filter by the logged-in account: a guessed id from another user reveals nothing.
$stmt->bind_param('ii', $applicationId, $accountId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    abort(404, 'Resume not found.');
}

// basename() prevents a stored path from ever escaping RESUME_DIR.
$path = RESUME_DIR . DIRECTORY_SEPARATOR . basename((string)$row['resume_path']);
if (!is_file($path)) {
    abort(404, 'Resume not found.');
}

// No output before these headers: this file intentionally has no closing PHP tag.
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="resume-' . $applicationId . '.pdf"');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
