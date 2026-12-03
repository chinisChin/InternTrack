<?php
/** The logged-in employer's own positions, newest first, paginated. */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/pagination.php';

require_login();
require_role('Employer');

$accountId = (int)$_SESSION['account_id']; // Ownership filter for both queries below.

// COUNT with the same filter as the list, so pagination totals agree.
$stmt = db()->prepare('SELECT COUNT(*) AS total FROM positions WHERE employer_id = ?');
$stmt->bind_param('i', $accountId); // Session id is bound, never concatenated.
$stmt->execute();
$total = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

[$page, $offset, $totalPages] = paginate($total);
$perPage = PAGE_SIZE; // bind_param needs a variable, not a constant.

// LEFT JOIN keeps positions with no applicants; COUNT(a.application_id) ignores the null join row.
$stmt = db()->prepare(
    'SELECT p.position_id, p.position_title, p.position_type, p.work_setup, p.allowance,
            p.application_deadline, p.is_open, COUNT(a.application_id) AS applicant_count
     FROM positions p
     LEFT JOIN applications a ON a.position_id = p.position_id
     WHERE p.employer_id = ?
     GROUP BY p.position_id
     ORDER BY p.position_id DESC
     LIMIT ? OFFSET ?'
);
// LIMIT and OFFSET are bound as integers (Spec §8.2).
$stmt->bind_param('iii', $accountId, $perPage, $offset);
$stmt->execute();
$positions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/** Display label + soft Bootstrap class for a position's computed state. */
function position_state(array $row): array
{
    if ((int)$row['is_open'] === 0) {
        return ['Closed', 'text-bg-secondary'];
    }
    // Deadline day is inclusive: only dates BEFORE today are past.
    if ($row['application_deadline'] !== null && $row['application_deadline'] < date('Y-m-d')) {
        return ['Past deadline', 'text-bg-warning'];
    }
    return ['Open', 'text-bg-success'];
}

$pageTitle = 'My positions';
require_once __DIR__ . '/../includes/header.php';
?>

<section aria-labelledby="positionsHeading">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 id="positionsHeading" class="h4 mb-1">My positions</h1>
            <p class="text-secondary small mb-0">Manage the internships you have posted.</p>
        </div>
        <a class="btn btn-primary" href="<?= e(BASE_URL . '/employer/position_form.php') ?>">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Post a position
        </a>
    </div>

    <?php if ($positions === []): ?>
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <span class="display-4 text-primary"><i class="bi bi-briefcase" aria-hidden="true"></i></span>
                <h2 class="h5 mt-3 mb-2">No positions yet</h2>
                <p class="text-secondary mb-3">Post your first internship position to start receiving applications.</p>
                <a class="btn btn-primary" href="<?= e(BASE_URL . '/employer/position_form.php') ?>">
                    Post your first position
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Title</th>
                            <th scope="col">Type</th>
                            <th scope="col">Work setup</th>
                            <th scope="col">Allowance</th>
                            <th scope="col">Deadline</th>
                            <th scope="col">Status</th>
                            <th scope="col">Applicants</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($positions as $position): ?>
                            <?php
                            $positionId = (int)$position['position_id'];
                            [$stateLabel, $stateClass] = position_state($position);
                            $applicantCount = (int)$position['applicant_count'];
                            $isOpen = (int)$position['is_open'] === 1;
                            $allowance = (float)$position['allowance'];
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= e($position['position_title']) ?></td>
                                <td><?= e($position['position_type']) ?></td>
                                <td><?= e($position['work_setup']) ?></td>
                                <td>
                                    <?php if ($allowance <= 0): ?>
                                        <span class="text-secondary">No allowance</span>
                                    <?php else: ?>
                                        <?= e('₱' . number_format($allowance, 2)) ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(format_date($position['application_deadline'])) ?></td>
                                <td><span class="badge <?= e($stateClass) ?>"><?= e($stateLabel) ?></span></td>
                                <td><?= $applicantCount ?></td>
                                <td>
                                    <div class="d-flex justify-content-end flex-wrap gap-1">
                                        <a class="btn btn-sm btn-outline-primary"
                                           href="<?= e(BASE_URL . '/employer/position_form.php?id=' . $positionId) ?>">
                                            Edit
                                        </a>
                                        <a class="btn btn-sm btn-outline-primary"
                                           href="<?= e(BASE_URL . '/employer/applicants.php?position_id=' . $positionId) ?>">
                                            View applicants
                                        </a>
                                        <?php if ($isOpen): ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#closeModal<?= $positionId ?>">
                                                Close
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteModal<?= $positionId ?>">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php foreach ($positions as $position): ?>
            <?php
            $positionId = (int)$position['position_id'];
            $applicantCount = (int)$position['applicant_count'];
            $isOpen = (int)$position['is_open'] === 1;
            ?>
            <?php if ($isOpen): ?>
                <div class="modal fade" id="closeModal<?= $positionId ?>" tabindex="-1"
                     aria-labelledby="closeLabel<?= $positionId ?>" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h2 class="modal-title h5" id="closeLabel<?= $positionId ?>">Close position</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <p class="mb-0">
                                    Close <strong><?= e($position['position_title']) ?></strong>?
                                    Students will no longer see it. Existing applications are kept,
                                    and a closed position cannot be reopened.
                                </p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                <!-- Closing changes state, so this POST carries a CSRF token. -->
                                <form method="post" action="<?= e(BASE_URL . '/employer/position_close.php') ?>">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="position_id" value="<?= $positionId ?>">
                                    <button type="submit" class="btn btn-primary">Close position</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="modal fade" id="deleteModal<?= $positionId ?>" tabindex="-1"
                 aria-labelledby="deleteLabel<?= $positionId ?>" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title h5" id="deleteLabel<?= $positionId ?>">Delete position</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p>
                                Permanently delete <strong><?= e($position['position_title']) ?></strong>?
                            </p>
                            <p class="text-danger mb-0">
                                <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                                This will also remove
                                <strong><?= $applicantCount ?></strong>
                                <?= $applicantCount === 1 ? 'application' : 'applications' ?>
                                and their uploaded resumes. This cannot be undone.
                            </p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <form method="post" action="<?= e(BASE_URL . '/employer/position_delete.php') ?>">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="position_id" value="<?= $positionId ?>">
                                <button type="submit" class="btn btn-danger">Delete permanently</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php render_pagination($page, $totalPages); ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
