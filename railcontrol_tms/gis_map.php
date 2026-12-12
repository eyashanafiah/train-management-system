<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_login();
require_once __DIR__ . '/includes/member7.php';

member7_ensure_work_zones_table($pdo);

$pageTitle = 'GIS Mapping & Work Zones';
$activePage = 'gis';
$canManageZones = can_manage();
$csrfToken = member7_csrf_token();
$pageError = '';

/* --------------------------------------------------------------------------
   Work-zone actions: create, update and delete.
   -------------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        member7_verify_csrf();

        if (!$canManageZones) {
            throw new RuntimeException('Your account has view-only access to work zones.');
        }

        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'delete') {
            $zoneId = (int) ($_POST['zone_id'] ?? 0);
            if ($zoneId < 1) {
                throw new RuntimeException('Select a valid work zone to delete.');
            }

            $stmt = $pdo->prepare('DELETE FROM work_zones WHERE id = ?');
            $stmt->execute([$zoneId]);

            if ($stmt->rowCount() < 1) {
                throw new RuntimeException('The selected work zone could not be found.');
            }

            log_event($pdo, 'GIS Work Zone Deleted', 'Deleted work zone ID ' . $zoneId . '.');
            member7_set_flash('success', 'Work zone deleted successfully.');
            header('Location: gis_map.php');
            exit;
        }

        if (!in_array($action, ['create', 'update'], true)) {
            throw new RuntimeException('Invalid work-zone action.');
        }

        $zoneName = trim((string) ($_POST['zone_name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $latitudeInput = trim((string) ($_POST['latitude'] ?? ''));
        $longitudeInput = trim((string) ($_POST['longitude'] ?? ''));
        $radiusInput = trim((string) ($_POST['radius_m'] ?? '500'));
        $zoneStatus = (string) ($_POST['status'] ?? 'Active');

        if ($zoneName === '' || mb_strlen($zoneName) > 120) {
            throw new RuntimeException('Zone name is required and must be 120 characters or fewer.');
        }
        if (mb_strlen($description) > 500) {
            throw new RuntimeException('Description must be 500 characters or fewer.');
        }
        if (!is_numeric($latitudeInput) || !is_numeric($longitudeInput)) {
            throw new RuntimeException('Choose a location on the map or enter valid coordinates.');
        }

        $latitude = (float) $latitudeInput;
        $longitude = (float) $longitudeInput;
        $radius = filter_var($radiusInput, FILTER_VALIDATE_INT);

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            throw new RuntimeException('The coordinates are outside the valid latitude/longitude range.');
        }
        if ($radius === false || $radius < 100 || $radius > 50000) {
            throw new RuntimeException('Zone radius must be between 100 and 50,000 metres.');
        }
        if (!in_array($zoneStatus, ['Active', 'Restricted', 'Completed'], true)) {
            throw new RuntimeException('Select a valid work-zone status.');
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare(
                'INSERT INTO work_zones
                    (zone_name, description, latitude, longitude, radius_m, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $zoneName,
                $description !== '' ? $description : null,
                $latitude,
                $longitude,
                $radius,
                $zoneStatus,
                current_user()['id'] ?? null,
            ]);

            log_event($pdo, 'GIS Work Zone Created', 'Created work zone: ' . $zoneName . '.');
            member7_set_flash('success', 'New work zone saved successfully.');
        } else {
            $zoneId = (int) ($_POST['zone_id'] ?? 0);
            if ($zoneId < 1) {
                throw new RuntimeException('Select a valid work zone to update.');
            }

            $stmt = $pdo->prepare(
                'UPDATE work_zones
                 SET zone_name = ?, description = ?, latitude = ?, longitude = ?, radius_m = ?, status = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $zoneName,
                $description !== '' ? $description : null,
                $latitude,
                $longitude,
                $radius,
                $zoneStatus,
                $zoneId,
            ]);

            log_event($pdo, 'GIS Work Zone Updated', 'Updated work zone: ' . $zoneName . '.');
            member7_set_flash('success', 'Work zone updated successfully.');
        }

        header('Location: gis_map.php');
        exit;
    } catch (Throwable $exception) {
        $pageError = $exception->getMessage();
    }
}

/* --------------------------------------------------------------------------
   Read current GIS data from the existing project database.
   -------------------------------------------------------------------------- */
$assets = $pdo->query(
    "SELECT a.id, a.asset_code, a.name, t.name AS type_name, a.line_name,
            a.chainage_km, a.latitude, a.longitude, a.condition_status
     FROM assets a
     INNER JOIN asset_types t ON t.id = a.type_id
     WHERE a.latitude IS NOT NULL AND a.longitude IS NOT NULL
     ORDER BY a.asset_code"
)->fetchAll();

