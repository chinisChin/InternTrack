<?php
/** Role-aware dashboard. Every count is a prepared query filtered by the logged-in account. */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/status.php'; // status_badge()

// Guard before any output so a logged-out visitor never receives this page.
require_login();

$accountId = (int)$_SESSION['account_id']; // Ownership filter for all personal counts.
$role = $_SESSION['role'] ?? '';
$name = $_SESSION['display_name'] ?? '';
if ($name === '' && is_logged_in()) {
    $user = current_user();
    $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
}

if ($role === 'Student') {
    // One GROUP BY query: applications per status for THIS student only.
    $statusCounts = [
        'Applied' => 0, 'Interview/Exam' => 0, 'Accepted' => 0,
        'Rejected' => 0, 'Withdrawn' => 0,
    ];
    $stmt = db()->prepare(
        'SELECT current_status, COUNT(*) AS total FROM applications
         WHERE student_id = ? GROUP BY current_status'
    );
    $stmt->bind_param('i', $accountId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        if (array_key_exists($row['current_status'], $statusCounts)) {
            $statusCounts[$row['current_status']] = (int)$row['total'];
        }
    }
    $stmt->close();

    // Total applications for THIS student.
    $stmt = db()->prepare('SELECT COUNT(*) AS total FROM applications WHERE student_id = ?');
    $stmt->bind_param('i', $accountId);
    $stmt->execute();
    $totalApplications = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    // Currently open positions: open AND no deadline or a deadline from today onwards (inclusive).
    $stmt = db()->prepare(
        'SELECT COUNT(*) AS total FROM positions
         WHERE is_open = 1 AND (application_deadline IS NULL OR application_deadline >= CURDATE())'
    );
    $stmt->execute();
    $openPositions = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
} elseif ($role === 'Employer') {
    // Counts below cover only positions owned by THIS employer.
    $stmt = db()->prepare('SELECT COUNT(*) AS total FROM positions WHERE employer_id = ? AND is_open = 1');
    $stmt->bind_param('i', $accountId);
    $stmt->execute();
    $openPositions = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    $stmt = db()->prepare('SELECT COUNT(*) AS total FROM positions WHERE employer_id = ? AND is_open = 0');
    $stmt->bind_param('i', $accountId);
    $stmt->execute();
    $closedPositions = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    $stmt = db()->prepare(
        'SELECT COUNT(*) AS total FROM applications a
         JOIN positions p ON p.position_id = a.position_id
         WHERE p.employer_id = ?'
    );
    $stmt->bind_param('i', $accountId);
    $stmt->execute();
    $totalApplicants = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    $stmt = db()->prepare(
        'SELECT COUNT(*) AS total FROM applications a
         JOIN positions p ON p.position_id = a.position_id
         WHERE p.employer_id = ? AND a.current_status = ?'
    );
    $awaitingStatus = 'Applied'; // A bound value, never concatenated into the SQL.
    $stmt->bind_param('is', $accountId, $awaitingStatus);
    $stmt->execute();
    $awaitingReview = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
} else {
    abort(403, 'Unknown account role.');
}

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section aria-labelledby="welcomeHeading">
    <div class="card shadow-sm border-0 bg-primary bg-gradient text-white mb-4">
        <div class="card-body p-4 p-lg-5">
            <h1 id="welcomeHeading" class="h3 mb-1">Welcome, <?= e($name) ?></h1>
            <p class="mb-0 opacity-75">
                <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                Signed in as <?= e($role) ?>
            </p>
        </div>
    </div>
</section>

<?php if ($role === 'Student'): ?>
    <section aria-labelledby="studentCountsHeading" class="mb-4">
        <h2 id="studentCountsHeading" class="h6 text-uppercase text-secondary mb-3">
            <i class="bi bi-bar-chart-line me-1" aria-hidden="true"></i>Your applications
        </h2>
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card h-100 shadow-sm">
                    <div class="card-header bg-white py-3 fw-semibold">Applications by status</div>
                    <div class="card-body d-flex flex-wrap gap-2 align-items-center">
                        <?php foreach ($statusCounts as $status => $count): ?>
                            <span class="border rounded px-2 py-1">
                                <?= status_badge($status) ?>
                                <span class="ms-1 fw-semibold small"><?= e($count) ?></span>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex align-items-center gap-3 p-4">
                        <span class="display-6 text-primary"><i class="bi bi-send" aria-hidden="true"></i></span>
                        <div>
                            <div class="h4 mb-0"><?= e($totalApplications) ?></div>
                            <div class="text-secondary small">Total applications</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex align-items-center gap-3 p-4">
                        <span class="display-6 text-primary"><i class="bi bi-briefcase" aria-hidden="true"></i></span>
                        <div>
                            <div class="h4 mb-0"><?= e($openPositions) ?></div>
                            <div class="text-secondary small">Open positions</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section aria-labelledby="studentActionsHeading">
        <h2 id="studentActionsHeading" class="h6 text-uppercase text-secondary mb-3">Quick actions</h2>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="<?= e(BASE_URL . '/student/positions.php') ?>">
                <i class="bi bi-search me-1" aria-hidden="true"></i>Browse positions
            </a>
            <a class="btn btn-outline-primary" href="<?= e(BASE_URL . '/student/applications.php') ?>">
                <i class="bi bi-list-check me-1" aria-hidden="true"></i>My applications
            </a>
            <a class="btn btn-outline-secondary" href="<?= e(BASE_URL . '/profile.php') ?>">
                <i class="bi bi-person-gear me-1" aria-hidden="true"></i>Edit profile
            </a>
        </div>
    </section>
<?php else: ?>
    <section aria-labelledby="employerCountsHeading" class="mb-4">
        <h2 id="employerCountsHeading" class="h6 text-uppercase text-secondary mb-3">
            <i class="bi bi-bar-chart-line me-1" aria-hidden="true"></i>Your hiring overview
        </h2>
        <div class="row g-3">
            <?php
            $cards = [
                ['Open positions', $openPositions, 'bi-journal-check'],
                ['Closed positions', $closedPositions, 'bi-journal-x'],
                ['Total applicants', $totalApplicants, 'bi-people'],
                ['Awaiting review', $awaitingReview, 'bi-hourglass-split'],
            ];
            foreach ($cards as [$label, $count, $icon]):
                ?>
                <div class="col-6 col-lg-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body p-3">
                            <span class="text-primary h4"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></span>
                            <div class="h4 mb-0 mt-2"><?= e($count) ?></div>
                            <div class="text-secondary small"><?= e($label) ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section aria-labelledby="employerActionsHeading">
        <h2 id="employerActionsHeading" class="h6 text-uppercase text-secondary mb-3">Quick actions</h2>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="<?= e(BASE_URL . '/employer/position_form.php') ?>">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Post a position
            </a>
            <a class="btn btn-outline-primary" href="<?= e(BASE_URL . '/employer/applicants.php') ?>">
                <i class="bi bi-people me-1" aria-hidden="true"></i>View applicants
            </a>
            <a class="btn btn-outline-secondary" href="<?= e(BASE_URL . '/employer/positions.php') ?>">
                <i class="bi bi-list-check me-1" aria-hidden="true"></i>My positions
            </a>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
