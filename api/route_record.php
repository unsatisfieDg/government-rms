<?php
/**
 * api/route_record.php — Inter-Office Document Routing & Versioning Endpoint
 * Purpose: Fetches routing history (GET) and transfers records with optional revised file attachment (POST).
 * Access: Authenticated Staff (own office), Records Officer, Admin
 * Security: CSRF check, optimistic locking (version), finfo_file() MIME check, DB transaction, Audit Log
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

sendSecurityHeaders();
requireAjaxRequest();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = requireLogin(true);
    session_write_close(); // Prevent session locking on read

    $recordId = (int)($_GET['record_id'] ?? 0);
    if ($recordId <= 0) {
        jsonResponse(['error' => 'Invalid record ID.'], 400);
    }

    try {
        $pdo = getDbConnection();
        $recStmt = $pdo->prepare(
            'SELECT id, reference_no, title, security_level, current_office_id, status, version
             FROM records WHERE id = :id LIMIT 1'
        );
        $recStmt->execute([':id' => $recordId]);
        $record = $recStmt->fetch();

        if (!$record) {
            jsonResponse(['error' => 'Record not found.'], 404);
        }

        if ($user['role'] === 'staff' && $record['security_level'] !== 'Public' && (int)$record['current_office_id'] !== (int)$user['office_id']) {
            jsonResponse(['error' => 'Forbidden: you do not have access to this record.'], 403);
        }

        $histStmt = $pdo->prepare(
            'SELECT rr.id AS routing_id, rr.status_assigned, rr.remarks, rr.attached_original_name, rr.routed_at,
                    fo.name AS from_office_name, to_off.name AS to_office_name,
                    u.full_name AS routed_by_name
             FROM record_routings rr
             INNER JOIN offices fo ON rr.from_office_id = fo.id
             INNER JOIN offices to_off ON rr.to_office_id = to_off.id
             INNER JOIN users u ON rr.routed_by = u.id
             WHERE rr.record_id = :record_id
             ORDER BY rr.routed_at DESC, rr.id DESC'
        );
        $histStmt->execute([':record_id' => $recordId]);
        $history = $histStmt->fetchAll();

        jsonResponse([
            'record'  => $record,
            'history' => $history,
        ], 200);
    } catch (Throwable $e) {
        jsonResponse(['error' => 'Failed to load routing history.'], 500);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = requireLogin(true);

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        jsonResponse(['error' => 'Invalid CSRF token.'], 403);
    }

    $recordId = (int)($_POST['record_id'] ?? 0);
    $toOfficeId = (int)($_POST['to_office_id'] ?? 0);
    $statusAssigned = trim((string)($_POST['status_assigned'] ?? ''));
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    $expectedVersion = (int)($_POST['version'] ?? 0);

    $allowedStatuses = ['Pending', 'In Review', 'Approved', 'Archived', 'Disposed'];
    if ($recordId <= 0 || $toOfficeId <= 0 || $expectedVersion <= 0 || !in_array($statusAssigned, $allowedStatuses, true)) {
        jsonResponse(['error' => 'Invalid routing parameters.'], 400);
    }

    $destPath = null;
    try {
        $pdo = getDbConnection();

        $attachedFilePath = null;
        $attachedFileSha256 = null;
        $attachedOriginalName = null;

        if (!empty($_FILES['document']) && ($_FILES['document']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $settings = getSystemSettings($pdo);
            $maxMb = max(1, (int)($settings['max_upload_mb'] ?? 10));
            try {
                $upload = validateAndStoreUpload($_FILES['document'], $maxMb);
            } catch (RuntimeException $e) {
                jsonResponse(['error' => $e->getMessage()], $e->getCode() ?: 400);
            }
            $attachedFilePath = $upload['stored_name'];
            $attachedFileSha256 = $upload['sha256'];
            $attachedOriginalName = $upload['original_name'];
            $destPath = $upload['dest_path'];
        }

        $pdo->beginTransaction();

        $recStmt = $pdo->prepare(
            'SELECT id, reference_no, current_office_id, version FROM records WHERE id = :id LIMIT 1'
        );
        $recStmt->execute([':id' => $recordId]);
        $record = $recStmt->fetch();

        if (!$record) {
            $pdo->rollBack();
            jsonResponse(['error' => 'Record not found.'], 404);
        }

        if ($user['role'] === 'staff' && (int)$record['current_office_id'] !== (int)$user['office_id']) {
            $pdo->rollBack();
            jsonResponse(['error' => 'Forbidden: staff can only route records currently in their office.'], 403);
        }

        // Optimistic concurrency check
        if ($attachedFilePath !== null) {
            $updStmt = $pdo->prepare(
                'UPDATE records
                 SET current_office_id = :to_office_id,
                     status = :status,
                     file_path = :file_path,
                     file_sha256 = :file_sha256,
                     original_filename = :original_filename,
                     version = version + 1
                 WHERE id = :id AND version = :expected_version'
            );
            $updStmt->execute([
                ':to_office_id'      => $toOfficeId,
                ':status'            => $statusAssigned,
                ':file_path'         => $attachedFilePath,
                ':file_sha256'       => $attachedFileSha256,
                ':original_filename' => $attachedOriginalName,
                ':id'                => $recordId,
                ':expected_version'  => $expectedVersion,
            ]);
        } else {
            $updStmt = $pdo->prepare(
                'UPDATE records
                 SET current_office_id = :to_office_id,
                     status = :status,
                     version = version + 1
                 WHERE id = :id AND version = :expected_version'
            );
            $updStmt->execute([
                ':to_office_id'     => $toOfficeId,
                ':status'           => $statusAssigned,
                ':id'               => $recordId,
                ':expected_version' => $expectedVersion,
            ]);
        }

        if ($updStmt->rowCount() === 0) {
            $pdo->rollBack();
            if ($destPath && is_file($destPath)) @unlink($destPath);
            jsonResponse(['error' => 'Another user just updated this record. Please refresh.'], 409);
        }

        $routeStmt = $pdo->prepare(
            'INSERT INTO record_routings (record_id, from_office_id, to_office_id, status_assigned, remarks, attached_file_path, attached_file_sha256, attached_original_name, routed_by)
             VALUES (:record_id, :from_office_id, :to_office_id, :status_assigned, :remarks, :attached_file_path, :attached_file_sha256, :attached_original_name, :routed_by)'
        );
        $routeStmt->execute([
            ':record_id'              => $recordId,
            ':from_office_id'         => (int)$record['current_office_id'],
            ':to_office_id'           => $toOfficeId,
            ':status_assigned'        => $statusAssigned,
            ':remarks'                => substr($remarks, 0, 500),
            ':attached_file_path'     => $attachedFilePath,
            ':attached_file_sha256'   => $attachedFileSha256,
            ':attached_original_name' => $attachedOriginalName,
            ':routed_by'              => (int)$user['id'],
        ]);

        logAudit($pdo, (int)$user['id'], $recordId, 'ROUTED', "Routed {$record['reference_no']} to office #{$toOfficeId} ({$statusAssigned})");

        $pdo->commit();

        jsonResponse([
            'message'     => "Record {$record['reference_no']} routed successfully.",
            'new_version' => $expectedVersion + 1,
        ], 200);
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['error' => 'Failed to route record.'], 500);
    }
}

jsonResponse(['error' => 'Method not allowed.'], 405);
