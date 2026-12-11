<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php'; // e()

// Pages may add page-specific scripts by setting $extraScripts before including this file.
// Script URLs and the year below are escaped before printing (output is never trusted).
$extraScripts = $extraScripts ?? [];
?>
</main>

<footer class="site-footer border-top bg-white py-4 mt-5">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="text-secondary small">&copy; <?= e(date('Y')) ?> InternTrack · PUP CCIS · COMP 016 · COMP 018</span>
        <span class="text-secondary small">Internship &amp; OJT Application Tracker</span>
    </div>
</footer>

<!-- Bootstrap's bundle supplies the dropdown and modal JavaScript used across the app. -->
<script src="<?= e(BASE_URL . '/assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<!-- ?v=2 busts browsers that cached app.js before the password toggles moved here. -->
<script src="<?= e(BASE_URL . '/assets/js/app.js?v=2') ?>"></script>
<?php
if (is_array($extraScripts)) {
    foreach ($extraScripts as $script) {
        // Escape even though pages control this list; no raw value is ever printed.
        echo '<script src="' . e(BASE_URL . '/' . ltrim((string)$script, '/')) . '"></script>';
    }
}
?>
</body>
</html>
