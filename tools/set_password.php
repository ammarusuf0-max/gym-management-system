<?php
/**
 * Sets or resets an administrator password from the command line.
 * Usage:  php tools/set_password.php admin "NewStrongPassword"
 * Creates the admin account if the username does not exist yet.
 */
require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli' || $argc !== 3) {
    fwrite(STDERR, "Usage: php tools/set_password.php <username> <new-password>\n");
    exit(1);
}
[$script, $username, $password] = $argv;
if (strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters.\n");
    exit(1);
}
$hash = password_hash($password, PASSWORD_DEFAULT);
Database::query(
    'INSERT INTO admin (username, password) VALUES (?, ?) ON DUPLICATE KEY UPDATE password = VALUES(password)',
    [$username, $hash]
);
echo "Password for '$username' has been set.\n";
