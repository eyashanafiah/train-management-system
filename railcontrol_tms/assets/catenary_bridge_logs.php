<?php
declare(strict_types=1);

/**
 * assets/catenary_bridge_logs.php - Bridge, Tunnel & Catenary Logs
 * READ: inspection log for structural assets (Catenary, Bridge, Tunnel) with filters and pagination.
 */
require_once __DIR__ . '/../includes/assets.php';

require_login();

$pageTitle  = 'Bridge, Tunnel & Catenary Logs';
$activePage = 'structural_logs';

const STRUCTURAL_TYPES = ['Catenary', 'Bridge', 'Tunnel'];

/* ---------- 1. Read and whitelist filters ---------- */
$q    = mb_substr(str_in($_GET, 'q'), 0, 60);
$type = in_array(str_in($_GET, 'type'), STRUCTURAL_TYPES, true) ? str_in($_GET, 'type') : '';
$cond = in_array(str_in($_GET, 'cond'), CONDITIONS, true) ? str_in($_GET, 'cond') : '';

$validDate = function (string $d): string {
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return ($dt && $dt->format('Y-m-d') === $d) ? $d : '';
};
$from = $validDate(str_in($_GET, 'from'));
$to   = $validDate(str_in($_GET, 'to'));

$perPage = 15;
$page    = max(1, (int)str_in($_GET, 'page'));

/* ---------- 2. WHERE clause ---------- */
$typePlaceholders = [];
$params = [];
foreach (STRUCTURAL_TYPES as $i => $t) {
    $typePlaceholders[] = ':st' . $i;
    $params[':st' . $i] = $t;
}
$where = ['t.name IN (' . implode(',', $typePlaceholders) . ')'];

if ($type !== '') { $where[] = 't.name = :type';              $params[':type'] = $type; }
if ($cond !== '') { $where[] = 'i.condition_status = :cond';  $params[':cond'] = $cond; }
if ($from !== '') { $where[] = 'i.inspected_on >= :from';     $params[':from'] = $from; }
if ($to   !== '') { $where[] = 'i.inspected_on <= :to';       $params[':to']   = $to; }
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(a.name LIKE :q1 OR a.asset_code LIKE :q2 OR i.notes LIKE :q3)';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

/* ---------- 3. Queries ---------- */
$logs = [];
$total = 0;
$totalPages = 1;
$typeCounts = [];
$poorCount = 0;
$dbError = false;

try {
    $count = $pdo->prepare(
        "SELECT COUNT(*) FROM inspections i
         JOIN assets a ON a.id = i.asset_id
         JOIN asset_types t ON t.id = a.type_id
         $whereSql"
    );
    $count->execute($params);
    $total      = (int)$count->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page       = min($page, $totalPages);
    $offset     = ($page - 1) * $perPage;

    $stmt = $pdo->prepare(
        "SELECT i.inspected_on, i.condition_status, i.notes,
                a.id AS asset_id, a.asset_code, a.name AS asset_name, a.line_name, a.chainage_km,
                t.name AS type_name, u.full_name AS inspector_name
         FROM inspections i
         JOIN assets a ON a.id = i.asset_id
         JOIN asset_types t ON t.id = a.type_id
         LEFT JOIN users u ON u.id = i.inspector_id
         $whereSql
         ORDER BY i.inspected_on DESC, i.id DESC
         LIMIT :lim OFFSET :off"
    );
    foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
    $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $logs = $stmt->fetchAll();

    // Summary cards (all structural logs, ignoring filters)
    $sum = $pdo->prepare(
        "SELECT t.name, COUNT(*) AS n, SUM(i.condition_status = 'Poor') AS poor
         FROM inspections i
         JOIN assets a ON a.id = i.asset_id
         JOIN asset_types t ON t.id = a.type_id
         WHERE t.name IN (" . implode(',', $typePlaceholders) . ")
         GROUP BY t.name"
    );
    $sum->execute(array_filter($params, fn($k) => str_starts_with($k, ':st'), ARRAY_FILTER_USE_KEY));
    foreach ($sum->fetchAll() as $r) {
        $typeCounts[$r['name']] = (int)$r['n'];
        $poorCount += (int)$r['poor'];
    }
} catch (PDOException $ex) {
    error_log('assets/catenary_bridge_logs: ' . $ex->getMessage());
    $dbError = true;
}

/* ---------- 4. View helpers ---------- */
function logs_url(array $override = []): string
{
    global $q, $type, $cond, $from, $to, $page;
    $p = array_merge([
        'q' => $q, 'type' => $type, 'cond' => $cond, 'from' => $from, 'to' => $to, 'page' => $page,
    ], $override);
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null);
    return 'catenary_bridge_logs.php' . ($p ? '?' . http_build_query($p) : '');
}

