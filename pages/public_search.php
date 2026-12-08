<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/security.php';
sendSecurityHeaders();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Records Portal - Government Records Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <div class="brand-text">
                <h1>Government Records Management System</h1>
                <p class="subtitle">Public Citizen Portal &mdash; Ordinances, Resolutions &amp; Public Records</p>
            </div>
            <nav class="header-nav">
                <a href="login.php" class="btn btn-outline">Staff Sign In</a>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <section class="toolbar card">
            <div class="toolbar-row">
                <input type="search" id="publicSearchInput" class="form-control" placeholder="Search public ordinances, resolutions, or reference numbers..." aria-label="Search public records">
                <select id="publicDocType" class="form-control" aria-label="Filter by document type">
                    <option value="">All Public Document Types</option>
                    <option value="Ordinance">Ordinance</option>
                    <option value="Resolution">Resolution</option>
                    <option value="Contract">Contract</option>
                    <option value="Memorandum">Memorandum</option>
                    <option value="Other">Other</option>
                </select>
            </div>
        </section>

        <section class="card table-card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Reference No.</th>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Originating Office</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="publicRecordsBody">
                        <tr><td colspan="7" class="text-center">Loading public records...</td></tr>
                    </tbody>
                </table>
            </div>
            <div id="publicPaginationBar" class="pagination-bar"></div>
        </section>
    </main>

    <!-- In-Browser Document Preview Modal -->
    <div id="previewModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="previewModalTitle">
        <div class="modal-dialog modal-xl">
            <div class="modal-header">
                <h2 id="previewModalTitle">Public Document Preview</h2>
                <button type="button" class="modal-close" data-close-modal="previewModal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body preview-body">
                <iframe id="previewFrame" title="Public Document Preview"></iframe>
            </div>
        </div>
    </div>

    <script src="../assets/js/public.js"></script>
</body>
</html>
