<?php

require_once __DIR__ . '/../config/app.php';

require_login();


// Page configuration
$pageTitle = 'Maintenance and Issue Management';
$activePage = 'maintenance';


// Get current action and issue ID
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$error = '';


// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check user permission
    if (!can_manage()) {
        http_response_code(403);
        exit('You do not have permission to change records.');
    }

    $mode = $_POST['mode'] ?? 'create';

    try {

        // Delete maintenance issue
        if ($mode === 'delete') {

            $stmt = $pdo->prepare(
                "DELETE FROM maintenance_issues WHERE id = ?"
            );

            $stmt->execute([$id]);

            log_event(
                $pdo,
                'Delete',
                'Deleted a maintenance_issues record.'
            );

            header('Location: index.php');
            exit;
        }


        // Collect and clean form data
        $issueCode = trim((string)($_POST['issue_code'] ?? ''));
        $issueTitle = trim((string)($_POST['issue_title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $priority = trim((string)($_POST['priority'] ?? ''));
        $issueStatus = trim((string)($_POST['issue_status'] ?? ''));
        $trainId = (int)($_POST['train_id'] ?? 0) ?: null;
        $stationId = (int)($_POST['station_id'] ?? 0) ?: null;

        $values = [
            $issueCode,
            $issueTitle,
            $description,
            $priority,
            $issueStatus,
            $trainId,
            $stationId
        ];


        // Update existing maintenance issue
        if ($mode === 'update') {

            $values[] = $id;

            $stmt = $pdo->prepare(
                "UPDATE maintenance_issues
                 SET issue_code = ?,
                     issue_title = ?,
                     description = ?,
                     priority = ?,
                     issue_status = ?,
                     train_id = ?,
                     station_id = ?
                 WHERE id = ?"
            );

            $stmt->execute($values);

            log_event(
                $pdo,
                'Update',
                'Updated a maintenance_issues record.'
            );

        } else {

            // Create new maintenance issue
            $stmt = $pdo->prepare(
                "INSERT INTO maintenance_issues
                    (
                        issue_code,
                        issue_title,
                        description,
                        priority,
                        issue_status,
                        train_id,
                        station_id
                    )
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute($values);

            log_event(
                $pdo,
                'Create',
                'Created a maintenance_issues record.'
            );
        }


        // Redirect after successful operation
        header('Location: index.php');
        exit;

    } catch (Throwable $ex) {

        $error = 'Unable to save this record. Check that the values are valid and unique.';
    }
}


// Retrieve all maintenance issues
$rows = $pdo->query(
    "SELECT i.*, t.train_code, st.station_code
     FROM maintenance_issues i
     LEFT JOIN trains t ON t.id = i.train_id
     LEFT JOIN stations st ON st.id = i.station_id
     ORDER BY i.reported_at DESC"
)->fetchAll();

$trains = $pdo->query("SELECT id, train_code, train_name FROM trains ORDER BY train_code")->fetchAll();
$stations = $pdo->query("SELECT id, station_code, station_name FROM stations ORDER BY station_code")->fetchAll();

// Summary counts
$total = count($rows);
$open = $hc = $resolved = 0;
foreach ($rows as $r) {
    if ($r['issue_status'] === 'Resolved') { $resolved++; continue; }
    $open++;
    if (in_array($r['priority'], ['High', 'Critical'], true)) $hc++;
}

// Next issue code
$maxNo = 0;
foreach ($rows as $r) $maxNo = max($maxNo, (int)preg_replace('/\D/', '', $r['issue_code']));
$nextCode = 'ISS' . str_pad((string)($maxNo + 1), 3, '0', STR_PAD_LEFT);

$pClass = ['Low' => 'green', 'Medium' => 'amber', 'High' => 'red', 'Critical' => 'red'];
$sClass = ['Reported' => 'amber', 'Assigned' => 'blue', 'In Progress' => 'blue', 'Resolved' => 'green'];


// Retrieve maintenance issue details for editing
$record = null;

if ($action === 'edit' && $id) {

    $stmt = $pdo->prepare(
        "SELECT * FROM maintenance_issues WHERE id = ?"
    );

    $stmt->execute([$id]);

    $record = $stmt->fetch();

    if (!$record) {
        $action = 'list';
    }
}


// Include page header
require __DIR__ . '/../includes/header.php';

?>


<style>
.mi-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:20px}
.mi-stat{border-radius:16px;padding:22px 26px;border:1px solid;display:flex;justify-content:space-between}
.mi-stat small{font-weight:700;font-size:13px}.mi-stat b{display:block;font:800 40px Manrope;margin-top:8px}
.mi-ico{width:44px;height:44px;border-radius:12px;color:#fff;display:grid;place-items:center;font-size:18px}
.mi-blue{background:#eff6ff;border-color:#bfdbfe;color:#1e3a8a}.mi-blue .mi-ico{background:#1d4ed8}
.mi-amber{background:#fffbeb;border-color:#fde68a;color:#78350f}.mi-amber .mi-ico{background:#d97706}
.mi-red{background:#fef2f2;border-color:#fecaca;color:#7f1d1d}.mi-red .mi-ico{background:#dc2626}
.mi-green{background:#f0fdfa;border-color:#99f6e4;color:#115e59}.mi-green .mi-ico{background:#0d9488}
.mi-bar{display:flex;gap:12px;align-items:center;margin-bottom:20px;flex-wrap:wrap}
.mi-bar input,.mi-bar select{border:1px solid #dce4eb;border-radius:10px;padding:12px 14px;font:14px 'DM Sans';background:#fff}
.mi-bar input{width:360px;max-width:100%}.mi-count{background:#eef2f6;border-radius:20px;padding:6px 12px;font-size:11px;font-weight:700;color:#526174}
.mi-pill{display:inline-block;border-radius:20px;padding:5px 12px;font-size:11px;font-weight:700;border:1px solid}
.mi-pill.red{background:#fee2e2;color:#991b1b;border-color:#fecaca}.mi-pill.amber{background:#fef3c7;color:#92400e;border-color:#fde68a}
.mi-pill.blue{background:#dbeafe;color:#1d4ed8;border-color:#bfdbfe}.mi-pill.green{background:#dcfce7;color:#166534;border-color:#bbf7d0}
.mi-t td small{display:block;color:#7a8797;margin-top:4px}.mi-t td{font-size:13px;padding:16px 12px}
.mi-form textarea{width:100%;min-height:110px;border:1px solid #dce4eb;border-radius:8px;padding:10px 11px;font:12px 'DM Sans'}
@media(max-width:900px){.mi-stats{grid-template-columns:1fr 1fr}}
</style>

<!-- Page Introduction -->
<div class="page-intro">
    <div>
        <h2>Maintenance and Issue Management</h2>
        <p>Report, track and resolve train and station maintenance issues.</p>
    </div>
    <?php if ($action === 'list' && can_manage()): ?>
        <a class="btn btn-primary" href="?action=create">＋ Report issue</a>
    <?php else: ?>
        <a class="btn btn-light" href="index.php">← Back to Issues</a>
    <?php endif; ?>
</div>

<?php if ($action === 'create' || $action === 'edit'): ?>
<?php
$f = $record ?? [];
$codeVal = $f['issue_code'] ?? $nextCode;
$opt = function (array $list, string $k, string $lbl, $sel) {
    foreach ($list as $o) {
        echo '<option value="' . (int)$o['id'] . '"' . ((int)$sel === (int)$o['id'] ? ' selected' : '') . '>'
            . e($o[$k] . ' — ' . $o[$lbl]) . '</option>';
    }
};
?>
<section class="card mi-form">
    <h3 class="section-title"><?= $action === 'edit' ? 'Edit issue' : 'Report new issue' ?></h3>
    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="mode" value="<?= $action === 'edit' ? 'update' : 'create' ?>">

        <fieldset class="form-section">
            <legend>Issue Details</legend>
            <div class="form-grid">
                <div class="field"><label>ISSUE CODE</label>
                    <input type="text" name="issue_code" value="<?= e($codeVal) ?>" required></div>
                <div class="field"><label>ISSUE TITLE</label>
                    <input type="text" name="issue_title" value="<?= e($f['issue_title'] ?? '') ?>" required></div>
                <div class="field"><label>RELATED TRAIN (optional)</label>
                    <select name="train_id"><option value="">— None —</option>
                    <?php $opt($trains, 'train_code', 'train_name', $f['train_id'] ?? 0); ?></select></div>
                <div class="field"><label>RELATED STATION (optional)</label>
                    <select name="station_id"><option value="">— None —</option>
                    <?php $opt($stations, 'station_code', 'station_name', $f['station_id'] ?? 0); ?></select></div>
                <div class="field"><label>PRIORITY</label>
                    <select name="priority" required>
                    <?php foreach (['Low', 'Medium', 'High', 'Critical'] as $p): ?>
                        <option <?= (($f['priority'] ?? 'Medium') === $p) ? 'selected' : '' ?>><?= $p ?></option>
                    <?php endforeach; ?></select></div>
                <div class="field"><label>ISSUE STATUS</label>
                    <select name="issue_status" required>
                    <?php foreach (['Reported', 'Assigned', 'In Progress', 'Resolved'] as $st): ?>
                        <option <?= (($f['issue_status'] ?? 'Reported') === $st) ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?></select></div>
            </div>
            <div class="field"><label>DESCRIPTION</label>
                <textarea name="description" required><?= e($f['description'] ?? '') ?></textarea></div>
        </fieldset>

        <div class="form-actions">
            <button class="btn btn-primary">Save record</button>
            <a class="btn btn-light" href="index.php">Cancel</a>
        </div>
    </form>
</section>

<?php else: ?>

<div class="mi-stats">
    <div class="mi-stat mi-blue"><div><small>Total issues</small><b><?= $total ?></b></div><span class="mi-ico">📋</span></div>
    <div class="mi-stat mi-amber"><div><small>Open issues</small><b><?= $open ?></b></div><span class="mi-ico">🔧</span></div>
    <div class="mi-stat mi-red"><div><small>High / Critical (open)</small><b><?= $hc ?></b></div><span class="mi-ico">⚠</span></div>
    <div class="mi-stat mi-green"><div><small>Resolved</small><b><?= $resolved ?></b></div><span class="mi-ico">✓</span></div>
</div>

<section class="card">
    <div class="mi-bar">
        <input id="tableSearch" placeholder="Search issues..." oninput="filterTable()">
        <select id="fPri" onchange="filterTable()"><option value="">All priorities</option>
            <?php foreach (['Low', 'Medium', 'High', 'Critical'] as $p): ?><option><?= $p ?></option><?php endforeach; ?></select>
        <select id="fSta" onchange="filterTable()"><option value="">All statuses</option>
            <?php foreach (['Reported', 'Assigned', 'In Progress', 'Resolved'] as $p): ?><option><?= $p ?></option><?php endforeach; ?></select>
        <span class="mi-count" id="miCount"><?= $total ?> shown</span>
    </div>

    <div class="table-wrap">
        <table id="dataTable" class="mi-t">
            <tr>
                <th>Issue</th><th>Title</th><th>Train / Station</th><th>Priority</th>
                <th>Status</th><th>Reported</th><th>Actions</th>
            </tr>
            <?php foreach ($rows as $row): ?>
            <tr data-p="<?= e($row['priority']) ?>" data-s="<?= e($row['issue_status']) ?>">
                <td><b><?= e($row['issue_code']) ?></b></td>
                <td><?= e($row['issue_title']) ?><small><?= e($row['description'] ?? '') ?></small></td>
                <td><?= e(trim(($row['train_code'] ?? '') . ' ' . ($row['station_code'] ?? '')) ?: '—') ?></td>
                <td><span class="mi-pill <?= $pClass[$row['priority']] ?? 'amber' ?>"><?= e($row['priority']) ?></span></td>
                <td><span class="mi-pill <?= $sClass[$row['issue_status']] ?? 'amber' ?>"><?= e($row['issue_status']) ?></span></td>
                <td><?= e(date('d M Y, H:i', strtotime($row['reported_at']))) ?></td>
                <td>
                <?php if (can_manage()): ?>
                    <a class="btn btn-light" href="?action=edit&id=<?= (int)$row['id'] ?>">Edit</a>
                    <form method="post" action="?action=delete&id=<?= (int)$row['id'] ?>" style="display:inline"
                          onsubmit="return confirm('Delete this record?')">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="mode" value="delete">
                        <button class="btn btn-danger">Delete</button>
                    </form>
                <?php else: ?><span class="badge">View only</span><?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
            <tr><td colspan="7" class="empty">No records available yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<?php endif; ?>

<script>
function filterTable() {
    const q = document.getElementById('tableSearch').value.toLowerCase();
    const p = document.getElementById('fPri').value, s = document.getElementById('fSta').value;
    let n = 0;
    document.querySelectorAll('#dataTable tr[data-p]').forEach(r => {
        const ok = r.innerText.toLowerCase().includes(q) && (!p || r.dataset.p === p) && (!s || r.dataset.s === s);
        r.style.display = ok ? '' : 'none';
        if (ok) n++;
    });
    document.getElementById('miCount').textContent = n + ' shown';
}
</script>

<?php
require __DIR__ . '/../includes/footer.php';