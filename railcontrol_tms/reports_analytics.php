<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_login();
require_once __DIR__ . '/includes/member7.php';

member7_ensure_work_zones_table($pdo);

$pageTitle = 'Maintenance Reports & Analytics';
$activePage = 'reports_analytics';

/* --------------------------------------------------------------------------
   Date filters. Invalid dates are ignored rather than sent to SQL.
   -------------------------------------------------------------------------- */
function member7_valid_date(string $value): string
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return ($date && $date->format('Y-m-d') === $value) ? $value : '';
}

$fromDate = member7_valid_date((string) ($_GET['from'] ?? ''));
$toDate = member7_valid_date((string) ($_GET['to'] ?? ''));
if ($fromDate !== '' && $toDate !== '' && $fromDate > $toDate) {
    [$fromDate, $toDate] = [$toDate, $fromDate];
}

$issueWhere = [];
$issueParams = [];
if ($fromDate !== '') {
    $issueWhere[] = 'mi.reported_at >= :from_date';
    $issueParams[':from_date'] = $fromDate . ' 00:00:00';
}
if ($toDate !== '') {
    $issueWhere[] = 'mi.reported_at < DATE_ADD(:to_date, INTERVAL 1 DAY)';
    $issueParams[':to_date'] = $toDate;
}
$issueWhereSql = $issueWhere ? 'WHERE ' . implode(' AND ', $issueWhere) : '';

$inspectionWhere = [];
$inspectionParams = [];
if ($fromDate !== '') {
    $inspectionWhere[] = 'i.inspected_on >= :inspection_from';
    $inspectionParams[':inspection_from'] = $fromDate;
}
if ($toDate !== '') {
    $inspectionWhere[] = 'i.inspected_on <= :inspection_to';
    $inspectionParams[':inspection_to'] = $toDate;
}
$inspectionWhereSql = $inspectionWhere ? 'WHERE ' . implode(' AND ', $inspectionWhere) : '';

/* --------------------------------------------------------------------------
   CSV exports. Export is generated from the same database tables as the page.
   -------------------------------------------------------------------------- */
$exportType = (string) ($_GET['export'] ?? '');
if ($exportType === 'maintenance') {
    $stmt = $pdo->prepare(
        "SELECT mi.issue_code, mi.issue_title, mi.description, mi.priority, mi.issue_status,
                mi.reported_at, t.train_code, s.station_name
         FROM maintenance_issues mi
         LEFT JOIN trains t ON t.id = mi.train_id
         LEFT JOIN stations s ON s.id = mi.station_id
         $issueWhereSql
         ORDER BY mi.reported_at DESC"
    );
    $stmt->execute($issueParams);
    $rows = $stmt->fetchAll(PDO::FETCH_NUM);
    member7_send_csv(
        'railcontrol_maintenance_report.csv',
        ['Issue Code', 'Issue Title', 'Description', 'Priority', 'Status', 'Reported At', 'Train Code', 'Station'],
        $rows
    );
}

if ($exportType === 'assets') {
    $rows = $pdo->query(
        "SELECT a.asset_code, a.name, at.name AS asset_type, a.line_name, a.chainage_km,
                a.latitude, a.longitude, a.condition_status, a.created_at
         FROM assets a
         INNER JOIN asset_types at ON at.id = a.type_id
         ORDER BY a.asset_code"
    )->fetchAll(PDO::FETCH_NUM);
    member7_send_csv(
        'railcontrol_asset_condition_report.csv',
        ['Asset Code', 'Asset Name', 'Asset Type', 'Railway Line', 'Chainage KM', 'Latitude', 'Longitude', 'Condition', 'Created At'],
        $rows
    );
}

if ($exportType === 'inspections') {
    $stmt = $pdo->prepare(
        "SELECT a.asset_code, a.name, i.inspected_on, i.condition_status,
                i.notes, u.full_name AS inspector
         FROM inspections i
         INNER JOIN assets a ON a.id = i.asset_id
         INNER JOIN users u ON u.id = i.inspector_id
         $inspectionWhereSql
         ORDER BY i.inspected_on DESC, i.id DESC"
    );
    $stmt->execute($inspectionParams);
    $rows = $stmt->fetchAll(PDO::FETCH_NUM);
    member7_send_csv(
        'railcontrol_inspection_report.csv',
        ['Asset Code', 'Asset Name', 'Inspection Date', 'Condition', 'Notes', 'Inspector'],
        $rows
    );
}

