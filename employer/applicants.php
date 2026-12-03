<?php
/** Applicants to THIS employer's positions only. Notes and contact details are never selected. */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/pagination.php';
require_once __DIR__ . '/../includes/status.php';

require_login();
require_role('Employer');

$accountId = (int)$_SESSION['account_id']; // Ownership filter for every query here.

// Dropdown of only this employer's positions (the positions page can link here with ?position_id=).
$stmt = db()->prepare('SELECT position_id, position_title FROM positions WHERE employer_id = ? ORDER BY position_id DESC');
$stmt->bind_param('i', $accountId);
$stmt->execute();
$ownPositions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$rawPosition = $_GET['position_id'] ?? 0;
$positionId = is_numeric($rawPosition) ? (int)$rawPosition : 0;
$status = (string)($_GET['status'] ?? '');
$validStatuses = ['Applied', 'Interview/Exam', 'Accepted', 'Rejected', 'Withdrawn'];

// Only whitelisted values become filters; everything is bound, never concatenated.
$where = 'p.employer_id = ?';
$filterTypes = 'i';
$filterParams = [];
$filterParams[] = &$accountId;
if ($positionId > 0) {
    $where .= ' AND a.position_id = ?';
    $filterTypes .= 'i';
    $filterParams[] = &$positionId;
}
if (in_array($status, $validStatuses, true)) {
    $where .= ' AND a.current_status = ?';
    $filterTypes .= 's';
    $filterParams[] = &$status;
}

// Explicit columns only: no notes, no email, no phone (Spec Rule 10).
$from = 'FROM applications a
         JOIN positions p ON p.position_id = a.position_id
         JOIN students s ON s.account_id = a.student_id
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
    $pageParams[] = &$filterParams[$i]; // Keep references for bind_param().
}
$pageParams[] = &$perPage;
$pageParams[] = &$offset;

$stmt = db()->prepare(
    'SELECT a.application_id, a.date_applied, a.current_status,
            s.first_name, s.last_name, s.course, s.year_level,
            p.position_id, p.position_title
     ' . $from . '
     ORDER BY a.date_applied DESC, a.application_id DESC
     LIMIT ? OFFSET ?'
);
$stmt->bind_param($pageTypes, ...$pageParams);
$stmt->execute();
$applicants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Applicants';
$extraScripts = ['assets/js/applicants.js'];
require_once __DIR__ . '/../includes/header.php';
?>

<section aria-labelledby="applicantsHeading">
    <h1 id="applicantsHeading" class="h4 mb-1">Applicants</h1>
    <p class="text-secondary small mb-4">Review applicants to your positions and update their status.</p>

    <?php if ($ownPositions === []): ?>
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <span class="display-4 text-primary"><i class="bi bi-people" aria-hidden="true"></i></span>
                <h2 class="h5 mt-3 mb-2">No positions yet</h2>
                <p class="text-secondary mb-3">Post a position to start receiving applications.</p>
                <a class="btn btn-primary" href="<?= e(BASE_URL . '/employer/position_form.php') ?>">
                    Post a position
                </a>
            </div>
        </div>
    <?php else: ?>
        <form method="get" action="<?= e(BASE_URL . '/employer/applicants.php') ?>" class="row g-2 mb-4">
            <div class="col-sm-6 col-md-5">
                <label for="position_id" class="form-label small mb-1">Position</label>
                <select class="form-select form-select-sm" id="position_id" name="position_id">
                    <option value="">All positions</option>
                    <?php foreach ($ownPositions as $own): ?>
                        <option value="<?= (int)$own['position_id'] ?>"
                                <?= $positionId === (int)$own['position_id'] ? 'selected' : '' ?>>
                            <?= e($own['position_title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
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
            <div class="col-sm-12 col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1" aria-hidden="true"></i>Apply filters
                </button>
                <a class="btn btn-outline-secondary btn-sm"
                   href="<?= e(BASE_URL . '/employer/applicants.php') ?>">Clear</a>
            </div>
        </form>

        <?php if ($applicants === []): ?>
            <div class="card shadow-sm">
                <div class="card-body text-center py-5">
                    <span class="display-4 text-primary"><i class="bi bi-person-x" aria-hidden="true"></i></span>
                    <h2 class="h5 mt-3 mb-2">No applicants found</h2>
                    <p class="text-secondary mb-0">Try a different position or status filter.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Student</th>
                                <th scope="col">Course</th>
                                <th scope="col">Year level</th>
                                <th scope="col">Position</th>
                                <th scope="col">Applied</th>
                                <th scope="col">Resume</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applicants as $applicant): ?>
                                <?php
                                $appId = (int)$applicant['application_id'];
                                $nextStatuses = allowed_next_statuses($applicant['current_status']);
                                ?>
                                <tr data-application-row="<?= $appId ?>">
                                    <td class="fw-semibold">
                                        <?= e(trim($applicant['first_name'] . ' ' . $applicant['last_name'])) ?>
                                    </td>
                                    <td><?= e($applicant['course']) ?></td>
                                    <td><?= e($applicant['year_level']) ?></td>
                                    <td><?= e($applicant['position_title']) ?></td>
                                    <td><?= e(format_date($applicant['date_applied'], 'M j, Y g:i A')) ?></td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-primary"
                                           href="<?= e(BASE_URL . '/resume.php?id=' . $appId) ?>">
                                            <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>View resume
                                        </a>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <?= status_badge($applicant['current_status']) ?>
                                            <?php if ($nextStatuses !== []): ?>
                                                <select class="form-select form-select-sm status-select"
                                                        data-application-id="<?= $appId ?>"
                                                        data-current-status="<?= e($applicant['current_status']) ?>"
                                                        aria-label="Change status">
                                                    <option value="">Change status…</option>
                                                    <?php foreach ($nextStatuses as $next): ?>
                                                        <option value="<?= e($next) ?>"><?= e($next) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php render_pagination($page, $totalPages); ?>
        <?php endif; ?>
    <?php endif; ?>
</section>

<!-- Confirmed before a final status is written. JavaScript fills the text with textContent. -->
<div class="modal fade" id="finalStatusModal" tabindex="-1" aria-labelledby="finalStatusLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="finalStatusLabel">Confirm final status</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="finalStatusMessage"></p>
                <p class="text-danger small mt-2 mb-0">This is final and cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" id="cancelFinalStatus">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmFinalStatus">Confirm</button>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="applicantsToast" class="toast" role="status" aria-live="polite">
        <div class="toast-body" id="applicantsToastBody"></div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
