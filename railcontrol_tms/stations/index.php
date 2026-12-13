<?php

require_once __DIR__ . '/../config/app.php';

require_login();

$pageTitle = 'Station Management';
$activePage = 'stations';

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$error = '';

// Generate mnemonic station code from station name (e.g., Johor Bahru -> JB, Muar -> MU, Kelantan -> KEL)
function generate_station_code(PDO $pdo, string $stationName): string {
    $clean = preg_replace('/[^A-Za-z\s]/', '', trim($stationName));
    $words = array_values(array_filter(explode(' ', $clean)));

    if (count($words) >= 2) {
        $base = '';
        foreach ($words as $w) {
            $base .= strtoupper($w[0]);
        }
        $base = substr($base, 0, 4);
    } elseif (count($words) === 1) {
        $len = strlen($words[0]) >= 6 ? 3 : 2;
        $base = strtoupper(substr($words[0], 0, $len));
    } else {
        $base = 'STN';
    }

    $code = $base;
    $suffix = 2;
    $check = $pdo->prepare("SELECT COUNT(*) FROM stations WHERE station_code = ?");
    while (true) {
        $check->execute([$code]);
        if ((int)$check->fetchColumn() === 0) {
            break;
        }
        $code = $base . $suffix;
        $suffix++;
    }

    return $code;
}

