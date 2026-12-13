<?php
require_once __DIR__ . '/../config/app.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
if (!can_manage()) { http_response_code(403); exit('You do not have permission to manage work zones.'); }
$mode = $_POST['mode'] ?? '';
try {
    if ($mode === 'create') {
        $name = trim((string)($_POST['zone_name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $lat = filter_var($_POST['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
        $lng = filter_var($_POST['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
        $radius = filter_var($_POST['radius_m'] ?? null, FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? 'Planned';
        if ($name === '' || $lat === false || $lng === false || $radius === false ||
            $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ||
            $radius < 50 || $radius > 10000 ||
            !in_array($status, ['Planned','Active','Completed'], true)) {
            throw new RuntimeException('Please enter valid work zone details.');
        }
        $st = $pdo->prepare("INSERT INTO work_zones (zone_name, description, latitude, longitude, radius_m, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $st->execute([$name, $description, $lat, $lng, $radius, $status, current_user()['id'] ?? null]);
        log_event($pdo, 'Work zone create', 'Created work zone: '.$name);
    } elseif ($mode === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) throw new RuntimeException('Invalid work zone.');
        $st = $pdo->prepare("DELETE FROM work_zones WHERE id=?");
        $st->execute([$id]);
        log_event($pdo, 'Work zone delete', 'Deleted work zone ID '.$id);
    }
    header('Location: index.php'); exit;
} catch (Throwable $e) {
    http_response_code(400);
    exit('Unable to process work zone: '.e($e->getMessage()));
}
