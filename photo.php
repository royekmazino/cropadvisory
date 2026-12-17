<?php
/**
 * Serve a stored diagnosis photo from the database (diagnosis_photos).
 * Owner or agricultural staff (technician/admin) only; 404 otherwise.
 */
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';

$user = require_login();
$pdo = db_pdo();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $pdo === null) {
    http_response_code(404);
    exit('Not found');
}

try {
    $stmt = $pdo->prepare('SELECT user_id FROM diagnoses WHERE id = ?');
    $stmt->execute([$id]);
    $ownerId = $stmt->fetchColumn();
    if ($ownerId === false) {
        http_response_code(404);
        exit('Not found');
    }
    $isStaff = in_array($user['role'] ?? 'farmer', ['admin', 'technician'], true);
    if ((int)$ownerId !== (int)$user['id'] && !$isStaff) {
        http_response_code(404);
        exit('Not found');
    }
    $photo = db_photo_fetch($pdo, $id);
    if ($photo === null || $photo['data'] === '') {
        http_response_code(404);
        exit('Not found');
    }
} catch (PDOException $e) {
    error_log('CropAdvisory photo fetch failed: ' . $e->getMessage());
    http_response_code(404);
    exit('Not found');
}

$allowed = ['image/jpeg', 'image/png', 'image/webp'];
$mime = in_array($photo['mime'], $allowed, true) ? $photo['mime'] : 'application/octet-stream';
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . strlen($photo['data']));
header('Cache-Control: private, max-age=300');
echo $photo['data'];