$trainPositions = $pdo->query(
    "SELECT tp.id, tp.latitude, tp.longitude, tp.movement_status, tp.recorded_at,
            t.train_code, t.train_name, s.station_name
     FROM train_positions tp
     INNER JOIN trains t ON t.id = tp.train_id
     LEFT JOIN stations s ON s.id = tp.station_id
     WHERE tp.id = (
        SELECT MAX(tp2.id)
        FROM train_positions tp2
        WHERE tp2.train_id = tp.train_id
     )
       AND tp.latitude IS NOT NULL
       AND tp.longitude IS NOT NULL
     ORDER BY t.train_code"
)->fetchAll();

$workZones = $pdo->query(
    'SELECT id, zone_name, description, latitude, longitude, radius_m, status, created_at
     FROM work_zones ORDER BY created_at DESC, id DESC'
)->fetchAll();

$openIssues = (int) $pdo->query(
    "SELECT COUNT(*) FROM maintenance_issues WHERE issue_status <> 'Resolved'"
)->fetchColumn();

$assetCount = count($assets);
$trainCount = count($trainPositions);
$activeZoneCount = count(array_filter($workZones, static fn(array $zone): bool => $zone['status'] === 'Active'));

$mapData = [
    'assets' => $assets,
    'trains' => $trainPositions,
    'zones' => $workZones,
];
$mapJson = json_encode(
    $mapData,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);

$flash = member7_get_flash();
$extraScripts = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'];
require __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<div class="page-intro">
    <div>
        <h2>Railway GIS Overview</h2>
        <p>Explore infrastructure assets, train GPS positions and maintenance work zones.</p>
    </div>
    <a class="btn btn-light" href="reports_analytics.php">View analytics ↗</a>
</div>

<?php if ($flash): ?>
    <div class="alert <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php if ($pageError !== ''): ?>
    <div class="alert error" role="alert"><?= e($pageError) ?></div>
<?php endif; ?>

<div class="stats gis-stats">
    <div class="stat">
        <span class="stat-icon">⌖</span>
        <div class="stat-label">Mapped Assets</div>
        <div class="stat-value"><?= $assetCount ?></div>
        <div class="stat-note">Infrastructure with GPS coordinates</div>
    </div>
    <div class="stat">
        <span class="stat-icon">🚆</span>
        <div class="stat-label">Train Positions</div>
        <div class="stat-value"><?= $trainCount ?></div>
        <div class="stat-note">Latest recorded GPS positions</div>
    </div>
    <div class="stat">
        <span class="stat-icon">◉</span>
        <div class="stat-label">Active Work Zones</div>
        <div class="stat-value"><?= $activeZoneCount ?></div>
        <div class="stat-note">Zones requiring operational attention</div>
    </div>
    <div class="stat">
        <span class="stat-icon">⚠</span>
        <div class="stat-label">Open Maintenance Issues</div>
        <div class="stat-value"><?= $openIssues ?></div>
        <div class="stat-note">All issues except resolved</div>
    </div>
</div>

