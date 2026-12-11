<?php

require_once __DIR__ . '/../config/app.php';

require_login();

$pageTitle = 'Defect Management';
$activePage = 'defects';

$error = '';
$rows = [];

// Risk grading configuration
function getRiskLevel($priority)
{
    switch ($priority) {
        case 'Critical':
            return 'Critical';
        case 'High':
            return 'High';
        case 'Medium':
            return 'Medium';
        default:
            return 'Low';
    }
}

function getRiskScore($priority)
{
    switch ($priority) {
        case 'Critical':
            return 100;
        case 'High':
            return 75;
        case 'Medium':
            return 45;
        default:
            return 20;
    }
}

// Retrieve defect records
try {

    $stmt = $pdo->query("
        SELECT
            mi.*,
            t.train_code,
            t.train_name,
            s.station_code,
            s.station_name
        FROM maintenance_issues mi
        LEFT JOIN trains t
            ON mi.train_id = t.id
        LEFT JOIN stations s
            ON mi.station_id = s.id
        ORDER BY
            CASE mi.priority
                WHEN 'Critical' THEN 1
                WHEN 'High' THEN 2
                WHEN 'Medium' THEN 3
                WHEN 'Low' THEN 4
                ELSE 5
            END,
            mi.reported_at DESC
    ");

    $rows = $stmt->fetchAll();

} catch (Throwable $ex) {

    $error = 'Unable to retrieve defect records.';
}

// Calculate statistics
$totalDefects = count($rows);
$criticalDefects = 0;
$highRiskDefects = 0;
$resolvedDefects = 0;
$openDefects = 0;

foreach ($rows as $row) {

    if ($row['priority'] === 'Critical') {
        $criticalDefects++;
    }

    if ($row['priority'] === 'High') {
        $highRiskDefects++;
    }

    if ($row['issue_status'] === 'Resolved') {
        $resolvedDefects++;
    } else {
        $openDefects++;
    }
}

// Include system header
require __DIR__ . '/../includes/header.php';

?>

<style>

.defect-dashboard {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 24px;
}

.defect-stat {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 22px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.04);
}

.defect-stat-title {
    font-size: 13px;
    color: #6b7280;
    margin-bottom: 10px;
}

.defect-stat-value {
    font-size: 30px;
    font-weight: 700;
    color: #111827;
}

.defect-stat-description {
    font-size: 12px;
    color: #9ca3af;
    margin-top: 8px;
}

.defect-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 20px;
}

.defect-toolbar input,
.defect-toolbar select {
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
}

.defect-toolbar input {
    flex: 1;
    min-width: 200px;
}

.defect-toolbar select {
    min-width: 140px;
    background: #fff;
}

.defect-badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.risk-critical {
    background: #fee2e2;
    color: #b91c1c;
}

.risk-high {
    background: #ffedd5;
    color: #c2410c;
}

.risk-medium {
    background: #fef3c7;
    color: #92400e;
}

.risk-low {
    background: #dcfce7;
    color: #166534;
}

.status-reported {
    background: #e0f2fe;
    color: #0369a1;
}

.status-assigned {
    background: #ede9fe;
    color: #6d28d9;
}

.status-progress {
    background: #ffedd5;
    color: #c2410c;
}

.status-resolved {
    background: #dcfce7;
    color: #166534;
}

.risk-score {
    font-weight: 700;
}

.defect-table {
    width: 100%;
    border-collapse: collapse;
}

.defect-table th {
    text-align: left;
    padding: 14px 12px;
    background: #f8fafc;
    color: #475569;
    font-size: 12px;
    white-space: nowrap;
}

.defect-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #e5e7eb;
    font-size: 13px;
}

.defect-table tbody tr:hover {
    background: #f9fafb;
}

.defect-code {
    font-weight: 700;
    color: #2563eb;
}

.defect-title {
    font-weight: 600;
    color: #111827;
}

.defect-subtitle {
    color: #6b7280;
    font-size: 12px;
    margin-top: 4px;
}

.defect-empty {
    text-align: center;
    padding: 35px !important;
    color: #6b7280;
}

.defect-section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.defect-section-heading h3 {
    margin: 0;
}

.defect-count {
    color: #6b7280;
    font-size: 13px;
}

