<?php
/** Student withdraws their own application, but only while it is still Applied. */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/db.php';

api_require_login();          // 401 JSON when the session is gone.
api_require_role('Student');  // 403 JSON for an employer.
csrf_check_header();          // Fetch requests prove the token in the X-CSRF-Token header.

$body = read_json_body();
$applicationId = (int)($body['application_id'] ?? 0);
$studentId = (int)$_SESSION['account_id']; // Ownership never comes from the JSON body.

if ($applicationId <= 0) {
    json_response(400, ['success' => false, 'message' => 'Invalid application id.', 'data' => []]);
}

try {
    // Atomic conditional update: a second click or a stale page cannot change a final status.
    $stmt = db()->prepare(
        "UPDATE applications SET current_status = 'Withdrawn'
         WHERE application_id = ? AND student_id = ? AND current_status = 'Applied'"
    );
    $stmt->bind_param('ii', $applicationId, $studentId);
    $stmt->execute();
    $changed = $stmt->affected_rows;
    $stmt->close();

    if ($changed === 1) {
        json_response(200, [
            'success' => true,
            'message' => 'Application withdrawn.',
            'data'    => ['current_status' => 'Withdrawn'],
        ]);
    }

    // Read the real current status so the page can refresh only this row, without a reload.
    $check = db()->prepare(
        'SELECT current_status FROM applications
         WHERE application_id = ? AND student_id = ? LIMIT 1'
    );
    $check->bind_param('ii', $applicationId, $studentId);
    $check->execute();
    $row = $check->get_result()->fetch_assoc();
    $check->close();

    json_response(409, [
        'success' => false,
        'message' => 'Only applications with status Applied can be withdrawn',
        'data'    => $row ? ['current_status' => $row['current_status']] : [],
    ]);
} catch (mysqli_sql_exception $e) {
    error_log('Withdraw failed: ' . $e->getMessage()); // No raw SQL in a JSON response.
    json_response(500, ['success' => false, 'message' => 'The request could not be completed.', 'data' => []]);
}
