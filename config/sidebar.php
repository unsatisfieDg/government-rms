<?php
declare(strict_types=1);

/**
 * Shared Fixed Left-Hand Sidebar Partial
 * Expects: $pdo (PDO), $user (array), $settings (array), $activePage (string)
 */

$officeCode = 'OFFICE';
try {
    $offStmt = $pdo->prepare('SELECT code FROM offices WHERE id = :id LIMIT 1');
    $offStmt->execute([':id' => (int)$user['office_id']]);
    $offRow = $offStmt->fetch();
    if ($offRow && !empty($offRow['code'])) {
        $officeCode = $offRow['code'];
    }
} catch (Throwable $e) {
    // Fallback to default label
}
?>
<aside class="sidebar" aria-label="Main Navigation">
    <div class="sidebar-brand">
        <h1><?= e($settings['system_name']) ?></h1>
        <span class="sidebar-office-badge"><?= e($officeCode) ?></span>
    </div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="sidebar-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        <a href="reports.php" class="sidebar-link <?= $activePage === 'reports' ? 'active' : '' ?>">Monitoring Reports</a>
        <?php if ($user['role'] === 'admin'): ?>
            <a href="audit_logs.php" class="sidebar-link <?= $activePage === 'audit_logs' ? 'active' : '' ?>">Audit Trail</a>
            <a href="users.php" class="sidebar-link <?= $activePage === 'users' ? 'active' : '' ?>">User Management</a>
            <a href="settings.php" class="sidebar-link <?= $activePage === 'settings' ? 'active' : '' ?>">System Settings</a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <strong><?= e($user['full_name']) ?></strong>
            <span class="sidebar-role-badge"><?= e($user['role']) ?></span>
        </div>
        <a href="logout.php" class="sidebar-logout">Logout</a>
    </div>
</aside>
