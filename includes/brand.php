<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

// One partial for the whole brand: pages include this instead of referencing the SVG directly.
// Only the height is set, so the browser keeps the artwork's original aspect ratio.
echo '<img src="' . e(BASE_URL . '/assets/img/logo-lockup.svg') . '" alt="InternTrack" height="36">';
