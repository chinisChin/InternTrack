<?php
/** Edit your own profile. The account id always comes from the session, never the URL. */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';        // session, require_login()
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/validation.php';  // shared field rules + feedback helpers

require_login();

$accountId = (int)$_SESSION['account_id']; // Ownership filter for every query on this page.
$role = $_SESSION['role'] ?? '';

// Read only the logged-in account's own profile row.
if ($role === 'Student') {
    $stmt = db()->prepare(
        'SELECT a.account_id, a.email, s.first_name, s.last_name, s.phone, s.course, s.year_level
         FROM accounts a JOIN students s ON s.account_id = a.account_id
         WHERE a.account_id = ? LIMIT 1'
    );
} elseif ($role === 'Employer') {
    $stmt = db()->prepare(
        'SELECT a.account_id, a.email, e.first_name, e.last_name, e.job_title, e.phone,
                e.company_name, e.industry, e.location, e.website, e.is_verified
         FROM accounts a JOIN employers e ON e.account_id = a.account_id
         WHERE a.account_id = ? LIMIT 1'
    );
} else {
    abort(403, 'Unknown account role.');
}
$stmt->bind_param('i', $accountId); // Session id is bound as an integer.
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$profile) {
    abort(404, 'Your profile could not be found.');
}

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check(); // Profile changes are state-changing, so they need the token.

    // The same rules registration uses, applied to this account's own fields.
    $values = [
        'first_name' => validate_upper_required($_POST, 'first_name', 'First name', $errors, 50),
        'last_name'  => validate_upper_required($_POST, 'last_name',  'Last name',  $errors, 50),
        'phone'      => validate_phone($_POST, $errors),
    ];

    if ($role === 'Student') {
        $values['course']     = validate_upper_required($_POST, 'course', 'Course', $errors, 10);
        $values['year_level'] = validate_year_level($_POST, $errors);
    } else {
        $values['job_title']    = validate_optional_text($_POST, 'job_title', 'Job title', $errors, 80);
        $values['company_name'] = validate_upper_required($_POST, 'company_name', 'Company name', $errors, 100);
        $values['industry']     = validate_optional_text($_POST, 'industry', 'Industry', $errors, 60);
        $values['location']     = validate_optional_text($_POST, 'location', 'Location', $errors, 100);
        $values['website']      = validate_website($_POST, $errors);
        // No value from the form is ever assigned to is_verified: it is seed-only (Rule 12).
    }

    if ($errors === []) {
        try {
            if ($role === 'Student') {
                $update = db()->prepare(
                    'UPDATE students SET first_name = ?, last_name = ?, phone = ?, course = ?, year_level = ?
                     WHERE account_id = ?'
                );
                $update->bind_param('sssssi', $values['first_name'], $values['last_name'], $values['phone'],
                                    $values['course'], $values['year_level'], $accountId);
            } else {
                $update = db()->prepare(
                    'UPDATE employers SET first_name = ?, last_name = ?, job_title = ?, phone = ?,
                                          company_name = ?, industry = ?, location = ?, website = ?
                     WHERE account_id = ?'
                );
                // is_verified is deliberately absent from this UPDATE.
                $update->bind_param('ssssssssi', $values['first_name'], $values['last_name'],
                                    $values['job_title'], $values['phone'], $values['company_name'],
                                    $values['industry'], $values['location'], $values['website'], $accountId);
            }
            $update->execute();
            $update->close();

            // Keep the navbar and dashboard greeting in step with the new name.
            $_SESSION['display_name'] = trim($values['first_name'] . ' ' . $values['last_name']);

            flash_set('success', 'Profile updated.');
            redirect('profile.php'); // Post/Redirect/Get: refreshing cannot resubmit the form.
        } catch (mysqli_sql_exception $e) {
            error_log('Profile update failed: ' . $e->getMessage()); // No raw SQL to the user.
            $errors['general'] = 'Your profile could not be saved. Please try again.';
        }
    }

    // Sticky values on error: only from this request, never from a later page load.
    $profile = array_merge($profile, $values);
}

