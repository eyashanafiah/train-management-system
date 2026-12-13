<?php
require_once __DIR__ . '/../config/app.php';
require_login();

$pageTitle = 'GIS Mapping & Work Zones';
$activePage = 'gis';
$extraStyles = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', 'assets/css/member7.css'];
$extraScripts = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', 'assets/js/gis.js'];

$pdo->exec("CREATE TABLE IF NOT EXISTS work_zones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    zone_name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,
    radius_m INT NOT NULL DEFAULT 300,
    status ENUM('Planned','Active','Completed') NOT NULL DEFAULT 'Planned',
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_work_zone_status (status),
    CONSTRAINT fk_work_zone_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$zones = $pdo->query("SELECT * FROM work_zones ORDER BY created_at DESC")->fetchAll();
$assets = $pdo->query("SELECT id, asset_code, name, latitude, longitude, condition_status FROM assets WHERE latitude IS NOT NULL AND longitude IS NOT NULL")->fetchAll();
$trains = $pdo->query("SELECT p.train_id, t.train_code, t.train_name, p.latitude, p.longitude, p.movement_status, p.recorded_at
 FROM train_positions p JOIN trains t ON t.id=p.train_id
 JOIN (SELECT train_id, MAX(recorded_at) AS latest FROM train_positions GROUP BY train_id) x
 ON x.train_id=p.train_id AND x.latest=p.recorded_at
 WHERE p.latitude IS NOT NULL AND p.longitude IS NOT NULL")->fetchAll();

$mapData = ['zones'=>$zones, 'assets'=>$assets, 'trains'=>$trains];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-intro"><div><h2>GIS Mapping & Work Zones</h2><p>View recorded train positions, infrastructure assets and maintenance work areas.</p></div></div>
<section class="card">
 <div class="m7-map-toolbar">
  <label><input type="checkbox" id="show-trains" checked> Train positions</label>
  <label><input type="checkbox" id="show-assets" checked> Infrastructure assets</label>
  <label><input type="checkbox" id="show-zones" checked> Work zones</label>
 </div>
 <div id="member7-map" aria-label="Interactive railway map"></div>
 <p class="m7-note">Train markers show the latest GPS records stored in the database, not live tracking.</p>
</section>
<section class="card">
 <h3 class="section-title">Add Maintenance Work Zone</h3>
 <p class="m7-note">Click a point on the map to fill its coordinates, or enter coordinates manually.</p>
 <form method="post" action="work_zone_action.php" class="form-grid">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="mode" value="create">
  <div class="field"><label>ZONE NAME</label><input name="zone_name" maxlength="120" required></div>
  <div class="field"><label>DESCRIPTION</label><input name="description" maxlength="1000"></div>
  <div class="field"><label>LATITUDE</label><input id="zone-lat" name="latitude" type="number" step="any" min="-90" max="90" required></div>
  <div class="field"><label>LONGITUDE</label><input id="zone-lng" name="longitude" type="number" step="any" min="-180" max="180" required></div>
  <div class="field"><label>RADIUS (METRES)</label><input name="radius_m" type="number" min="50" max="10000" value="300" required></div>
  <div class="field"><label>STATUS</label><select name="status"><option>Planned</option><option>Active</option><option>Completed</option></select></div>
  <div class="field"><button class="btn btn-primary" type="submit">Save Work Zone</button></div>
 </form>
</section>
<section class="card"><h3 class="section-title">Existing Work Zones</h3><div class="table-wrap"><table><thead><tr><th>Name</th><th>Coordinates</th><th>Radius</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach ($zones as $zone): ?><tr><td><?= e($zone['zone_name']) ?><br><small><?= e($zone['description']) ?></small></td><td><?= e($zone['latitude']) ?>, <?= e($zone['longitude']) ?></td><td><?= (int)$zone['radius_m'] ?> m</td><td><?= e($zone['status']) ?></td><td>
<form method="post" action="work_zone_action.php" onsubmit="return confirm('Delete this work zone?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="mode" value="delete"><input type="hidden" name="id" value="<?= (int)$zone['id'] ?>"><button class="btn btn-danger" type="submit">Delete</button></form>
</td></tr><?php endforeach; ?>
<?php if (!$zones): ?><tr><td colspan="5" class="empty">No work zones created yet.</td></tr><?php endif; ?>
</tbody></table></div></section>
<script>window.member7MapData = <?= json_encode($mapData, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
