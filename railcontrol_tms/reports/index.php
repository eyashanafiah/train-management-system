
<?php

require_once __DIR__ . '/../config/app.php';

require_login();

// Page configuration
$pageTitle = 'Reports and Analytics';
$activePage = 'reports';

function report_date($value): string
{
    if (!is_string($value)) {
        return '';
    }

    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $value
    );

    return $date && $date->format('Y-m-d') === $value
        ? $value
        : '';
}

$from = report_date($_GET['from'] ?? '');
$to = report_date($_GET['to'] ?? '');
$error = '';

// Validate selected date range
if (
    (!empty($_GET['from']) && !$from) ||
    (!empty($_GET['to']) && !$to) ||
    ($from && $to && $from > $to)
) {
    $error = 'Invalid date range. Showing all dates.';
    $from = $to = '';
}

$categories = [
    'all'          => 'All reports',
    'assets'       => 'Infrastructure assets',
    'inspections'  => 'Inspections',
    'crews'        => 'Engineering crew',
    'maintenance'  => 'Maintenance',
    'operations'   => 'Railway operations'
];

$category = $_GET['category'] ?? 'all';

// Validate selected category
if (
    !is_string($category) ||
    !isset($categories[$category])
) {
    $category = 'all';
}

// Retrieve grouped database statistics
function report_groups(
    PDO $pdo,
    string $table,
    string $column,
    array $labels,
    string $dateColumn = '',
    string $from = '',
    string $to = ''
): array {

    $where = [];
    $params = [];

    // Apply starting date filter
    if ($dateColumn && $from) {
        $where[] = "$dateColumn >= ?";
        $params[] = $from;
    }

    // Apply ending date filter
    if ($dateColumn && $to) {
        $where[] = "$dateColumn < DATE_ADD(?, INTERVAL 1 DAY)";
        $params[] = $to;
    }

    // Build SQL query
    $sql = "
        SELECT
            $column AS label,
            COUNT(*) AS total
        FROM $table
    ";

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    // Execute prepared statement
    $stmt = $pdo->prepare(
        $sql . " GROUP BY $column"
    );

    $stmt->execute($params);

    // Initialize all expected statuses with zero
    $result = array_fill_keys($labels, 0);

    // Populate report results
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $result[$row['label'] ?? 'Unknown'] = (int) $row['total'];
    }

    return $result;
}


// Add a report section
function report_add(
    array &$sections,
    string $category,
    string $title,
    string $basis,
    array $values
): void {

    $sections[] = compact(
        'category',
        'title',
        'basis',
        'values'
    );
}

$sections = [];

// Infrastructure asset conditions
$assets = report_groups(
    $pdo,
    'assets',
    'condition_status',
    ['Good', 'Fair', 'Poor']
);

// Inspection schedule statuses
$inspections = report_groups(
    $pdo,
    'inspection_schedules',
    'inspection_status',
    ['Scheduled', 'In Progress', 'Completed', 'Cancelled'],
    'start_time',
    $from,
    $to
);

// Engineering crew availability
$crews = report_groups(
    $pdo,
    'crews',
    'status',
    ['Available', 'Assigned', 'Off Duty']
);

// Maintenance issue statuses
$maintenance = report_groups(
    $pdo,
    'maintenance_issues',
    'issue_status',
    ['Reported', 'Assigned', 'In Progress', 'Resolved'],
    'reported_at',
    $from,
    $to
);

report_add(
    $sections,
    'assets',
    'Asset condition',
    'Current snapshot',
    $assets
);

report_add(
    $sections,
    'assets',
    'Inspection record condition',
    'Inspection date',
    report_groups(
        $pdo,
        'inspections',
        'condition_status',
        ['Good', 'Fair', 'Poor'],
        'inspected_on',
        $from,
        $to
    )
);

report_add(
    $sections,
    'inspections',
    'Inspection schedule status',
    'Scheduled start date',
    $inspections
);

report_add(
    $sections,
    'crews',
    'Crew availability',
    'Current snapshot',
    $crews
);

