<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php'; // e()

/**
 * Shared pagination for every list (Spec §9).
 * Callers run COUNT(*) with the same filters, then LIMIT ? OFFSET ? with bound integers.
 */

/**
 * Read ?page=, clamp it to 1..last page, and return [$page, $offset, $totalPages].
 */
function paginate(int $total, int $perPage = PAGE_SIZE): array
{
    $totalPages = max(1, (int)ceil($total / $perPage));

    $raw = $_GET['page'] ?? 1;
    $page = is_numeric($raw) ? (int)$raw : 1;
    $page = max(1, min($page, $totalPages)); // Out-of-range pages are clamped, never shown empty.

    $offset = ($page - 1) * $perPage;
    return [$page, $offset, $totalPages];
}

/** Print a Bootstrap pagination nav, keeping every other query-string filter. */
function render_pagination(int $page, int $totalPages): void
{
    if ($totalPages <= 1) {
        return;
    }

    // Drop the old page number, then rebuild each link with its own page value.
    $params = $_GET;
    unset($params['page']);
    $script = $_SERVER['PHP_SELF'] ?? '';

    $link = static function (int $p) use ($params, $script): string {
        $query = $params;
        $query['page'] = $p;
        $qs = http_build_query($query);
        // Escape the whole URL because query filters can contain user-supplied text.
        return e($script . ($qs !== '' ? '?' . $qs : ''));
    };

    // Show the first, last, and a two-page window around the current page.
    $pages = [];
    for ($i = 1; $i <= $totalPages; $i++) {
        if ($i === 1 || $i === $totalPages || abs($i - $page) <= 2) {
            $pages[] = $i;
        }
    }

    echo '<nav aria-label="Page navigation"><ul class="pagination pagination-sm justify-content-center flex-wrap mt-3">';

    if ($page > 1) {
        echo '<li class="page-item"><a class="page-link" href="' . $link($page - 1) . '" aria-label="Previous">&laquo;</a></li>';
    } else {
        echo '<li class="page-item disabled"><span class="page-link" aria-hidden="true">&laquo;</span></li>';
    }

    $previous = 0;
    foreach ($pages as $p) {
        // A gap in the visible numbers becomes an ellipsis instead of a long list.
        if ($previous !== 0 && $p - $previous > 1) {
            echo '<li class="page-item disabled"><span class="page-link" aria-hidden="true">&hellip;</span></li>';
        }
        if ($p === $page) {
            echo '<li class="page-item active" aria-current="page"><span class="page-link">' . $p . '</span></li>';
        } else {
            echo '<li class="page-item"><a class="page-link" href="' . $link($p) . '">' . $p . '</a></li>';
        }
        $previous = $p;
    }

    if ($page < $totalPages) {
        echo '<li class="page-item"><a class="page-link" href="' . $link($page + 1) . '" aria-label="Next">&raquo;</a></li>';
    } else {
        echo '<li class="page-item disabled"><span class="page-link" aria-hidden="true">&raquo;</span></li>';
    }

    echo '</ul></nav>';
}