if ($exportType === 'summary') {
    $summaryStmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS total_issues,
            SUM(issue_status = 'Resolved') AS resolved_issues,
            SUM(issue_status <> 'Resolved') AS open_issues,
            SUM(priority = 'Critical') AS critical_issues
         FROM maintenance_issues mi
         $issueWhereSql"
    );
    $summaryStmt->execute($issueParams);
    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $assetTotal = (int) $pdo->query('SELECT COUNT(*) FROM assets')->fetchColumn();
    $zoneTotal = (int) $pdo->query("SELECT COUNT(*) FROM work_zones WHERE status = 'Active'")->fetchColumn();
    $summaryRows = [
        ['Maintenance Issues', (int) ($summary['total_issues'] ?? 0)],
        ['Resolved Issues', (int) ($summary['resolved_issues'] ?? 0)],
        ['Open Issues', (int) ($summary['open_issues'] ?? 0)],
        ['Critical Issues', (int) ($summary['critical_issues'] ?? 0)],
        ['Infrastructure Assets', $assetTotal],
        ['Active Work Zones', $zoneTotal],
    ];
    member7_send_csv('railcontrol_analytics_summary.csv', ['Metric', 'Value'], $summaryRows);
}

/* --------------------------------------------------------------------------
   Dashboard metrics and chart datasets.
   -------------------------------------------------------------------------- */
$metricStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_issues,
        COALESCE(SUM(issue_status <> 'Resolved'), 0) AS open_issues,
        COALESCE(SUM(issue_status = 'Resolved'), 0) AS resolved_issues,
        COALESCE(SUM(priority = 'Critical'), 0) AS critical_issues
     FROM maintenance_issues mi
     $issueWhereSql"
);
$metricStmt->execute($issueParams);
$issueMetrics = $metricStmt->fetch(PDO::FETCH_ASSOC) ?: [];

$assetTotal = (int) $pdo->query('SELECT COUNT(*) FROM assets')->fetchColumn();
$activeZoneTotal = (int) $pdo->query("SELECT COUNT(*) FROM work_zones WHERE status = 'Active'")->fetchColumn();
$inspectionStmt = $pdo->prepare("SELECT COUNT(*) FROM inspections i $inspectionWhereSql");
$inspectionStmt->execute($inspectionParams);
$inspectionTotal = (int) $inspectionStmt->fetchColumn();

$priorityStmt = $pdo->prepare(
    "SELECT priority, COUNT(*) AS total
     FROM maintenance_issues mi
     $issueWhereSql
     GROUP BY priority
     ORDER BY FIELD(priority, 'Critical', 'High', 'Medium', 'Low')"
);
$priorityStmt->execute($issueParams);
$priorityRows = $priorityStmt->fetchAll();

$statusStmt = $pdo->prepare(
    "SELECT issue_status, COUNT(*) AS total
     FROM maintenance_issues mi
     $issueWhereSql
     GROUP BY issue_status
     ORDER BY FIELD(issue_status, 'Reported', 'Assigned', 'In Progress', 'Resolved')"
);
$statusStmt->execute($issueParams);
$statusRows = $statusStmt->fetchAll();

$conditionRows = $pdo->query(
    "SELECT condition_status, COUNT(*) AS total
     FROM assets GROUP BY condition_status
     ORDER BY FIELD(condition_status, 'Poor', 'Fair', 'Good')"
)->fetchAll();

$monthlyStmt = $pdo->prepare(
    "SELECT DATE_FORMAT(reported_at, '%b %Y') AS month_label,
            DATE_FORMAT(reported_at, '%Y-%m') AS month_sort,
            COUNT(*) AS total
     FROM maintenance_issues mi
     $issueWhereSql
     GROUP BY month_sort, month_label
     ORDER BY month_sort DESC
     LIMIT 6"
);
$monthlyStmt->execute($issueParams);
$monthlyRows = array_reverse($monthlyStmt->fetchAll());

$recentStmt = $pdo->prepare(
    "SELECT mi.issue_code, mi.issue_title, mi.priority, mi.issue_status, mi.reported_at,
            COALESCE(t.train_code, s.station_name, 'General') AS affected_item
     FROM maintenance_issues mi
     LEFT JOIN trains t ON t.id = mi.train_id
     LEFT JOIN stations s ON s.id = mi.station_id
     $issueWhereSql
     ORDER BY mi.reported_at DESC
     LIMIT 10"
);
$recentStmt->execute($issueParams);
$recentIssues = $recentStmt->fetchAll();

