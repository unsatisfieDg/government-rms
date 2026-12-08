/**
 * assets/js/reports.js — Monitoring Reports Controller
 * Purpose: Handles report filtering, single-row & full-report Print-to-PDF triggers, and CSV export links.
 * Access: Authenticated Staff, Records Officer, Admin
 * Security: URLSearchParams encoding, zero inline scripts
 */
'use strict';

(function () {
    const dateFrom = document.getElementById('repDateFrom');
    const dateTo = document.getElementById('repDateTo');
    const sourceSel = document.getElementById('repSource');
    const statusSel = document.getElementById('repStatus');
    const applyBtn = document.getElementById('applyReportFilter');
    const printBtn = document.getElementById('printReportBtn');
    const csvLink = document.getElementById('csvExportLink');
    const printRangeLabel = document.getElementById('printRangeLabel');

    function updateCsvHref() {
        if (!csvLink) return;
        const params = new URLSearchParams({
            date_from: dateFrom ? dateFrom.value : '',
            date_to: dateTo ? dateTo.value : '',
            source_agency: sourceSel ? sourceSel.value : '',
            status: statusSel ? statusSel.value : '',
        });
        csvLink.href = `../api/export_report.php?${params.toString()}`;
    }

    if (applyBtn) {
        applyBtn.addEventListener('click', () => {
            const params = new URLSearchParams({
                date_from: dateFrom ? dateFrom.value : '',
                date_to: dateTo ? dateTo.value : '',
                source_agency: sourceSel ? sourceSel.value : '',
                status: statusSel ? statusSel.value : '',
            });
            window.location.href = `reports.php?${params.toString()}`;
        });
    }

    if (printBtn) {
        printBtn.addEventListener('click', () => {
            document.querySelectorAll('.report-row.print-hide').forEach((row) => row.classList.remove('print-hide'));
            if (printRangeLabel) {
                const f = dateFrom && dateFrom.value ? dateFrom.value : 'Start';
                const t = dateTo && dateTo.value ? dateTo.value : 'Present';
                printRangeLabel.textContent = `Period: ${f} to ${t} | Generated: ${new Date().toLocaleString()}`;
            }
            window.print();
        });
    }

    document.querySelectorAll('.btn-print-row').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetRow = btn.closest('.report-row');
            document.querySelectorAll('.report-row').forEach((row) => {
                if (row !== targetRow) row.classList.add('print-hide');
                else row.classList.remove('print-hide');
            });
            if (printRangeLabel) {
                printRangeLabel.textContent = `Single Record Report | Generated: ${new Date().toLocaleString()}`;
            }
            window.print();
        });
    });

    window.addEventListener('afterprint', () => {
        document.querySelectorAll('.report-row.print-hide').forEach((row) => row.classList.remove('print-hide'));
    });

    [dateFrom, dateTo, sourceSel, statusSel].forEach((el) => {
        if (el) el.addEventListener('change', updateCsvHref);
    });

    updateCsvHref();
})();
