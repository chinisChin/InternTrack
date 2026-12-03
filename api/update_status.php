<?php
/** Employer moves an applicant to the next valid status using the TRANSITIONS rules. */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/status.php';

api_require_login();
api_require_role('Employer');
csrf_check_header();

$body = read_json_body();
$applicationId = (int)($body['application_id'] ?? 0);
$newStatus = (string)($body['new_status'] ?? '');
$accountId = (int)$_SESSION['account_id']; // Ownership comes from the session, not the JSON body.

if ($applicationId <= 0) {
    json_response(400, ['success' => false, 'message' => 'Invalid application id.', 'data' => []]);
}

try {
    // 1. Ownership: the application must belong to a position of THIS employer.
    $check = db()->prepare(
        'SELECT a.current_status FROM applications a
         JOIN positions p ON p.position_id = a.position_id
         WHERE a.application_id = ? AND p.employer_id = ? LIMIT 1'
    );
    $check->bind_param('ii', $applicationId, $accountId);
    $check->execute();
    $row = $check->get_result()->fetch_assoc();
    $check->close();
    if (!$row) {
        json_response(404, ['success' => false, 'message' => 'Application not found.', 'data' => []]);
    }
    $currentStatus = $row['current_status'];

    // 2. Only the next statuses from TRANSITIONS are allowed; Withdrawn is student-only.
    if (!in_array($newStatus, allowed_next_statuses($currentStatus), true)) {
        $message = $newStatus === 'Withdrawn'
            ? 'Employers cannot withdraw an application.'
            : 'That status change is not allowed from ' . $currentStatus . '.';
        json_response(409, [
            'success' => false,
            'message' => $message,
            'data'    => ['current_status' => $currentStatus],
        ]);
    }

    // 3. Atomic conditional update: the original status is part of the WHERE clause.
    $stmt = db()->prepare(
        'UPDATE applications a JOIN positions p ON p.position_id = a.position_id
         SET a.current_status = ?
         WHERE a.application_id = ? AND p.employer_id = ? AND a.current_status = ?'
    );
    $stmt->bind_param('siis', $newStatus, $applicationId, $accountId, $currentStatus);
    $stmt->execute();
    $changed = $stmt->affected_rows;
    $stmt->close();

    if ($changed !== 1) {
        // Another tab or user changed it after step 1; nothing was overwritten.
        json_response(409, [
            'success' => false,
            'message' => 'This application was already updated by someone else.',
            'data'    => ['current_status' => $currentStatus],
        ]);
    }

    json_response(200, [
        'success' => true,
        'message' => 'Status updated.',
        'data'    => [
            'current_status' => $newStatus,
            'next_statuses'  => allowed_next_statuses($newStatus),
        ],
    ]);
} catch (mysqli_sql_exception $e) {
    error_log('Status update failed: ' . $e->getMessage()); // No raw SQL in JSON.
    json_response(500, ['success' => false, 'message' => 'The status could not be updated.', 'data' => []]);
}
