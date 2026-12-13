<?php

require_once __DIR__ . '/../config/app.php';

require_login();

$pageTitle = 'Route Management';
$activePage = 'routes';

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$error = '';

// Generate corridor route code from origin & destination station codes (e.g., JB + MU -> R-JBMU)
function generate_route_code(PDO $pdo, int $originId, int $destId): string {
    $stmt = $pdo->prepare("SELECT id, station_code FROM stations WHERE id IN (?, ?)");
    $stmt->execute([$originId, $destId]);
    $codes = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $origCode = strtoupper($codes[$originId] ?? 'ORG');
    $destCode = strtoupper($codes[$destId] ?? 'DST');
    $base = 'R-' . $origCode . $destCode;

    $code = $base;
    $suffix = 2;
    $check = $pdo->prepare("SELECT COUNT(*) FROM routes WHERE route_code = ?");
    while (true) {
        $check->execute([$code]);
        if ((int)$check->fetchColumn() === 0) {
            break;
        }
        $code = $base . '-' . $suffix;
        $suffix++;
    }

    return $code;
}

// Resolve effective route status based on origin and destination station statuses
function resolve_route_status(PDO $pdo, int $originId, int $destId, string $requestedStatus): string {
    $stmt = $pdo->prepare("SELECT status FROM stations WHERE id IN (?, ?)");
    $stmt->execute([$originId, $destId]);
    $statuses = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (in_array('Closed', $statuses, true)) {
        if ($requestedStatus === 'Active') {
            throw new RuntimeException('Cannot set route to Active because one of the selected stations is Closed.');
        }
        return 'Suspended';
    }

    if (in_array('Maintenance', $statuses, true)) {
        if ($requestedStatus === 'Active') {
            throw new RuntimeException('Cannot set route to Active because one of the selected stations is under Maintenance.');
        }
        return $requestedStatus === 'Suspended' ? 'Suspended' : 'Maintenance';
    }

    return $requestedStatus;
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
            $stmt = $pdo->prepare("DELETE FROM routes WHERE id = ?");
            $stmt->execute([$id]);
            log_event($pdo, 'Delete', 'Deleted route ID ' . $id);
            header('Location: index.php');
            exit;
        }

        $routeName = trim((string)($_POST['route_name'] ?? ''));
        $originStationId = (int)($_POST['origin_station_id'] ?? 0);
        $destinationStationId = (int)($_POST['destination_station_id'] ?? 0);
        $distanceKm = (float)($_POST['distance_km'] ?? 0);
        $requestedStatus = trim((string)($_POST['status'] ?? 'Active'));

        if ($routeName === '') {
            throw new RuntimeException('Route name is required.');
        }

        if ($originStationId <= 0 || $destinationStationId <= 0) {
            throw new RuntimeException('Please select both an origin and destination station.');
        }

        if ($originStationId === $destinationStationId) {
            throw new RuntimeException('Origin and destination stations cannot be the same.');
        }

        if ($distanceKm <= 0) {
            throw new RuntimeException('Distance must be greater than 0 km.');
        }

        // Validate and sync route status against origin/destination station readiness
        $status = resolve_route_status($pdo, $originStationId, $destinationStationId, $requestedStatus);

        if ($mode === 'update') {

            $stmt = $pdo->prepare(
                "UPDATE routes
                 SET route_name = ?,
                     origin_station_id = ?,
                     destination_station_id = ?,
                     distance_km = ?,
                     status = ?
                 WHERE id = ?"
            );

            $stmt->execute([
                $routeName,
                $originStationId,
                $destinationStationId,
                $distanceKm,
                $status,
                $id
            ]);

            log_event($pdo, 'Update', 'Updated route ID ' . $id);

        } else {

            $routeCode = generate_route_code($pdo, $originStationId, $destinationStationId);

            $stmt = $pdo->prepare(
                "INSERT INTO routes
                    (route_code, route_name, origin_station_id, destination_station_id, distance_km, status)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $routeCode,
                $routeName,
                $originStationId,
                $destinationStationId,
                $distanceKm,
                $status
            ]);

            log_event($pdo, 'Create', 'Created route ' . $routeCode);
        }

        header('Location: index.php');
        exit;

    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
    } catch (Throwable $ex) {
        $error = 'Unable to save this route. Please check that all selected stations and values are valid.';
    }
}

$stationsList = $pdo->query(
    "SELECT id, station_code, station_name, status
     FROM stations
     ORDER BY station_name"
)->fetchAll();

$rows = $pdo->query(
    "SELECT
        r.*,
        CONCAT(o.station_code, ' ', o.station_name, ' → ', d.station_code, ' ', d.station_name) AS station_pair
     FROM routes r
     JOIN stations o ON r.origin_station_id = o.id
     JOIN stations d ON r.destination_station_id = d.id
     ORDER BY r.route_code"
)->fetchAll();