$priorityLabels = array_column($priorityRows, 'priority');
$priorityValues = array_map('intval', array_column($priorityRows, 'total'));
$statusLabels = array_column($statusRows, 'issue_status');
$statusValues = array_map('intval', array_column($statusRows, 'total'));
$conditionLabels = array_column($conditionRows, 'condition_status');
$conditionValues = array_map('intval', array_column($conditionRows, 'total'));
$monthLabels = array_column($monthlyRows, 'month_label');
$monthValues = array_map('intval', array_column($monthlyRows, 'total'));

$chartData = [
    'priorityLabels' => $priorityLabels,
    'priorityValues' => $priorityValues,
    'statusLabels' => $statusLabels,
    'statusValues' => $statusValues,
    'conditionLabels' => $conditionLabels,
    'conditionValues' => $conditionValues,
    'monthLabels' => $monthLabels,
    'monthValues' => $monthValues,
];
$chartJson = json_encode(
    $chartData,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);

$filterQuery = array_filter(['from' => $fromDate, 'to' => $toDate], static fn(string $value): bool => $value !== '');
$exportBase = 'reports_analytics.php' . ($filterQuery ? '?' . http_build_query($filterQuery) . '&' : '?');
$extraScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js'];
require __DIR__ . '/includes/header.php';
?>

<div class="page-intro">
    <div>
        <h2>Maintenance Performance Overview</h2>
        <p>Analyse maintenance activity, infrastructure condition and work-zone operations.</p>
    </div>
    <button class="btn btn-light" type="button" onclick="window.print()">Print report</button>
</div>

<form class="card report-filter" method="get" action="reports_analytics.php">
    <div class="report-filter-title">
        <strong>Report date range</strong>
        <span class="hint">Filters maintenance issues and inspections.</span>
    </div>
    <div class="report-filter-fields">
        <div class="field">
            <label for="fromDate">FROM DATE</label>
            <input id="fromDate" type="date" name="from" value="<?= e($fromDate) ?>">
        </div>
        <div class="field">
            <label for="toDate">TO DATE</label>
            <input id="toDate" type="date" name="to" value="<?= e($toDate) ?>">
        </div>
        <div class="report-filter-actions">
            <button class="btn btn-primary" type="submit">Apply filter</button>
            <a class="btn btn-light" href="reports_analytics.php">Reset</a>
        </div>
    </div>
</form>

<div class="stats report-stats">
    <div class="stat">
        <span class="stat-icon">▤</span>
        <div class="stat-label">Total Maintenance Issues</div>
        <div class="stat-value"><?= (int) ($issueMetrics['total_issues'] ?? 0) ?></div>
        <div class="stat-note">Within selected date range</div>
    </div>
    <div class="stat">
        <span class="stat-icon">◷</span>
        <div class="stat-label">Open Issues</div>
        <div class="stat-value"><?= (int) ($issueMetrics['open_issues'] ?? 0) ?></div>
        <div class="stat-note">Reported, assigned or in progress</div>
    </div>
    <div class="stat">
        <span class="stat-icon">✓</span>
        <div class="stat-label">Resolved Issues</div>
        <div class="stat-value"><?= (int) ($issueMetrics['resolved_issues'] ?? 0) ?></div>
        <div class="stat-note">Marked as resolved</div>
    </div>
    <div class="stat">
        <span class="stat-icon">⚠</span>
        <div class="stat-label">Critical Issues</div>
        <div class="stat-value"><?= (int) ($issueMetrics['critical_issues'] ?? 0) ?></div>
        <div class="stat-note">Highest priority level</div>
    </div>
</div>

<div class="stats report-secondary-stats">
    <div class="stat report-mini-stat">
        <div class="stat-label">Infrastructure Assets</div>
        <div class="stat-value"><?= $assetTotal ?></div>
    </div>
    <div class="stat report-mini-stat">
        <div class="stat-label">Inspection Records</div>
        <div class="stat-value"><?= $inspectionTotal ?></div>
    </div>
    <div class="stat report-mini-stat">
        <div class="stat-label">Active Work Zones</div>
        <div class="stat-value"><?= $activeZoneTotal ?></div>
    </div>
</div>

