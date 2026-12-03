<?php
/** Browse open, unexpired positions. Every filter value is bound, never concatenated. */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/pagination.php';
require_once __DIR__ . '/../includes/status.php';

require_login();
require_role('Student');

$studentId = (int)$_SESSION['account_id']; // Used in the LEFT JOIN for this student's own status.

// Build the WHERE clause from fixed fragments with placeholders. No user text is
// ever appended to SQL: values go into $params and are bound with bind_param().
$where = [
    'p.is_open = 1',
    '(p.application_deadline IS NULL OR p.application_deadline >= CURDATE())',
];
$filterTypes = '';
$filterParams = []; // Elements are references, as bind_param() requires.

$keyword = trim((string)($_GET['keyword'] ?? ''));
if ($keyword !== '') {
    // MySQL's default LIKE escape is backslash: escape literals so % and _ match exactly.
    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
    $like = '%' . $escaped . '%';
    $where[] = '(p.position_title LIKE ? OR e.company_name LIKE ?)';
    $filterTypes .= 'ss';
    $filterParams[] = &$like;
    $filterParams[] = &$like;
}

$positionType = (string)($_GET['position_type'] ?? '');
if (in_array($positionType, ['Voluntary Internship', 'Required Internship'], true)) {
    $where[] = 'p.position_type = ?';
    $filterTypes .= 's';
    $filterParams[] = &$positionType;
}

$workSetup = (string)($_GET['work_setup'] ?? '');
if (in_array($workSetup, ['On-site', 'Remote', 'Hybrid'], true)) {
    $where[] = 'p.work_setup = ?';
    $filterTypes .= 's';
    $filterParams[] = &$workSetup;
}

if (!empty($_GET['has_allowance'])) {
    $where[] = 'p.allowance > 0';
}
if (!empty($_GET['verified_only'])) {
    $where[] = 'e.is_verified = 1';
}

$whereSql = implode(' AND ', $where); // Contains only our own fixed SQL fragments.

// The same filters drive both the COUNT and the page query.
$countStmt = db()->prepare(
    "SELECT COUNT(*) AS total FROM positions p
     JOIN employers e ON e.account_id = p.employer_id
     WHERE $whereSql"
);
if ($filterTypes !== '') {
    $countStmt->bind_param($filterTypes, ...$filterParams);
}
$countStmt->execute();
$total = (int)$countStmt->get_result()->fetch_assoc()['total'];
$countStmt->close();

[$page, $offset, $totalPages] = paginate($total);
$perPage = PAGE_SIZE; // bind_param needs variables, not constants.

$pageTypes = 'i' . $filterTypes . 'ii'; // student id + filters + LIMIT + OFFSET
$pageParams = [];
$pageParams[] = &$studentId;
foreach ($filterParams as $i => $unused) {
    $pageParams[] = &$filterParams[$i]; // Keep the reference to each filter value.
}
$pageParams[] = &$perPage;
$pageParams[] = &$offset;

$stmt = db()->prepare(
    "SELECT p.position_id, p.position_title, p.position_type, p.work_setup, p.allowance,
            p.application_deadline, e.company_name, e.is_verified,
            a.current_status AS applied_status
     FROM positions p
     JOIN employers e ON e.account_id = p.employer_id
     LEFT JOIN applications a ON a.position_id = p.position_id AND a.student_id = ?
     WHERE $whereSql
     ORDER BY p.position_id DESC
     LIMIT ? OFFSET ?"
);
// The ownership id, all filters, and LIMIT/OFFSET are bound as the right types.
$stmt->bind_param($pageTypes, ...$pageParams);
$stmt->execute();
$positions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Browse positions';
require_once __DIR__ . '/../includes/header.php';
?>

<?php
$subtitle = 'Browse open internships from verified and unverified employers.';
require __DIR__ . '/../includes/page_greeting.php';
?>

