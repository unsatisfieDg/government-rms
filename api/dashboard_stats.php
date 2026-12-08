<?php
/**
 * api/dashboard_stats.php — Analytics & Chart Data Endpoint
 * Purpose: Returns filtered KPI counts, status breakdown, and continuous 6-month trend data for Canvas charts.
 * Access: Authenticated Staff, Records Officer, Admin
 * Security: session_write_close(), PDO prepared statements, RBAC office scoping
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

sendSecurityHeaders();
requireAjaxRequest();
$user = requireLogin(true);
session_write_close();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo = trim((string)($_GET['date_to'] ?? ''));
$source = trim((string)($_GET['source'] ?? ($_GET['source_agency'] ?? '')));
$status = trim((string)($_GET['status'] ?? ''));
$docType = trim((string)($_GET['doc_type'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));

try {
    $pdo = getDbConnection();
    $baseWhere = [];
    $baseParams = [];

    if ($user['role'] === 'staff') {
        $baseWhere[] = "(r.security_level = 'Public' OR r.current_office_id = :user_office_id)";
        $baseParams[':user_office_id'] = (int)$user['office_id'];
    }
    if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $baseWhere[] = 'DATE(r.created_at) >= :date_from';
        $baseParams[':date_from'] = $dateFrom;
    }
    if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $baseWhere[] = 'DATE(r.created_at) <= :date_to';
        $baseParams[':date_to'] = $dateTo;
    }
    if ($source !== '') {
        $baseWhere[] = 'r.source_agency = :source_agency';
        $baseParams[':source_agency'] = $source;
    }
    $allowedDocTypes = ['Ordinance', 'Resolution', 'Memorandum', 'Contract', 'Financial Report', 'Correspondence', 'Other'];
    if ($docType !== '' && in_array($docType, $allowedDocTypes, true)) {
        $baseWhere[] = 'r.doc_type = :doc_type';
        $baseParams[':doc_type'] = $docType;
    }
    if ($q !== '') {
        $baseWhere[] = '(r.title LIKE :q_title OR r.reference_no LIKE :q_ref)';
        $baseParams[':q_title'] = '%' . $q . '%';
        $baseParams[':q_ref'] = '%' . $q . '%';
    }

    $baseWhereSql = $baseWhere ? ('WHERE ' . implode(' AND ', $baseWhere)) : '';

    $fullWhere = $baseWhere;
    $fullParams = $baseParams;
    $allowedStatuses = ['Pending', 'In Review', 'Approved', 'Archived', 'Disposed'];
    if ($status === 'pending_review') {
        $fullWhere[] = "r.status IN ('Pending', 'In Review')";
    } elseif ($status !== '' && in_array($status, $allowedStatuses, true)) {
        $fullWhere[] = 'r.status = :status';
        $fullParams[':status'] = $status;
    }
    $fullWhereSql = $fullWhere ? ('WHERE ' . implode(' AND ', $fullWhere)) : '';

    // 4 KPIs (filtered by fullWhere)
    $kpiSql = "SELECT
                 COUNT(*) AS total_documents,
                 SUM(CASE WHEN r.status IN ('Pending', 'In Review') THEN 1 ELSE 0 END) AS pending_review,
                 SUM(CASE WHEN r.date_mailed IS NOT NULL OR r.status = 'Approved' THEN 1 ELSE 0 END) AS mailed_released,
                 SUM(CASE WHEN r.retention_until <= CURDATE() AND r.status NOT IN ('Archived', 'Disposed') THEN 1 ELSE 0 END) AS due_for_archive
               FROM records r {$fullWhereSql}";
    $kpiStmt = $pdo->prepare($kpiSql);
    $kpiStmt->execute($fullParams);
    $kpis = $kpiStmt->fetch() ?: [];

    // Status Breakdown (filtered by fullWhere)
    $statusSql = "SELECT r.status, COUNT(*) AS cnt FROM records r {$fullWhereSql} GROUP BY r.status ORDER BY cnt DESC";
    $statusStmt = $pdo->prepare($statusSql);
    $statusStmt->execute($fullParams);
    $statusBreakdown = $statusStmt->fetchAll();

    // Monthly Trend (continuous last 6 calendar months, filtered by fullWhere)
    $trendSql = "SELECT DATE_FORMAT(r.created_at, '%Y-%m') AS month_key, COUNT(*) AS cnt
                 FROM records r {$fullWhereSql}
                 GROUP BY month_key";
    $trendStmt = $pdo->prepare($trendSql);
    $trendStmt->execute($fullParams);
    $rawTrend = [];
    foreach ($trendStmt->fetchAll() as $row) {
        $rawTrend[$row['month_key']] = (int)$row['cnt'];
    }

    $monthlyTrend = [];
    $now = new DateTimeImmutable('first day of this month');
    for ($i = 5; $i >= 0; $i--) {
        $mKey = $now->modify("-{$i} months")->format('Y-m');
        $monthlyTrend[] = [
            'month_key' => $mKey,
            'cnt'       => $rawTrend[$mKey] ?? 0,
        ];
    }

    jsonResponse([
        'kpis' => [
            'total_documents' => (int)($kpis['total_documents'] ?? 0),
            'pending_review'  => (int)($kpis['pending_review'] ?? 0),
            'mailed_released' => (int)($kpis['mailed_released'] ?? 0),
            'due_for_archive' => (int)($kpis['due_for_archive'] ?? 0),
        ],
        'selected_status'  => $status,
        'status_breakdown' => $statusBreakdown,
        'monthly_trend'    => $monthlyTrend,
    ], 200);
} catch (Throwable $e) {
    jsonResponse(['error' => 'Failed to load dashboard statistics.'], 500);
}
