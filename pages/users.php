<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

sendSecurityHeaders();
$admin = requireRole(['admin'], false);
$csrfToken = getCsrfToken();

$pdo = getDbConnection();
$settings = getSystemSettings($pdo);
$offices = $pdo->query('SELECT id, code, name FROM offices ORDER BY name ASC')->fetchAll();
$users = $pdo->query(
    'SELECT u.id, u.full_name, u.email, u.role, u.is_active, u.created_at, o.code AS office_code, o.name AS office_name
     FROM users u
     INNER JOIN offices o ON u.office_id = o.id
     ORDER BY u.id ASC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - <?= e($settings['system_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body data-csrf="<?= e($csrfToken) ?>">
    <div id="toastContainer" class="toast-container" aria-live="polite"></div>

    <div class="app-shell">
        <?php $user = $admin; $activePage = 'users'; require __DIR__ . '/../config/sidebar.php'; ?>

        <main class="main-content app-content">
            <div class="page-header">
                <h2>User Management</h2>
                <p><?= e($settings['org_name']) ?> &mdash; Employee Accounts &amp; Access</p>
            </div>
        <section class="card">
            <h2>Create New Employee Account</h2>
            <form id="createUserForm">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="create_user">
                <div class="form-row">
                    <div class="form-group">
                        <label for="uName">Full Name</label>
                        <input type="text" id="uName" name="full_name" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="uEmail">Agency Email</label>
                        <input type="email" id="uEmail" name="email" required class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="uPass">Password (min 10 chars, upper/lower/number/special)</label>
                        <input type="password" id="uPass" name="password" required minlength="10" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="uRole">Role</label>
                        <select id="uRole" name="role" class="form-control" required>
                            <option value="staff">Staff (Dept. Employee)</option>
                            <option value="records_officer">Records Officer</option>
                            <option value="admin">System Admin</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="uOffice">Assigned Office</label>
                    <select id="uOffice" name="office_id" class="form-control" required>
                        <?php foreach ($offices as $off): ?>
                            <option value="<?= (int)$off['id'] ?>"><?= e($off['code'] . ' - ' . $off['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Create User</button>
            </form>
        </section>

        <section class="card table-card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Office</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= e($u['full_name']) ?></td>
                                <td><?= e($u['email']) ?></td>
                                <td><?= e($u['role']) ?></td>
                                <td><?= e($u['office_code'] . ' - ' . $u['office_name']) ?></td>
                                <td>
                                    <?php if ((int)$u['is_active'] === 1): ?>
                                        <span class="badge badge-public">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-confidential">Deactivated</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                                            <button type="button" class="btn btn-outline btn-sm btn-toggle-user" data-id="<?= (int)$u['id'] ?>">
                                                <?= ((int)$u['is_active'] === 1) ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-primary btn-sm btn-reset-pw" data-id="<?= (int)$u['id'] ?>" data-email="<?= e($u['email']) ?>">Reset Password</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
    </div>

    <div id="resetModal" class="modal-backdrop hidden" role="dialog" aria-modal="true">
        <div class="modal-dialog">
            <div class="modal-header">
                <h2>Reset User Password</h2>
                <button type="button" class="modal-close" data-close-modal="resetModal" aria-label="Close">&times;</button>
            </div>
            <form id="resetPasswordForm">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" id="resetUserId" name="user_id" value="">
                <div class="modal-body">
                    <p id="resetUserLabel"></p>
                    <div class="form-group">
                        <label for="newPw">New Strong Password (min 10 chars)</label>
                        <input type="password" id="newPw" name="password" required minlength="10" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="resetAdminPw">Your Admin Current Password (Required)</label>
                        <input type="password" id="resetAdminPw" name="current_password" required class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-close-modal="resetModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Password</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../assets/js/admin.js"></script>
</body>
</html>
