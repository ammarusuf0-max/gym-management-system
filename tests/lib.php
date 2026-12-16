<?php
/**
 * Shared helpers for the test scripts. Each script creates its own throw-away
 * database, starts PHP's built-in web server against it and talks to the
 * application over real HTTP, exactly as a browser would.
 */

define('APP_ROOT', realpath(__DIR__ . '/..'));
require_once APP_ROOT . '/config/database.php';

function db_settings(): array
{
    return Database::settings();
}

/** Connects to the MySQL server without selecting a database. */
function server_pdo(): PDO
{
    $s = db_settings();
    $pdo = new PDO("mysql:host={$s['host']};port={$s['port']};charset=utf8mb4", $s['user'], $s['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdo->exec("SET time_zone = '+05:00'");
    return $pdo;
}

/** Drops and recreates a database, then loads schema.sql into it. */
function fresh_database(string $name): PDO
{
    $pdo = server_pdo();
    $pdo->exec("DROP DATABASE IF EXISTS `$name`");
    $pdo->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
    $pdo->exec("USE `$name`");
    $pdo->exec(file_get_contents(APP_ROOT . '/database/schema.sql'));
    return $pdo;
}

function drop_database(string $name): void
{
    server_pdo()->exec("DROP DATABASE IF EXISTS `$name`");
}

/** Starts `php -S` on a free port with the application pointed at $dbName. */
function start_app(string $dbName): array
{
    $sock = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int)substr(strrchr(stream_socket_get_name($sock, false), ':'), 1);
    fclose($sock);

    $env = array_merge(getenv(), ['GYM_DB_NAME' => $dbName]);
    $null = stripos(PHP_OS, 'WIN') === 0 ? 'NUL' : '/dev/null';
    $proc = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', APP_ROOT],
        [0 => ['pipe', 'r'], 1 => ['file', $null, 'w'], 2 => ['file', $null, 'w']], $pipes, APP_ROOT, $env);

    $base = "http://127.0.0.1:$port";
    for ($i = 0; $i < 50; $i++) {   // wait up to 5 seconds for the server
        usleep(100000);
        if (@fsockopen('127.0.0.1', $port)) {
            break;
        }
    }
    return ['proc' => $proc, 'base' => $base, 'cookies' => tempnam(sys_get_temp_dir(), 'gms')];
}

function stop_app(array $app): void
{
    proc_terminate($app['proc']);
    proc_close($app['proc']);
    @unlink($app['cookies']);
}

/** Sends one HTTP request. Returns [status code, redirect location, body, milliseconds]. */
function http(array $app, string $path, ?array $post = null): array
{
    $ch = curl_init($app['base'] . '/' . ltrim($path, '/'));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR      => $app['cookies'],
        CURLOPT_COOKIEFILE     => $app['cookies'],
        CURLOPT_TIMEOUT        => 15,
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $start = hrtime(true);
    $body = curl_exec($ch);
    $ms = (hrtime(true) - $start) / 1e6;
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $location = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);
    return [$code, basename(parse_url($location, PHP_URL_PATH) ?? ''), (string)$body, $ms];
}

function login(array $app, string $user = 'admin', string $pass = 'Admin@123'): int
{
    return http($app, 'index.php', ['username' => $user, 'password' => $pass])[0];
}

function environment(PDO $pdo): array
{
    return [
        'php'      => PHP_VERSION,
        'database' => $pdo->query('SELECT VERSION()')->fetchColumn(),
        'os'       => php_uname('s') . ' ' . php_uname('r'),
        'utc'      => gmdate('Y-m-d\TH:i:s\Z'),
    ];
}

function source_hash(): string
{
    $files = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_ROOT, FilesystemIterator::SKIP_DOTS)) as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen(APP_ROOT) + 1));
        if (preg_match('#^(controllers|includes|config|database)/|^[a-z]+\.php$#', $rel)) {
            $files[$rel] = hash_file('sha256', $f->getPathname());
        }
    }
    ksort($files);
    return hash('sha256', json_encode($files));
}

function percentile(array $values, float $p): float
{
    sort($values);
    $rank = (int)ceil($p * count($values));   // nearest-rank method
    return $values[max(0, $rank - 1)];
}

function median(array $values): float
{
    sort($values);
    $n = count($values);
    return $n % 2 ? $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
}
