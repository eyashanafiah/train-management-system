<?php
require_once __DIR__ . '/../config/app.php';
require_login();

$pageTitle  = 'Maintenance and Issue Management';
$activePage = 'maintenance';

const PRIORITIES = ['Low', 'Medium', 'High', 'Critical'];
const STATUSES   = ['Reported', 'Assigned', 'In Progress', 'Resolved'];

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$error  = '';
$flash  = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Dropdown data (linked train / station)
$trains   = $pdo->query("SELECT id, train_code, train_name FROM trains ORDER BY train_code")->fetchAll();
$stations = $pdo->query("SELECT id, station_name FROM stations ORDER BY station_name")->fetchAll();

// Next suggested issue code, e.g. ISS003
function next_issue_code(PDO $pdo): string
{
    $max = (int)$pdo->query(
        "SELECT MAX(CAST(SUBSTRING(issue_code, 4) AS UNSIGNED))
         FROM maintenance_issues WHERE issue_code REGEXP '^ISS[0-9]+$'"
    )->fetchColumn();
    return sprintf('ISS%03d', $max + 1);
}

$form = [];

// ---------- Handle POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!can_manage()) {
        http_response_code(403);
        exit('You do not have permission to change records.');
    }
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Invalid security token. Please go back and try again.');
    }

    $mode = $_POST['mode'] ?? 'create';

    try {
        if ($mode === 'delete') {
            $pdo->prepare("DELETE FROM maintenance_issues WHERE id = ?")->execute([$id]);
            log_event($pdo, 'Delete', 'Deleted maintenance issue #' . $id . '.');
            $_SESSION['flash'] = 'Issue deleted.';
            header('Location: index.php');
            exit;
        }

        $form = [
            'issue_code'   => strtoupper(trim((string)($_POST['issue_code'] ?? ''))),
            'issue_title'  => trim((string)($_POST['issue_title'] ?? '')),
            'description'  => trim((string)($_POST['description'] ?? '')),
            'priority'     => trim((string)($_POST['priority'] ?? '')),
            'issue_status' => trim((string)($_POST['issue_status'] ?? '')),
            'train_id'     => (int)($_POST['train_id'] ?? 0) ?: null,
            'station_id'   => (int)($_POST['station_id'] ?? 0) ?: null,
        ];

        // Server-side validation
        if ($form['issue_code'] === '' || strlen($form['issue_code']) > 20) {
            $error = 'Issue code is required (max 20 characters).';
        } elseif ($form['issue_title'] === '' || strlen($form['issue_title']) > 150) {
            $error = 'Issue title is required (max 150 characters).';
        } elseif (!in_array($form['priority'], PRIORITIES, true)) {
            $error = 'Please choose a valid priority.';
        } elseif (!in_array($form['issue_status'], STATUSES, true)) {
            $error = 'Please choose a valid status.';
        } else {
            // Unique code check
            $dup = $pdo->prepare("SELECT id FROM maintenance_issues WHERE issue_code = ? AND id <> ?");
            $dup->execute([$form['issue_code'], $mode === 'update' ? $id : 0]);
            if ($dup->fetch()) {
                $error = 'Issue code "' . $form['issue_code'] . '" already exists.';
            }
        }

        if (!$error) {
            $v = [
                $form['issue_code'], $form['train_id'], $form['station_id'],
                $form['issue_title'], $form['description'],
                $form['priority'], $form['issue_status'],
            ];
            if ($mode === 'update') {
                $v[] = $id;
                $pdo->prepare(
                    "UPDATE maintenance_issues
                     SET issue_code=?, train_id=?, station_id=?, issue_title=?,
                         description=?, priority=?, issue_status=?
                     WHERE id=?"
                )->execute($v);
                log_event($pdo, 'Update', 'Updated maintenance issue ' . $form['issue_code'] . '.');
                $_SESSION['flash'] = 'Issue updated.';
            } else {
                $pdo->prepare(
                    "INSERT INTO maintenance_issues
                     (issue_code, train_id, station_id, issue_title, description, priority, issue_status)
                     VALUES (?,?,?,?,?,?,?)"
                )->execute($v);
                log_event($pdo, 'Create', 'Created maintenance issue ' . $form['issue_code'] . '.');
                $_SESSION['flash'] = 'Issue created.';
            }
            header('Location: index.php');
            exit;
        }
        // On validation error, stay on the form
        $action = $mode === 'update' ? 'edit' : 'create';
    } catch (Throwable $ex) {
        $error  = 'Unable to save this record. Please check the values and try again.';
        $action = ($mode ?? 'create') === 'update' ? 'edit' : 'create';
    }
}

