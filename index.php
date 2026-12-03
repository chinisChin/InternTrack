<?php
/** Entry point: send each visitor to the right place. */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

redirect('login.php');
