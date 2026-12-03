<?php
/** Compact landing-page greeting. Expects $subtitle (string) in scope. */
$greetingName = trim((string)($_SESSION['display_name'] ?? ''));
$greetingRole = (string)($_SESSION['role'] ?? '');
$subtitle = (string)($subtitle ?? '');
?>
<div class="mb-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <h1 class="h4 mb-0">Welcome, <?= e($greetingName !== '' ? $greetingName : 'User') ?></h1>
        <?php if ($greetingRole !== ''): ?>
            <span class="badge text-bg-primary">
                <i class="bi bi-shield-check me-1" aria-hidden="true"></i>Signed in as <?= e($greetingRole) ?>
            </span>
        <?php endif; ?>
    </div>
    <?php if ($subtitle !== ''): ?>
        <p class="text-secondary small mb-0 mt-1"><?= e($subtitle) ?></p>
    <?php endif; ?>
</div>