// ---------- Load data ----------
$record = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM maintenance_issues WHERE id = ?");
    $stmt->execute([$id]);
    $record = $stmt->fetch();
    if (!$record) {
        $action = 'list';
    }
}
if ($form) {                       // keep what the user typed after an error
    $record = array_merge($record ?: [], $form);
} elseif ($action === 'create') {
    $record = ['issue_code' => next_issue_code($pdo), 'priority' => 'Medium', 'issue_status' => 'Reported'];
}

$rows = $pdo->query(
    "SELECT m.*, t.train_code, s.station_name
     FROM maintenance_issues m
     LEFT JOIN trains t   ON t.id = m.train_id
     LEFT JOIN stations s ON s.id = m.station_id
     ORDER BY FIELD(m.issue_status,'Resolved') ASC,
              FIELD(m.priority,'Critical','High','Medium','Low'),
              m.reported_at DESC"
)->fetchAll();

$stats = ['total' => count($rows), 'open' => 0, 'critical' => 0, 'resolved' => 0];
foreach ($rows as $r) {
    if ($r['issue_status'] === 'Resolved') { $stats['resolved']++; continue; }
    $stats['open']++;
    if (in_array($r['priority'], ['Critical', 'High'], true)) { $stats['critical']++; }
}

function priority_badge(string $p): string
{
    return ['Low' => 'badge-status-blue', 'Medium' => 'badge-status-amber',
            'High' => 'badge-status-red', 'Critical' => 'badge-status-red'][$p] ?? 'badge';
}
function status_badge(string $s): string
{
    return ['Reported' => 'badge-status-amber', 'Assigned' => 'badge-status-blue',
            'In Progress' => 'badge-status-blue', 'Resolved' => 'badge-status-green'][$s] ?? 'badge';
}
function opts(array $list, string $sel): string
{
    $h = '';
    foreach ($list as $o) {
        $h .= '<option value="' . e($o) . '"' . ($o === $sel ? ' selected' : '') . '>' . e($o) . '</option>';
    }
    return $h;
}

require __DIR__ . '/../includes/header.php';
?>

<div class="page-intro">
    <div>
        <h2>Maintenance and Issue Management</h2>
        <p>Report, track and resolve train and station maintenance issues.</p>
    </div>
    <?php if ($action === 'list' && can_manage()): ?>
        <a class="btn btn-primary" href="?action=create">＋ Report issue</a>
    <?php endif; ?>
</div>

<?php if ($flash): ?><div class="alert success"><?= e($flash) ?></div><?php endif; ?>

<?php if ($action === 'create' || $action === 'edit'): ?>

