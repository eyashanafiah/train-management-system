<?php
require_once __DIR__ . '/../config/app.php';
require_login();
require_once __DIR__ . '/../includes/inspection_helper.php';
$pageTitle = 'Inspection Scheduling';
$activePage = 'schedules';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    m5_post();
    $id = (int) ($_POST['id'] ?? 0);
    $mode = $_POST['mode'] ?? '';
    $error = m5_write($pdo, function () use ($pdo, $id, $mode) {
        $old = $id
            ? m5_query(
                $pdo,
                'SELECT * FROM inspection_schedules WHERE id = ?',
                [$id]
            )->fetch()
            : null;
        if ($mode === 'delete') {
            m5_require(
                $old && $old['inspection_status'] === 'Scheduled',
                'Only scheduled inspections can be deleted.'
            );
            m5_require(
                !m5_query(
                    $pdo,
                    'SELECT 1 FROM crew_assignments
                     WHERE inspection_schedule_id = ?',
                    [$id]
                )->fetchColumn(),
                'Inspection has assignment history. Cancel it instead.'
            );
            m5_query(
                $pdo,
                'DELETE FROM inspection_schedules WHERE id = ?',
                [$id]
            );
        } elseif ($mode === 'status') {
            $next = $_POST['next'] ?? '';
            $allowed = [
                'Scheduled' => [
                    'In Progress',
                    'Cancelled'
                ],
                'In Progress' => [
                    'Completed',
                    'Cancelled'
                ]
            ];
            m5_require(
                $old &&
                in_array(
                    $next,
                    $allowed[$old['inspection_status']] ?? [],
                    true
                ),
                'Invalid status transition.'
            );
            $crew = m5_query(
                $pdo,
                "SELECT crew_id
                 FROM crew_assignments
                 WHERE inspection_schedule_id = ?
                 AND assignment_status IN (
                     'Assigned',
                     'In Progress'
                 )",
                [$id]
            )->fetchAll(PDO::FETCH_COLUMN);
            if ($next === 'In Progress') {
                m5_require(
                    (bool) $crew,
                    'Assign at least one crew member before starting.'
                );
                foreach ($crew as $c) {
                    m5_require(
                        !m5_query(
                            $pdo,
                            "SELECT 1
                             FROM crew_assignments
                             WHERE crew_id = ?
                             AND inspection_schedule_id <> ?
                             AND assignment_status = 'In Progress'",
                            [$c, $id]
                        )->fetchColumn(),
                        'A crew member is already working on another inspection.'
                    );
                }
                if ($old['vehicle_id']) {
                    m5_require(
                        !m5_query(
                            $pdo,
                            "SELECT 1
                             FROM inspection_schedules
                             WHERE vehicle_id = ?
                             AND id <> ?
                             AND inspection_status = 'In Progress'",
                            [$old['vehicle_id'], $id]
                        )->fetchColumn(),
                        'Vehicle is already in use.'
                    );
                }
            }
            m5_query(
                $pdo,
                'UPDATE inspection_schedules
                 SET inspection_status = ?
                 WHERE id = ?',
                [$next, $id]
            );
            m5_query(
                $pdo,
                "UPDATE crew_assignments
                 SET assignment_status = ?
                 WHERE inspection_schedule_id = ?
                 AND assignment_status IN (
                     'Assigned',
                     'In Progress'
                 )",
                [$next, $id]
            );
            foreach ($crew as $c) {
                m5_sync($pdo, (int) $c);
            }
        } elseif (in_array($mode, ['create', 'update'], true)) {
            m5_require(
                $mode === 'create' ||
                (
                    $old &&
                    $old['inspection_status'] === 'Scheduled'
                ),
                'Only scheduled inspections can be edited.'
            );
            $code = trim($_POST['code'] ?? '');
            $asset = (int) ($_POST['asset'] ?? 0);
            $vehicle = (int) ($_POST['vehicle'] ?? 0) ?: null;
            $purpose = trim($_POST['purpose'] ?? '');
            $start = m5_date($_POST['start'] ?? '');
            $end = m5_date($_POST['end'] ?? '');
            m5_require(
                $code !== '' &&
                $purpose !== '' &&
                $start < $end,
                'Enter code, purpose and an end time after start.'
            );
            m5_require(
                (bool) m5_query(
                    $pdo,
                    'SELECT 1 FROM assets WHERE id = ?',
                    [$asset]
                )->fetchColumn(),
                'Select an existing asset.'
            );
            if ($vehicle) {
                m5_require(
                    (bool) m5_query(
                        $pdo,
                        "SELECT 1
                         FROM trains
                         WHERE id = ?
                         AND train_type = 'Maintenance'
                         AND status IN (
                             'Available',
                             'In Service'
                         )",
                        [$vehicle]
                    )->fetchColumn(),
                    'Select a usable maintenance vehicle.'
                );
                m5_require(
                    !m5_query(
                        $pdo,
                        "SELECT 1
                         FROM inspection_schedules
                         WHERE vehicle_id = ?
                         AND id <> ?
                         AND inspection_status IN (
                             'Scheduled',
                             'In Progress'
                         )
                         AND start_time < ?
                         AND end_time > ?",
                        [
                            $vehicle,
                            $id,
                            $end,
                            $start
                        ]
                    )->fetchColumn(),
                    'Vehicle has an overlapping inspection.'
                );
            }
            if ($mode === 'update') {
                $assignedCrew = m5_query(
                    $pdo,
                    "SELECT crew_id
                     FROM crew_assignments
                     WHERE inspection_schedule_id = ?
                     AND assignment_status = 'Assigned'",
                    [$id]
                )->fetchAll(PDO::FETCH_COLUMN);
                foreach ($assignedCrew as $c) {
                    m5_require(
                        !m5_conflict(
                            $pdo,
                            (int) $c,
                            $start,
                            $end,
                            $id
                        ),
                        'New times conflict with an assigned crew member.'
                    );
                }
            }
            $v = [
                $code,
                $asset,
                $vehicle,
                $purpose,
                $start,
                $end
            ];
            if ($mode === 'update') {
                m5_query(
                    $pdo,
                    "UPDATE inspection_schedules
                     SET inspection_code = ?,
                         asset_id = ?,
                         vehicle_id = ?,
                         purpose = ?,
                         start_time = ?,
                         end_time = ?
                     WHERE id = ?",
                    [...$v, $id]
                );
            } else {
                m5_query(
                    $pdo,
                    "INSERT INTO inspection_schedules
                    (
                        inspection_code,
                        asset_id,
                        vehicle_id,
                        purpose,
                        start_time,
                        end_time
                    )
                    VALUES (?, ?, ?, ?, ?, ?)",
                    $v
                );
            }
        } else {
            throw new DomainException('Invalid action.');
        }
        log_event(
            $pdo,
            'Inspection scheduling',
            $mode . ' record ' . $id
        );
    });
}
$assets = $pdo->query(
    "SELECT *
     FROM assets
     ORDER BY asset_code"
)->fetchAll();
$vehicles = $pdo->query(
    "SELECT *
     FROM trains
     WHERE train_type = 'Maintenance'
     AND status IN (
         'Available',
         'In Service'
     )
     ORDER BY train_code"
)->fetchAll();
$rows = $pdo->query(
    "SELECT
         s.*,
         a.asset_code,
         a.name,
         a.line_name,
         t.train_code,
         (
             SELECT COUNT(*)
             FROM crew_assignments ca
             WHERE ca.inspection_schedule_id = s.id
             AND ca.assignment_status <> 'Cancelled'
         ) AS crew_count
     FROM inspection_schedules s
     JOIN assets a
         ON a.id = s.asset_id
     LEFT JOIN trains t
         ON t.id = s.vehicle_id
     ORDER BY
         FIELD(
             s.inspection_status,
             'In Progress',
             'Scheduled',
             'Completed',
             'Cancelled'
         ),
         s.start_time"
)->fetchAll();
$edit = null;
if (can_manage() && isset($_GET['edit'])) {
    $edit = m5_query(
        $pdo,
        "SELECT *
         FROM inspection_schedules
         WHERE id = ?
         AND inspection_status = 'Scheduled'",
        [(int) $_GET['edit']]
    )->fetch();
}
require __DIR__ . '/../includes/header.php';
?>
<div class="page-intro">
    <div>
        <h2>Inspection Scheduling</h2>
        <p>
            Plan infrastructure inspections,
            vehicles and engineering crew.
        </p>
    </div>
    <a
        class="btn btn-light"
        href="../crews/index.php"
    >
        Crew assignments →
    </a>
