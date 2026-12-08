<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

sendSecurityHeaders();
$user = requireLogin(false);
$csrfToken = getCsrfToken();

$pdo = getDbConnection();
$settings = getSystemSettings($pdo);
$sources = array_filter(array_map('trim', explode(',', $settings['allowed_sources'])));
$offices = $pdo->query('SELECT id, code, name FROM offices ORDER BY name ASC')->fetchAll();
$canUpload = in_array($user['role'], ['records_officer', 'admin'], true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= e($settings['system_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body data-user-role="<?= e($user['role']) ?>" data-user-office="<?= (int)$user['office_id'] ?>" data-csrf="<?= e($csrfToken) ?>">
    <div id="toastContainer" class="toast-container" aria-live="polite"></div>

    <div class="app-shell">
        <?php $activePage = 'dashboard'; require __DIR__ . '/../config/sidebar.php'; ?>

        <main class="main-content app-content">
            <div class="page-header">
                <h2>Records Dashboard</h2>
                <p><?= e($settings['org_name']) ?> &mdash; Internal Records &amp; Analytics</p>
            </div>
        <!-- V2 Date & Source Analytics Filter Bar -->
        <section class="toolbar card">
            <div class="analytics-filter-grid">
                <div class="filter-field">
                    <label for="statDateFrom" class="micro-label">Date From</label>
                    <input type="date" id="statDateFrom" class="form-control">
                </div>
                <div class="filter-field">
                    <label for="statDateTo" class="micro-label">Date To</label>
                    <input type="date" id="statDateTo" class="form-control">
                </div>
                <div class="filter-field">
                    <label for="statSource" class="micro-label">Source / Agency</label>
                    <select id="statSource" class="form-control">
                        <option value="">All Sources / Agencies</option>
                        <?php foreach ($sources as $s): ?>
                            <option value="<?= e($s) ?>"><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="button" id="applyStatsFilter" class="btn btn-primary">Apply Filter</button>
                </div>
            </div>
        </section>

        <!-- 4 KPI Summary Cards -->
        <section class="kpi-grid" aria-label="Records Summary">
            <article class="kpi-card kpi-primary" data-kpi-filter="all" title="Click to show all accessible records">
                <span class="kpi-label">Total Accessible Records</span>
                <strong class="kpi-value" id="kpiTotal">0</strong>
                <span class="kpi-sub">All active &amp; archived files</span>
            </article>
            <article class="kpi-card kpi-pending" data-kpi-filter="pending" title="Click to filter Pending records">
                <span class="kpi-label">Pending Review</span>
                <strong class="kpi-value" id="kpiPending">0</strong>
                <span class="kpi-sub">Awaiting office action</span>
            </article>
            <article class="kpi-card kpi-office" data-kpi-filter="my_office" title="Click to filter records in your office">
                <span class="kpi-label">Routed to My Office</span>
                <strong class="kpi-value" id="kpiMyOffice">0</strong>
                <span class="kpi-sub">Currently in your queue</span>
            </article>
            <article class="kpi-card kpi-warning" id="kpiArchiveCard" data-kpi-filter="archive" title="Click to view records due for archiving">
                <span class="kpi-label">Due for Archiving</span>
                <strong class="kpi-value" id="kpiArchive">0</strong>
                <span class="kpi-sub">R.A. 9470 retention deadline</span>
            </article>
        </section>

        <!-- V2 Zero-CDN HTML5 Canvas Charts -->
        <section class="charts-grid" aria-label="Analytics Charts">
            <article class="card chart-card">
                <h3>Document Status Breakdown</h3>
                <canvas id="statusChart" width="520" height="240"></canvas>
            </article>
            <article class="card chart-card">
                <h3>Monthly Document Trend</h3>
                <canvas id="trendChart" width="520" height="240"></canvas>
            </article>
        </section>

        <!-- Search & Filter Toolbar -->
        <section class="toolbar card">
            <div class="toolbar-row">
                <input type="search" id="searchInput" class="form-control" placeholder="Search by reference no. or title..." aria-label="Search records">
                <select id="filterDocType" class="form-control" aria-label="Filter by document type">
                    <option value="">All Document Types</option>
                    <option value="Ordinance">Ordinance</option>
                    <option value="Resolution">Resolution</option>
                    <option value="Memorandum">Memorandum</option>
                    <option value="Contract">Contract</option>
                    <option value="Financial Report">Financial Report</option>
                    <option value="Correspondence">Correspondence</option>
                    <option value="Other">Other</option>
                </select>
                <select id="filterStatus" class="form-control" aria-label="Filter by status">
                    <option value="">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="In Review">In Review</option>
                    <option value="Approved">Approved</option>
                    <option value="Archived">Archived</option>
                    <option value="Disposed">Disposed</option>
                </select>
                <select id="filterSecurity" class="form-control" aria-label="Filter by security level">
                    <option value="">All Security Levels</option>
                    <option value="Public">Public</option>
                    <option value="Internal">Internal</option>
                    <option value="Confidential">Confidential</option>
                </select>
                <button type="button" id="resetFiltersBtn" class="reset-filters-link hidden">Reset Filters</button>
                <?php if ($canUpload): ?>
                    <button type="button" id="openUploadBtn" class="btn btn-primary">+ Register Record</button>
                <?php endif; ?>
            </div>
        </section>

        <!-- Records Table -->
        <section class="card table-card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Record</th>
                            <th>Title</th>
                            <th>Security</th>
                            <th>Status</th>
                            <th>Current Office</th>
                            <th>Retention</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="recordsBody">
                        <tr><td colspan="7" class="text-center">Loading records...</td></tr>
                    </tbody>
                </table>
            </div>
            <div id="paginationBar" class="pagination-bar"></div>
        </section>
    </main>
    </div>

    <?php if ($canUpload): ?>
    <!-- Upload Record Modal -->
    <div id="uploadModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="uploadModalTitle">
        <div class="modal-dialog">
            <div class="modal-header">
                <h2 id="uploadModalTitle">Register New Record</h2>
                <button type="button" class="modal-close" data-close-modal="uploadModal" aria-label="Close">&times;</button>
            </div>
            <form id="uploadForm" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="modal-body">
                    <div id="uploadWarning" class="alert alert-danger hidden" role="alert"></div>
                    <div class="form-group">
                        <label for="uploadTitle">Document Title</label>
                        <input type="text" id="uploadTitle" name="title" required maxlength="255" class="form-control">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="uploadDocType">Document Type</label>
                            <select id="uploadDocType" name="doc_type" class="form-control" required>
                                <option value="Ordinance">Ordinance</option>
                                <option value="Resolution">Resolution</option>
                                <option value="Memorandum">Memorandum</option>
                                <option value="Contract">Contract</option>
                                <option value="Financial Report">Financial Report</option>
                                <option value="Correspondence">Correspondence</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="uploadSecurity">Security Level</label>
                            <select id="uploadSecurity" name="security_level" class="form-control" required>
                                <option value="Public">Public</option>
                                <option value="Internal" selected>Internal</option>
                                <option value="Confidential">Confidential</option>
                            </select>
                            <span class="helper-text">Public records appear on the Citizen Search Portal; Confidential records are restricted to the assigned office.</span>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="uploadOffice">Originating Office</label>
                            <select id="uploadOffice" name="origin_office_id" class="form-control" required>
                                <?php foreach ($offices as $off): ?>
                                    <option value="<?= (int)$off['id'] ?>" <?= ((int)$off['id'] === (int)$user['office_id']) ? 'selected' : '' ?>>
                                        <?= e($off['code'] . ' - ' . $off['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="uploadRetention">Retention Until</label>
                            <input type="date" id="uploadRetention" name="retention_until" required class="form-control" value="<?= date('Y-m-d', strtotime('+5 years')) ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="uploadFile">Document File (PDF, JPG, PNG — Max <?= e($settings['max_upload_mb']) ?>MB)</label>
                        <input type="file" id="uploadFile" name="document" accept=".pdf,.jpg,.jpeg,.png" required class="form-control">
                    </div>
                    <details class="details-drawer">
                        <summary>Optional Transmittal &amp; Mail Details</summary>
                        <div class="details-drawer-body">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="uploadSource">Source / Agency</label>
                                    <select id="uploadSource" name="source_agency" class="form-control">
                                        <option value="">-- Select Source --</option>
                                        <?php foreach ($sources as $s): ?>
                                            <option value="<?= e($s) ?>"><?= e($s) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="uploadRegNo">Registration No.</label>
                                    <input type="text" id="uploadRegNo" name="registration_no" maxlength="80" class="form-control">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="uploadDateRec">Date Received from Source</label>
                                    <input type="date" id="uploadDateRec" name="date_received_source" class="form-control" value="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="form-group">
                                    <label for="uploadDateFwd">Date Forwarded</label>
                                    <input type="date" id="uploadDateFwd" name="date_forwarded" class="form-control">
                                </div>
                            </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="uploadEndorse">Endorsement Date</label>
                                <input type="date" id="uploadEndorse" name="endorsement_date" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="uploadDateMailed">Date Mailed</label>
                                <input type="date" id="uploadDateMailed" name="date_mailed" class="form-control">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="uploadTracking">Tracking No.</label>
                                <input type="text" id="uploadTracking" name="tracking_no" maxlength="80" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="uploadRemarks">Remarks</label>
                                <input type="text" id="uploadRemarks" name="remarks" maxlength="500" class="form-control">
                            </div>
                        </div>
                        </div>
                    </details>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-close-modal="uploadModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Register Record</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Route / Transfer Modal -->
    <div id="routeModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="routeModalTitle">
        <div class="modal-dialog modal-lg">
            <div class="modal-header">
                <h2 id="routeModalTitle">Route &amp; Track Record</h2>
                <button type="button" class="modal-close" data-close-modal="routeModal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <p id="routeRecordSummary" class="route-summary"></p>
                <form id="routeForm" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" id="routeRecordId" name="record_id" value="">
                    <input type="hidden" id="routeVersion" name="version" value="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="routeToOffice">Transfer To Office</label>
                            <select id="routeToOffice" name="to_office_id" class="form-control" required>
                                <?php foreach ($offices as $off): ?>
                                    <option value="<?= (int)$off['id'] ?>"><?= e($off['code'] . ' - ' . $off['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="routeStatus">Assign Status</label>
                            <select id="routeStatus" name="status_assigned" class="form-control" required>
                                <option value="Pending">Pending</option>
                                <option value="In Review">In Review</option>
                                <option value="Approved">Approved</option>
                                <option value="Archived">Archived</option>
                                <option value="Disposed">Disposed</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="routeRemarks">Routing Remarks</label>
                        <textarea id="routeRemarks" name="remarks" rows="2" maxlength="500" class="form-control" placeholder="Optional transfer notes..."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="routeDocument">Attach Revised or Signed Copy (Optional &mdash; PDF, JPG, PNG, Max <?= e($settings['max_upload_mb']) ?>MB)</label>
                        <input type="file" id="routeDocument" name="document" accept=".pdf,.jpg,.jpeg,.png" class="form-control">
                        <span class="helper-text">Uploading a new file sets it as the active latest version while preserving previous versions in the routing history.</span>
                    </div>
                    <div class="form-actions-right">
                        <button type="submit" class="btn btn-primary">Confirm Transfer</button>
                    </div>
                </form>

                <hr class="divider">
                <h3>Routing History Timeline</h3>
                <ul id="routingTimeline" class="timeline-list">
                    <li>Loading history...</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- In-Browser Document Preview Modal -->
    <div id="previewModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="previewModalTitle">
        <div class="modal-dialog modal-xl">
            <div class="modal-header">
                <h2 id="previewModalTitle">Document Preview</h2>
                <button type="button" class="modal-close" data-close-modal="previewModal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body preview-body">
                <iframe id="previewFrame" title="Document Preview"></iframe>
            </div>
        </div>
    </div>

    <script src="../assets/js/charts.js"></script>
    <script src="../assets/js/app.js"></script>
</body>
</html>