@media (max-width: 900px) {

    .defect-dashboard {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 600px) {

    .defect-dashboard {
        grid-template-columns: 1fr;
    }

    .defect-table {
        min-width: 900px;
    }

}

</style>


<!-- Page Introduction -->

<div class="page-intro">

    <div>

        <h2>Defect Management</h2>

        <p>
            Track railway defects, assess risks and monitor defect status.
        </p>

    </div>

</div>


<!-- Error Message -->

<?php if ($error): ?>

    <div class="alert">
        <?= e($error) ?>
    </div>

<?php endif; ?>


<!-- Statistics Dashboard -->

<div class="defect-dashboard">

    <div class="defect-stat">

        <div class="defect-stat-title">
            Total Defects
        </div>

        <div class="defect-stat-value">
            <?= $totalDefects ?>
        </div>

        <div class="defect-stat-description">
            All recorded railway defects
        </div>

    </div>


    <div class="defect-stat">

        <div class="defect-stat-title">
            Critical Defects
        </div>

        <div class="defect-stat-value" style="color:#dc2626">
            <?= $criticalDefects ?>
        </div>

        <div class="defect-stat-description">
            Immediate attention required
        </div>

    </div>


    <div class="defect-stat">

        <div class="defect-stat-title">
            High Risk Defects
        </div>

        <div class="defect-stat-value" style="color:#ea580c">
            <?= $highRiskDefects ?>
        </div>

        <div class="defect-stat-description">
            High priority maintenance issues
        </div>

    </div>


    <div class="defect-stat">

        <div class="defect-stat-title">
            Resolved Defects
        </div>

        <div class="defect-stat-value" style="color:#16a34a">
            <?= $resolvedDefects ?>
        </div>

        <div class="defect-stat-description">
            Successfully completed defects
        </div>

    </div>

</div>


<!-- Defect Records -->

<section class="card">

    <div class="defect-section-heading">

        <div>

            <h3 class="section-title">
                Track Defects & Risk Grading
            </h3>

            <p style="margin-top:6px;color:#6b7280;font-size:13px">

                Monitor reported defects and identify maintenance risks.

            </p>

        </div>

        <div class="defect-count">

            <?= $totalDefects ?> records

        </div>

    </div>


    <!-- Search and Filters -->

    <div class="defect-toolbar">

        <input
            type="text"
            id="defectSearch"
            placeholder="Search defect, train, station..."
            oninput="filterDefects()"
        >

        <select
            id="riskFilter"
            onchange="filterDefects()"
        >

            <option value="">All Risk Levels</option>
            <option value="Critical">Critical</option>
            <option value="High">High</option>
            <option value="Medium">Medium</option>
            <option value="Low">Low</option>

        </select>


        <select
            id="statusFilter"
            onchange="filterDefects()"
        >

            <option value="">All Statuses</option>
            <option value="Reported">Reported</option>
            <option value="Assigned">Assigned</option>
            <option value="In Progress">In Progress</option>
            <option value="Resolved">Resolved</option>

        </select>

    </div>


    <!-- Defect Table -->

    <div class="table-wrap">

        <table class="defect-table" id="defectTable">

            <thead>

                <tr>

                    <th>Defect Code</th>
                    <th>Defect Details</th>
                    <th>Location / Train</th>
                    <th>Risk Level</th>
                    <th>Risk Score</th>
                    <th>Status</th>
                    <th>Reported Date</th>

                </tr>

            </thead>


            <tbody>

                <?php foreach ($rows as $row): ?>

                    <?php

                    $priority = $row['priority'] ?? 'Low';

                    $riskLevel = getRiskLevel($priority);

                    $riskScore = getRiskScore($priority);

                    $riskClass = 'risk-' . strtolower($riskLevel);

                    $status = $row['issue_status'] ?? 'Reported';

                    $statusClass = 'status-reported';

                    if ($status === 'Assigned') {
                        $statusClass = 'status-assigned';
                    } elseif ($status === 'In Progress') {
                        $statusClass = 'status-progress';
                    } elseif ($status === 'Resolved') {
                        $statusClass = 'status-resolved';
                    }

                    $location = $row['station_name']
                        ?? 'Not specified';

                    $trainName = $row['train_name']
                        ?? '';

                    ?>

                    <tr
                        class="defect-row"
                        data-risk="<?= e($riskLevel) ?>"
                        data-status="<?= e($status) ?>"
                    >

                        <!-- Defect Code -->

                        <td>

                            <div class="defect-code">

                                <?= e($row['issue_code'] ?? '') ?>

                            </div>

                        </td>


                        <!-- Defect Details -->

                        <td>

                            <div class="defect-title">

                                <?= e($row['issue_title'] ?? '') ?>

                            </div>

                            <div class="defect-subtitle">

                                <?= e($row['description'] ?? '') ?>

                            </div>

                        </td>


                        <!-- Location / Train -->

                        <td>

                            <div>

                                <?= e($location) ?>

                            </div>

                            <?php if (!empty($trainName)): ?>

                                <div class="defect-subtitle">

                                    Train:
                                    <?= e($trainName) ?>

                                </div>

                            <?php endif; ?>

                        </td>


                        <!-- Risk Level -->

                        <td>

                            <span class="defect-badge <?= e($riskClass) ?>">

                                <?= e($riskLevel) ?>

                            </span>

                        </td>


                        <!-- Risk Score -->

                        <td>

                            <span class="risk-score">

                                <?= $riskScore ?>/100

                            </span>

                        </td>


                        <!-- Status -->

                        <td>

                            <span class="defect-badge <?= e($statusClass) ?>">

                                <?= e($status) ?>

                            </span>

                        </td>


                        <!-- Reported Date -->

                        <td>

                            <?= e($row['reported_at'] ?? '') ?>

                        </td>

                    </tr>

                <?php endforeach; ?>


                <?php if (!$rows): ?>

                    <tr>

                        <td colspan="7" class="defect-empty">

                            No defect records available.

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>


<!-- Search and Filter Function -->

<script>

function filterDefects() {

    const searchValue = document
        .getElementById('defectSearch')
        .value
        .toLowerCase();

    const riskValue = document
        .getElementById('riskFilter')
        .value;

    const statusValue = document
        .getElementById('statusFilter')
        .value;

    const rows = document.querySelectorAll('.defect-row');

    rows.forEach(function(row) {

        const text = row.innerText.toLowerCase();

        const risk = row.dataset.risk;

        const status = row.dataset.status;

        const matchesSearch = text.includes(searchValue);

        const matchesRisk =
            riskValue === '' || risk === riskValue;

        const matchesStatus =
            statusValue === '' || status === statusValue;

        if (
            matchesSearch &&
            matchesRisk &&
            matchesStatus
        ) {

            row.style.display = '';

        } else {

            row.style.display = 'none';

        }

    });

}

</script>


<?php

// Include system footer
require __DIR__ . '/../includes/footer.php';

?>