</div>
<?php m5_flash($error); ?>
<div class="stats">
    <?php
    $statuses = [
        'Scheduled',
        'In Progress',
        'Completed',
        'Cancelled'
    ];
    ?>
    <?php foreach ($statuses as $s): ?>
        <div class="stat">
            <div class="stat-label">
                <?= e($s) ?>
            </div>
            <div class="stat-value">
                <?= count(
                    array_filter(
                        $rows,
                        fn($r) => $r['inspection_status'] === $s
                    )
                ) ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php if (can_manage()): ?>
    <details
        class="card"
        <?= ($edit || isset($_GET['add'])) ? 'open' : '' ?>
    >
        <summary class="section-title">
            <?= $edit
                ? 'Edit inspection'
                : '+ Schedule inspection' ?>
        </summary>
        <form method="post">
            <?php
            m5_hidden(
                $edit ? 'update' : 'create',
                (int) ($edit['id'] ?? 0)
            );
            ?>
            <div class="form-grid">
                <div class="field">
                    <label>Inspection code</label>
                    <input
                        name="code"
                        maxlength="20"
                        required
                        value="<?= e($edit['inspection_code'] ?? '') ?>"
                    >
                </div>
                <div class="field">
                    <label>Infrastructure asset</label>
                    <select name="asset" required>
                        <option value="">
                            Select asset
                        </option>
                        <?php foreach ($assets as $a): ?>
                            <option
                                value="<?= $a['id'] ?>"
                                <?= ($edit['asset_id'] ?? 0) == $a['id']
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= e(
                                    $a['asset_code'] .
                                    ' — ' .
                                    $a['name'] .
                                    ' — ' .
                                    $a['line_name']
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>
                        Inspection vehicle (optional)
                    </label>
                    <select name="vehicle">
                        <option value="">
                            No vehicle / manual inspection
                        </option>
                        <?php foreach ($vehicles as $v): ?>
                            <option
                                value="<?= $v['id'] ?>"
                                <?= ($edit['vehicle_id'] ?? 0) == $v['id']
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= e(
                                    $v['train_code'] .
                                    ' — ' .
                                    $v['train_name']
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Inspection purpose</label>
                    <input
                        name="purpose"
                        maxlength="150"
                        required
                        value="<?= e($edit['purpose'] ?? '') ?>"
                    >
                </div>
                <?php
                $dateFields = [
                    'start' => 'start_time',
                    'end' => 'end_time'
                ];
                ?>
                <?php foreach ($dateFields as $k => $col): ?>
                    <div class="field">
                        <label>
                            <?= e(ucfirst($k)) ?> date and time
                        </label>
                        <input
                            type="datetime-local"
                            name="<?= $k ?>"
                            required
                            value="<?= e(
                                isset($edit[$col])
                                    ? date(
                                        'Y-m-d\TH:i',
                                        strtotime($edit[$col])
                                    )
                                    : ''
                            ) ?>"
                        >
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="btn btn-primary">
                Save inspection
            </button>
            <a class="btn btn-light" href="index.php">
                Cancel
            </a>
        </form>
    </details>
<?php endif; ?>
<section class="card">
    <h3 class="section-title">
        Inspection schedule
    </h3>
    <div class="toolbar m5-toolbar">
        <input
            id="inspectionSearch"
            class="search"
            placeholder="Search inspections"
        >
        <select id="inspectionFilter">
            <option value="">
                All statuses
            </option>
            <?php foreach ($statuses as $s): ?>
                <option>
                    <?= e($s) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="table-wrap">
        <table id="inspectionTable">
            <thead>
                <tr>
                    <th>Code / Purpose</th>
                    <th>Asset / Line</th>
                    <th>Vehicle</th>
                    <th>Start / End</th>
                    <th>Crew</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr
                        data-status="<?= e($r['inspection_status']) ?>"
                    >
                        <td>
                            <b>
                                <?= e($r['inspection_code']) ?>
                            </b>
                            <br>
                            <?= e($r['purpose']) ?>
                        </td>
                        <td>
                            <?= e(
                                $r['asset_code'] .
                                ' — ' .
                                $r['name']
                            ) ?>
                            <br>
                            <?= e($r['line_name']) ?>
                        </td>
                        <td>
                            <?= e($r['train_code'] ?? 'Manual') ?>
                        </td>
                        <td>
                            <?= e($r['start_time']) ?>
                            <br>
                            <?= e($r['end_time']) ?>
                        </td>
                        <td>
                            <?= $r['crew_count'] ?>
                        </td>
                        <td>
                            <?= m5_badge($r['inspection_status']) ?>
                        </td>
                        <td>
                            <?php if (can_manage()): ?>
                                <?php if (
                                    $r['inspection_status'] === 'Scheduled'
                                ): ?>
                                    <a
                                        class="btn btn-light"
                                        href="?edit=<?= $r['id'] ?>"
                                    >
                                        Edit
                                    </a>
                                    <a
                                        class="btn btn-light"
                                        href="../crews/index.php?assign=0&amp;schedule=<?= $r['id'] ?>"
                                    >
                                        Assign crew
                                    </a>
                                    <form
                                        method="post"
                                        class="m5-inline"
                                        onsubmit="return confirm('Delete inspection?') && confirm('Confirm deletion?')"
                                    >
                                        <?php
                                        m5_hidden(
                                            'delete',
                                            (int) $r['id']
                                        );
                                        ?>
                                        <button class="btn btn-danger">
                                            Delete
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php
                                $statusActions = [
                                    'Scheduled' => [
                                        'In Progress' => 'Start',
                                        'Cancelled' => 'Cancel'
                                    ],
                                    'In Progress' => [
                                        'Completed' => 'Complete',
                                        'Cancelled' => 'Cancel'
                                    ]
                                ];
                                $actions = $statusActions[
                                    $r['inspection_status']
                                ] ?? [];
                                ?>
                                <?php foreach (
                                    $actions as $next => $label
                                ): ?>
                                    <form
                                        method="post"
                                        class="m5-inline"
                                        onsubmit="return confirm('Change inspection status?')"
                                    >
                                        <?php
                                        m5_hidden(
                                            'status',
                                            (int) $r['id']
                                        );
                                        ?>
                                        <input
                                            type="hidden"
                                            name="next"
                                            value="<?= e($next) ?>"
                                        >
                                        <button
                                            class="btn <?= $next === 'Cancelled'
                                                ? 'btn-danger'
                                                : 'btn-primary' ?>"
                                        >
                                            <?= e($label) ?>
                                        </button>
                                    </form>
                                <?php endforeach; ?>
                            <?php else: ?>
                                View only
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="7" class="empty">
                            No inspections scheduled.
                            Create your first inspection.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<script>
function inspectionFilter() {
    const q = document
        .getElementById('inspectionSearch')
        .value
        .toLowerCase();
    const s = document
        .getElementById('inspectionFilter')
        .value;
    document
        .querySelectorAll('#inspectionTable tbody tr')
        .forEach(r => {
            r.hidden = !(
                r.innerText.toLowerCase().includes(q) &&
                (!s || r.dataset.status === s)
            );
        });
}
document
    .getElementById('inspectionSearch')
    .addEventListener('input', inspectionFilter);
document
    .getElementById('inspectionFilter')
    .addEventListener('change', inspectionFilter);
</script>
<?php
require __DIR__ . '/../includes/footer.php';
?>
