<?php
/** Full details of a position a student may see, plus an Apply form placeholder. */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/status.php';

require_login();
require_role('Student');

$studentId = (int)$_SESSION['account_id']; // Ownership filter in the LEFT JOIN below.
$rawId = $_GET['id'] ?? 0;
$positionId = is_numeric($rawId) ? (int)$rawId : 0;
if ($positionId <= 0) {
    abort(404, 'This position is no longer available.');
}

$stmt = db()->prepare(
    'SELECT p.position_id, p.position_title, p.position_type, p.description, p.allowance,
            p.work_setup, p.application_deadline, p.is_open,
            e.company_name, e.industry, e.location, e.website, e.is_verified,
            a.application_id, a.current_status AS applied_status
     FROM positions p
     JOIN employers e ON e.account_id = p.employer_id
     LEFT JOIN applications a ON a.position_id = p.position_id AND a.student_id = ?
     WHERE p.position_id = ? LIMIT 1'
);
$stmt->bind_param('ii', $studentId, $positionId); // Both ids are bound; no URL value is trusted alone.
$stmt->execute();
$position = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$position) {
    abort(404, 'This position is no longer available.');
}

$open = (int)$position['is_open'] === 1;
$notPast = $position['application_deadline'] === null
    || $position['application_deadline'] >= date('Y-m-d'); // Deadline day is inclusive.
$applied = $position['application_id'] !== null;

// Hidden for closed/past positions unless this student already applied to it.
if ((!$open || !$notPast) && !$applied) {
    abort(404, 'This position is no longer available.');
}

$allowance = (float)$position['allowance'];
$description = trim((string)($position['description'] ?? ''));
$website = trim((string)($position['website'] ?? ''));
// Only http(s) links are clickable, so javascript: and data: URLs cannot be injected.
$safeWebsite = $website !== '' && preg_match('/^https?:\/\//i', $website) === 1;

$pageTitle = $position['position_title'];
$extraScripts = ['assets/js/apply.js']; // Client-side file checks before the upload is sent.
require_once __DIR__ . '/../includes/header.php';
?>

<section aria-labelledby="positionHeading">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <a class="text-decoration-none small" href="<?= e(BASE_URL . '/student/positions.php') ?>">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to positions
            </a>
            <h1 id="positionHeading" class="h4 mt-2 mb-1"><?= e($position['position_title']) ?></h1>
            <p class="text-secondary mb-0">
                <?= e($position['company_name']) ?>
                <?php if (!empty($position['is_verified'])): ?>
                    <span class="badge badge-verified ms-1">
                        <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Verified Employer
                    </span>
                <?php endif; ?>
            </p>
        </div>
        <?php if ($applied): ?>
            <?= status_badge($position['applied_status']) ?>
        <?php elseif ($open && $notPast): ?>
            <span class="badge text-bg-success">Open for applications</span>
        <?php else: ?>
            <span class="badge text-bg-secondary">No longer available</span>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white py-3 fw-semibold">
                    <i class="bi bi-briefcase me-2" aria-hidden="true"></i>Position details
                </div>
                <div class="card-body p-4">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-secondary">Position type</dt>
                        <dd class="col-sm-8"><?= e($position['position_type']) ?></dd>
                        <dt class="col-sm-4 text-secondary">Work setup</dt>
                        <dd class="col-sm-8"><?= e($position['work_setup']) ?></dd>
                        <dt class="col-sm-4 text-secondary">Allowance</dt>
                        <dd class="col-sm-8">
                            <?php if ($allowance <= 0): ?>
                                No allowance
                            <?php else: ?>
                                <?= e('₱' . number_format($allowance, 2)) ?>
                            <?php endif; ?>
                        </dd>
                        <dt class="col-sm-4 text-secondary">Application deadline</dt>
                        <dd class="col-sm-8">
                            <?= $position['application_deadline'] === null
                                ? 'No deadline'
                                : e(format_date($position['application_deadline'])) ?>
                        </dd>
                    </dl>

                    <hr class="my-4">
                    <h2 class="h6 mb-3">Description</h2>
                    <?php if ($description === ''): ?>
                        <p class="text-secondary mb-0">No description provided.</p>
                    <?php else: ?>
                        <!-- nl2br(e()) escapes the text first, then adds only our own <br> tags. -->
                        <p class="mb-0"><?= nl2br(e($description)) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white py-3 fw-semibold">
                    <i class="bi bi-building me-2" aria-hidden="true"></i>Employer details
                </div>
                <div class="card-body p-4">
                    <p class="mb-2"><strong><?= e($position['company_name']) ?></strong></p>
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary">Industry</dt>
                        <dd class="col-7 mb-2"><?= e($position['industry'] ?? '') ?></dd>
                        <dt class="col-5 text-secondary">Location</dt>
                        <dd class="col-7 mb-2"><?= e($position['location'] ?? '') ?></dd>
                        <dt class="col-5 text-secondary">Website</dt>
                        <dd class="col-7 mb-0">
                            <?php if ($safeWebsite): ?>
                                <a href="<?= e($website) ?>" target="_blank" rel="noopener noreferrer"><?= e($website) ?></a>
                            <?php else: ?>
                                <?= e($website) ?>
                            <?php endif; ?>
                        </dd>
                    </dl>
                    <div class="mt-3">
                        <?php if (!empty($position['is_verified'])): ?>
                            <span class="badge badge-verified">
                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Verified Employer
                            </span>
                        <?php else: ?>
                            <span class="text-secondary small">Not verified</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-secondary small mt-3 mb-0">
                        Contact details are arranged outside InternTrack.
                    </p>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <?php if ($applied): ?>
                        <?= status_badge($position['applied_status']) ?>
                        <p class="text-secondary small mt-2 mb-0">
                            You have already applied to this position, including any withdrawn
                            application. You cannot apply again.
                        </p>
                    <?php elseif (!$open || !$notPast): ?>
                        <p class="text-secondary small mb-0">This position is no longer accepting applications.</p>
                    <?php else: ?>
                        <h2 class="h6 mb-3">Apply for this position</h2>
                        <form id="applyForm" method="post"
                              action="<?= e(BASE_URL . '/student/apply.php') ?>"
                              enctype="multipart/form-data" novalidate>
                            <?php csrf_field(); ?>
                            <input type="hidden" name="position_id" value="<?= $positionId ?>">

                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes (optional)</label>
                                <textarea class="form-control" id="notes" name="notes" rows="4" maxlength="2000"
                                          placeholder="Anything you want the employer to know."></textarea>
                                <div class="form-text d-flex justify-content-between">
                                    <span>Edit your notes any time under My Applications.</span>
                                    <span id="notesCount" aria-live="polite"></span>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="resume" class="form-label">Resume (PDF) *</label>
                                <input type="file" class="form-control" id="resume" name="resume"
                                       accept="application/pdf" required>
                                <div id="resumeError" class="small text-danger mt-1" role="alert" aria-live="polite"></div>
                                <div class="form-text">PDF only, up to 2 MB. Your resume is attached once.</div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100" id="applySubmit">
                                <i class="bi bi-send me-1" aria-hidden="true"></i>Submit application
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
