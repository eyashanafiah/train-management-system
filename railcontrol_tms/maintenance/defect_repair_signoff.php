<?php

require_once __DIR__ . '/../config/app.php';

require_login();

$pageTitle = 'Repair Dispatch & Sign-off';
$activePage = 'repair_signoff';

$error = '';
$success = $_GET['success'] ?? '';

/* =========================================
   HANDLE FORM SUBMISSIONS
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!can_manage()) {
        http_response_code(403);
        exit('You do not have permission to perform this action.');
    }

    $mode = $_POST['mode'] ?? '';
    $issueId = (int)($_POST['issue_id'] ?? 0);

    try {

        /* =====================================
           DISPATCH REPAIR
        ===================================== */

        if ($mode === 'dispatch') {

            $staffName = trim($_POST['staff_name'] ?? '');
            $repairNote = trim($_POST['repair_note'] ?? '');

            if ($issueId <= 0 || $staffName === '') {
                throw new Exception('Please select a defect and repair staff.');
            }

            $stmt = $pdo->prepare("
                SELECT issue_code, issue_title, issue_status
                FROM maintenance_issues
                WHERE id = ?
            ");

            $stmt->execute([$issueId]);
            $issue = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$issue) {
                throw new Exception('Defect record not found.');
            }

            if ($issue['issue_status'] === 'Resolved') {
                throw new Exception('This defect has already been resolved.');
            }

            $stmt = $pdo->prepare("
                UPDATE maintenance_issues
                SET issue_status = 'Assigned'
                WHERE id = ?
            ");

            $stmt->execute([$issueId]);

            $description =
                "Repair dispatched for {$issue['issue_code']} - {$issue['issue_title']}. "
                . "Assigned staff: {$staffName}. "
                . "Repair instructions: {$repairNote}";

            $stmt = $pdo->prepare("
                INSERT INTO dispatch_logs
                (user_id, event_type, description)
                VALUES (?, ?, ?)
            ");

            $stmt->execute([
                current_user()['id'] ?? null,
                'Repair Dispatch',
                $description
            ]);

            header('Location: defect_repair_signoff.php?success=dispatch');
            exit;
        }


        /* =====================================
           START REPAIR
        ===================================== */

        if ($mode === 'start_repair') {

            $stmt = $pdo->prepare("
                SELECT issue_code, issue_title, issue_status
                FROM maintenance_issues
                WHERE id = ?
            ");

            $stmt->execute([$issueId]);
            $issue = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$issue) {
                throw new Exception('Defect record not found.');
            }

            if ($issue['issue_status'] === 'Resolved') {
                throw new Exception('This defect has already been resolved.');
            }

            $stmt = $pdo->prepare("
                UPDATE maintenance_issues
                SET issue_status = 'In Progress'
                WHERE id = ?
            ");

            $stmt->execute([$issueId]);

            $description =
                "Repair started for {$issue['issue_code']} - {$issue['issue_title']}.";

            $stmt = $pdo->prepare("
                INSERT INTO dispatch_logs
                (user_id, event_type, description)
                VALUES (?, ?, ?)
            ");

            $stmt->execute([
                current_user()['id'] ?? null,
                'Repair Started',
                $description
            ]);

            header('Location: defect_repair_signoff.php?success=start');
            exit;
        }


        /* =====================================
           COMPLETION SIGN-OFF
        ===================================== */

        if ($mode === 'signoff') {

            $completionNote = trim($_POST['completion_note'] ?? '');

            if ($issueId <= 0 || $completionNote === '') {
                throw new Exception('Please enter the repair completion details.');
            }

            $stmt = $pdo->prepare("
                SELECT issue_code, issue_title, issue_status
                FROM maintenance_issues
                WHERE id = ?
            ");

            $stmt->execute([$issueId]);
            $issue = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$issue) {
                throw new Exception('Defect record not found.');
            }

            if ($issue['issue_status'] === 'Resolved') {
                throw new Exception('This defect has already been signed off.');
            }

            $stmt = $pdo->prepare("
                UPDATE maintenance_issues
                SET issue_status = 'Resolved'
                WHERE id = ?
            ");

            $stmt->execute([$issueId]);

            $description =
                "COMPLETION SIGN-OFF: {$issue['issue_code']} - {$issue['issue_title']}. "
                . "Completion details: {$completionNote}. "
                . "Signed off by: "
                . (current_user()['full_name'] ?? 'System User')
                . ". Completion date: " . date('Y-m-d H:i:s');

            $stmt = $pdo->prepare("
                INSERT INTO dispatch_logs
                (user_id, event_type, description)
                VALUES (?, ?, ?)
            ");

            $stmt->execute([
                current_user()['id'] ?? null,
                'Repair Completion Sign-off',
                $description
            ]);

            header('Location: defect_repair_signoff.php?success=signoff');
            exit;
        }

    } catch (Exception $ex) {
        $error = $ex->getMessage();
    }
}


/* =========================================
   DASHBOARD STATISTICS
========================================= */

$totalRepairs = (int)$pdo->query("
    SELECT COUNT(*)
    FROM maintenance_issues
")->fetchColumn();

$pendingRepairs = (int)$pdo->query("
    SELECT COUNT(*)
    FROM maintenance_issues
    WHERE issue_status = 'Reported'
")->fetchColumn();

$assignedRepairs = (int)$pdo->query("
    SELECT COUNT(*)
    FROM maintenance_issues
    WHERE issue_status = 'Assigned'
")->fetchColumn();

$inProgressRepairs = (int)$pdo->query("
    SELECT COUNT(*)
    FROM maintenance_issues
    WHERE issue_status = 'In Progress'
")->fetchColumn();

$completedRepairs = (int)$pdo->query("
    SELECT COUNT(*)
    FROM maintenance_issues
    WHERE issue_status = 'Resolved'
")->fetchColumn();


/* =========================================
   GET STAFF LIST
========================================= */

$staffList = $pdo->query("
    SELECT full_name, position, status
    FROM crews
    ORDER BY full_name ASC
")->fetchAll(PDO::FETCH_ASSOC);


/* =========================================
   GET DEFECT RECORDS
========================================= */

$stmt = $pdo->query("
    SELECT
        m.*,
        t.train_code,
        t.train_name,
        s.station_code,
        s.station_name
    FROM maintenance_issues m
    LEFT JOIN trains t ON m.train_id = t.id
    LEFT JOIN stations s ON m.station_id = s.id
    ORDER BY
        CASE m.issue_status
            WHEN 'Reported' THEN 1
            WHEN 'Assigned' THEN 2
            WHEN 'In Progress' THEN 3
            WHEN 'Resolved' THEN 4
        END,
        CASE m.priority
            WHEN 'Critical' THEN 1
            WHEN 'High' THEN 2
            WHEN 'Medium' THEN 3
            WHEN 'Low' THEN 4
        END
");

$issues = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================
   GET RECENT REPAIR LOGS
========================================= */

$stmt = $pdo->query("
    SELECT
        d.event_type,
        d.description,
        d.created_at,
        u.full_name
    FROM dispatch_logs d
    LEFT JOIN users u ON d.user_id = u.id
    WHERE d.event_type IN (
        'Repair Dispatch',
        'Repair Started',
        'Repair Completion Sign-off'
    )
    ORDER BY d.created_at DESC
    LIMIT 10
");

$repairLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================
   PAGE HEADER
========================================= */

include __DIR__ . '/../includes/header.php';

?>

<style>

.repair-dashboard {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 25px;
}

.repair-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 20px;
}

.repair-card small {
    color: #64748b;
    display: block;
    margin-bottom: 10px;
}

.repair-card h2 {
    margin: 0;
    font-size: 28px;
    color: #172033;
}

.repair-card .card-icon {
    font-size: 24px;
    margin-bottom: 10px;
}

.repair-section {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 24px;
}

.repair-section h2 {
    margin-top: 0;
    margin-bottom: 18px;
}

.repair-table-wrapper {
    overflow-x: auto;
}

.repair-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
}

.repair-table th,
.repair-table td {
    padding: 12px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
    vertical-align: top;
}

.repair-table th {
    background: #f8fafc;
    color: #475569;
    font-size: 12px;
    text-transform: uppercase;
}

.repair-table td {
    font-size: 13px;
}

.status-badge,
.priority-badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.status-reported {
    background: #fff7ed;
    color: #c2410c;
}

.status-assigned {
    background: #eff6ff;
    color: #1d4ed8;
}

.status-progress {
    background: #fef3c7;
    color: #92400e;
}

.status-resolved {
    background: #dcfce7;
    color: #166534;
}

.priority-low {
    background: #dcfce7;
    color: #166534;
}

.priority-medium {
    background: #fef3c7;
    color: #92400e;
}

.priority-high {
    background: #ffedd5;
    color: #c2410c;
}

.priority-critical {
    background: #fee2e2;
    color: #b91c1c;
}

.repair-form {
    display: grid;
    gap: 10px;
    min-width: 220px;
}

.repair-form select,
.repair-form textarea {
    width: 100%;
    padding: 9px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    font-size: 13px;
    box-sizing: border-box;
}

.repair-form textarea {
    resize: vertical;
    min-height: 65px;
}

.repair-btn {
    border: none;
    border-radius: 7px;
    padding: 9px 12px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
}

.btn-dispatch {
    background: #2563eb;
    color: white;
}

.btn-start {
    background: #f59e0b;
    color: white;
}

.btn-signoff {
    background: #16a34a;
    color: white;
}

.repair-btn:hover {
    opacity: 0.85;
}

.alert-box {
    padding: 14px 16px;
    border-radius: 9px;
    margin-bottom: 20px;
}

.alert-success {
    background: #dcfce7;
    color: #166534;
}

.alert-error {
    background: #fee2e2;
    color: #991b1b;
}

.log-item {
    padding: 14px 0;
    border-bottom: 1px solid #e5e7eb;
}

.log-item:last-child {
    border-bottom: none;
}

.log-item strong {
    display: block;
    margin-bottom: 5px;
}

.log-item small {
    color: #64748b;
}

.log-description {
    font-size: 13px;
    margin-top: 7px;
    line-height: 1.6;
}

.no-data {
    text-align: center;
    padding: 30px;
    color: #64748b;
}

@media (max-width: 1000px) {
    .repair-dashboard {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
    .repair-dashboard {
        grid-template-columns: 1fr;
    }
}

</style>


<!-- =========================================
     SUCCESS MESSAGES
========================================= -->

<?php if ($success === 'dispatch'): ?>

    <div class="alert-box alert-success">
        Repair task successfully dispatched.
    </div>

<?php elseif ($success === 'start'): ?>

    <div class="alert-box alert-success">
        Repair work successfully started.
    </div>

<?php elseif ($success === 'signoff'): ?>

    <div class="alert-box alert-success">
        Repair completed and signed off successfully.
    </div>

<?php endif; ?>


<!-- ERROR MESSAGE -->

<?php if ($error !== ''): ?>

    <div class="alert-box alert-error">
        <?= e($error) ?>
    </div>

<?php endif; ?>


<!-- =========================================
     DASHBOARD CARDS
========================================= -->

<div class="repair-dashboard">

    <div class="repair-card">
        <div class="card-icon">🔧</div>
        <small>Total Defects</small>
        <h2><?= $totalRepairs ?></h2>
    </div>

    <div class="repair-card">
        <div class="card-icon">📋</div>
        <small>Pending Dispatch</small>
        <h2><?= $pendingRepairs ?></h2>
    </div>

    <div class="repair-card">
        <div class="card-icon">🚧</div>
        <small>In Progress</small>
        <h2><?= $assignedRepairs + $inProgressRepairs ?></h2>
    </div>

    <div class="repair-card">
        <div class="card-icon">✅</div>
        <small>Completed</small>
        <h2><?= $completedRepairs ?></h2>
    </div>

</div>


<!-- =========================================
     REPAIR MANAGEMENT TABLE
========================================= -->

<div class="repair-section">

    <h2>Repair Dispatch & Completion Management</h2>

    <p>
        Dispatch repair tasks, monitor repair progress,
        and complete the repair sign-off process.
    </p>

    <div class="repair-table-wrapper">

        <table class="repair-table">

            <thead>

                <tr>
                    <th>Defect</th>
                    <th>Location</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Repair Dispatch</th>
                    <th>Repair Action</th>
                </tr>

            </thead>

            <tbody>

            <?php if (empty($issues)): ?>

                <tr>
                    <td colspan="6" class="no-data">
                        No defect records found.
                    </td>
                </tr>

            <?php endif; ?>


            <?php foreach ($issues as $issue): ?>

                <?php

                $statusClass = match ($issue['issue_status']) {
                    'Reported' => 'status-reported',
                    'Assigned' => 'status-assigned',
                    'In Progress' => 'status-progress',
                    'Resolved' => 'status-resolved',
                    default => ''
                };

                $priorityClass = match ($issue['priority']) {
                    'Low' => 'priority-low',
                    'Medium' => 'priority-medium',
                    'High' => 'priority-high',
                    'Critical' => 'priority-critical',
                    default => ''
                };

                ?>

                <tr>

                    <!-- DEFECT DETAILS -->

                    <td>

                        <strong>
                            <?= e($issue['issue_code']) ?>
                        </strong>

                        <br>

                        <?= e($issue['issue_title']) ?>

                        <br>

                        <small>
                            <?= e($issue['description'] ?? '') ?>
                        </small>

                    </td>


                    <!-- LOCATION -->

                    <td>

                        <?php if (!empty($issue['train_code'])): ?>

                            🚆 <?= e($issue['train_code']) ?>

                            <br>

                            <small>
                                <?= e($issue['train_name']) ?>
                            </small>

                        <?php elseif (!empty($issue['station_code'])): ?>

                            🚉 <?= e($issue['station_code']) ?>

                            <br>

                            <small>
                                <?= e($issue['station_name']) ?>
                            </small>

                        <?php else: ?>

                            General Location

                        <?php endif; ?>

                    </td>


                    <!-- PRIORITY -->

                    <td>

                        <span class="priority-badge <?= $priorityClass ?>">
                            <?= e($issue['priority']) ?>
                        </span>

                    </td>


                    <!-- STATUS -->

                    <td>

                        <span class="status-badge <?= $statusClass ?>">
                            <?= e($issue['issue_status']) ?>
                        </span>

                    </td>


                    <!-- DISPATCH FORM -->

                    <td>

                        <?php if ($issue['issue_status'] !== 'Resolved'): ?>

                            <form
                                method="POST"
                                class="repair-form"
                            >
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                                <input
                                    type="hidden"
                                    name="mode"
                                    value="dispatch"
                                >

                                <input
                                    type="hidden"
                                    name="issue_id"
                                    value="<?= (int)$issue['id'] ?>"
                                >

                                <select
                                    name="staff_name"
                                    required
                                >

                                    <option value="">
                                        Select Staff
                                    </option>

                                    <?php foreach ($staffList as $staff): ?>

                                        <?php if ($staff['status'] === 'Available'): ?>

                                            <option value="<?= e($staff['full_name']) ?>">

                                                <?= e($staff['full_name']) ?>

                                                -
                                                <?= e($staff['position']) ?>

                                            </option>

                                        <?php endif; ?>

                                    <?php endforeach; ?>

                                </select>


                                <textarea
                                    name="repair_note"
                                    placeholder="Repair instructions..."
                                ></textarea>


                                <button
                                    type="submit"
                                    class="repair-btn btn-dispatch"
                                >
                                    📋 Dispatch Repair
                                </button>

                            </form>

                        <?php else: ?>

                            <span style="color:green;">
                                ✓ Completed
                            </span>

                        <?php endif; ?>

                    </td>


                    <!-- REPAIR ACTIONS -->

                    <td>

                        <?php if ($issue['issue_status'] === 'Assigned'): ?>

                            <form method="POST" class="repair-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                                <input
                                    type="hidden"
                                    name="mode"
                                    value="start_repair"
                                >

                                <input
                                    type="hidden"
                                    name="issue_id"
                                    value="<?= (int)$issue['id'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="repair-btn btn-start"
                                >
                                    🔧 Start Repair
                                </button>

                            </form>


                            <form method="POST" class="repair-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                                <input
                                    type="hidden"
                                    name="mode"
                                    value="signoff"
                                >

                                <input
                                    type="hidden"
                                    name="issue_id"
                                    value="<?= (int)$issue['id'] ?>"
                                >

                                <textarea
                                    name="completion_note"
                                    placeholder="Repair completion details..."
                                    required
                                ></textarea>

                                <button
                                    type="submit"
                                    class="repair-btn btn-signoff"
                                >
                                    ✓ Complete & Sign-off
                                </button>

                            </form>


                        <?php elseif ($issue['issue_status'] === 'In Progress'): ?>

                            <form method="POST" class="repair-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                                <input
                                    type="hidden"
                                    name="mode"
                                    value="signoff"
                                >

                                <input
                                    type="hidden"
                                    name="issue_id"
                                    value="<?= (int)$issue['id'] ?>"
                                >

                                <textarea
                                    name="completion_note"
                                    placeholder="Repair completion details..."
                                    required
                                ></textarea>

                                <button
                                    type="submit"
                                    class="repair-btn btn-signoff"
                                >
                                    ✓ Complete & Sign-off
                                </button>

                            </form>


                        <?php elseif ($issue['issue_status'] === 'Reported'): ?>

                            <small>
                                Dispatch the repair first.
                            </small>


                        <?php elseif ($issue['issue_status'] === 'Resolved'): ?>

                            <span style="color:green;">
                                ✓ Repair completed
                            </span>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>


<!-- =========================================
     REPAIR ACTIVITY LOG
========================================= -->

<div class="repair-section">

    <h2>Recent Repair Activity</h2>

    <?php if (empty($repairLogs)): ?>

        <div class="no-data">
            No repair activity recorded yet.
        </div>

    <?php else: ?>

        <?php foreach ($repairLogs as $log): ?>

            <div class="log-item">

                <strong>
                    <?= e($log['event_type']) ?>
                </strong>

                <small>
                    <?= e($log['created_at']) ?>

                    &nbsp;|&nbsp;

                    <?= e($log['full_name'] ?? 'System') ?>
                </small>

                <div class="log-description">
                    <?= e($log['description']) ?>
                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>


<?php include __DIR__ . '/../includes/footer.php'; ?>
