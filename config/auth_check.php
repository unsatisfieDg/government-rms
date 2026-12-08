<?php
/**
 * config/auth_check.php — Session Validation & RBAC Middleware
 * Purpose: Enforces active login, 30-minute inactivity timeout, User-Agent binding, is_active check, and role-based access.
 * Access: Internal Server Include Only
 * Security: Session hijacking defense, immediate revocation for deactivated users, 401/403 enforcement
 */
declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/database.php';

const RMS_SESSION_TIMEOUT = 1800; // 30 minutes

function requireLogin(bool $isApi = false): array
{
    startSecureSession();

    $uaHash = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    $now = time();

    $valid = !empty($_SESSION['user_id'])
        && !empty($_SESSION['user_agent_hash'])
        && hash_equals($_SESSION['user_agent_hash'], $uaHash)
        && !empty($_SESSION['last_activity'])
        && (($now - (int)$_SESSION['last_activity']) <= RMS_SESSION_TIMEOUT);

    if ($valid) {
        try {
            $pdo = getDbConnection();
            $chk = $pdo->prepare('SELECT is_active, role, office_id, full_name, active_session_id FROM users WHERE id = :id LIMIT 1');
            $chk->execute([':id' => (int)$_SESSION['user_id']]);
            $row = $chk->fetch();
            if (!$row || (int)$row['is_active'] !== 1 || !hash_equals((string)$row['active_session_id'], session_id())) {
                $valid = false;
            } else {
                $_SESSION['role'] = $row['role'];
                $_SESSION['office_id'] = (int)$row['office_id'];
                $_SESSION['full_name'] = $row['full_name'];
            }
        } catch (Throwable $e) {
            $valid = false;
        }
    }

    if (!$valid) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();

        if ($isApi) {
            jsonResponse(['error' => 'Session expired or unauthorized. Please log in again.'], 401);
        }
        header('Location: login.php?expired=1');
        exit;
    }

    $_SESSION['last_activity'] = $now;

    return [
        'id'        => (int)$_SESSION['user_id'],
        'full_name' => (string)($_SESSION['full_name'] ?? ''),
        'email'     => (string)($_SESSION['email'] ?? ''),
        'role'      => (string)($_SESSION['role'] ?? 'staff'),
        'office_id' => (int)($_SESSION['office_id'] ?? 0),
    ];
}

function requireRole(array $allowedRoles, bool $isApi = false): array
{
    $user = requireLogin($isApi);
    if (!in_array($user['role'], $allowedRoles, true)) {
        if ($isApi) {
            jsonResponse(['error' => 'Forbidden: insufficient permissions.'], 403);
        }
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>403 Forbidden</title></head><body><h1>403 Forbidden</h1><p>You do not have permission to access this resource.</p><p><a href="dashboard.php">Return to Dashboard</a></p></body></html>';
        exit;
    }
    return $user;
}
