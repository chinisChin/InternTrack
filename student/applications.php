<?php
/** The logged-in student's own applications, including those for closed/expired positions. */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/pagination.php';
require_once __DIR__ . '/../includes/status.php';

require_login();
require_role('Student');

$studentId = (int)$_SESSION['account_id']; // Ownership filter for both queries.

$status = (string)($_GET['status'] ?? '');
$validStatuses = ['Applied', 'Interview/Exam', 'Accepted', 'Rejected', 'Withdrawn'];

// Build placeholders only; the status value is bound, never put into the SQL text.
$where = 'a.student_id = ?';
$filterTypes = 'i';
$filterParams = [];
$filterParams[] = &$studentId;
if (in_array($status, $validStatuses, true)) {
    $where .= ' AND a.current_status = ?';
    $filterTypes .= 's';
    $filterParams[] = &$status;
}

// No is_open or deadline filter: applications must remain visible after a position closes.
$from = 'FROM applications a
         JOIN positions p ON p.position_id = a.position_id
         JOIN employers e ON e.account_id = p.employer_id
         WHERE ' . $where;

$countStmt = db()->prepare('SELECT COUNT(*) AS total ' . $from);
$countStmt->bind_param($filterTypes, ...$filterParams);
$countStmt->execute();
$total = (int)$countStmt->get_result()->fetch_assoc()['total'];
$countStmt->close();

[$page, $offset, $totalPages] = paginate($total);
$perPage = PAGE_SIZE;

$pageTypes = $filterTypes . 'ii';
$pageParams = [];
foreach ($filterParams as $i => $unused) {
    $pageParams[] = &$filterParams[$i]; // Preserve each reference for bind_param().
}
$pageParams[] = &$perPage;
$pageParams[] = &$offset;

$stmt = db()->prepare(
    'SELECT a.application_id, a.date_applied, a.current_status, a.notes,
            p.position_id, p.position_title, e.company_name, e.is_verified
     ' . $from . '
     ORDER BY a.date_applied DESC, a.application_id DESC
     LIMIT ? OFFSET ?'
);
$stmt->bind_param($pageTypes, ...$pageParams);
$stmt->execute();
$applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'My applications';
$extraScripts = ['assets/js/applications.js']; // Loaded after app.js so apiFetch exists.
require_once __DIR__ . '/../includes/header.php';
?>

<section aria-labelledby="appsHeading">
    <h1 id="appsHeading" class="h4 mb-1">My applications</h1>
    <p class="text-secondary small mb-4">Track every application in one place.</p>

    <form method="get" action="<?= e(BASE_URL . '/student/applications.php') ?>" class="row g-2 mb-4 align-items-end">
        <div class="col-sm-6 col-md-4">
            <label for="status" class="form-label small mb-1">Status</label>
            <select class="form-select form-select-sm" id="status" name="status">
                <option value="">All statuses</option>
                <?php foreach ($validStatuses as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>>
                        <?= e($option) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto ms-auto d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-funnel me-1" aria-hidden="true"></i>Apply filter
            </button>
            <a class="btn btn-outline-secondary btn-sm"
               href="<?= e(BASE_URL . '/student/applications.php') ?>">Clear</a>
        </div>
    </form>

    <?php if ($applications === []): ?>
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <span class="display-4 text-primary"><i class="bi bi-inbox" aria-hidden="true"></i></span>
                <h2 class="h5 mt-3 mb-2">No applications yet</h2>
                <p class="text-secondary mb-3">Browse open positions and apply with your PDF resume.</p>
                <a class="btn btn-primary" href="<?= e(BASE_URL . '/student/positions.php') ?>">
                    Browse positions
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($applications as $app): ?>
                <?php
                $appId = (int)$app['application_id'];
                $positionId = (int)$app['position_id'];
                $notes = (string)($app['notes'] ?? '');
                ?>
                <div class="col-12" data-application-row="<?= $appId ?>">
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                                <div class="me-auto">
                                    <h2 class="h5 mb-1">
                                        <a class="text-decoration-none"
                                           href="<?= e(BASE_URL . '/student/position_view.php?id=' . $positionId) ?>">
                                            <?= e($app['position_title']) ?>
                                        </a>
                                    </h2>
                                    <p class="small text-secondary mb-0">
                                        <?= e($app['company_name']) ?>
                                        <?php if (!empty($app['is_verified'])): ?>
                                            <span class="badge badge-verified ms-1">
                                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Verified Employer
                                            </span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <div class="d-flex flex-wrap gap-2 align-items-start">
                                    <?= status_badge($app['current_status']) ?>
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="<?= e(BASE_URL . '/resume.php?id=' . $appId) ?>">
                                        <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>View resume
                                    </a>
                                </div>
                            </div>

                            <p class="small text-secondary mb-3">
                                Applied <?= e(format_date($app['date_applied'], 'M j, Y g:i A')) ?>
                            </p>

                            <div class="border-top pt-3">
                                <label class="form-label small fw-semibold" for="notes<?= $appId ?>">My notes</label>
                                <textarea class="form-control" id="notes<?= $appId ?>"
                                          data-notes-for="<?= $appId ?>" rows="2" maxlength="2000"
                                          placeholder="Add a note about this application."><?= e($notes) ?></textarea>
                                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                    <span class="form-text mb-0" id="notesCount<?= $appId ?>" aria-live="polite"></span>
                                    <span class="small text-success" id="notesSaved<?= $appId ?>" aria-live="polite"></span>
                                    <div class="d-flex gap-2 ms-auto">
                                        <button type="button" class="btn btn-sm btn-outline-primary save-notes"
                                                data-application-id="<?= $appId ?>">
                                            <i class="bi bi-save me-1" aria-hidden="true"></i>Save notes
                                        </button>
                                        <?php if ($app['current_status'] === 'Applied'): ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger withdraw-btn"
                                                    data-application-id="<?= $appId ?>"
                                                    data-position-title="<?= e($app['position_title']) ?>">
                                                <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Withdraw
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php render_pagination($page, $totalPages); ?>
    <?php endif; ?>
</section>

<!-- One modal reused for every row; JavaScript fills the text with textContent. -->
<div class="modal fade" id="withdrawModal" tabindex="-1" aria-labelledby="withdrawModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="withdrawModalLabel">Withdraw application</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="withdrawMessage"></p>
                <p class="text-secondary small mb-0 mt-2">You cannot reapply to the same position later.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmWithdraw">Withdraw</button>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="appsToast" class="toast" role="status" aria-live="polite">
        <div class="toast-body" id="appsToastBody"></div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
