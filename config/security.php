<?php
/**
 * config/security.php — Security Headers, CSRF, Rate Limiter & Audit Helpers
 * Purpose: Centralizes HTTP security headers, session cookie hardening, CSRF tokens, XSS escaping, and audit logging.
 * Access: Internal Server Include Only
 * Security: CSP, X-Frame-Options, Strict SameSite cookies, hash_equals CSRF, immutable audit_logs
 */
declare(strict_types=1);

ini_set('display_errors', '0');

/**
 * Security Headers, CSRF Helpers, IP Rate Limiter, XSS Sanitizers & Audit Logger
 */

function sendSecurityHeaders(): void
{
    if (headers_sent()) {
        return;
    }
    header_remove('X-Powered-By');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self'; object-src 'self';");
}

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

function getCsrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    startSecureSession();
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function e(?string $val): string
{
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

function getClientIp(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function validateStrongPassword(string $password): bool
{
    if (strlen($password) < 10) {
        return false;
    }
    return (bool)(
        preg_match('/[A-Z]/', $password) &&
        preg_match('/[a-z]/', $password) &&
        preg_match('/[0-9]/', $password) &&
        preg_match('/[^A-Za-z0-9]/', $password)
    );
}

function logAudit(PDO $pdo, ?int $userId, ?int $recordId, string $action, string $details = ''): void
{
    $cleanAction = substr($action, 0, 64);
    $cleanDetails = substr($details, 0, 500);
    $ip = getClientIp();

    $lockSql = $pdo->inTransaction() ? 'SELECT row_hash FROM audit_logs ORDER BY id DESC LIMIT 1 FOR UPDATE' : 'SELECT row_hash FROM audit_logs ORDER BY id DESC LIMIT 1';
    $prevStmt = $pdo->query($lockSql);
    $prevRow = $prevStmt->fetch();
    $prevHash = ($prevRow && !empty($prevRow['row_hash'])) ? $prevRow['row_hash'] : 'GENESIS';

    $payload = $prevHash . '|' . ($userId ?? '0') . '|' . ($recordId ?? '0') . '|' . $cleanAction . '|' . $cleanDetails . '|' . $ip;
    $rowHash = hash('sha256', $payload);

    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs (user_id, record_id, action, details, ip_address, row_hash)
         VALUES (:user_id, :record_id, :action, :details, :ip_address, :row_hash)'
    );
    $stmt->execute([
        ':user_id'    => $userId,
        ':record_id'  => $recordId,
        ':action'     => $cleanAction,
        ':details'    => $cleanDetails,
        ':ip_address' => $ip,
        ':row_hash'   => $rowHash,
    ]);
}

function checkPublicRateLimit(string $ip, int $limit = 30, int $windowSeconds = 60): bool
{
    $cacheDir = dirname(__DIR__) . '/cache';
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }

    $file = $cacheDir . '/rl_' . md5($ip) . '.json';
    $now = time();
    $requests = [];

    if (is_file($file)) {
        $raw = @file_get_contents($file);
        if ($raw !== false) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $ts) {
                    if (is_int($ts) && ($now - $ts) < $windowSeconds) {
                        $requests[] = $ts;
                    }
                }
            }
        }
    }

    if (count($requests) >= $limit) {
        return false;
    }

    $requests[] = $now;
    @file_put_contents($file, json_encode($requests), LOCK_EX);
    return true;
}

function jsonResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function requireAjaxRequest(): void
{
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
        jsonResponse(['error' => 'Forbidden: direct browser access is not permitted.'], 403);
    }
}

function verifyAdminPassword(PDO $pdo, int $userId, string $plainPassword): bool
{
    if ($plainPassword === '') {
        return false;
    }
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $userId]);
    $row = $stmt->fetch();
    return $row && password_verify($plainPassword, $row['password_hash']);
}

function validateAndStoreUpload(array $file, int $maxMb = 10): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Document file upload failed or is missing.', 400);
    }

    $maxSize = max(1, $maxMb) * 1024 * 1024;
    if ((int)$file['size'] <= 0 || (int)$file['size'] > $maxSize) {
        throw new RuntimeException("File size must be between 1 byte and {$maxMb}MB.", 400);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $mimeMap = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
    ];
    if (!isset($mimeMap[$mimeType])) {
        throw new RuntimeException('Invalid file type. Only PDF, JPEG, and PNG files are allowed.', 400);
    }

    $storedName = bin2hex(random_bytes(16)) . '.' . $mimeMap[$mimeType];
    $uploadsDir = dirname(__DIR__) . '/uploads';
    if (!is_dir($uploadsDir)) {
        @mkdir($uploadsDir, 0755, true);
    }
    $destPath = $uploadsDir . '/' . $storedName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new RuntimeException('Failed to store uploaded file.', 500);
    }

    return [
        'stored_name'   => $storedName,
        'original_name' => substr(basename((string)$file['name']), 0, 255),
        'sha256'        => hash_file('sha256', $destPath) ?: '',
        'dest_path'     => $destPath,
    ];
}

function getSystemSettings(PDO $pdo): array
{
    $defaults = [
        'system_name'       => 'Government Records Management System',
        'org_name'          => 'Public Administration & Records Office',
        'office_division'   => 'Records Management Division',
        'report_title'      => 'Endorsement & Document Monitoring Report',
        'doc_code_prefix'   => 'RMS',
        'max_upload_mb'     => '10',
        'allowed_sources'   => 'Internal Office,Municipality / LGU,National Agency,External Contractor,Citizen / Public',
        'workflow_statuses' => 'Received,For Checking,For Review,For Signature,Approved,Mailed / Released,Returned,Archived',
    ];
    try {
        $stmt = $pdo->query('SELECT setting_key, setting_value FROM system_settings');
        foreach ($stmt->fetchAll() as $row) {
            $defaults[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
        // Fallback to defaults if table not yet created
    }
    return $defaults;
}
