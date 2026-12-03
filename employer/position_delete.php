<?php
/** Delete one of your own positions: cascade-remove applications, then clean up resume files. */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php'; // delete_resume_files()

require_login();
require_role('Employer');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('employer/positions.php'); // A GET must never delete anything.
}

csrf_check(); // Deletion changes state, so the POST needs the session token.

$positionId = (int)($_POST['position_id'] ?? 0);
$accountId = (int)$_SESSION['account_id']; // Ownership comes from the session, not the form.

if ($positionId <= 0) {
    redirect('employer/positions.php');
}

$mysqli = db();

// Step 1: collect resume paths BEFORE deleting, while the applications still exist.
$paths = [];
$stmt = $mysqli->prepare(
    'SELECT a.resume_path FROM applications a
     JOIN positions p ON p.position_id = a.position_id
     WHERE a.position_id = ? AND p.employer_id = ?'
);
$stmt->bind_param('ii', $positionId, $accountId); // Ownership is checked in SQL.
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $paths[] = $row['resume_path'];
}
$stmt->close();

// Step 2: delete the position (its applications cascade) inside a transaction.
$inTransaction = false;
try {
    $mysqli->begin_transaction();
    $inTransaction = true;

    $delete = $mysqli->prepare('DELETE FROM positions WHERE position_id = ? AND employer_id = ?');
    $delete->bind_param('ii', $positionId, $accountId);
    $delete->execute();
    $removed = $delete->affected_rows;
    $delete->close();

    if ($removed === 0) {
        // Nothing was owned by this employer: undo the transaction and keep the files.
        $mysqli->rollback();
        $inTransaction = false;
        flash_set('warning', 'That position was not found.');
        redirect('employer/positions.php');
    }

    $mysqli->commit();
    $inTransaction = false;
} catch (mysqli_sql_exception $e) {
    if ($inTransaction) {
        $mysqli->rollback(); // Never leave the database half-deleted.
    }
    error_log('Position delete failed: ' . $e->getMessage()); // No raw SQL to the user.
    flash_set('danger', 'The position could not be deleted. Please try again.');
    redirect('employer/positions.php');
}

// Step 3: only after a successful commit, remove the PDFs from disk.
// delete_resume_files() uses basename() and refuses paths outside RESUME_DIR.
delete_resume_files($paths);

flash_set('success', 'Position deleted along with ' . count($paths) . ' application(s).');
redirect('employer/positions.php');
