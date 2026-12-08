<?php
/**
 * api/search_records.php — Authenticated Records Search & KPI Endpoint
 * Purpose: Returns paginated records (15/page) and KPI summary counts filtered by search, type, status, and RBAC.
 * Access: Authenticated Staff, Records Officer, Admin
 * Security: session_write_close(), PDO prepared statements, (int) casting, RBAC office scoping
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

sendSecurityHeaders();
requireAjaxRequest();
$user = requireLogin(true);
session_write_close(); // Prevent session file locking during concurrent searches

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

$q = trim((string)($_GET['q'] ?? ''));
$docType = trim((string)($_GET['doc_type'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$securityLevel = trim((string)($_GET['security_level'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

try {
    $pdo = getDbConnection();

    $where = [];
    $params = [];

    // RBAC filter
    if ($user['role'] === 'staff') {
        $where[] = "(r.security_level = 'Public' OR r.current_office_id = :user_office_id)";
        $params[':user_office_id'] = (int)$user['office_id'];
    }

    if ($q !== '') {
        $where[] = '(r.title LIKE :q_title OR r.reference_no LIKE :q_ref)';
        $params[':q_title'] = '%' . $q . '%';
        $params[':q_ref'] = '%' . $q . '%';
    }

    $allowedDocTypes = ['Ordinance', 'Resolution', 'Memorandum', 'Contract', 'Financial Report', 'Correspondence', 'Other'];
    if ($docType !== '' && in_array($docType, $allowedDocTypes, true)) {
        $where[] = 'r.doc_type = :doc_type';
        $params[':doc_type'] = $docType;
    }

    $allowedStatuses = ['Pending', 'In Review', 'Approved', 'Archived', 'Disposed'];
    if ($status === 'pending_review') {
        $where[] = "r.status IN ('Pending', 'In Review')";
    } elseif ($status !== '' && in_array($status, $allowedStatuses, true)) {
        $where[] = 'r.status = :status';
        $params[':status'] = $status;
    }

    $allowedSec = ['Public', 'Internal', 'Confidential'];
    if ($securityLevel !== '' && in_array($securityLevel, $allowedSec, true)) {
        $where[] = 'r.security_level = :security_level';
        $params[':security_level'] = $securityLevel;
    }

    if (!empty($_GET['my_office'])) {
        $where[] = 'r.current_office_id = :filter_my_office';
        $params[':filter_my_office'] = (int)$user['office_id'];
    }

    if (!empty($_GET['due_archive'])) {
        $where[] = "r.retention_until <= CURDATE() AND r.status NOT IN ('Archived', 'Disposed')";
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    // Total count for pagination
    $countSql = "SELECT COUNT(*) FROM records r {$whereSql}";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    // Paginated records (no SELECT *)
    $sql = "SELECT r.id, r.reference_no, r.title, r.doc_type, r.security_level,
                   r.original_filename, r.status, r.origin_office_id, r.current_office_id,
                   r.retention_until, r.version, r.created_at,
                   co.code AS current_office_code, co.name AS current_office_name,
                   oo.code AS origin_office_code
            FROM records r
            INNER JOIN offices co ON r.current_office_id = co.id
            INNER JOIN offices oo ON r.origin_office_id = oo.id
            {$whereSql}
            ORDER BY r.created_at DESC, r.id DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $records = $stmt->fetchAll();

    // KPI summary counts
    $kpiWhere = $user['role'] === 'staff'
        ? "WHERE (security_level = 'Public' OR current_office_id = :kpi_office)"
        : '';
    $kpiSql = "SELECT
                 COUNT(*) AS total_accessible,
                 SUM(CASE WHEN status IN ('Pending', 'In Review') THEN 1 ELSE 0 END) AS pending_review,
                 SUM(CASE WHEN current_office_id = :my_office THEN 1 ELSE 0 END) AS routed_to_my_office,
                 SUM(CASE WHEN retention_until <= CURDATE() AND status != 'Archived' AND status != 'Disposed' THEN 1 ELSE 0 END) AS due_for_archiving
               FROM records {$kpiWhere}";
    $kpiStmt = $pdo->prepare($kpiSql);
    $kpiStmt->bindValue(':my_office', (int)$user['office_id'], PDO::PARAM_INT);
    if ($user['role'] === 'staff') {
        $kpiStmt->bindValue(':kpi_office', (int)$user['office_id'], PDO::PARAM_INT);
    }
    $kpiStmt->execute();
    $kpis = $kpiStmt->fetch() ?: [
        'total_accessible' => 0,
        'pending_review' => 0,
        'routed_to_my_office' => 0,
        'due_for_archiving' => 0,
    ];

    jsonResponse([
        'records' => $records,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => (int)max(1, ceil($total / $limit)),
        ],
        'kpis' => [
            'total_accessible' => (int)$kpis['total_accessible'],
            'pending_review' => (int)$kpis['pending_review'],
            'routed_to_my_office' => (int)$kpis['routed_to_my_office'],
            'due_for_archiving' => (int)$kpis['due_for_archiving'],
        ],
    ], 200);
} catch (Throwable $e) {
    jsonResponse(['error' => 'Failed to search records.'], 500);
}