$record = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM routes WHERE id = ?");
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
        <h2>Route Management</h2>
        <p>Define railway corridors linking origin and destination stations.</p>
    </div>

    <div style="display:flex;gap:8px">
        <a class="btn btn-light" href="../stations/index.php">
            Manage Stations →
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
            <?= $action === 'edit' ? 'Edit Route' : 'Create New Route' ?>
        </h3>

        <?php if ($error): ?>
            <div class="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="mode" value="<?= $action === 'edit' ? 'update' : 'create' ?>">

            <div class="form-grid">

                <div class="field">
                    <label>ROUTE CODE (AUTO-GENERATED)</label>
                    <input
                        type="text"
                        id="routeCodePreview"
                        value="<?= e($record['route_code'] ?? 'Auto from stations (e.g. R-JBMU)') ?>"
                        readonly
                        style="background:#f3f6f9;color:#475569;font-weight:600"
                    >
                </div>

                <div class="field">
                    <label>ROUTE NAME</label>
                    <input
                        type="text"
                        name="route_name"
                        placeholder="e.g., Johor Bahru - Muar Express"
                        value="<?= e($record['route_name'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label>ORIGIN STATION</label>
                    <select
                        name="origin_station_id"
                        id="originSelect"
                        onchange="syncRouteFormPreview()"
                        required
                    >
                        <option value="" data-code="" data-status="">Select origin station</option>
                        <?php foreach ($stationsList as $st): ?>
                            <option
                                value="<?= (int)$st['id'] ?>"
                                data-code="<?= e($st['station_code']) ?>"
                                data-status="<?= e($st['status']) ?>"
                                <?= ((int)($record['origin_station_id'] ?? 0) === (int)$st['id']) ? 'selected' : '' ?>
                            >
                                <?= e($st['station_code'] . ' — ' . $st['station_name'] . ' (' . $st['status'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label>DESTINATION STATION</label>
                    <select
                        name="destination_station_id"
                        id="destSelect"
                        onchange="syncRouteFormPreview()"
                        required
                    >
                        <option value="" data-code="" data-status="">Select destination station</option>
                        <?php foreach ($stationsList as $st): ?>
                            <option
                                value="<?= (int)$st['id'] ?>"
                                data-code="<?= e($st['station_code']) ?>"
                                data-status="<?= e($st['status']) ?>"
                                <?= ((int)($record['destination_station_id'] ?? 0) === (int)$st['id']) ? 'selected' : '' ?>
                            >
                                <?= e($st['station_code'] . ' — ' . $st['station_name'] . ' (' . $st['status'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label>DISTANCE (KM)</label>
                    <input
                        type="number"
                        step="0.1"
                        min="0.1"
                        name="distance_km"
                        value="<?= e($record['distance_km'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label>ROUTE STATUS</label>
                    <select name="status" id="routeStatusSelect">
                        <?php foreach (['Active', 'Suspended', 'Maintenance'] as $stOpt): ?>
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
                <button class="btn btn-primary">Save route</button>
                <a class="btn btn-light" href="index.php">Cancel</a>
            </div>
        </form>
    </section>

<?php else: ?>

    <section class="card">
        <div class="toolbar">
            <input
                class="search"
                id="tableSearch"
                placeholder="Search routes or stations..."
                oninput="filterTable()"
            >
        </div>

        <div class="table-wrap">
            <table id="dataTable">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Route</th>
                        <th>Corridor (Origin → Destination)</th>
                        <th>Distance (km)</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $rtStatus = $row['status'] ?? 'Active';
                        $badgeClass = $rtStatus === 'Active'
                            ? 'badge-green'
                            : ($rtStatus === 'Maintenance' ? 'badge-amber' : 'badge-red');
                        ?>
                        <tr>
                            <td><b><?= e($row['route_code'] ?? '') ?></b></td>
                            <td><?= e($row['route_name'] ?? '') ?></td>
                            <td><?= e($row['station_pair'] ?? '') ?></td>
                            <td><?= e($row['distance_km'] ?? '') ?></td>
                            <td>
                                <span class="badge <?= $badgeClass ?>">
                                    <?= e($rtStatus) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (can_manage()): ?>
                                    <a class="btn btn-light" href="?action=edit&id=<?= (int)$row['id'] ?>">Edit</a>
                                    <form
                                        method="post"
                                        action="?action=delete&id=<?= (int)$row['id'] ?>"
                                        style="display:inline"
                                        onsubmit="return confirm('Delete this route?')"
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
                            <td colspan="6" class="empty">
                                No routes available yet. Add stations first, then create a route.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php endif; ?>

<script>
const isCreateMode = <?= $action === 'create' ? 'true' : 'false' ?>;

function syncRouteFormPreview() {
    const origSel = document.getElementById('originSelect');
    const destSel = document.getElementById('destSelect');
    const preview = document.getElementById('routeCodePreview');
    const statusSel = document.getElementById('routeStatusSelect');

    const origOpt = origSel.options[origSel.selectedIndex];
    const destOpt = destSel.options[destSel.selectedIndex];

    const origCode = origOpt?.dataset.code || '';
    const destCode = destOpt?.dataset.code || '';
    const origStatus = origOpt?.dataset.status || '';
    const destStatus = destOpt?.dataset.status || '';

    if (isCreateMode) {
        preview.value = (origCode && destCode)
            ? 'R-' + origCode + destCode
            : 'Auto from stations (e.g. R-JBMU)';
    }

    // Automatically pre-select Suspended/Maintenance when a selected station is disrupted
    if (origStatus === 'Closed' || destStatus === 'Closed') {
        statusSel.value = 'Suspended';
    } else if (origStatus === 'Maintenance' || destStatus === 'Maintenance') {
        if (statusSel.value === 'Active') {
            statusSel.value = 'Maintenance';
        }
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