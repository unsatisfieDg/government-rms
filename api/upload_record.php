<?php
/**
 * api/upload_record.php — Record Registration & File Upload Endpoint
 * Purpose: Validates and stores uploaded PDF/JPG/PNG documents and creates initial record + routing + audit entries.
 * Access: Records Officer, Admin Only
 * Security: CSRF check, finfo_file() binary MIME check, 10MB limit, random filename, DB transaction, Audit Log
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

sendSecurityHeaders();
requireAjaxRequest();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

$user = requireRole(['records_officer', 'admin'], true);

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    jsonResponse(['error' => 'Invalid CSRF token.'], 403);
}

$title = trim((string)($_POST['title'] ?? ''));
$docType = trim((string)($_POST['doc_type'] ?? 'Other'));
$securityLevel = trim((string)($_POST['security_level'] ?? 'Internal'));
$originOfficeId = (int)($_POST['origin_office_id'] ?? $user['office_id']);
$retentionUntil = trim((string)($_POST['retention_until'] ?? ''));

// Optional V2 transmittal & mail tracking fields
$sourceAgency = trim((string)($_POST['source_agency'] ?? '')) ?: null;
$registrationNo = trim((string)($_POST['registration_no'] ?? '')) ?: null;
$dateReceivedSource = trim((string)($_POST['date_received_source'] ?? '')) ?: null;
$dateForwarded = trim((string)($_POST['date_forwarded'] ?? '')) ?: null;
$endorsementDate = trim((string)($_POST['endorsement_date'] ?? '')) ?: null;
$dateMailed = trim((string)($_POST['date_mailed'] ?? '')) ?: null;
$trackingNo = trim((string)($_POST['tracking_no'] ?? '')) ?: null;
$remarks = trim((string)($_POST['remarks'] ?? '')) ?: null;

$allowedDocTypes = ['Ordinance', 'Resolution', 'Memorandum', 'Contract', 'Financial Report', 'Correspondence', 'Other'];
$allowedSec = ['Public', 'Internal', 'Confidential'];

if ($title === '' || strlen($title) > 255) {
    jsonResponse(['error' => 'Title is required and must be 255 characters or less.'], 400);
}
if (!in_array($docType, $allowedDocTypes, true)) {
    jsonResponse(['error' => 'Invalid document type.'], 400);
}
if (!in_array($securityLevel, $allowedSec, true)) {
    jsonResponse(['error' => 'Invalid security level.'], 400);
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $retentionUntil)) {
    jsonResponse(['error' => 'Valid retention date (YYYY-MM-DD) is required.'], 400);
}

// =========================================================================
// 3. FILE VALIDATION & STORAGE
// =========================================================================
$pdo = getDbConnection();
$settings = getSystemSettings($pdo);
$maxMb = max(1, (int)($settings['max_upload_mb'] ?? 10));

try {
    $upload = validateAndStoreUpload($_FILES['document'] ?? [], $maxMb);
} catch (RuntimeException $e) {
    jsonResponse(['error' => $e->getMessage()], $e->getCode() ?: 400);
}

$randomFilename = $upload['stored_name'];
$fileSha256 = $upload['sha256'];
$originalFilename = $upload['original_name'];
$destPath = $upload['dest_path'];

// =========================================================================
// 4. DATABASE TRANSACTION & AUDIT LOG
// =========================================================================
try {
    $prefix = $settings['doc_code_prefix'] ?: 'RMS';
    $pdo->beginTransaction();

    $year = date('Y');
    $seqStmt = $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM records');
    $nextId = (int)$seqStmt->fetchColumn();
    $referenceNo = sprintf('%s-%s-%04d', $prefix, $year, $nextId);

    $insertStmt = $pdo->prepare(
        'INSERT INTO records (reference_no, title, doc_type, source_agency, registration_no, security_level, file_path, file_sha256, original_filename, status, origin_office_id, current_office_id, date_received_source, date_forwarded, endorsement_date, date_mailed, tracking_no, remarks, retention_until, version, created_by)
         VALUES (:reference_no, :title, :doc_type, :source_agency, :registration_no, :security_level, :file_path, :file_sha256, :original_filename, :status, :origin_office_id, :current_office_id, :date_received_source, :date_forwarded, :endorsement_date, :date_mailed, :tracking_no, :remarks, :retention_until, 1, :created_by)'
    );
    $insertStmt->execute([
        ':reference_no'         => $referenceNo,
        ':title'                => $title,
        ':doc_type'             => $docType,
        ':source_agency'        => $sourceAgency,
        ':registration_no'      => $registrationNo,
        ':security_level'       => $securityLevel,
        ':file_path'            => $randomFilename,
        ':file_sha256'          => $fileSha256,
        ':original_filename'    => $originalFilename,
        ':status'               => 'Pending',
        ':origin_office_id'     => $originOfficeId,
        ':current_office_id'    => $originOfficeId,
        ':date_received_source' => $dateReceivedSource,
        ':date_forwarded'       => $dateForwarded,
        ':endorsement_date'     => $endorsementDate,
        ':date_mailed'          => $dateMailed,
        ':tracking_no'          => $trackingNo,
        ':remarks'              => $remarks,
        ':retention_until'      => $retentionUntil,
        ':created_by'           => (int)$user['id'],
    ]);

    $recordId = (int)$pdo->lastInsertId();

    $routeStmt = $pdo->prepare(
        'INSERT INTO record_routings (record_id, from_office_id, to_office_id, status_assigned, remarks, routed_by)
         VALUES (:record_id, :from_office_id, :to_office_id, :status_assigned, :remarks, :routed_by)'
    );
    $routeStmt->execute([
        ':record_id'       => $recordId,
        ':from_office_id'  => $originOfficeId,
        ':to_office_id'    => $originOfficeId,
        ':status_assigned' => 'Pending',
        ':remarks'         => 'Initial record registration.',
        ':routed_by'       => (int)$user['id'],
    ]);

    logAudit($pdo, (int)$user['id'], $recordId, 'UPLOADED', "Registered {$referenceNo} ({$securityLevel})");

    $pdo->commit();

    jsonResponse([
        'message'      => "Record {$referenceNo} registered successfully.",
        'record_id'    => $recordId,
        'reference_no' => $referenceNo,
    ], 201);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    @unlink($destPath);
    jsonResponse(['error' => 'Database error while registering record.'], 500);
}
