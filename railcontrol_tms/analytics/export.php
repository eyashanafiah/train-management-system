<?php
require_once __DIR__ . '/../config/app.php';
require_login();
$type = $_GET['type'] ?? 'issues';
$exports = [
 'issues' => ['maintenance_issues', ['id','issue_code','train_id','station_id','issue_title','priority','issue_status','reported_at']],
 'assets' => ['assets', ['id','asset_code','name','line_name','chainage_km','latitude','longitude','condition_status','created_at']],
 'inspections' => ['inspections', ['id','asset_id','inspector_id','inspected_on','condition_status','notes','created_at']]
];
if (!isset($exports[$type])) { http_response_code(400); exit('Invalid export type.'); }
[$table,$columns] = $exports[$type];
$stmt = $pdo->query('SELECT '.implode(',', array_map(fn($c)=>'`'.$c.'`',$columns)).' FROM `'.$table.'` ORDER BY id DESC');
$filename = 'railcontrol_'.$type.'_'.date('Ymd_His').'.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="'.$filename.'"');
header('Pragma: no-cache');
$out = fopen('php://output','w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out,$columns);
while ($row = $stmt->fetch(PDO::FETCH_NUM)) fputcsv($out,$row);
fclose($out);
exit;
