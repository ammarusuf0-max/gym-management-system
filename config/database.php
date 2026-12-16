<?php
/**
 * Database class: the single shared connection file described in the SDD.
 * Settings can be overridden with environment variables, which the test
 * scripts use to point the application at a separate test database.
 * Defaults match a standard XAMPP installation (user root, empty password).
 */

date_default_timezone_set('Asia/Karachi');

class Database
{
    private static ?PDO $connection = null;

    public static function settings(): array
    {
        return [
            'host' => getenv('GYM_DB_HOST') ?: '127.0.0.1',
            'port' => getenv('GYM_DB_PORT') ?: '3306',
            'name' => getenv('GYM_DB_NAME') ?: 'gym_db',
            'user' => getenv('GYM_DB_USER') ?: 'root',
            'pass' => getenv('GYM_DB_PASS') !== false ? getenv('GYM_DB_PASS') : '',
        ];
    }

    /** Opens the connection once per request and returns it. */
    public static function connect(): PDO
    {
        if (self::$connection === null) {
            $s = self::settings();
            $dsn = "mysql:host={$s['host']};port={$s['port']};dbname={$s['name']};charset=utf8mb4";
            self::$connection = new PDO($dsn, $s['user'], $s['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Keep MySQL dates (CURDATE) in the same time zone as PHP (Pakistan Standard Time).
            self::$connection->exec("SET time_zone = '+05:00'");
        }
        return self::$connection;
    }

    /** Runs a prepared statement with bound values and returns it. */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::connect()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function close(): void
    {
        self::$connection = null;
    }
}
