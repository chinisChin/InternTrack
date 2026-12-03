<?php
require_once __DIR__ . '/helpers.php'; // e()

/**
 * The status flow is enforced in PHP only (Spec rule 4).
 * Accepted, Rejected and Withdrawn are final: they have no entry here.
 */
const TRANSITIONS = [
    'Applied'        => ['Interview/Exam', 'Accepted', 'Rejected'],
    'Interview/Exam' => ['Accepted', 'Rejected'],
];

/** Valid next statuses for a current status; empty means "final". */
function allowed_next_statuses(string $current): array
{
    return TRANSITIONS[$current] ?? [];
}

/** Return a styled, escaped badge span for any of the five statuses. */
function status_badge(string $status): string
{
    $styles = [
        'Applied'        => ['status-applied',   'Applied'],
        'Interview/Exam' => ['status-interview',  'Interview/Exam'],
        'Accepted'       => ['status-accepted',   'Accepted'],
        'Rejected'       => ['status-rejected',   'Rejected'],
        'Withdrawn'      => ['status-withdrawn',  'Withdrawn'],
    ];

    // Fall back to a neutral badge and the raw value if an unexpected status appears.
    [$class, $label] = $styles[$status] ?? ['status-withdrawn', $status];

    return '<span class="badge status-badge ' . e($class) . '">' . e($label) . '</span>';
}
