<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

sendSecurityHeaders();
$user = requireRole(['admin'], false);
session_write_close();

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;

$pdo = getDbConnection();
$settings = getSystemSettings($pdo);
$total = (int)$pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
$totalPages = (int)max(1, ceil($total / $limit));

$stmt = $pdo->prepare(
    'SELECT a.id, a.user_id, a.record_id, a.action, a.details, a.ip_address, a.row_hash, a.created_at,
            u.full_name AS user_name, u.email AS user_email,
            r.reference_no
     FROM audit_logs a
     LEFT JOIN users u ON a.user_id = u.id
     LEFT JOIN records r ON a.record_id = r.id
     ORDER BY a.created_at DESC, a.id DESC
     LIMIT :limit OFFSET :offset'
);
$stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();

// Verify tamper-evident hash chain across all rows with row_hash
$chainRows = $pdo->query('SELECT id, user_id, record_id, action, details, ip_address, row_hash FROM audit_logs ORDER BY id ASC')->fetchAll();
$tamperedIds = [];
$prevHash = 'GENESIS';
foreach ($chainRows as $cr) {
    if ($cr['row_hash'] === '') {
        // Legacy pre-migration row
        continue;
    }
    $expectedPayload = $prevHash . '|' . ($cr['user_id'] ?? '0') . '|' . ($cr['record_id'] ?? '0') . '|' . $cr['action'] . '|' . ($cr['details'] ?? '') . '|' . $cr['ip_address'];
    $expectedHash = hash('sha256', $expectedPayload);
    if (!hash_equals($expectedHash, $cr['row_hash'])) {
        $tamperedIds[(int)$cr['id']] = true;
    }
    $prevHash = $cr['row_hash'];
}
$tamperedCount = count($tamperedIds);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Audit Logs - Government Records Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="app-shell">
        <?php $activePage = 'audit_logs'; require __DIR__ . '/../config/sidebar.php'; ?>

        <main class="main-content app-content">
            <div class="page-header">
                <h2>Audit Trail</h2>
                <p><?= e($settings['org_name']) ?> &mdash; Immutable Compliance &amp; Activity Log</p>
            </div>

            <?php if ($tamperedCount === 0): ?>
                <div class="alert alert-success" role="status">Audit Chain Verified (0 Tampered Records)</div>
            <?php else: ?>
                <div class="alert alert-danger" role="alert">Integrity Warning: <?= (int)$tamperedCount ?> tampered audit record(s) detected!</div>
            <?php endif; ?>
        <section class="card table-card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Action</th>
                            <th>User</th>
                            <th>Record Ref</th>
                            <th>Details</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr><td colspan="6" class="text-center">No audit logs recorded.</td></tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <?php $isTampered = !empty($tamperedIds[(int)$log['id']]); ?>
                                <tr class="<?= $isTampered ? 'row-tampered' : '' ?>">
                                    <td><?= e($log['created_at']) ?></td>
                                    <td><span class="badge badge-internal"><?= e($log['action']) ?></span></td>
                                    <td><?= e($log['user_name'] ? $log['user_name'] . ' (' . $log['user_email'] . ')' : 'Public / System') ?></td>
                                    <td><?= e($log['reference_no'] ?? '-') ?></td>
                                    <td><?= e($log['details'] ?? '') ?></td>
                                    <td><?= e($log['ip_address']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="pagination-bar">
                <span>Page <?= (int)$page ?> of <?= (int)$totalPages ?> (<?= (int)$total ?> total entries)</span>
                <div class="pagination-actions">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= (int)($page - 1) ?>" class="btn btn-outline btn-sm">Previous</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= (int)($page + 1) ?>" class="btn btn-outline btn-sm">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>
    </div>
</body>
</html>
