<?php
/** Sign in with email + password. Any failure gives the same generic message. */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';

require_guest(); // Logged-in users go straight to their landing page.

$error = '';
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check(); // Login is a state-changing POST too.

    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')), 'UTF-8');
    $password = (string)($_POST['password'] ?? '');

    try {
        // One prepared query gets the account and the name to display after login.
        $stmt = db()->prepare(
            'SELECT a.account_id, a.password_hash, a.role,
                    COALESCE(s.first_name, e.first_name) AS first_name,
                    COALESCE(s.last_name, e.last_name) AS last_name
             FROM accounts a
             LEFT JOIN students  s ON s.account_id = a.account_id
             LEFT JOIN employers e ON e.account_id = a.account_id
             WHERE a.email = ? LIMIT 1'
        );
        $stmt->bind_param('s', $email); // Email is bound, not concatenated into SQL.
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Unknown email and wrong password take the same branch and show the same text,
        // so the page never reveals which part failed.
        if (!$account || !password_verify($password, (string)$account['password_hash'])) {
            $error = 'Invalid credentials';
        } else {
            // Keep stored hashes current if PHP's default algorithm/cost changes.
            if (password_needs_rehash((string)$account['password_hash'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $update = db()->prepare('UPDATE accounts SET password_hash = ? WHERE account_id = ?');
                $update->bind_param('si', $newHash, $account['account_id']); // Both values bound.
                $update->execute();
                $update->close();
            }

            // A new session id prevents an attacker from reusing a pre-login id.
            session_regenerate_id(true);
            $_SESSION['account_id'] = (int)$account['account_id'];
            $_SESSION['role'] = $account['role'];
            $_SESSION['display_name'] = trim((string)$account['first_name'] . ' ' . (string)$account['last_name']);

            flash_set('success', 'Welcome back!');
            redirect(home_path());
        }
    } catch (mysqli_sql_exception $e) {
        error_log('Login query failed: ' . $e->getMessage()); // Raw SQL never reaches the user.
        $error = 'Sign in is temporarily unavailable. Please try again later.';
    }
}

$pageTitle = 'Log in';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4 p-lg-5">
                <div class="text-center mb-4">
                    <h1 class="h3 mb-1">Welcome back</h1>
                    <p class="text-secondary small mb-0">Log in to track your applications.</p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= e(BASE_URL . '/login.php') ?>" novalidate>
                    <?php csrf_field(); ?>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email *</label>
                        <input type="email" class="form-control" id="email" name="email" required
                               autocomplete="email" value="<?= e($email) ?>">
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Password *</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password" name="password" required
                                   autocomplete="current-password">
                            <button class="btn btn-outline-secondary" type="button"
                                    data-password-toggle="password" aria-label="Show password"
                                    aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">Log in</button>
                    </div>
                </form>

                <p class="text-center text-secondary small mt-3 mb-0">
                    No account yet? <a href="<?= e(BASE_URL . '/register.php') ?>">Register</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
