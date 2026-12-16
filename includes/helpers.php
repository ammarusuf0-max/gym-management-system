<?php
/** Small helpers shared by every page: escaping, flash messages and validation. */

require_once __DIR__ . '/../config/database.php';

/**
 * If MySQL is stopped or unreachable, show a clear message instead of a PHP error
 * (SRS UC001 exception: "System unable to connect to database").
 */
if (PHP_SAPI !== 'cli') {
    set_exception_handler(function (Throwable $ex) {
        error_log('Gym Management System: ' . $ex->getMessage());
        $dbProblem = $ex instanceof PDOException;
        http_response_code($dbProblem ? 503 : 500);
        $msg = $dbProblem
            ? 'The database is not available. Check that MySQL is running in the XAMPP Control Panel, then reload this page.'
            : 'Something went wrong. Please go back and try again.';
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Service unavailable</title>'
           . '<link rel="stylesheet" href="assets/css/bootstrap.min.css"></head><body class="p-5">'
           . '<div class="alert alert-danger" role="alert">' . htmlspecialchars($msg) . '</div>'
           . '<a href="index.php">Back to login</a></body></html>';
    });
}

/** Escapes text before it is printed into HTML (prevents script injection). */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Stores a one-time message that is shown on the next page load. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Returns true when $value is a real calendar date in YYYY-MM-DD format. */
function valid_date(string $value): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

function not_future(string $value): bool
{
    return $value <= date('Y-m-d');
}

function money($amount): string
{
    return 'PKR ' . number_format((float)$amount, 0);
}

/** Removes spaces and dashes from a phone number so only digits are stored. */
function normalise_phone(string $phone): string
{
    return preg_replace('/[\s-]+/', '', trim($phone));
}
