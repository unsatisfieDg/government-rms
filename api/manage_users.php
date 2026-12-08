<?php
/**
 * api/manage_users.php — Admin User Management Endpoint
 * Purpose: Handles creating employee accounts, toggling is_active status, and resetting passwords.
 * Access: System Admin Only
 * Security: requireRole(['admin']), CSRF check, bcrypt cost 12, strong password policy, Audit Log
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

sendSecurityHeaders();
requireAjaxRequest();
$admin = requireRole(['admin'], true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    jsonResponse(['error' => 'Invalid CSRF token.'], 403);
}

$action = trim((string)($_POST['action'] ?? ''));

try {
    $pdo = getDbConnection();

    if ($action === 'create_user') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role = trim((string)($_POST['role'] ?? 'staff'));
        $officeId = (int)($_POST['office_id'] ?? 0);

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $officeId <= 0) {
            jsonResponse(['error' => 'Valid full name, email, and office are required.'], 400);
        }
        if (!in_array($role, ['staff', 'records_officer', 'admin'], true)) {
            jsonResponse(['error' => 'Invalid role selected.'], 400);
        }
        if (!validateStrongPassword($password)) {
            jsonResponse(['error' => 'Password must be at least 10 characters with uppercase, lowercase, number, and special character.'], 400);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT, ['cost' => 12]);
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, role, office_id, is_active)
             VALUES (:full_name, :email, :password_hash, :role, :office_id, 1)'
        );
        $stmt->execute([
            ':full_name'     => $fullName,
            ':email'         => $email,
            ':password_hash' => $hash,
            ':role'          => $role,
            ':office_id'     => $officeId,
        ]);

        logAudit($pdo, (int)$admin['id'], null, 'CREATED_USER', "Created user {$email} ({$role})");
        jsonResponse(['message' => "User {$email} created successfully."], 201);
    }

    if ($action === 'toggle_status') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId <= 0 || $targetId === (int)$admin['id']) {
            jsonResponse(['error' => 'Invalid user ID or cannot deactivate your own account.'], 400);
        }

        $stmt = $pdo->prepare('SELECT email, is_active FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $targetId]);
        $target = $stmt->fetch();
        if (!$target) {
            jsonResponse(['error' => 'User not found.'], 404);
        }

        $newStatus = ((int)$target['is_active'] === 1) ? 0 : 1;
        $upd = $pdo->prepare('UPDATE users SET is_active = :status WHERE id = :id');
        $upd->execute([':status' => $newStatus, ':id' => $targetId]);

        $label = $newStatus === 1 ? 'Activated' : 'Deactivated';
        logAudit($pdo, (int)$admin['id'], null, 'TOGGLED_USER_STATUS', "{$label} user {$target['email']}");
        jsonResponse(['message' => "{$label} user {$target['email']}."], 200);
    }

    if ($action === 'reset_password') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $password = (string)($_POST['password'] ?? '');
        $currentPassword = (string)($_POST['current_password'] ?? '');

        if (!verifyAdminPassword($pdo, (int)$admin['id'], $currentPassword)) {
            jsonResponse(['error' => 'Admin current password verification failed.'], 403);
        }

        if ($targetId <= 0 || !validateStrongPassword($password)) {
            jsonResponse(['error' => 'Password must be at least 10 characters with uppercase, lowercase, number, and special character.'], 400);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT, ['cost' => 12]);
        $upd = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $upd->execute([':hash' => $hash, ':id' => $targetId]);

        logAudit($pdo, (int)$admin['id'], null, 'RESET_PASSWORD', "Reset password for user #{$targetId}");
        jsonResponse(['message' => 'Password reset successfully.'], 200);
    }

    jsonResponse(['error' => 'Unknown action.'], 400);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        jsonResponse(['error' => 'Email address already exists.'], 409);
    }
    jsonResponse(['error' => 'Database error while managing users.'], 500);
} catch (Throwable $e) {
    jsonResponse(['error' => 'Failed to process user request.'], 500);
}