<section class="card" style="max-width:none;width:100%">
    <h3 class="section-title"><?= $action === 'edit' ? 'Edit issue' : 'Report new issue' ?></h3>

    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="?action=<?= e($action) ?><?= $action === 'edit' ? '&id=' . (int)$id : '' ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="mode" value="<?= $action === 'edit' ? 'update' : 'create' ?>">

        <div class="form-grid">
            <div class="field">
                <label>ISSUE CODE</label>
                <input type="text" name="issue_code" maxlength="20" required value="<?= e($record['issue_code'] ?? '') ?>">
            </div>
            <div class="field">
                <label>ISSUE TITLE</label>
                <input type="text" name="issue_title" maxlength="150" required value="<?= e($record['issue_title'] ?? '') ?>">
            </div>
            <div class="field">
                <label>RELATED TRAIN (optional)</label>
                <select name="train_id">
                    <option value="">— None —</option>
                    <?php foreach ($trains as $t): ?>
                        <option value="<?= (int)$t['id'] ?>" <?= (int)($record['train_id'] ?? 0) === (int)$t['id'] ? 'selected' : '' ?>>
                            <?= e($t['train_code'] . ' – ' . $t['train_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>RELATED STATION (optional)</label>
                <select name="station_id">
                    <option value="">— None —</option>
                    <?php foreach ($stations as $s): ?>
                        <option value="<?= (int)$s['id'] ?>" <?= (int)($record['station_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>>
                            <?= e($s['station_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>PRIORITY</label>
                <select name="priority" required><?= opts(PRIORITIES, $record['priority'] ?? 'Medium') ?></select>
            </div>
            <div class="field">
                <label>ISSUE STATUS</label>
                <select name="issue_status" required><?= opts(STATUSES, $record['issue_status'] ?? 'Reported') ?></select>
            </div>
        </div>

        <div class="field">
            <label>DESCRIPTION</label>
            <textarea name="description" rows="4" style="width:100%"><?= e($record['description'] ?? '') ?></textarea>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary">Save record</button>
            <a class="btn btn-light" href="index.php">Cancel</a>
        </div>
    </form>
</section>

<?php else: ?>

<div class="stats">
    <div class="stat stat-sky"><span class="stat-icon">📋</span>
        <div class="stat-label">Total issues</div><div class="stat-value"><?= $stats['total'] ?></div></div>
    <div class="stat stat-amber"><span class="stat-icon">🔧</span>
        <div class="stat-label">Open issues</div><div class="stat-value"><?= $stats['open'] ?></div></div>
    <div class="stat stat-rose"><span class="stat-icon">⚠</span>
        <div class="stat-label">High / Critical (open)</div><div class="stat-value"><?= $stats['critical'] ?></div></div>
    <div class="stat stat-teal"><span class="stat-icon">✔</span>
        <div class="stat-label">Resolved</div><div class="stat-value"><?= $stats['resolved'] ?></div></div>
</div>

<section class="card">
    <div class="toolbar">
        <input class="search" id="tableSearch" placeholder="Search issues..." oninput="filterTable()">
        <select id="priorityFilter" onchange="filterTable()" style="max-width:160px">
            <option value="">All priorities</option><?= opts(PRIORITIES, '') ?>
        </select>
        <select id="statusFilter" onchange="filterTable()" style="max-width:160px">
            <option value="">All statuses</option><?= opts(STATUSES, '') ?>
        </select>
        <span class="badge" id="resultCount"></span>
    </div>

    <div class="table-wrap">
        <table id="dataTable">
            <thead>
                <tr><th>Issue</th><th>Title</th><th>Train / Station</th><th>Priority</th><th>Status</th><th>Reported</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr data-priority="<?= e($row['priority']) ?>" data-status="<?= e($row['issue_status']) ?>">
                    <td><b><?= e($row['issue_code']) ?></b></td>
                    <td>
                        <?= e($row['issue_title']) ?>
                        <?php if (!empty($row['description'])): ?>
                            <div style="color:var(--muted);font-size:11px;margin-top:3px">
                                <?= e(mb_strimwidth($row['description'], 0, 80, '…')) ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><?= e(trim(($row['train_code'] ?? '') . ' ' . ($row['station_name'] ?? '')) ?: '—') ?></td>
                    <td><span class="badge <?= priority_badge($row['priority']) ?>"><?= e($row['priority']) ?></span></td>
                    <td><span class="badge <?= status_badge($row['issue_status']) ?>"><?= e($row['issue_status']) ?></span></td>
                    <td><?= e(date('d M Y, H:i', strtotime($row['reported_at']))) ?></td>
                    <td>
                        <?php if (can_manage()): ?>
                            <a class="btn btn-light" href="?action=edit&id=<?= (int)$row['id'] ?>">Edit</a>
                            <form method="post" action="?action=delete&id=<?= (int)$row['id'] ?>" style="display:inline"
                                  onsubmit="return confirm('Delete issue <?= e($row['issue_code']) ?>?')">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="mode" value="delete">
                                <button class="btn btn-danger">Delete</button>
                            </form>
                        <?php else: ?>
                            <span class="badge">View only</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr id="emptyRow" <?= $rows ? 'style="display:none"' : '' ?>>
                <td colspan="7" class="empty">No matching issues.</td>
            </tr>
            </tbody>
        </table>
    </div>
</section>

<script>
function filterTable() {
    const q = document.getElementById('tableSearch').value.toLowerCase();
    const p = document.getElementById('priorityFilter').value;
    const s = document.getElementById('statusFilter').value;
    let shown = 0;
    document.querySelectorAll('#dataTable tbody tr[data-priority]').forEach(row => {
        const ok = row.innerText.toLowerCase().includes(q)
                && (!p || row.dataset.priority === p)
                && (!s || row.dataset.status === s);
        row.style.display = ok ? '' : 'none';
        if (ok) shown++;
    });
    document.getElementById('emptyRow').style.display = shown ? 'none' : '';
    document.getElementById('resultCount').textContent = shown + ' shown';
}
filterTable();
</script>

<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>