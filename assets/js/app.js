/**
 * assets/js/app.js — Internal Dashboard Controller
 * Purpose: Manages record search, KPI quick-filters, analytics charts, uploads, routing, and document previews.
 * Access: Authenticated Staff, Records Officer, Admin
 * Security: XSS-safe escapeHtml() rendering, CSRF form submission, client-side file pre-validation
 */
'use strict';

(function () {
    // =========================================================================
    // 1. STATE & DOM REFERENCES
    // =========================================================================
    const body = document.body;
    const userRole = body.dataset.userRole || 'staff';
    const userOffice = parseInt(body.dataset.userOffice || '0', 10);

    const searchInput = document.getElementById('searchInput');
    const filterDocType = document.getElementById('filterDocType');
    const filterStatus = document.getElementById('filterStatus');
    const filterSecurity = document.getElementById('filterSecurity');
    const recordsBody = document.getElementById('recordsBody');
    const paginationBar = document.getElementById('paginationBar');

    let currentPage = 1;
    let debounceTimer = null;
    let kpiStatusOverride = '';
    let kpiMyOffice = false;
    let kpiDueArchive = false;

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function showToast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        if (!container) return;
        const toast = document.createElement('div');
        toast.className = `toast toast-${type === 'error' ? 'error' : 'success'}`;
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 4000);
    }

    function openModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('hidden');
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
        if (id === 'previewModal') {
            const frame = document.getElementById('previewFrame');
            if (frame) frame.src = 'about:blank';
        }
    }

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
    });

    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) closeModal(backdrop.id);
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop:not(.hidden)').forEach((m) => closeModal(m.id));
            return;
        }
        if (e.key === '/' && searchInput) {
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
            if (tag !== 'input' && tag !== 'textarea' && tag !== 'select') {
                e.preventDefault();
                searchInput.focus();
            }
        }
    });

    function securityBadgeClass(level) {
        if (level === 'Public') return 'badge-public';
        if (level === 'Confidential') return 'badge-confidential';
        return 'badge-internal';
    }

    function isDueForArchive(retentionDate, status) {
        if (!retentionDate || status === 'Archived' || status === 'Disposed') return false;
        const today = new Date().toISOString().slice(0, 10);
        return retentionDate <= today;
    }

    function updateResetButton() {
        const resetBtn = document.getElementById('resetFiltersBtn');
        if (!resetBtn) return;
        const hasFilter = (searchInput && searchInput.value.trim() !== '') ||
            (filterDocType && filterDocType.value !== '') ||
            (filterStatus && filterStatus.value !== '') ||
            (filterSecurity && filterSecurity.value !== '');
        resetBtn.classList.toggle('hidden', !hasFilter);
    }

    async function loadRecords(page = 1) {
        currentPage = page;
        updateResetButton();
        const params = new URLSearchParams({
            q: searchInput ? searchInput.value.trim() : '',
            doc_type: filterDocType ? filterDocType.value : '',
            status: kpiStatusOverride || (filterStatus ? filterStatus.value : ''),
            security_level: filterSecurity ? filterSecurity.value : '',
            my_office: kpiMyOffice ? '1' : '',
            due_archive: kpiDueArchive ? '1' : '',
            page: String(page),
        });

        try {
            const res = await fetch(`../api/search_records.php?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (!res.ok) {
                showToast(data.error || 'Failed to load records.', 'error');
                return;
            }

            if (data.kpis) {
                document.getElementById('kpiTotal').textContent = data.kpis.total_accessible;
                document.getElementById('kpiPending').textContent = data.kpis.pending_review;
                document.getElementById('kpiMyOffice').textContent = data.kpis.routed_to_my_office;
                document.getElementById('kpiArchive').textContent = data.kpis.due_for_archiving;
                const archCard = document.getElementById('kpiArchiveCard');
                if (archCard) {
                    archCard.classList.toggle('kpi-alert-active', parseInt(data.kpis.due_for_archiving, 10) > 0);
                }
            }

            renderTable(data.records || []);
            renderPagination(data.pagination);
        } catch (err) {
            showToast('Network error while loading records.', 'error');
        }
    }

    function renderTable(records) {
        if (!records.length) {
            recordsBody.innerHTML = '<tr><td colspan="7" class="text-center">No matching records found.</td></tr>';
            return;
        }

        recordsBody.innerHTML = records.map((r) => {
            const dueBadge = isDueForArchive(r.retention_until, r.status)
                ? '<span class="badge badge-archive">Due for Archive</span>'
                : '';
            const canRoute = userRole !== 'staff' || parseInt(r.current_office_id, 10) === userOffice;
            const routeBtn = canRoute
                ? `<button type="button" class="btn btn-outline btn-sm btn-route" title="Route or update record status" data-id="${escapeHtml(r.id)}" data-ref="${escapeHtml(r.reference_no)}" data-title="${escapeHtml(r.title)}" data-version="${escapeHtml(r.version)}" data-office="${escapeHtml(r.current_office_id)}" data-status="${escapeHtml(r.status)}">Route</button>`
                : '';

            return `
                <tr>
                    <td>
                        <span class="ref-code">${escapeHtml(r.reference_no)}</span>
                        <span class="cell-sub">${escapeHtml(r.doc_type)} &middot; ${escapeHtml(r.origin_office_code)}</span>
                    </td>
                    <td>${escapeHtml(r.title)}</td>
                    <td><span class="badge ${securityBadgeClass(r.security_level)}">${escapeHtml(r.security_level)}</span></td>
                    <td>${escapeHtml(r.status)}${dueBadge}</td>
                    <td>${escapeHtml(r.current_office_code)} - ${escapeHtml(r.current_office_name)}</td>
                    <td>${escapeHtml(r.retention_until)}</td>
                    <td>
                        <div class="action-group">
                            <button type="button" class="btn btn-primary btn-sm btn-view" title="Preview document in browser" data-id="${escapeHtml(r.id)}" data-ref="${escapeHtml(r.reference_no)}">View</button>
                            ${routeBtn}
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        recordsBody.querySelectorAll('.btn-view').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('previewModalTitle').textContent = `Document Preview: ${btn.dataset.ref}`;
                document.getElementById('previewFrame').src = `view_file.php?id=${encodeURIComponent(btn.dataset.id)}`;
                openModal('previewModal');
            });
        });

        recordsBody.querySelectorAll('.btn-route').forEach((btn) => {
            btn.addEventListener('click', () => openRouteModal(btn.dataset));
        });
    }

    function renderPagination(pag) {
        if (!pag) return;
        paginationBar.innerHTML = '';
        const info = document.createElement('span');
        info.textContent = `Page ${pag.page} of ${pag.total_pages} (${pag.total} total records)`;
        const actions = document.createElement('div');
        actions.className = 'pagination-actions';

        if (pag.page > 1) {
            const prev = document.createElement('button');
            prev.type = 'button';
            prev.className = 'btn btn-outline btn-sm';
            prev.textContent = 'Previous';
            prev.addEventListener('click', () => loadRecords(pag.page - 1));
            actions.appendChild(prev);
        }
        if (pag.page < pag.total_pages) {
            const next = document.createElement('button');
            next.type = 'button';
            next.className = 'btn btn-outline btn-sm';
            next.textContent = 'Next';
            next.addEventListener('click', () => loadRecords(pag.page + 1));
            actions.appendChild(next);
        }
        paginationBar.appendChild(info);
        paginationBar.appendChild(actions);
    }

    // Search & filter listeners with 300ms debounce
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                loadRecords(1);
                loadDashboardStats();
            }, 300);
        });
    }
    [filterDocType, filterStatus, filterSecurity].forEach((sel) => {
        if (sel) sel.addEventListener('change', () => {
            if (sel === filterStatus) kpiStatusOverride = '';
            loadRecords(1);
            loadDashboardStats();
        });
    });

    const resetFiltersBtn = document.getElementById('resetFiltersBtn');
    if (resetFiltersBtn) {
        resetFiltersBtn.addEventListener('click', () => {
            kpiStatusOverride = '';
            kpiMyOffice = false;
            kpiDueArchive = false;
            if (searchInput) searchInput.value = '';
            if (filterDocType) filterDocType.value = '';
            if (filterStatus) filterStatus.value = '';
            if (filterSecurity) filterSecurity.value = '';
            loadRecords(1);
            loadDashboardStats();
        });
    }

    // Upload Modal
    const openUploadBtn = document.getElementById('openUploadBtn');
    const uploadForm = document.getElementById('uploadForm');
    if (openUploadBtn && uploadForm) {
        openUploadBtn.addEventListener('click', () => {
            document.getElementById('uploadWarning').classList.add('hidden');
            openModal('uploadModal');
        });

        uploadForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const warningEl = document.getElementById('uploadWarning');
            warningEl.classList.add('hidden');

            const fileInput = document.getElementById('uploadFile');
            const file = fileInput.files[0];
            if (!file) return;

            const allowedExts = ['.pdf', '.jpg', '.jpeg', '.png'];
            const lowerName = file.name.toLowerCase();
            const validExt = allowedExts.some((ext) => lowerName.endsWith(ext));
            if (!validExt || file.size > 10 * 1024 * 1024) {
                warningEl.textContent = 'File must be PDF, JPG, or PNG and 10MB or smaller.';
                warningEl.classList.remove('hidden');
                return;
            }

            const submitBtn = uploadForm.querySelector('button[type="submit"]');
            const origText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Processing...';

            try {
                const res = await fetch('../api/upload_record.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(uploadForm),
                });
                const data = await res.json();
                if (!res.ok) {
                    warningEl.textContent = data.error || 'Upload failed.';
                    warningEl.classList.remove('hidden');
                } else {
                    showToast(data.message || 'Record registered.');
                    uploadForm.reset();
                    closeModal('uploadModal');
                    loadRecords(1);
                }
            } catch (err) {
                showToast('Network error during upload.', 'error');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = origText;
            }
        });
    }

    // Route Modal
    async function openRouteModal(ds) {
        document.getElementById('routeRecordId').value = ds.id;
        document.getElementById('routeVersion').value = ds.version;
        document.getElementById('routeToOffice').value = ds.office;
        document.getElementById('routeStatus').value = ds.status;
        document.getElementById('routeRemarks').value = '';
        document.getElementById('routeRecordSummary').textContent = `${ds.ref} — ${ds.title} (v${ds.version})`;

        const timeline = document.getElementById('routingTimeline');
        timeline.innerHTML = '<li>Loading history...</li>';
        openModal('routeModal');

        try {
            const res = await fetch(`../api/route_record.php?record_id=${encodeURIComponent(ds.id)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (!res.ok) {
                timeline.innerHTML = `<li>${escapeHtml(data.error || 'Failed to load history.')}</li>`;
                return;
            }
            if (!data.history || !data.history.length) {
                timeline.innerHTML = '<li>No routing history yet.</li>';
                return;
            }
            timeline.innerHTML = data.history.map((h) => `
                <li>
                    <strong>${escapeHtml(h.status_assigned)}</strong> &mdash;
                    ${escapeHtml(h.from_office_name)} &rarr; ${escapeHtml(h.to_office_name)}<br>
                    <small>${escapeHtml(h.routed_by_name)} on ${escapeHtml(h.routed_at)}</small>
                    ${h.remarks ? `<div>${escapeHtml(h.remarks)}</div>` : ''}
                    ${h.attached_original_name ? `<div class="timeline-attachment"><button type="button" class="btn btn-outline btn-sm btn-view-version" data-routing-id="${escapeHtml(h.routing_id)}" data-name="${escapeHtml(h.attached_original_name)}">View Attached Version (${escapeHtml(h.attached_original_name)})</button></div>` : ''}
                </li>
            `).join('');

            timeline.querySelectorAll('.btn-view-version').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.getElementById('previewModalTitle').textContent = `Version Preview: ${btn.dataset.name}`;
                    document.getElementById('previewFrame').src = `view_file.php?routing_id=${encodeURIComponent(btn.dataset.routingId)}`;
                    openModal('previewModal');
                });
            });
        } catch (err) {
            timeline.innerHTML = '<li>Error loading routing history.</li>';
        }
    }

    const routeForm = document.getElementById('routeForm');
    if (routeForm) {
        routeForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = routeForm.querySelector('button[type="submit"]');
            const origText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Processing...';

            try {
                const res = await fetch('../api/route_record.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(routeForm),
                });
                const data = await res.json();
                if (!res.ok) {
                    showToast(data.error || 'Failed to route record.', 'error');
                } else {
                    showToast(data.message || 'Record routed.');
                    closeModal('routeModal');
                    loadRecords(currentPage);
                }
            } catch (err) {
                showToast('Network error while routing record.', 'error');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = origText;
            }
        });
    }

    async function loadDashboardStats() {
        if (!window.RMSCharts) return;
        const df = document.getElementById('statDateFrom');
        const dt = document.getElementById('statDateTo');
        const src = document.getElementById('statSource');
        const activeStatus = kpiStatusOverride || (filterStatus ? filterStatus.value : '');
        const params = new URLSearchParams({
            date_from: df ? df.value : '',
            date_to: dt ? dt.value : '',
            source: src ? src.value : '',
            status: activeStatus,
            doc_type: filterDocType ? filterDocType.value : '',
            q: searchInput ? searchInput.value.trim() : '',
        });
        try {
            const res = await fetch(`../api/dashboard_stats.php?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (res.ok) {
                window.RMSCharts.drawBarChart('statusChart', data.status_breakdown || [], data.selected_status || '', (clickedStatus) => {
                    kpiStatusOverride = '';
                    if (filterStatus) {
                        filterStatus.value = (filterStatus.value === clickedStatus) ? '' : clickedStatus;
                    }
                    loadRecords(1);
                    loadDashboardStats();
                });
                window.RMSCharts.drawLineChart('trendChart', data.monthly_trend || []);
            }
        } catch (err) {
            // Silent fallback
        }
    }

    const applyStatsBtn = document.getElementById('applyStatsFilter');
    if (applyStatsBtn) {
        applyStatsBtn.addEventListener('click', () => {
            loadRecords(1);
            loadDashboardStats();
        });
    }

    document.querySelectorAll('[data-kpi-filter]').forEach((card) => {
        card.addEventListener('click', () => {
            const mode = card.dataset.kpiFilter;
            if (searchInput) searchInput.value = '';
            if (filterDocType) filterDocType.value = '';
            if (filterSecurity) filterSecurity.value = '';
            if (filterStatus) filterStatus.value = '';
            kpiStatusOverride = mode === 'pending' ? 'pending_review' : '';
            kpiMyOffice = mode === 'my_office';
            kpiDueArchive = mode === 'archive';
            loadRecords(1);
            loadDashboardStats();
            const tableCard = document.querySelector('.table-card');
            if (tableCard) tableCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    loadRecords(1);
    loadDashboardStats();
})();
