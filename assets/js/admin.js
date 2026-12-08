/**
 * assets/js/admin.js — Admin User Management & System Settings Controller
 * Purpose: Handles AJAX user creation, status toggling, password resets, and system settings updates.
 * Access: System Admin Only
 * Security: CSRF token submission, double-submit prevention, textContent toast notifications
 */
'use strict';

(function () {
    function showToast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        if (!container) return;
        const toast = document.createElement('div');
        toast.className = `toast toast-${type === 'error' ? 'error' : 'success'}`;
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 4000);
    }

    // Create User Form
    const createUserForm = document.getElementById('createUserForm');
    if (createUserForm) {
        createUserForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = createUserForm.querySelector('button[type="submit"]');
            const orig = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'Processing...';
            try {
                const res = await fetch('../api/manage_users.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(createUserForm),
                });
                const data = await res.json();
                if (!res.ok) {
                    showToast(data.error || 'Failed to create user.', 'error');
                } else {
                    showToast(data.message || 'User created.');
                    setTimeout(() => window.location.reload(), 800);
                }
            } catch (err) {
                showToast('Network error.', 'error');
            } finally {
                btn.disabled = false;
                btn.textContent = orig;
            }
        });
    }

    // Toggle User Status
    document.querySelectorAll('.btn-toggle-user').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const fd = new FormData();
            fd.append('csrf_token', document.body.dataset.csrf || '');
            fd.append('action', 'toggle_status');
            fd.append('user_id', btn.dataset.id);

            btn.disabled = true;
            try {
                const res = await fetch('../api/manage_users.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd,
                });
                const data = await res.json();
                if (!res.ok) showToast(data.error || 'Failed.', 'error');
                else {
                    showToast(data.message || 'Updated.');
                    setTimeout(() => window.location.reload(), 700);
                }
            } catch (err) {
                showToast('Network error.', 'error');
            } finally {
                btn.disabled = false;
            }
        });
    });

    // Reset Password Modal
    const resetModal = document.getElementById('resetModal');
    const resetForm = document.getElementById('resetPasswordForm');
    document.querySelectorAll('.btn-reset-pw').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('resetUserId').value = btn.dataset.id;
            document.getElementById('resetUserLabel').textContent = `Reset password for: ${btn.dataset.email}`;
            if (resetModal) resetModal.classList.remove('hidden');
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const m = document.getElementById(btn.dataset.closeModal);
            if (m) m.classList.add('hidden');
        });
    });

    if (resetForm) {
        resetForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = resetForm.querySelector('button[type="submit"]');
            const orig = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'Processing...';
            try {
                const res = await fetch('../api/manage_users.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(resetForm),
                });
                const data = await res.json();
                if (!res.ok) showToast(data.error || 'Failed.', 'error');
                else {
                    showToast(data.message || 'Password reset.');
                    resetForm.reset();
                    if (resetModal) resetModal.classList.add('hidden');
                }
            } catch (err) {
                showToast('Network error.', 'error');
            } finally {
                btn.disabled = false;
                btn.textContent = orig;
            }
        });
    }

    // Settings Form
    const settingsForm = document.getElementById('settingsForm');
    if (settingsForm) {
        settingsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = settingsForm.querySelector('button[type="submit"]');
            const orig = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'Saving...';
            try {
                const res = await fetch('../api/manage_settings.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(settingsForm),
                });
                const data = await res.json();
                if (!res.ok) showToast(data.error || 'Failed to save settings.', 'error');
                else {
                    showToast(data.message || 'Settings saved.');
                    setTimeout(() => window.location.reload(), 800);
                }
            } catch (err) {
                showToast('Network error.', 'error');
            } finally {
                btn.disabled = false;
                btn.textContent = orig;
            }
        });
    }
})();
