<?php
require_once __DIR__ . '/helpers.php'; // upper()

/**
 * Field rules shared by registration and profile editing.
 * Each function returns the cleaned value and adds a friendly message to $errors
 * (passed by reference so several fields can be reported at once).
 */

/** Required text stored uppercase: names, company name and course (Rule 11). */
function validate_upper_required(array $post, string $key, string $label, array &$errors, int $max): string
{
    $value = upper((string)($post[$key] ?? '')); // trim + mb_strtoupper, so Ñ survives.
    if ($value === '') {
        $errors[$key] = $label . ' is required.';
    } elseif (mb_strlen($value, 'UTF-8') > $max) {
        $errors[$key] = $label . ' must be ' . $max . ' characters or fewer.';
    }
    return $value;
}

/** Optional free text, trimmed and length-checked (job title, industry, location). */
function validate_optional_text(array $post, string $key, string $label, array &$errors, int $max): string
{
    $value = trim((string)($post[$key] ?? ''));
    if (mb_strlen($value, 'UTF-8') > $max) {
        $errors[$key] = $label . ' must be ' . $max . ' characters or fewer.';
    }
    return $value;
}

/** Year level must be one of the ENUM values; bad input becomes empty and is rejected. */
function validate_year_level(array $post, array &$errors): string
{
    $value = (string)($post['year_level'] ?? '');
    if (!in_array($value, ['1st', '2nd', '3rd', '4th', '5th'], true)) {
        $errors['year_level'] = 'Choose a valid year level.';
        return '';
    }
    return $value;
}

/** Optional phone: digits, spaces, +, -, () and 7–20 characters (Spec §8.9). */
function validate_phone(array $post, array &$errors): string
{
    $value = trim((string)($post['phone'] ?? ''));
    if ($value !== '' && preg_match('/^[0-9 +()\-]{7,20}$/', $value) !== 1) {
        $errors['phone'] = 'Use 7–20 characters: digits, spaces, +, - or parentheses.';
    }
    return $value;
}

/** Optional website: only http(s) is accepted, which blocks javascript: URLs. */
function validate_website(array $post, array &$errors): string
{
    $value = trim((string)($post['website'] ?? ''));
    if ($value === '') {
        return $value;
    }
    if (mb_strlen($value, 'UTF-8') > 150) {
        $errors['website'] = 'Website must be 150 characters or fewer.';
        return $value;
    }
    $scheme = strtolower((string)(parse_url($value, PHP_URL_SCHEME) ?? ''));
    if (!in_array($scheme, ['http', 'https'], true) || filter_var($value, FILTER_VALIDATE_URL) === false) {
        $errors['website'] = 'Enter a valid http:// or https:// URL.';
    }
    return $value;
}

/** Email is trimmed and lowercased so the UNIQUE(email) constraint stays consistent. */
function validate_email(array $post, array &$errors): string
{
    $value = mb_strtolower(trim((string)($post['email'] ?? '')), 'UTF-8');
    if ($value === '' || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif (mb_strlen($value, 'UTF-8') > 100) {
        $errors['email'] = 'Email must be 100 characters or fewer.';
    }
    return $value;
}

/** Bootstrap's is-invalid class for a field that failed validation. */
function invalid_class(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' is-invalid' : '';
}

/** Print the Bootstrap feedback block beside a failed field. */
function invalid_feedback(array $errors, string $key): void
{
    if (isset($errors[$key])) {
        // The message can mention user input, so escape it before printing.
        echo '<div class="invalid-feedback">' . e($errors[$key]) . '</div>';
    }
}
