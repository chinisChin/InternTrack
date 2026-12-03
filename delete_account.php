<?php
/** Delete the logged-in account. Cascades remove profiles, positions and applications. */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';       // session + require_login()
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';    // delete_resume_files()

require_login();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('profile.php'); // A GET must never delete an account.
}
csrf_check(); // Account deletion changes state, so the POST needs the session token.

$accountId = (int)$_SESSION['account_id']; // The session is the only source of the target id.
$role = $_SESSION['role'] ?? '';

// 1. Confirmation phrase and current password must both match.
if (($_POST['confirm_delete'] ?? '') !== 'DELETE') {
    flash_set('danger', 'Type DELETE exactly to confirm account deletion.');
    redirect('profile.php');
}

$stmt = db()->prepare('SELECT password_hash FROM accounts WHERE account_id = ? LIMIT 1');
$stmt->bind_param('i', $accountId);
$stmt->execute();
$account = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$account || !password_verify((string)($_POST['current_password'] ?? ''), $account['password_hash'])) {
    // One generic message for a wrong password: never reveal whether the account exists.
    flash_set('danger', 'The current password is incorrect. Account not deleted.');
    redirect('profile.php');
}

// 2. Collect every affected resume path BEFORE the cascade removes the database rows.
$paths = [];
if ($role === 'Student') {
    $stmt = db()->prepare('SELECT resume_path FROM applications WHERE student_id = ?');
} elseif ($role === 'Employer') {
    $stmt = db()->prepare(
        'SELECT a.resume_path FROM applications a
         JOIN positions p ON p.position_id = a.position_id
         WHERE p.employer_id = ?'
    );
} else {
    abort(403, 'Unknown account role.');
}
$stmt->bind_param('i', $accountId); // Ownership from the session, not from the form.
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $paths[] = $row['resume_path'];
}
$stmt->close();

// 3. Delete the account in one transaction; foreign keys cascade to everything below it.
$inTransaction = false;
try {
    $mysqli = db();
    $mysqli->begin_transaction();
    $inTransaction = true;

    $delete = $mysqli->prepare('DELETE FROM accounts WHERE account_id = ?');
    $delete->bind_param('i', $accountId);
    $delete->execute();
    $removed = $delete->affected_rows;
    $delete->close();

    if ($removed !== 1) {
        $mysqli->rollback();
        $inTransaction = false;
        flash_set('danger', 'Your account could not be deleted. Please try again.');
        redirect('profile.php');
    }

    $mysqli->commit();
    $inTransaction = false;
} catch (mysqli_sql_exception $e) {
    if ($inTransaction) {
        $mysqli->rollback(); // Never leave a half-deleted account.
    }
    error_log('Account deletion failed: ' . $e->getMessage()); // No raw SQL to the user.
    flash_set('danger', 'Your account could not be deleted. Please try again.');
    redirect('profile.php');
}

// 4. Only after a successful commit, remove the PDF files from disk.
delete_resume_files($paths);

// 5. Full logout, then a fresh session just to carry the goodbye flash.
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'],
        'domain'   => $params['domain'],
        'secure'   => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => 'Lax',
    ]);
}
session_destroy();

session_start();
flash_set('success', 'Your account has been deleted.');
redirect('login.php');