<div class="report-chart-grid">
    <section class="card report-chart-card">
        <h3 class="section-title">Maintenance Issues by Priority</h3>
        <div class="chart-container"><canvas id="priorityChart" aria-label="Maintenance issues by priority chart"></canvas></div>
    </section>
    <section class="card report-chart-card">
        <h3 class="section-title">Infrastructure Asset Condition</h3>
        <div class="chart-container"><canvas id="conditionChart" aria-label="Infrastructure asset condition chart"></canvas></div>
    </section>
    <section class="card report-chart-card report-chart-wide">
        <h3 class="section-title">Maintenance Issues by Status</h3>
        <div class="chart-container chart-short"><canvas id="statusChart" aria-label="Maintenance issue status chart"></canvas></div>
    </section>
    <section class="card report-chart-card report-chart-wide">
        <h3 class="section-title">Maintenance Reports Over Time</h3>
        <div class="chart-container chart-short"><canvas id="monthlyChart" aria-label="Monthly maintenance report chart"></canvas></div>
    </section>
</div>

<section class="card report-export-card">
    <div>
        <h3 class="section-title">Data Export</h3>
        <p class="hint">Download report data as CSV files that can be opened in Microsoft Excel.</p>
    </div>
    <div class="export-actions">
        <a class="btn btn-primary" href="<?= e($exportBase) ?>export=summary">↓ Export Summary</a>
        <a class="btn btn-light" href="<?= e($exportBase) ?>export=maintenance">↓ Maintenance Issues</a>
        <a class="btn btn-light" href="<?= e($exportBase) ?>export=assets">↓ Asset Condition</a>
        <a class="btn btn-light" href="<?= e($exportBase) ?>export=inspections">↓ Inspection Records</a>
    </div>
</section>

<section class="card">
    <div class="gis-card-heading">
        <div>
            <h3 class="section-title">Recent Maintenance Reports</h3>
            <p class="hint">Latest 10 records matching the selected date range.</p>
        </div>
        <a class="btn btn-light" href="maintenance/index.php">Open maintenance module ↗</a>
    </div>
    <?php if (!$recentIssues): ?>
        <div class="empty">No maintenance reports were found for this date range.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Issue Code</th><th>Issue</th><th>Affected Item</th><th>Priority</th><th>Status</th><th>Reported At</th></tr></thead>
                <tbody>
                    <?php foreach ($recentIssues as $issue): ?>
                        <tr>
                            <td><strong><?= e($issue['issue_code']) ?></strong></td>
                            <td><?= e($issue['issue_title']) ?></td>
                            <td><?= e($issue['affected_item']) ?></td>
                            <td><span class="badge <?= $issue['priority'] === 'Critical' || $issue['priority'] === 'High' ? 'badge-red' : ($issue['priority'] === 'Medium' ? 'badge-amber' : 'badge-blue') ?>"><?= e($issue['priority']) ?></span></td>
                            <td><span class="badge <?= $issue['issue_status'] === 'Resolved' ? 'badge-green' : 'badge-amber' ?>"><?= e($issue['issue_status']) ?></span></td>
                            <td><?= e(date('d M Y, H:i', strtotime($issue['reported_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="card">
    <div class="gis-card-heading">
        <div>
            <h3 class="section-title">Infrastructure Condition Breakdown</h3>
            <p class="hint">Current condition of all registered infrastructure assets.</p>
        </div>
        <a class="btn btn-light" href="assets/index.php">Open asset directory ↗</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Condition</th><th>Number of Assets</th><th>Operational Note</th></tr></thead>
            <tbody>
                <?php foreach ($conditionRows as $condition): ?>
                    <tr>
                        <td><span class="badge <?= $condition['condition_status'] === 'Good' ? 'badge-green' : ($condition['condition_status'] === 'Fair' ? 'badge-amber' : 'badge-red') ?>"><?= e($condition['condition_status']) ?></span></td>
                        <td><?= (int) $condition['total'] ?></td>
                        <td><?= $condition['condition_status'] === 'Good' ? 'Normal monitoring' : ($condition['condition_status'] === 'Fair' ? 'Schedule follow-up inspection' : 'Prioritise maintenance review') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
window.member7ChartData = <?= $chartJson ?: '{}' ?>;
</script>

<?php
$extraScripts[] = 'assets/js/reports_analytics.js';
require __DIR__ . '/includes/footer.php';
?>
