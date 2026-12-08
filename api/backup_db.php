<?php
/**
 * api/backup_db.php — Admin Database SQL Backup Endpoint
 * Purpose: Verifies Admin password and CSRF token, streams a full .sql dump via PDO, and logs DATABASE_BACKUP.
 * Access: System Admin Only
 * Security: requireRole(['admin']), CSRF check, password_verify() re-authentication, Audit Log
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

sendSecurityHeaders();
$admin = requireRole(['admin'], false);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

$currentPassword = (string)($_POST['current_password'] ?? '');

try {
    $pdo = getDbConnection();
    if (!verifyAdminPassword($pdo, (int)$admin['id'], $currentPassword)) {
        http_response_code(403);
        exit('Admin password verification failed.');
    }

    logAudit($pdo, (int)$admin['id'], null, 'DATABASE_BACKUP', 'Downloaded full SQL database backup');

    $filename = 'gov_rms_backup_' . date('Ymd_His') . '.sql';
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: private, max-age=0, must-revalidate');

    echo "-- Government RMS Database Backup\n";
    echo "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
        echo "DROP TABLE IF EXISTS `{$table}`;\n";
        echo $createRow[1] . ";\n\n";

        $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $cols = array_map(fn($c) => "`{$c}`", array_keys($row));
            $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($row));
            echo "INSERT INTO `{$table}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
        }
        echo "\n";
    }

    echo "SET FOREIGN_KEY_CHECKS=1;\n";
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    exit('Failed to generate database backup.');
}