$hasFilter = ($q !== '' || $type !== '' || $cond !== '' || $from !== '' || $to !== '');

require __DIR__ . '/../includes/header.php';
?>

<div class="page-intro">
    <div>
        <h2>Bridge, Tunnel &amp; Catenary Logs</h2>
        <p>Structural inspection history for bridges, tunnels and overhead catenary lines.</p>
    </div>
    <a class="btn btn-light" href="index.php">← Back to Assets</a>
</div>

<?php if ($dbError): ?>
    <div class="alert error" role="alert">The logs could not be loaded. Check the database connection and try again.</div>
<?php endif; ?>

<div class="stats">
    <?php foreach (STRUCTURAL_TYPES as $t): ?>
        <div class="stat">
            <div class="stat-label"><?= e($t) ?> logs</div>
            <div class="stat-value"><?= (int)($typeCounts[$t] ?? 0) ?></div>
            <div class="stat-note">Inspections recorded</div>
        </div>
    <?php endforeach; ?>
    <div class="stat poor">
        <div class="stat-label">Rated Poor</div>
        <div class="stat-value"><?= $poorCount ?></div>
        <div class="stat-note">Inspections needing attention</div>
    </div>
</div>

<section class="card">
    <form class="toolbar" method="get" action="catenary_bridge_logs.php">
        <input class="search" type="search" name="q" value="<?= e($q) ?>" placeholder="Search code, name or notes" maxlength="60" aria-label="Search logs">
        <select name="type" aria-label="Asset type">
            <option value="">All structure types</option>
            <?php foreach (STRUCTURAL_TYPES as $t): ?>
                <option<?= $type === $t ? ' selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="cond" aria-label="Condition">
            <option value="">All conditions</option>
            <?php foreach (CONDITIONS as $c): ?>
                <option<?= $cond === $c ? ' selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="from" value="<?= e($from) ?>" aria-label="From date" style="max-width:160px">
        <input type="date" name="to" value="<?= e($to) ?>" aria-label="To date" style="max-width:160px">
        <button class="btn" type="submit">Filter</button>
        <?php if ($hasFilter): ?><a class="btn btn-light" href="catenary_bridge_logs.php">Clear</a><?php endif; ?>
    </form>

    <p class="hint"><?= $total ?> log<?= $total === 1 ? '' : 's' ?> found<?= $hasFilter ? ' for the current filters' : '' ?>.</p>

    <?php if (!$logs): ?>
        <div class="empty">
            <?= $hasFilter ? 'No logs match these filters. Clear the filters or widen the date range.' : 'No structural inspections have been logged yet.' ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Asset</th>
                        <th scope="col">Type</th>
                        <th scope="col">Line</th>
                        <th scope="col">Chainage (km)</th>
                        <th scope="col">Inspector</th>
                        <th scope="col">Condition</th>
                        <th scope="col">Notes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $l): ?>
                    <?php
                        $badgeClass = 'badge-green';
                        if ($l['condition_status'] === 'Fair') { $badgeClass = 'badge-amber'; }
                        elseif ($l['condition_status'] === 'Poor') { $badgeClass = 'badge-red'; }
                    ?>
                    <tr>
                        <td><?= e($l['inspected_on']) ?></td>
                        <td>
                            <a href="asset_detail.php?id=<?= (int)$l['asset_id'] ?>"><b><?= e($l['asset_code']) ?></b></a><br>
                            <?= e($l['asset_name']) ?>
                        </td>
                        <td><?= e($l['type_name']) ?></td>
                        <td><?= e($l['line_name']) ?></td>
                        <td><?= e(number_format((float)$l['chainage_km'], 1)) ?></td>
                        <td><?= e($l['inspector_name'] ?? 'Unknown') ?></td>
                        <td><span class="badge <?= $badgeClass ?>"><?= e($l['condition_status']) ?></span></td>
                        <td><?= e($l['notes'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="pager" aria-label="Pagination">
                <?php if ($page > 1): ?><a href="<?= e(logs_url(['page' => $page - 1])) ?>">Previous</a><?php else: ?><span class="dis">Previous</span><?php endif; ?>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i === $page): ?><span class="cur" aria-current="page"><?= $i ?></span>
                    <?php else: ?><a href="<?= e(logs_url(['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?><a href="<?= e(logs_url(['page' => $page + 1])) ?>">Next</a><?php else: ?><span class="dis">Next</span><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
