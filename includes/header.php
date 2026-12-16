<?php
/** Shared page header with the top navigation menu (SDD Section 3.1). Expects $pageTitle and $activePage. */
$navItems = [
    'dashboard'  => ['Dashboard', 'dashboard.php'],
    'members'    => ['Members', 'members.php'],
    'plans'      => ['Membership Plans', 'plans.php'],
    'attendance' => ['Attendance', 'attendance.php'],
    'payments'   => ['Payments', 'payments.php'],
];
$flashMessage = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Gym Management System</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark gms-nav">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-semibold" href="dashboard.php">Gym Management System</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <?php foreach ($navItems as $key => [$label, $url]): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $activePage === $key ? ' active' : '' ?>"
                           <?= $activePage === $key ? 'aria-current="page"' : '' ?> href="<?= $url ?>"><?= $label ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <span class="navbar-text me-3 small">Signed in as <?= e($_SESSION['admin_name'] ?? '') ?></span>
            <a class="btn btn-outline-light btn-sm" href="logout.php">Log out</a>
        </div>
    </div>
</nav>
<main class="container-fluid px-4 py-4">
    <h1 class="h3 mb-3"><?= e($pageTitle) ?></h1>
    <?php if ($flashMessage): ?>
        <div class="alert alert-<?= e($flashMessage['type']) ?>" role="alert"><?= e($flashMessage['message']) ?></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <strong>Please correct the following:</strong>
            <ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>
