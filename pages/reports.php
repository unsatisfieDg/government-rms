<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

sendSecurityHeaders();
$user = requireLogin(false);
session_write_close();

$pdo = getDbConnection();
$settings = getSystemSettings($pdo);
$sources = array_filter(array_map('trim', explode(',', $settings['allowed_sources'])));

$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo = trim((string)($_GET['date_to'] ?? ''));
$source = trim((string)($_GET['source_agency'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));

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
$stmt = $pdo->prepare(
    "SELECT r.reference_no, r.title, r.doc_type, r.source_agency, r.status,
            co.name AS current_office_name, r.date_received_source, r.endorsement_date,
            r.date_mailed, r.tracking_no
     FROM records r
     INNER JOIN offices co ON r.current_office_id = co.id
     {$whereSql}
     ORDER BY r.created_at DESC, r.id DESC
     LIMIT 200"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Reports - <?= e($settings['system_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/print.css">
</head>
<body>
    <div class="app-shell">
        <?php $activePage = 'reports'; require __DIR__ . '/../config/sidebar.php'; ?>

        <main class="main-content app-content">
            <div class="page-header no-print">
                <h2>Monitoring Reports</h2>
                <p><?= e($settings['org_name']) ?> &mdash; Print-to-PDF &amp; CSV Export</p>
            </div>
        <div class="print-header print-only">
            <h2><?= e($settings['org_name']) ?></h2>
            <p><?= e($settings['office_division']) ?></p>
            <p><strong><?= e($settings['report_title']) ?></strong></p>
            <p id="printRangeLabel"></p>
        </div>

        <section class="toolbar card no-print">
            <div class="toolbar-row">
                <input type="date" id="repDateFrom" class="form-control" value="<?= e($dateFrom) ?>" aria-label="Date From">
                <input type="date" id="repDateTo" class="form-control" value="<?= e($dateTo) ?>" aria-label="Date To">
                <select id="repSource" class="form-control" aria-label="Source Agency">
                    <option value="">All Sources</option>
                    <?php foreach ($sources as $s): ?>
                        <option value="<?= e($s) ?>" <?= ($source === $s) ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="repStatus" class="form-control" aria-label="Workflow Status">
                    <option value="">All Statuses</option>
                    <?php foreach (['Pending', 'In Review', 'Approved', 'Archived', 'Disposed'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= ($status === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" id="applyReportFilter" class="btn btn-primary">Filter</button>
                <button type="button" id="printReportBtn" class="btn btn-outline">Print / Save as PDF</button>
                <a id="csvExportLink" href="../api/export_report.php" class="btn btn-primary">Download Sheet Report (.CSV)</a>
            </div>
        </section>

        <section class="card table-card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Reference No.</th>
                            <th>Title</th>
                            <th>Source / Agency</th>
                            <th>Status</th>
                            <th>Current Office</th>
                            <th>Received</th>
                            <th>Endorsed</th>
                            <th>Mailed / Tracking</th>
                            <th class="no-print">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="9" class="text-center">No records match the selected filters.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rows as $r): ?>
                                <tr class="report-row">
                                    <td><strong><?= e($r['reference_no']) ?></strong></td>
                                    <td><?= e($r['title']) ?></td>
                                    <td><?= e($r['source_agency'] ?? '-') ?></td>
                                    <td><?= e($r['status']) ?></td>
                                    <td><?= e($r['current_office_name']) ?></td>
                                    <td><?= e($r['date_received_source'] ?? '-') ?></td>
                                    <td><?= e($r['endorsement_date'] ?? '-') ?></td>
                                    <td><?= e(trim(($r['date_mailed'] ?? '') . ' ' . ($r['tracking_no'] ?? '')) ?: '-') ?></td>
                                    <td class="no-print">
                                        <button type="button" class="btn btn-outline btn-sm btn-print-row">Print</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="print-footer print-only">
            <div class="signature-box">
                <div class="signature-line">Prepared By: <?= e($user['full_name']) ?></div>
            </div>
            <div class="signature-box">
                <div class="signature-line">Certified Correct By: Records Officer / Division Head</div>
            </div>
        </div>
    </main>
    </div>

    <script src="../assets/js/reports.js"></script>
</body>
</html>
