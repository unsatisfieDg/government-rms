<?php
/**
 * api/export_report.php — Filtered CSV Spreadsheet Export Endpoint
 * Purpose: Streams filtered monitoring records as a UTF-8 BOM CSV file for Excel/LibreOffice Calc.
 * Access: Authenticated Staff, Records Officer, Admin
 * Security: session_write_close(), CSV formula-injection defense (=, +, -, @), RBAC, EXPORTED_REPORT audit log
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

sendSecurityHeaders();
$user = requireLogin(false);
session_write_close();

$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo = trim((string)($_GET['date_to'] ?? ''));
$source = trim((string)($_GET['source_agency'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));

function sanitizeCsvCell(?string $val): string
{
    $str = (string)$val;
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
        return "'" . $str;
    }
    return $str;
}

try {
    $pdo = getDbConnection();
    $where = [];
    $params = [];

    if ($user['role'] === 'staff') {
        $where[] = "(r.security_level = 'Public' OR r.current_office_id = :user_office_id)";
        $params[':user_office_id'] = (int)$user['office_id'];
    }
    if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $where[] = 'DATE(r.created_at) >= :date_from';
        $params[':date_from'] = $dateFrom;
    }
    if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $where[] = 'DATE(r.created_at) <= :date_to';
        $params[':date_to'] = $dateTo;
    }
    if ($source !== '') {
        $where[] = 'r.source_agency = :source_agency';
        $params[':source_agency'] = $source;
    }
    if ($status !== '') {
        $where[] = 'r.status = :status';
        $params[':status'] = $status;
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $sql = "SELECT r.reference_no, r.title, r.doc_type, r.source_agency, r.registration_no,
                   r.security_level, r.status, co.name AS current_office_name,
                   r.date_received_source, r.date_forwarded, r.endorsement_date,
                   r.date_mailed, r.tracking_no, r.retention_until, r.remarks, r.created_at
            FROM records r
            INNER JOIN offices co ON r.current_office_id = co.id
            {$whereSql}
            ORDER BY r.created_at DESC, r.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    logAudit($pdo, (int)$user['id'], null, 'EXPORTED_REPORT', 'Exported ' . count($rows) . ' records to CSV');

    $filename = 'rms_monitoring_report_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: private, max-age=0, must-revalidate');

    $out = fopen('php://output', 'w');
    // UTF-8 BOM for Excel
    fwrite($out, "\xEF\xBB\xBF");

    fputcsv($out, [
        'Reference No.', 'Title', 'Document Type', 'Source / Agency', 'Registration No.',
        'Security Level', 'Status', 'Current Office', 'Date Received', 'Date Forwarded',
        'Endorsement Date', 'Date Mailed', 'Tracking No.', 'Retention Until', 'Remarks', 'Created At'
    ]);

    foreach ($rows as $r) {
        fputcsv($out, [
            sanitizeCsvCell($r['reference_no']),
            sanitizeCsvCell($r['title']),
            sanitizeCsvCell($r['doc_type']),
            sanitizeCsvCell($r['source_agency']),
            sanitizeCsvCell($r['registration_no']),
            sanitizeCsvCell($r['security_level']),
            sanitizeCsvCell($r['status']),
            sanitizeCsvCell($r['current_office_name']),
            sanitizeCsvCell($r['date_received_source']),
            sanitizeCsvCell($r['date_forwarded']),
            sanitizeCsvCell($r['endorsement_date']),
            sanitizeCsvCell($r['date_mailed']),
            sanitizeCsvCell($r['tracking_no']),
            sanitizeCsvCell($r['retention_until']),
            sanitizeCsvCell($r['remarks']),
            sanitizeCsvCell($r['created_at']),
        ]);
    }
    fclose($out);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    exit('Failed to export report.');
}
