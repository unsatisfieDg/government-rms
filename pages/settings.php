<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

sendSecurityHeaders();
$admin = requireRole(['admin'], false);
$csrfToken = getCsrfToken();

$pdo = getDbConnection();
$settings = getSystemSettings($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - <?= e($settings['system_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div id="toastContainer" class="toast-container" aria-live="polite"></div>

    <div class="app-shell">
        <?php $user = $admin; $activePage = 'settings'; require __DIR__ . '/../config/sidebar.php'; ?>

        <main class="main-content app-content">
            <div class="page-header">
                <h2>System Settings</h2>
                <p><?= e($settings['org_name']) ?> &mdash; Agency &amp; Workflow Configuration</p>
            </div>
        <section class="card">
            <h2>Agency &amp; System Configuration</h2>
            <form id="settingsForm">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="sName">System Name</label>
                        <input type="text" id="sName" name="system_name" required class="form-control" value="<?= e($settings['system_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="sOrg">Organization Name</label>
                        <input type="text" id="sOrg" name="org_name" required class="form-control" value="<?= e($settings['org_name']) ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="sDiv">Office / Division</label>
                        <input type="text" id="sDiv" name="office_division" required class="form-control" value="<?= e($settings['office_division']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="sRepTitle">Default Report Title</label>
                        <input type="text" id="sRepTitle" name="report_title" required class="form-control" value="<?= e($settings['report_title']) ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="sPrefix">Document Code Prefix (e.g. RMS)</label>
                        <input type="text" id="sPrefix" name="doc_code_prefix" required maxlength="15" class="form-control" value="<?= e($settings['doc_code_prefix']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="sMaxMb">Max Upload Size (MB, 1–50)</label>
                        <input type="number" id="sMaxMb" name="max_upload_mb" required min="1" max="50" class="form-control" value="<?= e($settings['max_upload_mb']) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="sSources">Allowed Sources (comma-separated)</label>
                    <input type="text" id="sSources" name="allowed_sources" required class="form-control" value="<?= e($settings['allowed_sources']) ?>">
                </div>

                <div class="form-group">
                    <label for="sStatuses">Workflow Statuses (comma-separated)</label>
                    <input type="text" id="sStatuses" name="workflow_statuses" required class="form-control" value="<?= e($settings['workflow_statuses']) ?>">
                </div>

                <div class="form-group">
                    <label for="sAdminPw">Your Admin Current Password (Required to Save)</label>
                    <input type="password" id="sAdminPw" name="current_password" required class="form-control">
                </div>

                <button type="submit" class="btn btn-primary">Save Settings</button>
            </form>
        </section>

        <section class="card">
            <h2>Database Backup</h2>
            <p class="helper-text">Download a complete SQL snapshot of all system tables for archival or disaster recovery.</p>
            <form method="POST" action="../api/backup_db.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="form-group">
                    <label for="bAdminPw">Your Admin Current Password (Required)</label>
                    <input type="password" id="bAdminPw" name="current_password" required class="form-control">
                </div>
                <button type="submit" class="btn btn-outline">Download SQL Backup</button>
            </form>
        </section>
    </main>
    </div>

    <script src="../assets/js/admin.js"></script>
</body>
</html>
