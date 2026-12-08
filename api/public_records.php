<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

sendSecurityHeaders();
requireAjaxRequest();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

// 30 requests per minute per IP rate limit
$ip = getClientIp();
if (!checkPublicRateLimit($ip, 30, 60)) {
    jsonResponse(['error' => 'Rate limit exceeded. Maximum 30 requests per minute.'], 429);
}

$q = trim((string)($_GET['q'] ?? ''));
$docType = trim((string)($_GET['doc_type'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$cacheKey = md5($q . '|' . $docType . '|' . $page);
$cacheDir = dirname(__DIR__) . '/cache';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0755, true);
}
$cacheFile = $cacheDir . '/pub_' . $cacheKey . '.json';

// Serve from 60-second JSON cache if fresh
if (is_file($cacheFile) && (filemtime($cacheFile) + 60) > time()) {
    $cached = @file_get_contents($cacheFile);
    if ($cached !== false) {
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Cache: HIT');
        echo $cached;
        exit;
    }
}

try {
    $pdo = getDbConnection();

    $where = ["r.security_level = 'Public'"];
    $params = [];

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

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM records r {$whereSql}");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $sql = "SELECT r.id, r.reference_no, r.title, r.doc_type, r.status,
                   r.created_at, oo.name AS origin_office_name
            FROM records r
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

    $payload = json_encode([
        'records' => $records,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => (int)max(1, ceil($total / $limit)),
        ],
    ], JSON_UNESCAPED_UNICODE);

    @file_put_contents($cacheFile, $payload, LOCK_EX);

    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Cache: MISS');
    echo $payload;
    exit;
} catch (Throwable $e) {
    jsonResponse(['error' => 'Failed to load public records.'], 500);
}
