<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
$currentUser = require_login();
$pdo = db_pdo();
if ($pdo === null) { header('Location: records.php'); exit; }

$stmt = $pdo->prepare(
    "SELECT a.id, a.farmer_name, c.name AS crop, a.growth_stage, a.soil_type, a.season,
            a.water_availability, a.problem, a.area_ha, a.suitability_score, a.top_recommendation,
            a.province, a.city, a.barangay, a.status, a.created_at
     FROM advisory_records a JOIN crops c ON c.id = a.crop_id
     WHERE a.user_id = ? ORDER BY a.created_at DESC");
$stmt->execute([$currentUser['id']]);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="cropadvisory-records-' . date('Ymd') . '.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['ID', 'Farmer', 'Crop', 'Stage', 'Soil', 'Season', 'Water', 'Problem', 'Area (ha)',
               'Score', 'Top recommendation', 'Province', 'City', 'Barangay', 'Status', 'Created']);
foreach ($rows as $r) fputcsv($out, array_values($r));
fclose($out);
