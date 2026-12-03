<?php
/** Create a position (no id) or edit one you own (?id=). Closed positions stay closed. */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php'; // upper() + feedback helpers

require_login();
require_role('Employer');

$accountId = (int)$_SESSION['account_id']; // Ownership filter for the edit lookup and UPDATE.

$rawId = $_GET['id'] ?? 0;
$id = is_numeric($rawId) ? (int)$rawId : 0;
$editing = $id > 0;

$v = [
    'position_title'       => '',
    'position_type'        => 'Required Internship',
    'description'          => '',
    'allowance'            => '0.00',
    'work_setup'           => 'On-site',
    'application_deadline' => '',
];

if ($editing) {
    // Ownership lives in the WHERE clause: another employer's id must look like "not found".
    $stmt = db()->prepare(
        'SELECT position_id, position_title, position_type, description, allowance, work_setup,
                application_deadline
         FROM positions WHERE position_id = ? AND employer_id = ? LIMIT 1'
    );
    $stmt->bind_param('ii', $id, $accountId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        abort(404, 'That position does not exist or is not yours.');
    }
    $v = array_merge($v, $row);
}

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check(); // Every state-changing POST carries a token.

    // Store the title in UPPERCASE; leave the description as the employer wrote it.
    $v['position_title'] = validate_upper_required($_POST, 'position_title', 'Position title', $errors, 70);
    $v['description']    = validate_optional_text($_POST, 'description', 'Description', $errors, 5000);

    $v['position_type'] = (string)($_POST['position_type'] ?? '');
    if (!in_array($v['position_type'], ['Voluntary Internship', 'Required Internship'], true)) {
        $errors['position_type'] = 'Choose a valid position type.';
        $v['position_type'] = 'Required Internship';
    }

    $v['work_setup'] = (string)($_POST['work_setup'] ?? '');
    if (!in_array($v['work_setup'], ['On-site', 'Remote', 'Hybrid'], true)) {
        $errors['work_setup'] = 'Choose a valid work setup.';
        $v['work_setup'] = 'On-site';
    }

    // Allowance is DECIMAL(8,2): numeric, never negative, at most 999999.99.
    $rawAllowance = trim((string)($_POST['allowance'] ?? ''));
    if ($rawAllowance === '') {
        $rawAllowance = '0';
    }
    if (!is_numeric($rawAllowance)) {
        $errors['allowance'] = 'Enter a valid allowance amount.';
        $v['allowance'] = '0.00';
    } else {
        $amount = (float)$rawAllowance;
        if ($amount < 0 || $amount > 999999.99) {
            $errors['allowance'] = 'Allowance must be between 0 and 999999.99.';
        }
        $v['allowance'] = sprintf('%.2f', $amount);
    }

    // A strict calendar date: createFromFormat catches bad shapes, checkdate catches 30 February.
    $rawDeadline = trim((string)($_POST['application_deadline'] ?? ''));
    $v['application_deadline'] = '';
    if ($rawDeadline !== '') {
        $date = DateTime::createFromFormat('!Y-m-d', $rawDeadline);
        $parts = explode('-', $rawDeadline);
        $valid = $date !== false
            && DateTime::getLastErrors() === false
            && count($parts) === 3
            && checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]);

        if (!$valid) {
            $errors['application_deadline'] = 'Enter a valid date.';
        } else {
            $v['application_deadline'] = $date->format('Y-m-d');
            // Only creation forbids a past deadline; editing an old position is allowed.
            if (!$editing && $v['application_deadline'] < date('Y-m-d')) {
                $errors['application_deadline'] = 'The deadline cannot be in the past.';
            }
        }
    }

    if ($errors === []) {
        // Store NULL when no deadline was supplied.
        $deadline = $v['application_deadline'] !== '' ? $v['application_deadline'] : null;

        try {
            if ($editing) {
                // is_open is deliberately NOT updated: a closed position can never be reopened.
                $stmt = db()->prepare(
                    'UPDATE positions SET position_title = ?, position_type = ?, description = ?,
                                          allowance = ?, work_setup = ?, application_deadline = ?
                     WHERE position_id = ? AND employer_id = ?'
                );
                $stmt->bind_param('ssssssii', $v['position_title'], $v['position_type'], $v['description'],
                                  $v['allowance'], $v['work_setup'], $deadline, $id, $accountId);
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO positions (employer_id, position_title, position_type, description,
                                            allowance, work_setup, application_deadline, is_open)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
                );
                // is_open = 1 is a server-side constant, not a field from the form.
                $stmt->bind_param('issssss', $accountId, $v['position_title'], $v['position_type'],
                                  $v['description'], $v['allowance'], $v['work_setup'], $deadline);
            }
            $stmt->execute();
            $stmt->close();

            flash_set('success', $editing ? 'Position updated.' : 'Position posted.');
            redirect('employer/positions.php'); // Post/Redirect/Get.
        } catch (mysqli_sql_exception $e) {
            error_log('Position save failed: ' . $e->getMessage()); // Never show raw SQL.
            $errors['general'] = 'The position could not be saved. Please try again.';
        }
    }
}

