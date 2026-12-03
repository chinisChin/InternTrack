<?php
/** A student may edit notes on their own application at any time, in any status. */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/db.php';

api_require_login();
api_require_role('Student');
csrf_check_header();

$body = read_json_body();
$applicationId = (int)($body['application_id'] ?? 0);
$rawNotes = $body['notes'] ?? '';
$studentId = (int)$_SESSION['account_id']; // Ownership comes from the session.

if ($applicationId <= 0) {
    json_response(400, ['success' => false, 'message' => 'Invalid application id.', 'data' => []]);
}
if (!is_string($rawNotes)) {
    json_response(422, ['success' => false, 'message' => 'Notes must be text.', 'data' => []]);
}
if (mb_strlen($rawNotes, 'UTF-8') > 2000) {
    json_response(422, ['success' => false, 'message' => 'Notes must be 2000 characters or fewer.', 'data' => []]);
}

$notes = trim($rawNotes);
if ($notes === '') {
    $notes = null; // An empty note is stored as NULL, not a string of spaces.
}

try {
    // Verify ownership FIRST: a forged id must never touch another student's row.
    $check = db()->prepare(
        'SELECT 1 FROM applications WHERE application_id = ? AND student_id = ? LIMIT 1'
    );
    $check->bind_param('ii', $applicationId, $studentId);
    $check->execute();
    $check->store_result();
    $owned = ($check->num_rows > 0);
    $check->close();
    if (!$owned) {
        json_response(404, ['success' => false, 'message' => 'Application not found.', 'data' => []]);
    }

    $stmt = db()->prepare('UPDATE applications SET notes = ? WHERE application_id = ? AND student_id = ?');
    $stmt->bind_param('sii', $notes, $applicationId, $studentId);
    $stmt->execute();
    // MySQL reports affected_rows = 0 when the value is unchanged: that is NOT an error.
    $stmt->close();

    json_response(200, [
        'success' => true,
        'message' => 'Notes saved.',
        'data'    => ['notes' => $notes],
    ]);
} catch (mysqli_sql_exception $e) {
    error_log('Save notes failed: ' . $e->getMessage());
    json_response(500, ['success' => false, 'message' => 'Notes could not be saved.', 'data' => []]);
}
