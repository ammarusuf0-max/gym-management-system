<?php
require_once __DIR__ . '/controllers/AuthController.php';

AuthController::start();
AuthController::logout();
redirect('index.php?logged_out=1');