report_add(
    $sections,
    'crews',
    'Crew assignment status',
    'Assignment creation date',
    report_groups(
        $pdo,
        'crew_assignments',
        'assignment_status',
        ['Assigned', 'In Progress', 'Completed', 'Cancelled'],
        'assigned_at',
        $from,
        $to
    )
);

report_add(
    $sections,
    'maintenance',
    'Maintenance issues by priority',
    'Reported date',
    report_groups(
        $pdo,
        'maintenance_issues',
        'priority',
        ['Critical', 'High', 'Medium', 'Low'],
        'reported_at',
        $from,
        $to
    )
);

report_add(
    $sections,
    'maintenance',
    'Maintenance issue status',
    'Reported date',
    $maintenance
);

// Train status
report_add(
    $sections,
    'operations',
    'Train status',
    'Current snapshot',
    report_groups(
        $pdo,
        'trains',
        'status',
        [
            'Available',
            'In Service',
            'Under Maintenance',
            'Out of Service'
        ]
    )
);

// Station status
report_add(
    $sections,
    'operations',
    'Station status',
    'Current snapshot',
    report_groups(
        $pdo,
        'stations',
        'status',
        ['Active', 'Maintenance', 'Closed']
    )
);

// Route status
report_add(
    $sections,
    'operations',
    'Route status',
    'Current snapshot',
    report_groups(
        $pdo,
        'routes',
        'status',
        ['Active', 'Suspended']
    )
);

// Train schedule status
report_add(
    $sections,
    'operations',
    'Train schedule status',
    'Departure date',
    report_groups(
        $pdo,
        'schedules',
        'schedule_status',
        [
            'Scheduled',
            'Boarding',
            'Departed',
            'Arrived',
            'Delayed',
            'Cancelled'
        ],
        'departure_time',
        $from,
        $to
    )
);

$visible = array_filter(
    $sections,
    fn($s) =>
        $category === 'all' ||
        $s['category'] === $category
);

// Generate report period description
$period = ($from ?: 'Any start date')
    . ' to '
    . ($to ?: 'Any end date');

if (($_GET['export'] ?? '') === 'csv' && !$error) {

    // Configure CSV download headers
    header('Content-Type: text/csv; charset=UTF-8');

    header(
        'Content-Disposition: attachment; filename="railcontrol-report.csv"'
    );

    header('Cache-Control: no-store');

    // Open CSV output stream
    $out = fopen('php://output', 'w');

    // CSV column headers
    fputcsv($out, [
        'Report',
        'Date basis',
        'Period',
        'Status',
        'Total'
    ]);

    // Export selected report sections
    foreach ($visible as $s) {

        foreach ($s['values'] as $label => $total) {

            // Prevent spreadsheet formula interpretation
            $safe = preg_match('/^[=+\-@\t\r\n]/', $label)
                ? "'" . $label
                : $label;

            fputcsv($out, [
                $s['title'],
                $s['basis'],
                $s['basis'] === 'Current snapshot'
                    ? 'Current'
                    : $period,
                $safe,
                $total
            ]);
        }
    }

    fclose($out);
    exit;
}

$cards = [
    [
        'Infrastructure assets',
        array_sum($assets),
        'Current snapshot',
        'teal'
    ],
    [
        'Inspection schedules',
        array_sum($inspections),
        'Selected period',
        'sky'
    ],
    [
        'Unresolved maintenance',
        array_sum($maintenance) - $maintenance['Resolved'],
        'Reported in selected period',
        'rose'
    ],
    [
        'Available crew',
        $crews['Available'],
        'Current snapshot',
        'amber'
    ]
];

// Include shared header
require __DIR__ . '/../includes/header.php';

?>

<!-- Reports stylesheet -->
<link rel="stylesheet" href="../assets/css/reports.css">

