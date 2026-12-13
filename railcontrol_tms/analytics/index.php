<?php
require_once __DIR__ . '/../config/app.php';
require_login();
$pageTitle = 'Maintenance Reports & Analytics';
$activePage = 'analytics';
$extraStyles = ['assets/css/member7.css'];
$extraScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js', 'assets/js/analytics.js'];

$from = trim((string)($_GET['from'] ?? ''));
$to = trim((string)($_GET['to'] ?? ''));
$dateWhere = '';
$params = [];
if ($from !== '' && $to !== '') {
    $d1 = DateTime::createFromFormat('Y-m-d', $from);
    $d2 = DateTime::createFromFormat('Y-m-d', $to);
    if ($d1 && $d2 && $d1->format('Y-m-d') === $from && $d2->format('Y-m-d') === $to && $from <= $to) {
        $dateWhere = ' WHERE reported_at >= ? AND reported_at < DATE_ADD(?, INTERVAL 1 DAY)';
        $params = [$from, $to];
    } else { $from = $to = ''; }
}
$st = $pdo->prepare("SELECT COUNT(*) total, SUM(issue_status='Resolved') resolved, SUM(issue_status<>'Resolved') open_count, SUM(priority='Critical') critical_count FROM maintenance_issues".$dateWhere);
$st->execute($params); $metrics = $st->fetch() ?: [];
$st = $pdo->prepare("SELECT priority, COUNT(*) total FROM maintenance_issues".$dateWhere." GROUP BY priority");
$st->execute($params); $priorityRows = $st->fetchAll();
$st = $pdo->prepare("SELECT issue_status, COUNT(*) total FROM maintenance_issues".$dateWhere." GROUP BY issue_status");
$st->execute($params); $statusRows = $st->fetchAll();
$assetRows = $pdo->query("SELECT condition_status, COUNT(*) total FROM assets GROUP BY condition_status")->fetchAll();
$monthlyRows = $pdo->query("SELECT DATE_FORMAT(reported_at,'%Y-%m') month_label, COUNT(*) total FROM maintenance_issues WHERE reported_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH) GROUP BY DATE_FORMAT(reported_at,'%Y-%m') ORDER BY month_label")->fetchAll();
$chartData = [
 'priorityLabels'=>array_column($priorityRows,'priority'), 'priorityValues'=>array_map('intval',array_column($priorityRows,'total')),
 'statusLabels'=>array_column($statusRows,'issue_status'), 'statusValues'=>array_map('intval',array_column($statusRows,'total')),
 'assetLabels'=>array_column($assetRows,'condition_status'), 'assetValues'=>array_map('intval',array_column($assetRows,'total')),
 'monthLabels'=>array_column($monthlyRows,'month_label'), 'monthValues'=>array_map('intval',array_column($monthlyRows,'total'))
];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-intro"><div><h2>Maintenance Reports & Analytics</h2><p>Summary of maintenance issues and infrastructure condition.</p></div><a class="btn btn-primary" href="export.php?type=issues">Export Issues CSV</a></div>
<section class="card"><form method="get" class="m7-filter"><div class="field"><label>FROM DATE</label><input type="date" name="from" value="<?= e($from) ?>"></div><div class="field"><label>TO DATE</label><input type="date" name="to" value="<?= e($to) ?>"></div><button class="btn btn-primary">Apply Filter</button><a class="btn" href="index.php">Reset</a></form></section>
<div class="m7-kpis">
 <div class="card"><small>Total Issues</small><strong><?= (int)($metrics['total'] ?? 0) ?></strong></div>
 <div class="card"><small>Resolved Issues</small><strong><?= (int)($metrics['resolved'] ?? 0) ?></strong></div>
 <div class="card"><small>Open Issues</small><strong><?= (int)($metrics['open_count'] ?? 0) ?></strong></div>
 <div class="card"><small>Critical Issues</small><strong><?= (int)($metrics['critical_count'] ?? 0) ?></strong></div>
</div>
<div class="m7-charts">
 <section class="card"><h3 class="section-title">Issues by Priority</h3><canvas id="priorityChart"></canvas></section>
 <section class="card"><h3 class="section-title">Issues by Status</h3><canvas id="statusChart"></canvas></section>
 <section class="card"><h3 class="section-title">Asset Condition</h3><canvas id="assetChart"></canvas></section>
 <section class="card"><h3 class="section-title">Monthly Maintenance Issues</h3><canvas id="monthlyChart"></canvas></section>
</div>
<script>window.member7Analytics = <?= json_encode($chartData, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
