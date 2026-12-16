<?php
/** AuthController: login(), logout(), checkSession() as listed in SDD Section 1.2. */

require_once __DIR__ . '/../includes/helpers.php';

class AuthController
{
    /** Minutes of inactivity after which the admin must log in again. */
    const SESSION_TIMEOUT_MINUTES = 30;

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
        }
    }

    /** Returns null on success or an error message for the login form. */
    public static function login(string $username, string $password): ?string
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return 'Enter both username and password.';
        }
        $admin = Database::query(
            'SELECT admin_id, username, password FROM admin WHERE username = ?',
            [$username]
        )->fetch();

        if (!$admin || !password_verify($password, $admin['password'])) {
            return 'Invalid username or password.';
        }
        session_regenerate_id(true);   // new session id after login
        $_SESSION['admin_id'] = (int)$admin['admin_id'];
        $_SESSION['admin_name'] = $admin['username'];
        $_SESSION['last_seen'] = time();
        return null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    /** Called at the top of every protected page. Sends visitors without a valid session to the login page. */
    public static function checkSession(): void
    {
        self::start();
        $expired = isset($_SESSION['last_seen'])
            && (time() - $_SESSION['last_seen']) > self::SESSION_TIMEOUT_MINUTES * 60;

        if (empty($_SESSION['admin_id']) || $expired) {
            $_SESSION = [];
            redirect('index.php' . ($expired ? '?expired=1' : ''));
        }
        $_SESSION['last_seen'] = time();
    }
}