<div class="rc-report">

    <div class="page-intro">

        <div>
            <h2>Infrastructure &amp; Maintenance Reports</h2>

            <p>
                Database summaries for railway assets,
                inspections and resources.
            </p>
        </div>

        <!-- Report action buttons -->
        <div class="report-actions">

            <a
                class="btn btn-light"
                href="?<?= e(http_build_query([
                    'from'     => $from,
                    'to'       => $to,
                    'category' => $category,
                    'export'   => 'csv'
                ])) ?>"
            >
                Export CSV
            </a>

            <button
                class="btn btn-primary"
                onclick="window.print()"
            >
                Print report
            </button>

        </div>

    </div>


    <!-- Display validation error -->
    <?php if ($error): ?>

        <div class="alert">
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <form method="get" class="card filters report-filter">

        <!-- Starting date -->
        <div>
            <label for="from">From date</label>

            <input
                id="from"
                type="date"
                name="from"
                value="<?= e($from) ?>"
            >
        </div>

        <!-- Ending date -->
        <div>
            <label for="to">To date</label>

            <input
                id="to"
                type="date"
                name="to"
                value="<?= e($to) ?>"
            >
        </div>

        <!-- Report category -->
        <div>
            <label for="category">Report category</label>

            <select id="category" name="category">

                <?php foreach ($categories as $key => $label): ?>

                    <option
                        value="<?= e($key) ?>"
                        <?= $category === $key ? 'selected' : '' ?>
                    >
                        <?= e($label) ?>
                    </option>

                <?php endforeach; ?>

            </select>
        </div>

        <!-- Filter action buttons -->
        <div class="report-actions">

            <button class="btn btn-primary">
                Apply filters
            </button>

            <a class="btn btn-light" href="index.php">
                Reset
            </a>

        </div>

    </form>


    <p class="report-note">

        Period: <?= e($period) ?>

        · <?= e($categories[$category]) ?>

        · Generated <?= e(date('d M Y, H:i')) ?> MYT.

        Current snapshots are not date-filtered.
        Overview cards always show all categories.

    </p>

    <div class="stats">

        <?php foreach ($cards as [$label, $value, $note, $color]): ?>

            <div class="stat stat-<?= e($color) ?>">

                <div class="stat-label">
                    <?= e($label) ?>
                </div>

                <div class="stat-value">
                    <?= $value ?>
                </div>

                <div class="stat-note">
                    <?= e($note) ?>
                </div>

            </div>

        <?php endforeach; ?>

    </div>


    <div class="report-grid">

        <?php foreach ($visible as $s): ?>

            <?php $total = array_sum($s['values']); ?>

            <section class="card report-panel">

                <!-- Report title -->
                <h3 class="section-title">
                    <?= e($s['title']) ?>
                </h3>

                <!-- Report summary -->
                <p class="report-note">
                    <?= e($s['basis']) ?>
                    · Total: <?= $total ?>
                </p>

                <?php foreach ($s['values'] as $label => $count): ?>

                    <?php

                    // Calculate percentage
                    $percent = $total
                        ? round(100 * $count / $total, 1)
                        : 0;

                    // Determine progress bar colour
                    if (in_array($label, [
                        'Poor',
                        'Critical',
                        'Cancelled',
                        'Out of Service',
                        'Off Duty',
                        'Unavailable',
                        'Closed'
                    ])) {

                        $color = 'red';

                    } elseif (in_array($label, [
                        'Good',
                        'Completed',
                        'Resolved',
                        'Available',
                        'Active',
                        'Arrived'
                    ])) {

                        $color = 'green';

                    } elseif (in_array($label, [
                        'Fair',
                        'High',
                        'In Progress',
                        'Under Maintenance',
                        'Delayed'
                    ])) {

                        $color = 'amber';

                    } else {

                        $color = 'blue';
                    }

                    ?>

                    <!-- Report progress bar -->
                    <div class="report-bar-row">

                        <span>
                            <?= e($label) ?>
                        </span>

                        <strong>
                            <?= $count ?> (<?= $percent ?>%)
                        </strong>

                        <div class="report-track">

                            <div
                                class="report-fill report-<?= $color ?>"
                                style="width: <?= $percent ?>%"
                            ></div>

                        </div>

                    </div>

                <?php endforeach; ?>


                <!-- Empty report message -->
                <?php if (!$total): ?>

                    <p class="report-note">
                        No records for this selection.
                    </p>

                <?php endif; ?>

            </section>

        <?php endforeach; ?>

    </div>

</div>

<?php

// Include shared footer
require __DIR__ . '/../includes/footer.php';

?>
