<?php
/**
 * api/manage_settings.php — Dynamic System Settings Endpoint
 * Purpose: Updates whitelisted system_settings keys (system name, org info, prefix, upload limit, lists).
 * Access: System Admin Only
 * Security: requireRole(['admin']), CSRF check, key whitelist, strip_tags(), integer bounds, Audit Log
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

$allowedKeys = [
    'system_name',
    'org_name',
    'office_division',
    'report_title',
    'doc_code_prefix',
    'max_upload_mb',
    'allowed_sources',
    'workflow_statuses',
];

try {
    $pdo = getDbConnection();
    $currentPassword = (string)($_POST['current_password'] ?? '');
    if (!verifyAdminPassword($pdo, (int)$admin['id'], $currentPassword)) {
        jsonResponse(['error' => 'Admin current password verification failed.'], 403);
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO system_settings (setting_key, setting_value, updated_by)
         VALUES (:key, :val, :uid)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)'
    );

    foreach ($allowedKeys as $key) {
        if (!isset($_POST[$key])) {
            continue;
        }
        $val = strip_tags(trim((string)$_POST[$key]));
        if ($key === 'max_upload_mb') {
            $mb = (int)$val;
            if ($mb < 1 || $mb > 50) {
                $pdo->rollBack();
                jsonResponse(['error' => 'max_upload_mb must be between 1 and 50.'], 400);
            }
            $val = (string)$mb;
        } elseif ($key === 'doc_code_prefix') {
            $val = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $val));
            if ($val === '') {
                $val = 'RMS';
            }
        }
        $stmt->execute([':key' => $key, ':val' => $val, ':uid' => (int)$admin['id']]);
    }

    logAudit($pdo, (int)$admin['id'], null, 'UPDATED_SETTINGS', 'Updated system settings');
    $pdo->commit();

    jsonResponse(['message' => 'System settings updated successfully.'], 200);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['error' => 'Failed to update system settings.'], 500);
}
