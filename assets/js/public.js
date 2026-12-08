'use strict';

(function () {
    const searchInput = document.getElementById('publicSearchInput');
    const docTypeSelect = document.getElementById('publicDocType');
    const recordsBody = document.getElementById('publicRecordsBody');
    const paginationBar = document.getElementById('publicPaginationBar');

    let debounceTimer = null;

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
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
        }
    });

    async function loadPublicRecords(page = 1) {
        const params = new URLSearchParams({
            q: searchInput ? searchInput.value.trim() : '',
            doc_type: docTypeSelect ? docTypeSelect.value : '',
            page: String(page),
        });

        try {
            const res = await fetch(`../api/public_records.php?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (!res.ok) {
                recordsBody.innerHTML = `<tr><td colspan="7" class="text-center">${escapeHtml(data.error || 'Unable to load records.')}</td></tr>`;
                return;
            }
            renderTable(data.records || []);
            renderPagination(data.pagination);
        } catch (err) {
            recordsBody.innerHTML = '<tr><td colspan="7" class="text-center">Network error while loading public records.</td></tr>';
        }
    }

    function renderTable(records) {
        if (!records.length) {
            recordsBody.innerHTML = '<tr><td colspan="7" class="text-center">No public records found.</td></tr>';
            return;
        }

        recordsBody.innerHTML = records.map((r) => `
            <tr>
                <td><strong>${escapeHtml(r.reference_no)}</strong></td>
                <td>${escapeHtml(r.title)}</td>
                <td>${escapeHtml(r.doc_type)}</td>
                <td>${escapeHtml(r.origin_office_name)}</td>
                <td><span class="badge badge-public">${escapeHtml(r.status)}</span></td>
                <td>${escapeHtml(r.created_at)}</td>
                <td>
                    <button type="button" class="btn btn-primary btn-sm btn-view" data-id="${escapeHtml(r.id)}" data-ref="${escapeHtml(r.reference_no)}">View</button>
                </td>
            </tr>
        `).join('');

        recordsBody.querySelectorAll('.btn-view').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('previewModalTitle').textContent = `Public Document: ${btn.dataset.ref}`;
                document.getElementById('previewFrame').src = `view_file.php?id=${encodeURIComponent(btn.dataset.id)}`;
                openModal('previewModal');
            });
        });
    }

    function renderPagination(pag) {
        if (!pag) return;
        paginationBar.innerHTML = '';
        const info = document.createElement('span');
        info.textContent = `Page ${pag.page} of ${pag.total_pages} (${pag.total} public records)`;
        const actions = document.createElement('div');
        actions.className = 'pagination-actions';

        if (pag.page > 1) {
            const prev = document.createElement('button');
            prev.type = 'button';
            prev.className = 'btn btn-outline btn-sm';
            prev.textContent = 'Previous';
            prev.addEventListener('click', () => loadPublicRecords(pag.page - 1));
            actions.appendChild(prev);
        }
        if (pag.page < pag.total_pages) {
            const next = document.createElement('button');
            next.type = 'button';
            next.className = 'btn btn-outline btn-sm';
            next.textContent = 'Next';
            next.addEventListener('click', () => loadPublicRecords(pag.page + 1));
            actions.appendChild(next);
        }
        paginationBar.appendChild(info);
        paginationBar.appendChild(actions);
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => loadPublicRecords(1), 300);
        });
    }
    if (docTypeSelect) {
        docTypeSelect.addEventListener('change', () => loadPublicRecords(1));
    }

    loadPublicRecords(1);
})();
