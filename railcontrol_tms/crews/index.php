<?php
require_once __DIR__ . '/../config/app.php';
require_login();
require_once __DIR__ . '/../includes/inspection_helper.php';
$pageTitle = 'Engineering Crew Management';
$activePage = 'crews';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    m5_post();
    $id = (int) ($_POST['crew_id'] ?? $_POST['id'] ?? 0);
    $mode = $_POST['mode'] ?? '';
    $error = m5_write($pdo, function () use ($pdo, $id, $mode) {
        if ($mode === 'assign') {
            $crew = m5_query(
                $pdo,
                'SELECT * FROM crews WHERE id = ?',
                [$id]
            )->fetch();
            $sid = (int) ($_POST['schedule'] ?? 0);
            $s = m5_query(
                $pdo,
                'SELECT * FROM inspection_schedules WHERE id = ?',
                [$sid]
            )->fetch();
            $role = $_POST['role'] ?? '';
            m5_require(
                $crew && in_array(
                    $crew['status'],
                    ['Available', 'Assigned', 'On call'],
                    true
                ),
                'Crew is unavailable.'
            );
            m5_require(
                $s && $s['inspection_status'] === 'Scheduled',
                'Select a scheduled inspection.'
            );
            m5_require(
                in_array($role, ['Leader', 'Member'], true),
                'Invalid role.'
            );
            m5_require(
                !m5_conflict(
                    $pdo,
                    $id,
                    $s['start_time'],
                    $s['end_time']
                ),
                'Crew has an overlapping assignment.'
            );
            if ($role === 'Leader') {
                m5_require(
                    !m5_query(
                        $pdo,
                        "SELECT 1
                         FROM crew_assignments
                         WHERE inspection_schedule_id = ?
                         AND assignment_role = 'Leader'
                         AND assignment_status <> 'Cancelled'",
                        [$sid]
                    )->fetchColumn(),
                    'This inspection already has a leader.'
                );
            }
            m5_query(
                $pdo,
                "INSERT INTO crew_assignments
                    (
                        crew_id,
                        inspection_schedule_id,
                        assignment_role,
                        remarks
                    )
                 VALUES (?, ?, ?, ?)",
                [
                    $id,
                    $sid,
                    $role,
                    trim($_POST['remarks'] ?? '')
                ]
            );
            m5_sync($pdo, $id);
        } elseif ($mode === 'cancel_assignment') {
            $a = m5_query(
                $pdo,
                "SELECT *
                 FROM crew_assignments
                 WHERE id = ?
                 AND assignment_status = 'Assigned'",
                [$id]
            )->fetch();
            m5_require(
                (bool) $a,
                'Only pending assignments can be cancelled.'
            );
            m5_query(
                $pdo,
                "UPDATE crew_assignments
                 SET assignment_status = 'Cancelled'
                 WHERE id = ?",
                [$id]
            );
            m5_sync($pdo, (int) $a['crew_id']);
        } elseif ($mode === 'delete') {
            m5_require(
                !m5_query(
                    $pdo,
                    'SELECT 1 FROM crew_assignments WHERE crew_id = ?',
                    [$id]
                )->fetchColumn(),
                'Crew has assignment history and cannot be deleted.'
            );
            m5_query(
                $pdo,
                'DELETE FROM crews WHERE id = ?',
                [$id]
            );
        } elseif (in_array($mode, ['create', 'update'], true)) {
            $v = array_map(
                fn($k) => trim((string) ($_POST[$k] ?? '')),
                [
                    'staff_code',
                    'full_name',
                    'position',
                    'phone',
                    'status',
                    'duty_status'
                ]
            );
            m5_require(
                $v[0] !== '' &&
                $v[1] !== '' &&
                $v[2] !== '',
                'Code, name and position are required.'
            );
            m5_require(
                in_array(
                    $v[4],
                    [
                        'Available',
                        'Assigned',
                        'Off Duty',
                        'Unavailable',
                        'On call'
                    ],
                    true
                ) &&
                in_array(
                    $v[5],
                    ['On Duty', 'Off Duty'],
                    true
                ),
                'Invalid status.'
            );
            m5_require(
                !in_array(
                    $v[4],
                    ['Off Duty', 'Unavailable'],
                    true
                ) || $v[5] === 'Off Duty',
                'Unavailable or off-duty crew must be off duty.'
            );
            if ($mode === 'update') {
                $active = m5_query(
                    $pdo,
                    "SELECT assignment_status
                     FROM crew_assignments
                     WHERE crew_id = ?
                     AND assignment_status IN (
                         'Assigned',
                         'In Progress'
                     )",
                    [$id]
                )->fetchAll(PDO::FETCH_COLUMN);
                m5_require(
                    !$active ||
                    (
                        $v[4] === 'Assigned' &&
                        (
                            !in_array(
                                'In Progress',
                                $active,
                                true
                            ) ||
                            $v[5] === 'On Duty'
                        )
                    ),
                    'Active assignments require Assigned status; ongoing work requires On Duty.'
                );
                m5_query(
                    $pdo,
                    "UPDATE crews
                     SET staff_code = ?,
                         full_name = ?,
                         position = ?,
                         phone = ?,
                         status = ?,
                         duty_status = ?
                     WHERE id = ?",
                    [...$v, $id]
                );
            } else {
                m5_query(
                    $pdo,
                    "INSERT INTO crews
                        (
                            staff_code,
                            full_name,
                            position,
                            phone,
                            status,
                            duty_status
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
            'Crew management',
            $mode . ' record ' . $id
        );
    });
}
$rows = $pdo->query(
    "SELECT *
     FROM crews
     ORDER BY
         (duty_status = 'On Duty') DESC,
         staff_code"
)->fetchAll();
$history = $pdo->query(
    "SELECT
         ca.*,
         c.staff_code,
         c.full_name,
         s.inspection_code,
         s.start_time,
         s.end_time,
         a.name AS asset_name
     FROM crew_assignments ca
     JOIN crews c
         ON c.id = ca.crew_id
     JOIN inspection_schedules s
         ON s.id = ca.inspection_schedule_id
     JOIN assets a
         ON a.id = s.asset_id
     ORDER BY
         ca.assigned_at DESC,
         ca.id DESC"
)->fetchAll();
$schedules = $pdo->query(
    "SELECT
         s.*,
         a.name
     FROM inspection_schedules s
     JOIN assets a
         ON a.id = s.asset_id
     WHERE s.inspection_status = 'Scheduled'
     ORDER BY s.start_time"
)->fetchAll();
$edit = null;
if (can_manage() && isset($_GET['edit'])) {
    $edit = m5_query(
        $pdo,
        'SELECT * FROM crews WHERE id = ?',
        [(int) $_GET['edit']]
    )->fetch();
}
require __DIR__ . '/../includes/header.php';
?>
<div class="page-intro">
    <div>
        <h2>Engineering Crew Management</h2>
        <p>
            Manage personnel and infrastructure
            inspection assignments.
        </p>
    </div>
</div>
<?php m5_flash($error); ?>
<div class="stats">
    <?php
    $statistics = [
        'Total crew' => count($rows),
        'On Duty' => count(
            array_filter(
                $rows,
                fn($r) => $r['duty_status'] === 'On Duty'
            )
        ),
        'Off Duty' => count(
            array_filter(
                $rows,
                fn($r) => $r['duty_status'] === 'Off Duty'
            )
        ),
        'Assigned' => count(
            array_filter(
                $rows,
                fn($r) => $r['status'] === 'Assigned'
            )
        )
    ];
    ?>
    <?php foreach ($statistics as $label => $n): ?>
        <div class="stat">
            <div class="stat-label"><?= e($label) ?></div>
            <div class="stat-value"><?= $n ?></div>
        </div>
    <?php endforeach; ?>
</div>
<?php if (can_manage()): ?>
    <details class="card"
        <?= ($edit || isset($_GET['add'])) ? 'open' : '' ?>>
        <summary class="section-title"><?= $edit ? 'Edit crew' : '+ Add crew' ?></summary>
        <form method="post">
            <?php m5_hidden( $edit ? 'update' : 'create', (int) ($edit['id'] ?? 0) ); ?>
            <div class="form-grid">
                <?php
                $fields = [
                    'staff_code' => 'Staff code',
                    'full_name' => 'Full name',
                    'position' => 'Engineering position',
                    'phone' => 'Phone'
                ];
                ?>
                <?php foreach ($fields as $k => $label): ?>
                    <div class="field">
                        <label><?= e($label) ?></label>
                        <input name="<?= $k ?>"
                            value="<?= e($edit[$k] ?? '') ?>"
                            <?= $k === 'phone' ? '' : 'required' ?>>
                    </div>
                <?php endforeach; ?>
                <?php
                $statusOptions = [
                    'status' => [
                        'Available',
                        'Assigned',
                        'Off Duty',
                        'Unavailable',
                        'On call'
                    ],
                    'duty_status' => [
                        'Off Duty',
                        'On Duty'
                    ]
                ];
                ?>
                <?php foreach ($statusOptions as $k => $opts): ?>
                    <div class="field">
                        <label><?= e(ucwords(str_replace('_', ' ', $k))) ?></label>
                        <select name="<?= $k ?>">
                            <?php foreach ($opts as $v): ?>
                                <option <?= ($edit[$k] ?? '') === $v
                                        ? 'selected'
                                        : '' ?>>
                                    <?= e($v) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="btn btn-primary">Save crew</button>
            <a class="btn btn-light" href="index.php">
                Cancel
            </a>
        </form>
    </details>
    <details class="card"
        <?= isset($_GET['assign']) ? 'open' : '' ?>>
        <summary class="section-title">+ Assign crew to inspection</summary>
        <form method="post">
            <?php m5_hidden('assign'); ?>
            <div class="form-grid">
                <div class="field">
                    <label>Crew member</label>
                    <select name="crew_id" required>
                        <option value="">
                            Select crew
                        </option>
                        <?php foreach ($rows as $r): ?>
                            <?php
                            if (!in_array(
                                $r['status'],
                                ['Available', 'Assigned', 'On call'],
                                true
                            )) {
                                continue;
                            }
                            ?>
                            <option value="<?= $r['id'] ?>"
                                <?= (int) ($_GET['assign'] ?? 0) == $r['id']
                                    ? 'selected'
                                    : '' ?>>
                                <?= e(
                                    $r['staff_code'] .
                                    ' — ' .
                                    $r['full_name']
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Inspection</label>
                    <select name="schedule" required>
                        <option value="">
                            Select inspection
                        </option>
                        <?php foreach ($schedules as $s): ?>
                            <option value="<?= $s['id'] ?>"
                                <?= (int) ($_GET['schedule'] ?? 0) == $s['id']
                                    ? 'selected'
                                    : '' ?>>
                                <?= e(
                                    $s['inspection_code'] .
                                    ' — ' .
                                    $s['name'] .
                                    ' — ' .
                                    $s['start_time']
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Role</label>
                    <select name="role">
                        <option>Member</option>
                        <option>Leader</option>
                    </select>
                </div>
                <div class="field">
                    <label>Remarks</label>
                    <input name="remarks"
                        maxlength="500">
                </div>
            </div>
            <button class="btn btn-primary">Confirm assignment</button>
        </form>
    </details>
<?php endif; ?>
<section class="card">
    <h3 class="section-title">Crew directory</h3>
    <div class="toolbar m5-toolbar">
        <input id="crewSearch"
            class="search"
            placeholder="Search crew">
        <select id="crewFilter">
            <option value="">
                All duty statuses
            </option>
            <option>On Duty</option>
            <option>Off Duty</option>
        </select>
    </div>
    <div class="table-wrap">
        <table id="crewTable">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Position</th>
                    <th>Phone</th>
                    <th>Availability</th>
                    <th>Duty status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr data-duty="<?= e($r['duty_status']) ?>">
                        <?php foreach (
                            [
                                'staff_code',
                                'full_name',
                                'position',
                                'phone'
                            ] as $k
                        ): ?>
                            <td><?= e($r[$k]) ?></td>
                        <?php endforeach; ?>
                        <td><?= m5_badge($r['status']) ?></td>
                        <td><?= m5_badge($r['duty_status']) ?></td>
                        <td>
                            <?php if (can_manage()): ?>
                                <a class="btn btn-light"
                                    href="?edit=<?= $r['id'] ?>">
                                    Edit
                                </a>
                                <a class="btn btn-light"
                                    href="?assign=<?= $r['id'] ?>">
                                    Assign
                                </a>
                                <form class="m5-inline"
                                    method="post"
                                    onsubmit="return confirm('Delete this crew?') && confirm('Confirm permanent deletion?')">
                                    <?php m5_hidden( 'delete', (int) $r['id'] ); ?>
                                    <button class="btn btn-danger">Delete</button>
                                </form>
                            <?php else: ?>
                                View only
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<section class="card">
    <h3 class="section-title">Assignment history</h3>
    <div class="table-wrap">
        <table>
            <tr>
                <th>Crew</th>
                <th>Inspection</th>
                <th>Asset</th>
                <th>Start / End</th>
                <th>Role</th>
                <th>Status</th>
                <th>Remarks</th>
                <th>Action</th>
            </tr>
            <?php foreach ($history as $a): ?>
                <tr>
                    <td>
                        <?= e(
                            $a['staff_code'] .
                            ' ' .
                            $a['full_name']
                        ) ?>
                    </td>
                    <td><?= e($a['inspection_code']) ?></td>
                    <td><?= e($a['asset_name']) ?></td>
                    <td>
                        <?= e($a['start_time']) ?>
                        <br>
                        <?= e($a['end_time']) ?>
                    </td>
                    <td><?= e($a['assignment_role']) ?></td>
                    <td><?= m5_badge($a['assignment_status']) ?></td>
                    <td><?= e($a['remarks']) ?></td>
                    <td>
                        <?php if (
                            can_manage() &&
                            $a['assignment_status'] === 'Assigned'
                        ): ?>
                            <form method="post"
                                onsubmit="return confirm('Cancel assignment?')">
                                <?php m5_hidden( 'cancel_assignment', (int) $a['id'] ); ?>
                                <button class="btn btn-danger">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$history): ?>
                <tr>
                    <td colspan="8" class="empty">No assignments yet.</td>
                </tr>
            <?php endif; ?>
        </table>
    </div>
</section>
<script>
function crewFilter() {
    const q = document
        .getElementById('crewSearch')
        .value
        .toLowerCase();
    const s = document
        .getElementById('crewFilter')
        .value;
    document
        .querySelectorAll('#crewTable tbody tr')
        .forEach(r => {
            r.hidden = !(
                r.innerText.toLowerCase().includes(q) &&
                (!s || r.dataset.duty === s)
            );
        });
}
document
    .getElementById('crewSearch')
    .addEventListener('input', crewFilter);
document
    .getElementById('crewFilter')
    .addEventListener('change', crewFilter);
</script>
<?php
require __DIR__ . '/../includes/footer.php';
?>
