<?php
/**
 * Registration. The server is authoritative: every field is checked again here
 * even though the form and register.js also validate in the browser.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';   // session + require_guest()
require_once __DIR__ . '/includes/db.php';     // MySQLi connection
require_once __DIR__ . '/includes/csrf.php';

require_guest(); // A logged-in user does not need another account.

/** Bootstrap's is-invalid class for a field that failed server validation. */
function invalid_class(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' is-invalid' : '';
}

/** Print the Bootstrap feedback block next to a failed field. */
function invalid_feedback(array $errors, string $key): void
{
    if (isset($errors[$key])) {
        // Escaped because the message can mention user-supplied values.
        echo '<div class="invalid-feedback">' . e($errors[$key]) . '</div>';
    }
}

// Sticky values for a re-rendered form. Passwords are deliberately absent here.
$v = [
    'role'         => 'Student',
    'first_name'   => '',
    'last_name'    => '',
    'course'       => '',
    'year_level'   => '',
    'phone'        => '',
    'job_title'    => '',
    'company_name' => '',
    'industry'     => '',
    'location'     => '',
    'website'      => '',
    'email'        => '',
];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    // CSRF first: reject a forged POST before doing any other work.
    csrf_check();

    $v['role'] = (string)($_POST['role'] ?? '');
    if (!in_array($v['role'], ['Student', 'Employer'], true)) {
        $errors['role'] = 'Choose Student or Employer.';
        $v['role'] = 'Student';
    }

    // Rule 11: names, company name and course are stored uppercased (UTF-8 safe).
    $v['first_name'] = upper((string)($_POST['first_name'] ?? ''));
    $v['last_name']  = upper((string)($_POST['last_name'] ?? ''));
    if ($v['first_name'] === '') {
        $errors['first_name'] = 'First name is required.';
    } elseif (mb_strlen($v['first_name'], 'UTF-8') > 50) {
        $errors['first_name'] = 'First name must be 50 characters or fewer.';
    }
    if ($v['last_name'] === '') {
        $errors['last_name'] = 'Last name is required.';
    } elseif (mb_strlen($v['last_name'], 'UTF-8') > 50) {
        $errors['last_name'] = 'Last name must be 50 characters or fewer.';
    }

    if ($v['role'] === 'Student') {
        $v['course'] = upper((string)($_POST['course'] ?? ''));
        if ($v['course'] === '') {
            $errors['course'] = 'Course is required.';
        } elseif (mb_strlen($v['course'], 'UTF-8') > 10) {
            $errors['course'] = 'Use a short abbreviation (10 characters or fewer).';
        }

        $v['year_level'] = (string)($_POST['year_level'] ?? '');
        if (!in_array($v['year_level'], ['1st', '2nd', '3rd', '4th', '5th'], true)) {
            $errors['year_level'] = 'Choose a valid year level.';
            $v['year_level'] = '';
        }
    } else {
        $v['company_name'] = upper((string)($_POST['company_name'] ?? ''));
        if ($v['company_name'] === '') {
            $errors['company_name'] = 'Company name is required.';
        } elseif (mb_strlen($v['company_name'], 'UTF-8') > 100) {
            $errors['company_name'] = 'Company name must be 100 characters or fewer.';
        }

        $v['job_title'] = trim((string)($_POST['job_title'] ?? ''));
        if (mb_strlen($v['job_title'], 'UTF-8') > 80) {
            $errors['job_title'] = 'Job title must be 80 characters or fewer.';
        }
        $v['industry'] = trim((string)($_POST['industry'] ?? ''));
        if (mb_strlen($v['industry'], 'UTF-8') > 60) {
            $errors['industry'] = 'Industry must be 60 characters or fewer.';
        }
        $v['location'] = trim((string)($_POST['location'] ?? ''));
        if (mb_strlen($v['location'], 'UTF-8') > 100) {
            $errors['location'] = 'Location must be 100 characters or fewer.';
        }
        $v['website'] = trim((string)($_POST['website'] ?? ''));
        if (mb_strlen($v['website'], 'UTF-8') > 150) {
            $errors['website'] = 'Website must be 150 characters or fewer.';
        } elseif ($v['website'] !== '') {
            // Only http(s) URLs are allowed; this blocks javascript: and other schemes.
            $scheme = strtolower((string)(parse_url($v['website'], PHP_URL_SCHEME) ?? ''));
            if (!in_array($scheme, ['http', 'https'], true)
                || filter_var($v['website'], FILTER_VALIDATE_URL) === false) {
                $errors['website'] = 'Enter a valid http:// or https:// URL.';
            }
        }
    }

    // Optional phone: digits, spaces, +, -, () and 7–20 characters (Spec §8.9).
    $v['phone'] = trim((string)($_POST['phone'] ?? ''));
    if ($v['phone'] !== '' && preg_match('/^[0-9 +()\-]{7,20}$/', $v['phone']) !== 1) {
        $errors['phone'] = 'Use 7–20 characters: digits, spaces, +, - or parentheses.';
    }

    // Emails are normalised to lowercase so the UNIQUE constraint is consistent.
    $v['email'] = mb_strtolower(trim((string)($_POST['email'] ?? '')), 'UTF-8');
    if ($v['email'] === '' || filter_var($v['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif (mb_strlen($v['email'], 'UTF-8') > 100) {
        $errors['email'] = 'Email must be 100 characters or fewer.';
    }

    // Passwords are never put in $v: they must never be repopulated into HTML.
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');
    if (mb_strlen($password, 'UTF-8') < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if ($errors === []) {
        $mysqli = db();

        // One transaction: never leave an account without its profile row.
        $mysqli->begin_transaction();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT); // Store a hash, never plain text.

            $stmt = $mysqli->prepare('INSERT INTO accounts (email, password_hash, role) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $v['email'], $hash, $v['role']);
            $stmt->execute();
            $accountId = $stmt->insert_id;
            $stmt->close();

            if ($v['role'] === 'Student') {
                $stmt = $mysqli->prepare(
                    'INSERT INTO students (account_id, first_name, last_name, phone, course, year_level)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                // Every value is bound; account_id comes from the INSERT we just made.
                $stmt->bind_param('isssss', $accountId, $v['first_name'], $v['last_name'],
                                  $v['phone'], $v['course'], $v['year_level']);
            } else {
                $stmt = $mysqli->prepare(
                    'INSERT INTO employers (account_id, first_name, last_name, job_title, phone,
                                            company_name, industry, location, website)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                // is_verified is intentionally omitted: its DB default is FALSE and no user
                // input is allowed to set it (Rule 12).
                $stmt->bind_param('issssssss', $accountId, $v['first_name'], $v['last_name'],
                                  $v['job_title'], $v['phone'], $v['company_name'],
                                  $v['industry'], $v['location'], $v['website']);
            }
            $stmt->execute();
            $stmt->close();

            $mysqli->commit();
            flash_set('success', 'Registration successful. Please log in.');
            redirect('login.php');
        } catch (mysqli_sql_exception $e) {
            $mysqli->rollback(); // Undo the account insert if the profile insert failed.
            if ($e->getCode() === 1062) {
                // The UNIQUE(email) constraint is the authoritative duplicate check.
                $errors['email'] = 'That email is already registered';
            } else {
                error_log('Registration failed: ' . $e->getMessage()); // Never print raw SQL.
                $errors['general'] = 'Registration could not be completed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Create your account';
$extraScripts = ['assets/js/register.js']; // Loaded after app.js, so apiFetch is available.
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9 col-xl-8">
        <div class="card shadow-sm">
            <div class="card-body p-4 p-lg-5">
                <div class="text-center mb-4">
                    <h1 class="h3 mb-1">Create your account</h1>
                    <p class="text-secondary small mb-0">Join InternTrack in a few steps.</p>
                </div>

                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger" role="alert"><?= e($errors['general']) ?></div>
                <?php endif; ?>

                <!-- novalidate lets the server produce the feedback messages; HTML rules still help conforming browsers. -->
                <form method="post" action="<?= e(BASE_URL . '/register.php') ?>" novalidate>
                    <?php csrf_field(); ?>

                    <div class="mb-4">
                        <span class="form-label fw-semibold d-block mb-2">I am a</span>
                        <div class="btn-group d-flex" role="group" aria-label="Account type">
                            <input type="radio" class="btn-check" name="role" id="roleStudent" value="Student"
                                   autocomplete="off" <?= $v['role'] === 'Student' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary flex-fill" for="roleStudent">Student</label>
                            <input type="radio" class="btn-check" name="role" id="roleEmployer" value="Employer"
                                   autocomplete="off" <?= $v['role'] === 'Employer' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary flex-fill" for="roleEmployer">Employer</label>
                        </div>
                        <?php invalid_feedback($errors, 'role'); ?>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First name *</label>
                            <input type="text" class="form-control<?= invalid_class($errors, 'first_name') ?>"
                                   id="first_name" name="first_name" maxlength="50" required
                                   data-uppercase value="<?= e($v['first_name']) ?>">
                            <?php invalid_feedback($errors, 'first_name'); ?>
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last name *</label>
                            <input type="text" class="form-control<?= invalid_class($errors, 'last_name') ?>"
                                   id="last_name" name="last_name" maxlength="50" required
                                   data-uppercase value="<?= e($v['last_name']) ?>">
                            <?php invalid_feedback($errors, 'last_name'); ?>
                        </div>
                    </div>

                    <!-- studentFields and employerFields are toggled by register.js. Disabled inputs are not submitted. -->
                    <fieldset id="studentFields" class="mt-3" <?= $v['role'] === 'Employer' ? 'disabled' : '' ?>>
                        <legend class="form-label fw-semibold fs-6">Student details</legend>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="course" class="form-label">Course *</label>
                                <input type="text" class="form-control<?= invalid_class($errors, 'course') ?>"
                                       id="course" name="course" maxlength="10" required
                                       data-uppercase value="<?= e($v['course']) ?>"
                                       aria-describedby="courseHint">
                                <div id="courseHint" class="form-text">Use the abbreviation, e.g., BSIT</div>
                                <?php invalid_feedback($errors, 'course'); ?>
                            </div>
                            <div class="col-md-6">
                                <label for="year_level" class="form-label">Year level *</label>
                                <select class="form-select<?= invalid_class($errors, 'year_level') ?>"
                                        id="year_level" name="year_level" required>
                                    <option value="">Choose…</option>
                                    <?php foreach (['1st', '2nd', '3rd', '4th', '5th'] as $year): ?>
                                        <option value="<?= e($year) ?>" <?= $v['year_level'] === $year ? 'selected' : '' ?>>
                                            <?= e($year) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php invalid_feedback($errors, 'year_level'); ?>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset id="employerFields" class="mt-3" <?= $v['role'] === 'Student' ? 'disabled' : '' ?>>
                        <legend class="form-label fw-semibold fs-6">Employer details</legend>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="company_name" class="form-label">Company name *</label>
                                <input type="text" class="form-control<?= invalid_class($errors, 'company_name') ?>"
                                       id="company_name" name="company_name" maxlength="100" required
                                       data-uppercase value="<?= e($v['company_name']) ?>">
                                <?php invalid_feedback($errors, 'company_name'); ?>
                            </div>
                            <div class="col-md-6">
                                <label for="job_title" class="form-label">Job title</label>
                                <input type="text" class="form-control<?= invalid_class($errors, 'job_title') ?>"
                                       id="job_title" name="job_title" maxlength="80"
                                       value="<?= e($v['job_title']) ?>">
                                <?php invalid_feedback($errors, 'job_title'); ?>
                            </div>
                            <div class="col-md-6">
                                <label for="industry" class="form-label">Industry</label>
                                <input type="text" class="form-control<?= invalid_class($errors, 'industry') ?>"
                                       id="industry" name="industry" maxlength="60"
                                       value="<?= e($v['industry']) ?>">
                                <?php invalid_feedback($errors, 'industry'); ?>
                            </div>
                            <div class="col-md-6">
                                <label for="location" class="form-label">Location</label>
                                <input type="text" class="form-control<?= invalid_class($errors, 'location') ?>"
                                       id="location" name="location" maxlength="100"
                                       value="<?= e($v['location']) ?>">
                                <?php invalid_feedback($errors, 'location'); ?>
                            </div>
                            <div class="col-12">
                                <label for="website" class="form-label">Website</label>
                                <input type="url" class="form-control<?= invalid_class($errors, 'website') ?>"
                                       id="website" name="website" maxlength="150" placeholder="https://example.com"
                                       value="<?= e($v['website']) ?>">
                                <?php invalid_feedback($errors, 'website'); ?>
                            </div>
                        </div>
                    </fieldset>

                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone (optional)</label>
                            <input type="tel" class="form-control<?= invalid_class($errors, 'phone') ?>"
                                   id="phone" name="phone" maxlength="20" value="<?= e($v['phone']) ?>">
                            <?php invalid_feedback($errors, 'phone'); ?>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control<?= invalid_class($errors, 'email') ?>"
                                   id="email" name="email" maxlength="100" required autocomplete="email"
                                   value="<?= e($v['email']) ?>" aria-describedby="emailStatus"
                                   data-check-url="<?= e(BASE_URL . '/api/check_email.php') ?>">
                            <!-- register.js fills this with textContent; it is advisory only. -->
                            <div id="emailStatus" class="form-text" aria-live="polite"></div>
                            <?php invalid_feedback($errors, 'email'); ?>
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password *</label>
                            <div class="input-group">
                                <input type="password" class="form-control<?= invalid_class($errors, 'password') ?>"
                                       id="password" name="password" minlength="8" required
                                       autocomplete="new-password">
                                <button class="btn btn-outline-secondary" type="button"
                                        data-password-toggle="password" aria-label="Show password"
                                        aria-pressed="false">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <?php invalid_feedback($errors, 'password'); ?>
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label">Confirm password *</label>
                            <div class="input-group">
                                <input type="password"
                                       class="form-control<?= invalid_class($errors, 'confirm_password') ?>"
                                       id="confirm_password" name="confirm_password" minlength="8" required
                                       autocomplete="new-password">
                                <button class="btn btn-outline-secondary" type="button"
                                        data-password-toggle="confirm_password" aria-label="Show password"
                                        aria-pressed="false">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <?php invalid_feedback($errors, 'confirm_password'); ?>
                        </div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">Create account</button>
                    </div>
                </form>

                <p class="text-center text-secondary small mt-3 mb-0">
                    Already have an account? <a href="<?= e(BASE_URL . '/login.php') ?>">Log in</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