// Cascade station operational status changes to connected routes
function sync_station_routes(PDO $pdo, int $stationId, string $stationStatus): void {
    if ($stationStatus === 'Closed') {
        $stmt = $pdo->prepare(
            "UPDATE routes
             SET status = 'Suspended'
             WHERE origin_station_id = ? OR destination_station_id = ?"
        );
        $stmt->execute([$stationId, $stationId]);
    } elseif ($stationStatus === 'Maintenance') {
        $stmt = $pdo->prepare(
            "UPDATE routes
             SET status = 'Maintenance'
             WHERE (origin_station_id = ? OR destination_station_id = ?)
               AND status = 'Active'"
        );
        $stmt->execute([$stationId, $stationId]);
    } elseif ($stationStatus === 'Active') {
        // Restore routes to Active only if BOTH origin and destination stations are Active
        $stmt = $pdo->prepare(
            "UPDATE routes r
             JOIN stations o ON r.origin_station_id = o.id
             JOIN stations d ON r.destination_station_id = d.id
             SET r.status = 'Active'
             WHERE (r.origin_station_id = ? OR r.destination_station_id = ?)
               AND o.status = 'Active'
               AND d.status = 'Active'"
        );
        $stmt->execute([$stationId, $stationId]);
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!can_manage()) {
        http_response_code(403);
        exit('You do not have permission to change records.');
    }

    $mode = $_POST['mode'] ?? 'create';

    try {

        if ($mode === 'delete') {
            $inUse = $pdo->prepare(
                "SELECT COUNT(*) FROM routes
                 WHERE origin_station_id = ? OR destination_station_id = ?"
            );
            $inUse->execute([$id, $id]);

            if ((int)$inUse->fetchColumn() > 0) {
                $action = 'list';
                throw new RuntimeException(
                    'Cannot delete this station because it is assigned to one or more routes.'
                );
            }

            $stmt = $pdo->prepare("DELETE FROM stations WHERE id = ?");
            $stmt->execute([$id]);

            log_event($pdo, 'Delete', 'Deleted station ID ' . $id);
            header('Location: index.php');
            exit;
        }

        $stationName = trim((string)($_POST['station_name'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $platformCount = (int)($_POST['platform_count'] ?? 0);
        $status = trim((string)($_POST['status'] ?? 'Active'));

        if ($stationName === '' || $city === '') {
            throw new RuntimeException('Station name and city/state are required.');
        }

        if ($platformCount < 1) {
            throw new RuntimeException('Number of platforms must be at least 1.');
        }

        if (!in_array($status, ['Active', 'Maintenance', 'Closed'], true)) {
            throw new RuntimeException('Invalid station status selected.');
        }

        if ($mode === 'update') {

            $stmt = $pdo->prepare(
                "UPDATE stations
                 SET station_name = ?,
                     city = ?,
                     platform_count = ?,
                     status = ?
                 WHERE id = ?"
            );
            $stmt->execute([$stationName, $city, $platformCount, $status, $id]);

            // Automatically update linked routes based on new station status
            sync_station_routes($pdo, $id, $status);

            log_event($pdo, 'Update', 'Updated station ID ' . $id . ' (' . $status . ')');

        } else {

            $stationCode = generate_station_code($pdo, $stationName);

            $stmt = $pdo->prepare(
                "INSERT INTO stations
                    (station_code, station_name, city, platform_count, status)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$stationCode, $stationName, $city, $platformCount, $status]);

            log_event($pdo, 'Create', 'Created station ' . $stationCode);
        }

        header('Location: index.php');
        exit;

    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
    } catch (Throwable $ex) {
        $error = 'Unable to save this record. Please check that the values are valid.';
    }
}

$rows = $pdo->query(
    "SELECT
        s.*,
        (
            SELECT COUNT(*)
            FROM routes r
            WHERE r.origin_station_id = s.id
               OR r.destination_station_id = s.id
        ) AS route_count
     FROM stations s
     ORDER BY s.station_name"
)->fetchAll();

$record = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM stations WHERE id = ?");
    $stmt->execute([$id]);
    $record = $stmt->fetch();

    if (!$record) {
        $action = 'list';
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="page-intro">
    <div>
        <h2>Station Management</h2>
        <p>Manage railway stations, platforms, and operational readiness.</p>
    </div>

    <div style="display:flex;gap:8px">
        <a class="btn btn-light" href="../routes/index.php">
            Manage Routes →
        </a>

        <?php if ($action === 'list' && can_manage()): ?>
            <a class="btn btn-primary" href="?action=create">
                ＋ Add new
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($action === 'create' || $action === 'edit'): ?>

    <section class="card" style="max-width:850px">
        <h3 class="section-title">
            <?= $action === 'edit' ? 'Edit Station' : 'Create New Station' ?>
        </h3>

        <?php if ($error): ?>
            <div class="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="mode" value="<?= $action === 'edit' ? 'update' : 'create' ?>">

            <div class="form-grid">

                <div class="field">
                    <label>STATION CODE (AUTO-GENERATED)</label>
                    <input
                        type="text"
                        id="stationCodePreview"
                        value="<?= e($record['station_code'] ?? 'Auto from name (e.g. JB, MU)') ?>"
                        readonly
                        style="background:#f3f6f9;color:#475569;font-weight:600"
                    >
                </div>

                <div class="field">
                    <label>STATION NAME</label>
                    <input
                        type="text"
                        id="stationNameInput"
                        name="station_name"
                        placeholder="e.g., Johor Bahru"
                        value="<?= e($record['station_name'] ?? '') ?>"
                        <?= $action === 'create' ? 'oninput="previewStationCode()"' : '' ?>
                        required
                    >
                </div>

                <div class="field">
                    <label>CITY / STATE</label>
                    <input
                        type="text"
                        name="city"
                        placeholder="e.g., Johor"
                        value="<?= e($record['city'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label>NUMBER OF PLATFORMS</label>
                    <input
                        type="number"
                        min="1"
                        name="platform_count"
                        value="<?= e($record['platform_count'] ?? '1') ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label>STATION STATUS (AUTO-SYNCS LINKED ROUTES)</label>
                    <select name="status" required>
                        <?php foreach (['Active', 'Maintenance', 'Closed'] as $stOpt): ?>
                            <option
                                value="<?= $stOpt ?>"
                                <?= (($record['status'] ?? 'Active') === $stOpt) ? 'selected' : '' ?>
                            >
                                <?= $stOpt ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <div class="form-actions">
                <button class="btn btn-primary">Save station</button>
                <a class="btn btn-light" href="index.php">Cancel</a>
            </div>
        </form>
    </section>

<?php else: ?>

    <section class="card">

        <?php if ($error): ?>
            <div class="alert" style="margin-bottom:14px"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="toolbar">
            <input
                class="search"
                id="tableSearch"
                placeholder="Search stations..."
                oninput="filterTable()"
            >
        </div>

        <div class="table-wrap">
            <table id="dataTable">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Station</th>
                        <th>City / State</th>
                        <th>Platforms</th>
                        <th>Linked Routes</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $stStatus = $row['status'] ?? 'Active';
                        $badgeClass = $stStatus === 'Active'
                            ? 'badge-green'
                            : ($stStatus === 'Maintenance' ? 'badge-amber' : 'badge-red');
                        ?>
                        <tr>
                            <td><b><?= e($row['station_code'] ?? '') ?></b></td>
                            <td><?= e($row['station_name'] ?? '') ?></td>
                            <td><?= e($row['city'] ?? '') ?></td>
                            <td><?= (int)($row['platform_count'] ?? 0) ?></td>
                            <td><?= (int)($row['route_count'] ?? 0) ?></td>
                            <td>
                                <span class="badge <?= $badgeClass ?>">
                                    <?= e($stStatus) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (can_manage()): ?>
                                    <a class="btn btn-light" href="?action=edit&id=<?= (int)$row['id'] ?>">Edit</a>
                                    <form
                                        method="post"
                                        action="?action=delete&id=<?= (int)$row['id'] ?>"
                                        style="display:inline"
                                        onsubmit="return confirm('Delete this station?')"
                                    >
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

                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="7" class="empty">
                                No stations available yet. Click "+ Add new" to create one.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php endif; ?>

<script>
function previewStationCode() {
    const raw = document.getElementById('stationNameInput').value.replace(/[^A-Za-z\s]/g, '').trim();
    const preview = document.getElementById('stationCodePreview');
    if (!raw) {
        preview.value = 'Auto from name (e.g. JB, MU)';
        return;
    }
    const words = raw.split(/\s+/).filter(Boolean);
    if (words.length >= 2) {
        preview.value = words.map(w => w[0].toUpperCase()).join('').slice(0, 4);
    } else {
        const len = words[0].length >= 6 ? 3 : 2;
        preview.value = words[0].slice(0, len).toUpperCase();
    }
}

function filterTable() {
    const query = document.getElementById('tableSearch').value.toLowerCase();
    document.querySelectorAll('#dataTable tbody tr').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(query) ? '' : 'none';
    });
}
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>