<section aria-label="Browse positions">
    <div class="card shadow-sm mb-4">
        <div class="card-body p-3">
            <!-- GET form: filters stay in the query string and survive pagination. -->
            <form method="get" action="<?= e(BASE_URL . '/student/positions.php') ?>"
                  class="row g-3 align-items-end">
                <div class="col-12 col-lg-4">
                    <label for="keyword" class="form-label small mb-1">Keyword</label>
                    <input type="text" class="form-control" id="keyword" name="keyword"
                           maxlength="100" placeholder="Title or company"
                           value="<?= e($keyword) ?>">
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="position_type" class="form-label small mb-1">Position type</label>
                    <select class="form-select" id="position_type" name="position_type">
                        <option value="">All types</option>
                        <?php foreach (['Required Internship', 'Voluntary Internship'] as $option): ?>
                            <option value="<?= e($option) ?>" <?= $positionType === $option ? 'selected' : '' ?>>
                                <?= e($option) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="work_setup" class="form-label small mb-1">Work setup</label>
                    <select class="form-select" id="work_setup" name="work_setup">
                        <option value="">All setups</option>
                        <?php foreach (['On-site', 'Remote', 'Hybrid'] as $option): ?>
                            <option value="<?= e($option) ?>" <?= $workSetup === $option ? 'selected' : '' ?>>
                                <?= e($option) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-auto d-flex flex-column justify-content-end gap-1">
                    <div class="form-check mb-0">
                        <input class="form-check-input border-secondary" type="checkbox" id="has_allowance" name="has_allowance"
                               value="1" <?= !empty($_GET['has_allowance']) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-medium text-nowrap" for="has_allowance">Has allowance</label>
                    </div>
                    <div class="form-check mb-0">
                        <input class="form-check-input border-secondary" type="checkbox" id="verified_only" name="verified_only"
                               value="1" <?= !empty($_GET['verified_only']) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-medium text-nowrap" for="verified_only">Verified employers only</label>
                    </div>
                </div>
                <div class="col-12 col-lg-auto ms-lg-auto d-flex gap-2 justify-content-end">
                    <button type="submit" class="btn btn-primary flex-shrink-0">
                        <i class="bi bi-funnel me-1" aria-hidden="true"></i>Apply filter
                    </button>
                    <a class="btn btn-outline-secondary flex-shrink-0"
                       href="<?= e(BASE_URL . '/student/positions.php') ?>">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <?php if ($positions === []): ?>
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <span class="display-4 text-primary"><i class="bi bi-search" aria-hidden="true"></i></span>
                <h2 class="h5 mt-3 mb-2">No positions found</h2>
                <p class="text-secondary mb-3">Try different filters or check back later for new openings.</p>
                <a class="btn btn-outline-primary" href="<?= e(BASE_URL . '/student/positions.php') ?>">
                    Clear filters
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($positions as $position): ?>
                <?php
                $positionId = (int)$position['position_id'];
                $allowance = (float)$position['allowance'];
                $deadline = format_date($position['application_deadline']);
                ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body d-flex flex-column p-4">
                            <h2 class="h5 mb-1">
                                <a class="text-decoration-none"
                                   href="<?= e(BASE_URL . '/student/position_view.php?id=' . $positionId) ?>">
                                    <?= e($position['position_title']) ?>
                                </a>
                            </h2>
                            <p class="small mb-2">
                                <?= e($position['company_name']) ?>
                                <?php if (!empty($position['is_verified'])): ?>
                                    <span class="badge badge-verified ms-1">
                                        <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Verified Employer
                                    </span>
                                <?php endif; ?>
                            </p>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="badge text-bg-light border"><?= e($position['position_type']) ?></span>
                                <span class="badge text-bg-light border"><?= e($position['work_setup']) ?></span>
                            </div>

                            <dl class="row small mb-3">
                                <dt class="col-5 text-secondary">Allowance</dt>
                                <dd class="col-7 mb-1">
                                    <?php if ($allowance <= 0): ?>
                                        No allowance
                                    <?php else: ?>
                                        <?= e('₱' . number_format($allowance, 2)) ?>
                                    <?php endif; ?>
                                </dd>
                                <dt class="col-5 text-secondary">Deadline</dt>
                                <dd class="col-7 mb-0">
                                    <?= e($deadline === '—' ? 'No deadline' : $deadline) ?>
                                </dd>
                            </dl>

                            <div class="mt-auto d-flex justify-content-between align-items-center gap-2">
                                <?php if ($position['applied_status'] !== null): ?>
                                    <?= status_badge($position['applied_status']) ?>
                                <?php else: ?>
                                    <span class="text-secondary small">Not applied yet</span>
                                <?php endif; ?>
                                <a class="btn btn-sm btn-outline-primary"
                                   href="<?= e(BASE_URL . '/student/position_view.php?id=' . $positionId) ?>">
                                    View details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php render_pagination($page, $totalPages); ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
