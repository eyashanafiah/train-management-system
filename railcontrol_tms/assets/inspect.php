<?php
declare(strict_types=1);

/**
 * assets/inspect.php - Log a new structural inspection for an existing asset.
 */
require_once __DIR__ . '/../includes/assets.php';

require_login();

if (!can_manage() && (current_user()['role'] ?? '') !== 'Inspector') {
    http_response_code(403);
    exit('You do not have permission to log inspections.');
}

$pageTitle = 'Log New Inspection';
$activePage = 'assets';

$assets = $pdo->query('SELECT id, asset_code, name FROM assets ORDER BY asset_code')->fetchAll();
$assetIds = array_map(fn($a) => (int)$a['id'], $assets);

$old = ['asset_id' => (string)(int)($_GET['asset_id'] ?? 0) ?: '', 'condition_status' => 'Good',
        'inspected_on' => date('Y-m-d'), 'notes' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? '')) {
        $errors['_form'] = 'Your session expired. Reload the page and submit the form again.';
    } else {
        foreach ($old as $k => $_) { $old[$k] = str_in($_POST, $k); }

        if (!ctype_digit($old['asset_id']) || !in_array((int)$old['asset_id'], $assetIds, true)) {
            $errors['asset_id'] = 'Choose an asset from the list.';
        }
        if (!in_array($old['condition_status'], CONDITIONS, true)) {
            $errors['condition_status'] = 'Choose a condition rating from the list.';
        }
        $d = DateTime::createFromFormat('Y-m-d', $old['inspected_on']);
        if (!$d || $d->format('Y-m-d') !== $old['inspected_on']) {
            $errors['inspected_on'] = 'Choose a valid inspection date.';
        } elseif ($old['inspected_on'] > date('Y-m-d')) {
            $errors['inspected_on'] = 'The inspection date cannot be in the future.';
        }
        if (mb_strlen($old['notes']) > 500) {
            $errors['notes'] = 'Notes can have at most 500 characters.';
        }

        if (!$errors) {
            try {
                $aid = (int)$old['asset_id'];
                $pdo->beginTransaction();
                $pdo->prepare(
                    'INSERT INTO inspections (asset_id, inspector_id, inspected_on, condition_status, notes)
                     VALUES (:a, :u, :d, :c, :n)'
                )->execute([
                    ':a' => $aid,
                    ':u' => (int)(current_user()['id'] ?? 1),
                    ':d' => $old['inspected_on'],
                    ':c' => $old['condition_status'],
                    ':n' => $old['notes'] === '' ? null : $old['notes'],
                ]);
                // Keep the asset's current condition in step with its newest inspection
                $pdo->prepare(
                    'UPDATE assets SET condition_status = :c WHERE id = :id
                     AND NOT EXISTS (SELECT 1 FROM inspections WHERE asset_id = :id2 AND inspected_on > :d)'
                )->execute([':c' => $old['condition_status'], ':id' => $aid, ':id2' => $aid, ':d' => $old['inspected_on']]);
                $pdo->commit();

                log_event($pdo, 'Inspection create', 'Logged inspection for asset ID ' . $aid . '.');
                flash_set('success', 'Inspection saved.');
                header('Location: index.php');
                exit;
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                error_log('assets/inspect: ' . $ex->getMessage());
                $errors['_form'] = 'The inspection could not be saved. Try again.';
            }
        }
    }
}

function fe(array $errors, string $n): string
{
    return isset($errors[$n]) ? '<p class="field-error" role="alert">' . e($errors[$n]) . '</p>' : '';
}

require __DIR__ . '/../includes/header.php';
?>

<div class="page-intro">
    <div>
        <h2>Log New Inspection</h2>
        <p>Record a structural inspection for an existing railway asset.</p>
    </div>
    <a class="btn btn-light" href="index.php">← Back to Assets</a>
</div>

<?php if (isset($errors['_form'])): ?>
    <div class="alert error" role="alert"><?= e($errors['_form']) ?></div>
<?php elseif ($errors): ?>
    <div class="alert error" role="alert">Fix the highlighted fields and save again.</div>
<?php endif; ?>

<form class="card" method="post" action="inspect.php" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <fieldset class="form-section">
        <legend>Structural Inspection</legend>
        <div class="form-grid">
            <div class="field full">
                <label for="asset_id">ASSET</label>
                <select id="asset_id" name="asset_id" required>
                    <option value="">Choose an asset</option>
                    <?php foreach ($assets as $a): ?>
                        <option value="<?= (int)$a['id'] ?>"<?= $old['asset_id'] === (string)$a['id'] ? ' selected' : '' ?>><?= e($a['asset_code'] . ' — ' . $a['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= fe($errors, 'asset_id') ?>
            </div>
            <div class="field">
                <label for="condition_status">CONDITION RATING</label>
                <select id="condition_status" name="condition_status" required>
                    <?php foreach (CONDITIONS as $c): ?>
                        <option<?= $old['condition_status'] === $c ? ' selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= fe($errors, 'condition_status') ?>
            </div>
            <div class="field">
                <label for="inspected_on">INSPECTION DATE</label>
                <input id="inspected_on" name="inspected_on" type="date" required max="<?= e(date('Y-m-d')) ?>" value="<?= e($old['inspected_on']) ?>">
                <?= fe($errors, 'inspected_on') ?>
            </div>
            <div class="field full">
                <label for="notes">INSPECTION NOTES (OPTIONAL)</label>
                <textarea id="notes" name="notes" rows="4" maxlength="500"><?= e($old['notes']) ?></textarea>
                <?= fe($errors, 'notes') ?>
            </div>
        </div>
    </fieldset>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Save Inspection</button>
        <a class="btn btn-light" href="index.php">Cancel</a>
    </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>