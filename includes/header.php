<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php'; // e(), upper(), flash_render(), home_path()
require_once __DIR__ . '/auth.php';    // is_logged_in(), current_user()
require_once __DIR__ . '/csrf.php';    // csrf_token(), csrf_field()

// Pages set $pageTitle before including this file.
// Every dynamic value in this template is escaped with e() before it reaches HTML.
$pageTitle = $pageTitle ?? 'InternTrack';
$user = current_user();          // null when logged out, so no DB query is needed there.
$role = $_SESSION['role'] ?? ''; // Role comes from the session, never from the URL.
$currentScript = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));

/** Mark the nav link for the current page. */
function nav_active(string $suffix): string
{
    global $currentScript;
    return str_ends_with($currentScript, $suffix) ? ' active" aria-current="page' : '';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Fetch reads this token and sends it back in the X-CSRF-Token header. -->
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <title><?= e($pageTitle) ?> · InternTrack</title>

    <link rel="icon" type="image/svg+xml" href="<?= e(BASE_URL . '/assets/img/favicon.svg') ?>">
    <!-- All vendor assets are local: the demo works offline and no CDN is contacted. -->
    <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/vendor/bootstrap/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/css/app.css') ?>">
</head>
<body>
<header>
    <nav class="navbar navbar-expand-lg bg-white border-bottom" aria-label="Main navigation">
        <div class="container">
            <a class="navbar-brand" href="<?= e(BASE_URL . '/' . home_path()) ?>" aria-label="InternTrack home">
                <?php require __DIR__ . '/brand.php'; ?>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <!-- All nav links and the user menu sit in one right-aligned group. -->
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                    <?php if (is_logged_in()): ?>
                        <?php if ($role === 'Student'): ?>
                            <li class="nav-item">
                                <a class="nav-link<?= nav_active('/student/positions.php') ?>"
                                   href="<?= e(BASE_URL . '/student/positions.php') ?>">Browse Positions</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link<?= nav_active('/student/applications.php') ?>"
                                   href="<?= e(BASE_URL . '/student/applications.php') ?>">My Applications</a>
                            </li>
                        <?php elseif ($role === 'Employer'): ?>
                            <li class="nav-item">
                                <a class="nav-link<?= nav_active('/employer/positions.php') ?>"
                                   href="<?= e(BASE_URL . '/employer/positions.php') ?>">My Positions</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link<?= nav_active('/employer/applicants.php') ?>"
                                   href="<?= e(BASE_URL . '/employer/applicants.php') ?>">Applicants</a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" id="userMenu"
                               role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle fs-5" aria-hidden="true"></i>
                                <span><?= e(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                                <li><a class="dropdown-item" href="<?= e(BASE_URL . '/profile.php') ?>">Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <!-- Logout changes state, so it is a POST with a CSRF token. -->
                                    <form method="post" action="<?= e(BASE_URL . '/logout.php') ?>" class="px-3 py-1">
                                        <?php csrf_field(); ?>
                                        <button type="submit" class="dropdown-item">
                                            <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Log out
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link<?= nav_active('/login.php') ?>"
                               href="<?= e(BASE_URL . '/login.php') ?>">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?= nav_active('/register.php') ?>"
                               href="<?= e(BASE_URL . '/register.php') ?>">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>

<?php flash_render(); ?>

<main class="container py-4">
