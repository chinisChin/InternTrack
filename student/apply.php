<?php
/**
 * Apply to a position with a PDF resume. Checks run in the order required by SPEC §7.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

// 1. CSRF first, then role. Nothing is read or written before the token is checked.
csrf_check();
require_role('Student');

$studentId = (int)$_SESSION['account_id']; // The owner of the new application.
$positionId = isset($_POST['position_id']) && is_numeric($_POST['position_id'])
    ? (int)$_POST['position_id'] : 0;

/** Friendly failure: a flash message and a redirect, never a raw error. */
function apply_fail(string $message, int $positionId): void
{
    flash_set('danger', $message);
    redirect($positionId > 0 ? 'student/position_view.php?id=' . $positionId : 'student/positions.php');
}

if ($positionId <= 0) {
    apply_fail('That position could not be found.', 0);
}

// 2. The position must exist, be open, and still be within its application window.
$stmt = db()->prepare(
    'SELECT position_id FROM positions
     WHERE position_id = ? AND is_open = 1
       AND (application_deadline IS NULL OR application_deadline >= CURDATE())
     LIMIT 1'
);
$stmt->bind_param('i', $positionId);
$stmt->execute();
$validPosition = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$validPosition) {
    apply_fail('This position is no longer available for applications.', $positionId);
}

// 3. One application per student per position, even after a withdrawal (Rule 3).
$stmt = db()->prepare('SELECT 1 FROM applications WHERE student_id = ? AND position_id = ? LIMIT 1');
$stmt->bind_param('ii', $studentId, $positionId);
$stmt->execute();
$stmt->store_result();
$alreadyApplied = ($stmt->num_rows > 0);
$stmt->close();
if ($alreadyApplied) {
    apply_fail('You have already applied to this position.', $positionId);
}

$notes = trim((string)($_POST['notes'] ?? ''));
if (mb_strlen($notes, 'UTF-8') > 2000) {
    apply_fail('Notes must be 2000 characters or fewer.', $positionId);
}

// 4. Validate the upload: error code, real uploaded file, size, extension, MIME and magic bytes.
if (!isset($_FILES['resume']) || is_array($_FILES['resume']['error'] ?? null)) {
    apply_fail('Choose a PDF resume.', $positionId);
}
$file = $_FILES['resume'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    apply_fail('The resume could not be uploaded. Please try again.', $positionId);
}
if (!is_uploaded_file($file['tmp_name'])) {
    apply_fail('Invalid upload. Please choose the file again.', $positionId); // Blocks path tricks.
}
if ($file['size'] <= 0 || $file['size'] > MAX_RESUME_BYTES) {
    apply_fail('The resume must be a PDF of 2 MB or less.', $positionId);
}
if (strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION)) !== 'pdf') {
    apply_fail('Only PDF resumes are accepted.', $positionId);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
if ($finfo->file($file['tmp_name']) !== 'application/pdf') {
    apply_fail('The resume must be a real PDF file.', $positionId);
}
if (file_get_contents($file['tmp_name'], false, null, 0, 4) !== '%PDF') {
    apply_fail('The resume must be a real PDF file.', $positionId);
}

// 5. Save under a random name; never trust or reuse the original filename.
$filename = bin2hex(random_bytes(16)) . '.pdf'; // 32 hex characters + extension.
$destination = RESUME_DIR . DIRECTORY_SEPARATOR . $filename;
if (!move_uploaded_file($file['tmp_name'], $destination)) {
    apply_fail('The resume could not be saved. Please try again.', $positionId);
}
$relativePath = 'resumes/' . $filename; // Stored relative to RESUME_DIR's parent (storage/).

// 6. Insert the application. The DB default sets current_status = 'Applied'.
try {
    $insert = db()->prepare(
        'INSERT INTO applications (student_id, position_id, resume_path, notes) VALUES (?, ?, ?, ?)'
    );
    $insert->bind_param('iiss', $studentId, $positionId, $relativePath, $notes);
    $insert->execute();
    $insert->close();
} catch (mysqli_sql_exception $e) {
    // Any failure (including a duplicate errno 1062) must not leave an orphan file.
    @unlink($destination);
    error_log('Application insert failed: ' . $e->getMessage()); // No raw SQL to the user.
    apply_fail('Your application could not be saved. Please try again.', $positionId);
}

// 7. applications.php arrives in Slice 6; fall back to the browse page until then.
$target = file_exists(__DIR__ . '/applications.php')
    ? 'student/applications.php'
    : 'student/positions.php';
flash_set('success', 'Application submitted successfully.');
redirect($target);
