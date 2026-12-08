<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

sendSecurityHeaders();
startSecureSession();

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$info = '';
if (isset($_GET['expired'])) {
    $info = 'Your session has expired due to inactivity. Please log in again.';
} elseif (isset($_GET['logged_out'])) {
    $info = 'You have been securely logged out.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrf)) {
        http_response_code(403);
        $error = 'Invalid security token (403 Forbidden). Please refresh and try again.';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $ip = getClientIp();

        try {
            $pdo = getDbConnection();

            // Check brute-force lockout (5 failed attempts in last 15 minutes by IP or email)
            $lockStmt = $pdo->prepare(
                'SELECT COUNT(*) AS attempt_count
                 FROM login_attempts
                 WHERE attempted_at >= (NOW() - INTERVAL 15 MINUTE)
                   AND (ip_address = :ip OR email = :email)'
            );
            $lockStmt->execute([':ip' => $ip, ':email' => $email]);
            $attempts = (int)$lockStmt->fetchColumn();

            if ($attempts >= 5) {
                logAudit($pdo, null, null, 'LOCKOUT_TRIGGERED', "Lockout triggered for email: {$email}");
                http_response_code(429);
                $error = 'Too many failed attempts. Try again in 15 minutes.';
            } else {
                $userStmt = $pdo->prepare(
                    'SELECT id, full_name, email, password_hash, role, office_id, is_active
                     FROM users
                     WHERE email = :email
                     LIMIT 1'
                );
                $userStmt->execute([':email' => $email]);
                $user = $userStmt->fetch();

                if ($user && (int)$user['is_active'] !== 1) {
                    usleep(400000);
                    logAudit($pdo, (int)$user['id'], null, 'FAILED_LOGIN', "Deactivated account login attempt: {$email}");
                    http_response_code(403);
                    $error = 'Your account has been deactivated. Contact the System Administrator.';
                } elseif ($user && password_verify($password, $user['password_hash'])) {
                    // Clear failed attempts for this email + IP
                    $clearStmt = $pdo->prepare(
                        'DELETE FROM login_attempts WHERE email = :email AND ip_address = :ip'
                    );
                    $clearStmt->execute([':email' => $email, ':ip' => $ip]);

                    // Rehash if needed
                    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT, ['cost' => 12])) {
                        $newHash = password_hash($password, PASSWORD_DEFAULT, ['cost' => 12]);
                        $rehashStmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
                        $rehashStmt->execute([':hash' => $newHash, ':id' => (int)$user['id']]);
                    }

                    // Prevent session fixation & enforce single active session lock
                    session_regenerate_id(true);
                    $sessStmt = $pdo->prepare('UPDATE users SET active_session_id = :sid WHERE id = :id');
                    $sessStmt->execute([':sid' => session_id(), ':id' => (int)$user['id']]);
                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['office_id'] = (int)$user['office_id'];
                    $_SESSION['user_agent_hash'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
                    $_SESSION['last_activity'] = time();
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    logAudit($pdo, (int)$user['id'], null, 'LOGIN', 'User logged in successfully');

                    header('Location: dashboard.php');
                    exit;
                }

                // Failed login: throttle + record attempt + audit
                usleep(400000);
                $failStmt = $pdo->prepare(
                    'INSERT INTO login_attempts (ip_address, email) VALUES (:ip, :email)'
                );
                $failStmt->execute([':ip' => $ip, ':email' => $email]);
                logAudit($pdo, null, null, 'FAILED_LOGIN', "Failed login for email: {$email}");

                http_response_code(401);
                $error = 'Invalid email or password.';
            }
        } catch (Throwable $e) {
            http_response_code(500);
            $error = 'An internal error occurred. Please try again later.';
        }
    }
}

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login - Government Records Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-body">
    <header class="site-header">
        <div class="container header-inner">
            <div class="brand-text">
                <h1>Government Records Management System</h1>
                <p class="subtitle">Universal Agency Records &amp; Archival Portal</p>
            </div>
        </div>
    </header>

    <main class="auth-main">
        <section class="auth-card" aria-labelledby="login-heading">
            <h2 id="login-heading">Authorized Staff Sign In</h2>
            <p class="auth-desc">Enter your agency credentials to access internal records and routing workflows.</p>

            <?php if ($info !== ''): ?>
                <div class="alert alert-info" role="status"><?= e($info) ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="auth-form" autocomplete="on">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="form-group">
                    <label for="email">Agency Email</label>
                    <input type="email" id="email" name="email" required autofocus placeholder="user@gov-rms.local" value="<?= e($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Enter password">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Sign In</button>
            </form>
        </section>
    </main>
</body>
</html>
