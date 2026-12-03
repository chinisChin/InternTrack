<?php
/** Close one of your own open positions. Closing is one-way: there is no reopen. */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

require_login();
require_role('Employer');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('employer/positions.php'); // A GET must never change a position.
}

csrf_check(); // Closing changes state, so the POST needs the session token.

$positionId = (int)($_POST['position_id'] ?? 0);
$accountId = (int)$_SESSION['account_id']; // Ownership comes from the session, not the form.

if ($positionId <= 0) {
    redirect('employer/positions.php');
}

$stmt = db()->prepare('UPDATE positions SET is_open = 0 WHERE position_id = ? AND employer_id = ?');
// Both values are bound; another employer's position_id can never be closed here.
$stmt->bind_param('ii', $positionId, $accountId);
$stmt->execute();
$changed = $stmt->affected_rows;
$stmt->close();

if ($changed === 1) {
    flash_set('success', 'Position closed. Applications are kept but no new ones are accepted.');
} else {
    flash_set('warning', 'That position was not found or was already closed.');
}
redirect('employer/positions.php');
