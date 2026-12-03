<?php
// TEMPORARY — DELETE BEFORE SUBMISSION.
// Slice 0 environment check: extensions, limits, DB, branding and shared UI components.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/status.php';
require_once __DIR__ . '/includes/pagination.php';

$pageTitle = 'Developer check — DELETE BEFORE SUBMISSION';

/** Convert an ini size like "2M" into bytes for the comparison below. */
function ini_limit_bytes(string $value): int
{
    $value = trim($value);
    $unit = strtoupper(substr($value, -1));
    $number = (float)$value;
    if ($unit === 'G') return (int)($number * 1024 * 1024 * 1024);
    if ($unit === 'M') return (int)($number * 1024 * 1024);
    if ($unit === 'K') return (int)($number * 1024);
    return (int)$number;
}

$uploadMax = ini_get('upload_max_filesize') ?: '0';
$postMax = ini_get('post_max_size') ?: '0';
$uploadBytes = ini_limit_bytes($uploadMax);
$postBytes = ini_limit_bytes($postMax);
$limitWarning = ($uploadBytes < 3 * 1024 * 1024 || $postBytes < 3 * 1024 * 1024);

// Try a direct connection first so a failure does not stop the rest of this page
// (db() deliberately prints a friendly message and exits when it cannot connect).
$mysqli = null;
$dbError = null;
$tables = [];
try {
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT); // Port 3307, not the default.
    $mysqli->set_charset('utf8mb4');
    $result = $mysqli->query('SHOW TABLES'); // No variables, so no prepared statement needed.
    while ($row = $result->fetch_array(MYSQLI_NUM)) {
        $tables[] = $row[0];
    }
    $result->free();
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$sharedStatus = 'Not checked';
if ($mysqli !== null) {
    try {
        $sharedStatus = (db() instanceof mysqli) ? 'OK — db() returned the shared connection' : 'Unexpected result';
    } catch (Throwable $e) {
        $sharedStatus = 'Failed: ' . $e->getMessage();
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="alert alert-danger" role="alert">
    <strong>DELETE BEFORE SUBMISSION.</strong> This page exists only to verify Slice 0.
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">PHP &amp; extensions</div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr><th scope="row">PHP version</th><td><?= e(PHP_VERSION) ?></td></tr>
                        <?php foreach (['mysqli', 'mbstring', 'fileinfo'] as $ext): ?>
                            <tr>
                                <th scope="row"><?= e($ext) ?></th>
                                <td>
                                    <?php if (extension_loaded($ext)): ?>
                                        <span class="badge text-bg-success">loaded</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-danger">MISSING</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr><th scope="row">upload_max_filesize</th><td><?= e($uploadMax) ?></td></tr>
                        <tr><th scope="row">post_max_size</th><td><?= e($postMax) ?></td></tr>
                    </tbody>
                </table>
                <?php if ($limitWarning): ?>
                    <div class="alert alert-warning mt-3 mb-0 py-2" role="alert">
                        Upload limits are below 3 MB. A 2 MB PDF may fail; raise both values in php.ini.
                    </div>
                <?php else: ?>
                    <p class="text-success small mt-3 mb-0">Upload limits allow a 2 MB PDF.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">Database (<?= e(DB_HOST) ?>:<?= e((string)DB_PORT) ?>)</div>
            <div class="card-body">
                <?php if ($dbError !== null): ?>
                    <p class="text-danger mb-2"><strong>Connection failed:</strong> <?= e($dbError) ?></p>
                    <p class="text-secondary small mb-0">Check that Apache/MySQL are running and that the port is 3307.</p>
                <?php else: ?>
                    <p class="text-success mb-2"><strong>Connected</strong> to <?= e(DB_NAME) ?></p>
                    <p class="small mb-2">Shared helper: <?= e($sharedStatus) ?></p>
                    <p class="fw-semibold small mb-1">Tables (<?= count($tables) ?>)</p>
                    <?php if ($tables === []): ?>
                        <p class="text-secondary small mb-0">No tables found — import database/interntrack_db.sql.</p>
                    <?php else: ?>
                        <ul class="small mb-0">
                            <?php foreach ($tables as $table): ?>
                                <li><?= e($table) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">Brand &amp; badges</div>
            <div class="card-body">
                <p class="small text-secondary mb-2">Lockup (height 36px, via brand.php):</p>
                <div class="p-2 mb-3 border rounded bg-white d-inline-block">
                    <?php require __DIR__ . '/includes/brand.php'; ?>
                </div>
                <p class="small text-secondary mb-2">All five status badges + verified badge:</p>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <?php
                    foreach (['Applied', 'Interview/Exam', 'Accepted', 'Rejected', 'Withdrawn'] as $status) {
                        echo status_badge($status);
                    }
                    ?>
                    <span class="badge badge-verified">
                        <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Verified Employer
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">Pagination sample — page 3 of 12</div>
            <div class="card-body">
                <?php render_pagination(3, 12); ?>
                <p class="text-secondary small mt-3 mb-0">
                    Add <code>?keyword=abc</code> to this URL and the filter is preserved in every page link.
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