<div class="gis-layout">
    <section class="card gis-map-card">
        <div class="gis-card-heading">
            <div>
                <h3 class="section-title">Interactive Railway Map</h3>
                <p class="hint">Select a map layer to show or hide it. Click the map to choose a work-zone location.</p>
            </div>
            <span class="badge badge-green">Live database view</span>
        </div>

        <div class="gis-map-toolbar" aria-label="Map layers">
            <label><input type="checkbox" data-map-layer="assets" checked> <span class="gis-dot asset-dot"></span> Infrastructure assets</label>
            <label><input type="checkbox" data-map-layer="trains" checked> <span class="gis-dot train-dot"></span> Train positions</label>
            <label><input type="checkbox" data-map-layer="zones" checked> <span class="gis-dot zone-dot"></span> Work zones</label>
        </div>

        <div id="gisMap" class="gis-map" role="application" aria-label="Interactive railway map"></div>
        <div class="map-attribution-note">Map tiles © OpenStreetMap contributors. Locations are based on coordinates stored in this project's database.</div>
    </section>

    <aside class="card gis-side-card">
        <div class="gis-card-heading">
            <div>
                <h3 class="section-title">Work Zone Management</h3>
                <p class="hint">Create a circular work area or update an existing one.</p>
            </div>
            <span class="badge badge-blue"><?= $canManageZones ? 'Manage access' : 'View only' ?></span>
        </div>

        <?php if ($canManageZones): ?>
            <form method="post" action="gis_map.php" id="workZoneForm" class="zone-form">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" id="zoneAction" value="create">
                <input type="hidden" name="zone_id" id="zoneId" value="">

                <div class="field">
                    <label for="zoneName">WORK ZONE NAME</label>
                    <input id="zoneName" name="zone_name" type="text" maxlength="120" placeholder="e.g. Muar Bridge Repair" required>
                </div>
                <div class="field">
                    <label for="zoneDescription">DESCRIPTION</label>
                    <textarea id="zoneDescription" name="description" rows="2" maxlength="500" placeholder="Describe the maintenance activity..."></textarea>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="zoneLatitude">LATITUDE</label>
                        <input id="zoneLatitude" name="latitude" type="number" step="any" min="-90" max="90" placeholder="Click map" required>
                    </div>
                    <div class="field">
                        <label for="zoneLongitude">LONGITUDE</label>
                        <input id="zoneLongitude" name="longitude" type="number" step="any" min="-180" max="180" placeholder="Click map" required>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="zoneRadius">RADIUS (METRES)</label>
                        <input id="zoneRadius" name="radius_m" type="number" min="100" max="50000" step="50" value="500" required>
                    </div>
                    <div class="field">
                        <label for="zoneStatus">STATUS</label>
                        <select id="zoneStatus" name="status">
                            <option value="Active">Active</option>
                            <option value="Restricted">Restricted</option>
                            <option value="Completed">Completed</option>
                        </select>
                    </div>
                </div>
                <p class="hint">Tip: click anywhere on the map to fill in the latitude and longitude fields.</p>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit" id="zoneSubmit">＋ Save Work Zone</button>
                    <button class="btn btn-light" type="button" id="zoneCancel" hidden>Cancel edit</button>
                </div>
            </form>
        <?php else: ?>
            <div class="alert">Your current role can view the GIS map but cannot create, edit or delete work zones.</div>
        <?php endif; ?>

        <div class="zone-list-heading">
            <h4>Saved Work Zones</h4>
            <span><?= count($workZones) ?> total</span>
        </div>
        <?php if (!$workZones): ?>
            <div class="empty zone-empty">No work zones have been created yet.</div>
        <?php else: ?>
            <div class="zone-list">
                <?php foreach ($workZones as $zone): ?>
                    <article class="zone-item">
                        <div class="zone-item-top">
                            <strong><?= e($zone['zone_name']) ?></strong>
                            <span class="badge <?= $zone['status'] === 'Active' ? 'badge-amber' : ($zone['status'] === 'Restricted' ? 'badge-red' : 'badge-green') ?>"><?= e($zone['status']) ?></span>
                        </div>
                        <p><?= e($zone['description'] ?: 'No description provided.') ?></p>
                        <small><?= e(number_format((float) $zone['latitude'], 5)) ?>, <?= e(number_format((float) $zone['longitude'], 5)) ?> · <?= (int) $zone['radius_m'] ?> m radius</small>
                        <?php if ($canManageZones): ?>
                            <div class="zone-actions">
                                <button class="btn btn-light btn-small" type="button" data-edit-zone="<?= (int) $zone['id'] ?>">Edit</button>
                                <form method="post" action="gis_map.php" onsubmit="return confirm('Delete this work zone?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="zone_id" value="<?= (int) $zone['id'] ?>">
                                    <button class="btn btn-danger btn-small" type="submit">Delete</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </aside>
</div>

<section class="card">
    <div class="gis-card-heading">
        <div>
            <h3 class="section-title">Mapped Infrastructure Assets</h3>
            <p class="hint">Only assets with saved GPS coordinates are shown on the map.</p>
        </div>
        <a class="btn btn-light" href="assets/index.php">Open asset directory ↗</a>
    </div>
    <?php if (!$assets): ?>
        <div class="empty">No infrastructure assets with GPS coordinates were found.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Asset Code</th><th>Asset Name</th><th>Type</th><th>Railway Line</th><th>Condition</th><th>Coordinates</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($assets as $asset): ?>
                        <tr>
                            <td><strong><?= e($asset['asset_code']) ?></strong></td>
                            <td><?= e($asset['name']) ?></td>
                            <td><?= e($asset['type_name']) ?></td>
                            <td><?= e($asset['line_name']) ?></td>
                            <td><span class="badge <?= $asset['condition_status'] === 'Good' ? 'badge-green' : ($asset['condition_status'] === 'Fair' ? 'badge-amber' : 'badge-red') ?>"><?= e($asset['condition_status']) ?></span></td>
                            <td><?= e($asset['latitude']) ?>, <?= e($asset['longitude']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
window.member7GISData = <?= $mapJson ?: '{"assets":[],"trains":[],"zones":[]}' ?>;
window.member7CanManageZones = <?= $canManageZones ? 'true' : 'false' ?>;
</script>

<?php
$extraScripts[] = 'assets/js/gis_map.js';
require __DIR__ . '/includes/footer.php';
?>
