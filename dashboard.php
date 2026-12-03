<?php
/** Temporary Slice 1 stub. Dashboard counts arrive in Slice 2. */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

// Guard before any output so a logged-out visitor never receives this markup.
require_login();

$pageTitle = 'Dashboard';

// Login stores the display name; the fallback covers older sessions that lack it.
$name = $_SESSION['display_name'] ?? '';
if ($name === '' && is_logged_in()) {
    $user = current_user();
    $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-2">Welcome, <?= e($name) ?> (<?= e($_SESSION['role'] ?? '') ?>)</h1>
                <p class="text-secondary mb-0">Dashboard counts will be added in Slice 2.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
