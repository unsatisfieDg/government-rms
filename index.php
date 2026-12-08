<?php
declare(strict_types=1);

require_once __DIR__ . '/config/security.php';
sendSecurityHeaders();
startSecureSession();

if (!empty($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
    exit;
}

header('Location: pages/login.php');
exit;