$pageTitle = $editing ? 'Edit position' : 'Post a position';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9 col-xl-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h1 class="h5 mb-0">
                    <i class="bi bi-briefcase me-2" aria-hidden="true"></i><?= $editing ? 'Edit position' : 'Post a position' ?>
                </h1>
            </div>
            <div class="card-body p-4">
                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger" role="alert"><?= e($errors['general']) ?></div>
                <?php endif; ?>

                <?php if ($editing): ?>
                    <div class="alert alert-info py-2" role="alert">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Editing does not change whether the position is open or closed.
                    </div>
                <?php endif; ?>

                <form method="post"
                      action="<?= e(BASE_URL . '/employer/position_form.php' . ($editing ? '?id=' . $id : '')) ?>"
                      novalidate>
                    <?php csrf_field(); ?>

                    <div class="mb-3">
                        <label for="position_title" class="form-label">Position title *</label>
                        <input type="text" class="form-control<?= invalid_class($errors, 'position_title') ?>"
                               id="position_title" name="position_title" maxlength="70" required
                               value="<?= e($v['position_title']) ?>" placeholder="e.g., IT INTERN">
                        <?php invalid_feedback($errors, 'position_title'); ?>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="position_type" class="form-label">Position type *</label>
                            <select class="form-select<?= invalid_class($errors, 'position_type') ?>"
                                    id="position_type" name="position_type" required>
                                <option value="Required Internship" <?= $v['position_type'] === 'Required Internship' ? 'selected' : '' ?>>
                                    Required Internship
                                </option>
                                <option value="Voluntary Internship" <?= $v['position_type'] === 'Voluntary Internship' ? 'selected' : '' ?>>
                                    Voluntary Internship
                                </option>
                            </select>
                            <?php invalid_feedback($errors, 'position_type'); ?>
                        </div>
                        <div class="col-md-6">
                            <label for="work_setup" class="form-label">Work setup *</label>
                            <select class="form-select<?= invalid_class($errors, 'work_setup') ?>"
                                    id="work_setup" name="work_setup" required>
                                <?php foreach (['On-site', 'Remote', 'Hybrid'] as $setup): ?>
                                    <option value="<?= e($setup) ?>" <?= $v['work_setup'] === $setup ? 'selected' : '' ?>>
                                        <?= e($setup) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php invalid_feedback($errors, 'work_setup'); ?>
                        </div>
                        <div class="col-md-6">
                            <label for="allowance" class="form-label">Allowance (₱)</label>
                            <input type="number" class="form-control<?= invalid_class($errors, 'allowance') ?>"
                                   id="allowance" name="allowance" min="0" max="999999.99" step="0.01"
                                   value="<?= e($v['allowance']) ?>">
                            <div class="form-text">Use 0 for no allowance.</div>
                            <?php invalid_feedback($errors, 'allowance'); ?>
                        </div>
                        <div class="col-md-6">
                            <label for="application_deadline" class="form-label">Application deadline</label>
                            <input type="date" class="form-control<?= invalid_class($errors, 'application_deadline') ?>"
                                   id="application_deadline" name="application_deadline"
                                   value="<?= e($v['application_deadline']) ?>">
                            <?php invalid_feedback($errors, 'application_deadline'); ?>
                        </div>
                    </div>

                    <div class="mt-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control<?= invalid_class($errors, 'description') ?>"
                                  id="description" name="description" rows="6" maxlength="5000"
                                  placeholder="Describe the role and any documents to prepare."><?= e($v['description']) ?></textarea>
                        <div class="form-text">Tip: start a line with <code>##</code> for a heading and <code>-</code> for a bullet.</div>
                        <div class="form-text d-flex justify-content-between">
                            <span>Optional. Other requirements can be arranged outside the system.</span>
                            <span id="descriptionCount" aria-live="polite"></span>
                        </div>
                        <?php invalid_feedback($errors, 'description'); ?>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>
                            <?= $editing ? 'Save changes' : 'Post position' ?>
                        </button>
                        <a class="btn btn-outline-secondary"
                           href="<?= e(BASE_URL . '/employer/positions.php') ?>">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Character counter for the description; textContent keeps it plain text.
    (function () {
        var field = document.getElementById('description');
        var counter = document.getElementById('descriptionCount');
        function update() {
            counter.textContent = field.value.length + ' / 5000';
        }
        field.addEventListener('input', update);
        update();
    })();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