$pageTitle = 'My profile';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9 col-xl-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h1 class="h5 mb-0"><i class="bi bi-person-gear me-2" aria-hidden="true"></i>My profile</h1>
            </div>
            <div class="card-body p-4">
                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger" role="alert"><?= e($errors['general']) ?></div>
                <?php endif; ?>

                <!-- Email and verification are read-only: no form field writes either one. -->
                <div class="row g-3 mb-4">
                    <div class="col-md-7">
                        <label for="email_readonly" class="form-label">Email</label>
                        <input type="text" id="email_readonly" class="form-control" readonly
                               value="<?= e($profile['email'] ?? '') ?>" aria-describedby="emailReadonlyHint">
                        <div id="emailReadonlyHint" class="form-text">Your email cannot be changed here.</div>
                    </div>
                    <?php if ($role === 'Employer'): ?>
                        <div class="col-md-5">
                            <span class="form-label d-block">Verification</span>
                            <div class="mt-1">
                                <?php if (!empty($profile['is_verified'])): ?>
                                    <span class="badge badge-verified">
                                        <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Verified Employer
                                    </span>
                                <?php else: ?>
                                    <span class="text-secondary small">Not verified</span>
                                <?php endif; ?>
                            </div>
                            <div class="form-text">Verification is set by the system, not by you.</div>
                        </div>
                    <?php endif; ?>
                </div>

                <hr class="my-4">

                <form method="post" action="<?= e(BASE_URL . '/profile.php') ?>" novalidate>
                    <?php csrf_field(); ?>

                    <h2 class="h6 text-uppercase text-secondary mb-3">Personal details</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First name *</label>
                            <input type="text" class="form-control<?= invalid_class($errors, 'first_name') ?>"
                                   id="first_name" name="first_name" maxlength="50" required
                                   value="<?= e($profile['first_name'] ?? '') ?>">
                            <?php invalid_feedback($errors, 'first_name'); ?>
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last name *</label>
                            <input type="text" class="form-control<?= invalid_class($errors, 'last_name') ?>"
                                   id="last_name" name="last_name" maxlength="50" required
                                   value="<?= e($profile['last_name'] ?? '') ?>">
                            <?php invalid_feedback($errors, 'last_name'); ?>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone (optional)</label>
                            <input type="tel" class="form-control<?= invalid_class($errors, 'phone') ?>"
                                   id="phone" name="phone" maxlength="20"
                                   value="<?= e($profile['phone'] ?? '') ?>">
                            <?php invalid_feedback($errors, 'phone'); ?>
                        </div>

                        <?php if ($role === 'Student'): ?>
                            <div class="col-md-6">
                                <label for="course" class="form-label">Course *</label>
                                <input type="text" class="form-control<?= invalid_class($errors, 'course') ?>"
                                       id="course" name="course" maxlength="10" required
                                       value="<?= e($profile['course'] ?? '') ?>" aria-describedby="courseHint">
                                <div id="courseHint" class="form-text">Use the abbreviation, e.g., BSIT</div>
                                <?php invalid_feedback($errors, 'course'); ?>
                            </div>
                            <div class="col-md-6">
                                <label for="year_level" class="form-label">Year level *</label>
                                <select class="form-select<?= invalid_class($errors, 'year_level') ?>"
                                        id="year_level" name="year_level" required>
                                    <option value="">Choose…</option>
                                    <?php foreach (['1st', '2nd', '3rd', '4th', '5th'] as $year): ?>
                                        <option value="<?= e($year) ?>" <?= ($profile['year_level'] ?? '') === $year ? 'selected' : '' ?>>
                                            <?= e($year) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php invalid_feedback($errors, 'year_level'); ?>
                            </div>
                        <?php else: ?>
                            <div class="col-md-6">
                                <label for="job_title" class="form-label">Job title</label>
                                <input type="text" class="form-control<?= invalid_class($errors, 'job_title') ?>"
                                       id="job_title" name="job_title" maxlength="80"
                                       value="<?= e($profile['job_title'] ?? '') ?>">
                                <?php invalid_feedback($errors, 'job_title'); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($role === 'Employer'): ?>
                        <h2 class="h6 text-uppercase text-secondary mt-4 mb-3">Company details</h2>
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="company_name" class="form-label">Company name *</label>
                                <input type="text" class="form-control<?= invalid_class($errors, 'company_name') ?>"
                                       id="company_name" name="company_name" maxlength="100" required
                                       value="<?= e($profile['company_name'] ?? '') ?>">
                                <?php invalid_feedback($errors, 'company_name'); ?>
                            </div>
                            <div class="col-md-4">
                                <label for="industry" class="form-label">Industry</label>
                                <input type="text" class="form-control<?= invalid_class($errors, 'industry') ?>"
                                       id="industry" name="industry" maxlength="60"
                                       value="<?= e($profile['industry'] ?? '') ?>">
                                <?php invalid_feedback($errors, 'industry'); ?>
                            </div>
                            <div class="col-md-6">
                                <label for="location" class="form-label">Location</label>
                                <input type="text" class="form-control<?= invalid_class($errors, 'location') ?>"
                                       id="location" name="location" maxlength="100"
                                       value="<?= e($profile['location'] ?? '') ?>">
                                <?php invalid_feedback($errors, 'location'); ?>
                            </div>
                            <div class="col-md-6">
                                <label for="website" class="form-label">Website</label>
                                <input type="url" class="form-control<?= invalid_class($errors, 'website') ?>"
                                       id="website" name="website" maxlength="150" placeholder="https://example.com"
                                       value="<?= e($profile['website'] ?? '') ?>">
                                <?php invalid_feedback($errors, 'website'); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Save changes
                        </button>
                        <a class="btn btn-outline-secondary" href="<?= e(BASE_URL . '/dashboard.php') ?>">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
