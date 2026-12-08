<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

sendSecurityHeaders();
header('X-Frame-Options: SAMEORIGIN'); // Allow same-origin iframe embedding in Document Preview Modal
startSecureSession();

$isLoggedIn = !empty($_SESSION['user_id']);
$user = null;
if ($isLoggedIn) {
    $user = requireLogin(false);
    session_write_close(); // Prevent session file locking during large file streaming
}

$routingId = (int)($_GET['routing_id'] ?? 0);
$recordId = (int)($_GET['id'] ?? 0);
if ($routingId <= 0 && $recordId <= 0) {
    http_response_code(400);
    exit('Invalid record ID.');
}

try {
    $pdo = getDbConnection();
    if ($routingId > 0) {
        $stmt = $pdo->prepare(
            'SELECT r.id, r.reference_no, r.security_level, r.current_office_id,
                    rr.attached_file_path AS file_path, rr.attached_file_sha256 AS file_sha256, rr.attached_original_name AS original_filename
             FROM record_routings rr
             INNER JOIN records r ON rr.record_id = r.id
             WHERE rr.id = :routing_id AND rr.attached_file_path IS NOT NULL
             LIMIT 1'
        );
        $stmt->execute([':routing_id' => $routingId]);
        $record = $stmt->fetch();
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, reference_no, security_level, current_office_id, file_path, file_sha256, original_filename
             FROM records
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $recordId]);
        $record = $stmt->fetch();
    }

    if (!$record) {
        http_response_code(404);
        exit('Record not found.');
    }

    // RBAC check
    if (!$isLoggedIn) {
        if ($record['security_level'] !== 'Public') {
            http_response_code(403);
            exit('403 Forbidden: Authentication required.');
        }
    } elseif ($user['role'] === 'staff') {
        if ($record['security_level'] !== 'Public' && (int)$record['current_office_id'] !== (int)$user['office_id']) {
            http_response_code(403);
            exit('403 Forbidden: You do not have permission to view this record.');
        }
    }

    $uploadsDir = realpath(dirname(__DIR__) . '/uploads');
    $safeFilename = basename((string)$record['file_path']);
    $fullPath = $uploadsDir ? realpath($uploadsDir . DIRECTORY_SEPARATOR . $safeFilename) : false;

    if (!$uploadsDir || !$fullPath || strpos($fullPath, $uploadsDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($fullPath)) {
        http_response_code(404);
        exit('Document file not found on server.');
    }

    // Verify SHA-256 file integrity if hash is recorded
    $expectedHash = (string)($record['file_sha256'] ?? '');
    if ($expectedHash !== '') {
        $actualHash = hash_file('sha256', $fullPath) ?: '';
        if (!hash_equals($expectedHash, $actualHash)) {
            logAudit($pdo, $isLoggedIn ? (int)$user['id'] : null, (int)$record['id'], 'FILE_INTEGRITY_ALERT', "SHA-256 mismatch for {$record['reference_no']}");
            http_response_code(500);
            exit('500 Internal Server Error: File integrity verification failed.');
        }
    }

    // Immutable audit log
    if ($routingId > 0) {
        logAudit($pdo, $isLoggedIn ? (int)$user['id'] : null, (int)$record['id'], 'VIEWED_VERSION', "Viewed version #{$routingId} of {$record['reference_no']}");
    } elseif ($isLoggedIn) {
        logAudit($pdo, (int)$user['id'], (int)$record['id'], 'VIEWED', "Viewed {$record['reference_no']}");
    } else {
        logAudit($pdo, null, (int)$record['id'], 'PUBLIC_VIEWED', "Public viewed {$record['reference_no']}");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($fullPath) ?: 'application/octet-stream';
    $downloadName = basename((string)$record['original_filename']);

    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . filesize($fullPath));
    header('Content-Disposition: inline; filename="' . str_replace('"', '', $downloadName) . '"');
    header('Cache-Control: private, max-age=0, must-revalidate');

    readfile($fullPath);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    exit('Error streaming file.');
}
