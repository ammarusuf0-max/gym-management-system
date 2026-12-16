<?php
/** Login Page (UC001 / FR001). */
require_once __DIR__ . '/controllers/AuthController.php';

AuthController::start();
if (!empty($_SESSION['admin_id'])) {
    redirect('dashboard.php');
}

$error = null;
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    try {
        $error = AuthController::login($username, $_POST['password'] ?? '');
    } catch (PDOException $ex) {
        $error = 'The database is not available. Check that MySQL is running and try again.';
    }
    if ($error === null) {
        redirect('dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login | Gym Management System</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrap">
    <div class="card p-4">
        <h1 class="h4 mb-1 text-center">Gym Management System</h1>
        <p class="text-center text-muted mb-4">Administrator login</p>
        <?php if (isset($_GET['expired'])): ?>
            <div class="alert alert-warning" role="alert">Your session expired. Please log in again.</div>
        <?php endif; ?>
        <?php if (isset($_GET['logged_out'])): ?>
            <div class="alert alert-success" role="alert">You have logged out.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" action="index.php" novalidate>
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text" class="form-control" id="username" name="username"
                       value="<?= e($username) ?>" required autofocus maxlength="50">
            </div>
            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Log in</button>
        </form>
    </div>
</div>
</body>
</html>
