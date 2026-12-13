<?php
declare(strict_types=1);

/**
 * assets/asset_detail.php - Asset Details (Asset Condition & Edit/Delete View)
 * READ:   full details of one asset and its inspection history.
 * UPDATE: edit name, line, chainage, GPS and condition rating.
 * DELETE: remove the asset (administrators / managers only).
 */
require_once __DIR__ . '/../includes/assets.php';

require_login();

$role      = current_user()['role'] ?? '';
$canEdit   = can_manage() || $role === 'Inspector';
$canDelete = can_manage();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

function load_asset(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT a.*, t.name AS type_name, t.prefix, u.full_name AS created_by_name
         FROM assets a
         JOIN asset_types t ON t.id = a.type_id
         LEFT JOIN users u ON u.id = a.created_by
         WHERE a.id = :id'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

$asset = $id > 0 ? load_asset($pdo, $id) : null;
if (!$asset) {
    flash_set('error', 'That asset could not be found. It may have been deleted.');
    header('Location: index.php');
    exit;
}

$pageTitle  = 'Asset Details';
$activePage = 'assets';

$old = [
    'name'             => (string)$asset['name'],
    'line_name'        => (string)$asset['line_name'],
    'chainage_km'      => number_format((float)$asset['chainage_km'], 1, '.', ''),
    'latitude'         => $asset['latitude']  === null ? '' : (string)$asset['latitude'],
    'longitude'        => $asset['longitude'] === null ? '' : (string)$asset['longitude'],
    'condition_status' => (string)$asset['condition_status'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = str_in($_POST, 'action');

    if (!csrf_verify($_POST['csrf'] ?? '')) {
        $errors['_form'] = 'Your session expired. Reload the page and try again.';

    /* ---------------- DELETE ---------------- */
    } elseif ($action === 'delete') {
        if (!$canDelete) {
            http_response_code(403);
            exit('You do not have permission to delete infrastructure assets.');
        }
        try {
            $pdo->prepare('DELETE FROM assets WHERE id = :id')->execute([':id' => $id]);
            log_event($pdo, 'Asset delete', 'Deleted asset ' . $asset['asset_code'] . ' (' . $asset['name'] . ').');
            flash_set('success', $asset['asset_code'] . ' (' . $asset['name'] . ') was deleted.');
            header('Location: index.php');
            exit;
        } catch (PDOException $ex) {
            error_log('assets/asset_detail delete: ' . $ex->getMessage());
            $errors['_form'] = 'This asset cannot be deleted because other records (for example scheduled inspections or maintenance issues) still use it.';
        }

    /* ---------------- UPDATE ---------------- */
    } elseif ($action === 'update') {
        if (!$canEdit) {
            http_response_code(403);
            exit('You do not have permission to edit infrastructure assets.');
        }
        foreach ($old as $k => $_) { $old[$k] = str_in($_POST, $k); }

        $len = mb_strlen($old['name']);
        if ($len < 3 || $len > 100) {
            $errors['name'] = 'Enter a name of 3 to 100 characters.';
        } elseif (!preg_match('/^[\p{L}\p{N} .,\-\/()#]+$/u', $old['name'])) {
            $errors['name'] = 'Use letters, numbers, spaces and . , - / ( ) # only.';
        }
        if (!in_array($old['line_name'], LINES, true)) {
            $errors['line_name'] = 'Choose a railway line from the list.';
        }
        if (!preg_match('/^\d{1,4}(\.\d)?$/', $old['chainage_km'])) {
            $errors['chainage_km'] = 'Enter chainage in km, for example 45.2 (0 to 9999.9).';
        }

        $lat = $old['latitude'];
        $lon = $old['longitude'];
        if ($lat !== '' && (!is_numeric($lat) || (float)$lat < -90 || (float)$lat > 90)) {
            $errors['latitude'] = 'Latitude must be between -90 and 90.';
        }
        if ($lon !== '' && (!is_numeric($lon) || (float)$lon < -180 || (float)$lon > 180)) {
            $errors['longitude'] = 'Longitude must be between -180 and 180.';
        }
        if (!isset($errors['latitude'], $errors['longitude']) && (($lat === '') !== ($lon === ''))) {
            $errors['longitude'] = $errors['longitude'] ?? 'Enter both latitude and longitude, or leave both empty.';
        }
        if (!in_array($old['condition_status'], CONDITIONS, true)) {
            $errors['condition_status'] = 'Choose a condition rating from the list.';
        }

        if (!$errors) {
            $dup = $pdo->prepare('SELECT COUNT(*) FROM assets WHERE name = :n AND type_id = :t AND id <> :id');
            $dup->execute([':n' => $old['name'], ':t' => (int)$asset['type_id'], ':id' => $id]);
            if ((int)$dup->fetchColumn() > 0) {
                $errors['name'] = 'Another asset with this name and type is already registered.';
            }
        }

        if (!$errors) {
            try {
                $pdo->prepare(
                    'UPDATE assets
                     SET name = :name, line_name = :line, chainage_km = :km,
                         latitude = :lat, longitude = :lon, condition_status = :cond
                     WHERE id = :id'
                )->execute([
                    ':name' => $old['name'],
                    ':line' => $old['line_name'],
                    ':km'   => $old['chainage_km'],
                    ':lat'  => $lat === '' ? null : $lat,
                    ':lon'  => $lon === '' ? null : $lon,
                    ':cond' => $old['condition_status'],
                    ':id'   => $id,
                ]);
                log_event($pdo, 'Asset update', 'Updated asset ' . $asset['asset_code'] . ' (' . $old['name'] . ').');
                flash_set('success', $asset['asset_code'] . ' was updated.');
                header('Location: asset_detail.php?id=' . $id);
                exit;
            } catch (PDOException $ex) {
                error_log('assets/asset_detail update: ' . $ex->getMessage());
                $errors['_form'] = 'The asset could not be saved. Try again, or contact the administrator if it keeps happening.';
            }
        }
    }
}

/* ---------- Inspection history ---------- */
$history = [];
try {
    $h = $pdo->prepare(
        'SELECT i.inspected_on, i.condition_status, i.notes, u.full_name AS inspector_name
         FROM inspections i
         LEFT JOIN users u ON u.id = i.inspector_id
         WHERE i.asset_id = :id
         ORDER BY i.inspected_on DESC, i.id DESC'
    );
    $h->execute([':id' => $id]);
    $history = $h->fetchAll();
} catch (PDOException $ex) {
    error_log('assets/asset_detail history: ' . $ex->getMessage());
}

function cond_badge(string $c): string
{
    $cls = 'badge-green';
    if ($c === 'Fair') { $cls = 'badge-amber'; }
    elseif ($c === 'Poor') { $cls = 'badge-red'; }
    return '<span class="badge ' . $cls . '">' . e($c) . '</span>';
}
function field_error(array $errors, string $name): string
{
    $msg = $errors[$name] ?? '';
    return '<p class="field-error" id="err-' . e($name) . '"' . ($msg === '' ? ' hidden' : ' role="alert"') . '>' . e($msg) . '</p>';
}
function invalid(array $errors, string $name): string
{
    return isset($errors[$name]) ? ' aria-invalid="true"' : '';
}

$flash = flash_get();
require __DIR__ . '/../includes/header.php';
?>

<div class="page-intro">
    <div>
        <h2><?= e($asset['asset_code']) ?> &middot; <?= e($asset['name']) ?></h2>
        <p><?= e($asset['type_name']) ?> on the <?= e($asset['line_name']) ?> line, chainage <?= e(number_format((float)$asset['chainage_km'], 1)) ?> km.</p>
    </div>
    <span style="display:flex;gap:10px">
        <?php if ($canEdit): ?>
            <a class="btn btn-primary" href="inspect.php?asset_id=<?= (int)$asset['id'] ?>">＋ Log New Inspection</a>
        <?php endif; ?>
        <a class="btn btn-light" href="index.php">← Back to Assets</a>
    </span>
</div>

<?php if ($flash): ?>
    <div class="alert <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php if (isset($errors['_form'])): ?>
    <div class="alert error" role="alert"><?= e($errors['_form']) ?></div>
<?php elseif ($errors): ?>
    <div class="alert error" role="alert">Fix the highlighted fields and save again.</div>
<?php endif; ?>

<!-- Asset condition & details -->
<section class="card">
    <h3 class="section-title">Asset Condition</h3>
    <div class="table-wrap">
        <table>
            <tbody>
                <tr><th scope="row">Condition</th><td><?= cond_badge((string)$asset['condition_status']) ?></td>
                    <th scope="row">Asset type</th><td><?= e($asset['type_name']) ?></td></tr>
                <tr><th scope="row">Railway line</th><td><?= e($asset['line_name']) ?></td>
                    <th scope="row">Chainage</th><td><?= e(number_format((float)$asset['chainage_km'], 1)) ?> km</td></tr>
                <tr><th scope="row">Latitude</th><td><?= $asset['latitude'] === null ? 'Not set' : e($asset['latitude']) ?></td>
                    <th scope="row">Longitude</th><td><?= $asset['longitude'] === null ? 'Not set' : e($asset['longitude']) ?></td></tr>
                <tr><th scope="row">Registered by</th><td><?= e($asset['created_by_name'] ?? 'Unknown') ?></td>
                    <th scope="row">Registered on</th><td><?= e(substr((string)$asset['created_at'], 0, 10)) ?></td></tr>
                <tr><th scope="row">Last updated</th><td colspan="3"><?= e((string)$asset['updated_at']) ?></td></tr>
            </tbody>
        </table>
    </div>
</section>

<!-- Inspection history -->
<section class="card">
    <h3 class="section-title">Inspection History</h3>
    <?php if (!$history): ?>
        <div class="empty">No inspections have been logged for this asset yet.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Inspector</th>
                        <th scope="col">Condition</th>
                        <th scope="col">Notes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($history as $row): ?>
                    <tr>
                        <td><?= e($row['inspected_on']) ?></td>
                        <td><?= e($row['inspector_name'] ?? 'Unknown') ?></td>
                        <td><?= cond_badge((string)$row['condition_status']) ?></td>
                        <td><?= e($row['notes'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($canEdit): ?>
<!-- Edit -->
<form class="card" method="post" action="asset_detail.php?id=<?= (int)$asset['id'] ?>" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= (int)$asset['id'] ?>">
    <input type="hidden" name="action" value="update">

    <h3 class="section-title">Edit Asset</h3>
    <div class="form-grid">
        <div class="field full">
            <label for="name">ASSET NAME</label>
            <input id="name" name="name" type="text" maxlength="100" required value="<?= e($old['name']) ?>"<?= invalid($errors, 'name') ?> aria-describedby="err-name">
            <?= field_error($errors, 'name') ?>
        </div>
        <div class="field">
            <label for="line_name">RAILWAY LINE</label>
            <select id="line_name" name="line_name" required<?= invalid($errors, 'line_name') ?> aria-describedby="err-line_name">
                <?php foreach (LINES as $l): ?>
                    <option<?= $old['line_name'] === $l ? ' selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'line_name') ?>
        </div>
        <div class="field">
            <label for="condition_status">CONDITION RATING</label>
            <select id="condition_status" name="condition_status" required<?= invalid($errors, 'condition_status') ?> aria-describedby="err-condition_status">
                <?php foreach (CONDITIONS as $c): ?>
                    <option<?= $old['condition_status'] === $c ? ' selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'condition_status') ?>
        </div>
        <div class="field third">
            <label for="chainage_km">CHAINAGE (KM)</label>
            <input id="chainage_km" name="chainage_km" type="text" inputmode="decimal" required value="<?= e($old['chainage_km']) ?>"<?= invalid($errors, 'chainage_km') ?> aria-describedby="err-chainage_km">
            <?= field_error($errors, 'chainage_km') ?>
        </div>
        <div class="field third">
            <label for="latitude">LATITUDE (OPTIONAL)</label>
            <input id="latitude" name="latitude" type="text" inputmode="decimal" value="<?= e($old['latitude']) ?>"<?= invalid($errors, 'latitude') ?> aria-describedby="err-latitude">
            <?= field_error($errors, 'latitude') ?>
        </div>
        <div class="field third">
            <label for="longitude">LONGITUDE (OPTIONAL)</label>
            <input id="longitude" name="longitude" type="text" inputmode="decimal" value="<?= e($old['longitude']) ?>"<?= invalid($errors, 'longitude') ?> aria-describedby="err-longitude">
            <?= field_error($errors, 'longitude') ?>
        </div>
    </div>
    <p class="hint">The asset type and code cannot be changed. To record a new inspection, use “Log New Inspection”.</p>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Save Changes</button>
        <a class="btn btn-light" href="asset_detail.php?id=<?= (int)$asset['id'] ?>">Cancel</a>
    </div>
</form>
<?php endif; ?>

<?php if ($canDelete): ?>
<!-- Delete -->
<form class="card" method="post" action="asset_detail.php?id=<?= (int)$asset['id'] ?>"
      onsubmit="return confirm('Delete <?= e($asset['asset_code']) ?> and all of its inspection history? This cannot be undone.');">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= (int)$asset['id'] ?>">
    <input type="hidden" name="action" value="delete">

    <h3 class="section-title">Delete Asset</h3>
    <p>Deleting this asset also removes its <?= count($history) ?> inspection record<?= count($history) === 1 ? '' : 's' ?>. This cannot be undone.</p>
    <div class="form-actions">
        <button class="btn btn-danger" type="submit">Delete Asset</button>
    </div>
</form>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
