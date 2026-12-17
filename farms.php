<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
$currentUser = require_login();
$pdo = db_pdo();
$notice = ''; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid form security token. Please reload and try again.';
    } elseif (isset($_POST['delete_id']) && $pdo !== null) {
        $stmt = $pdo->prepare('DELETE FROM farms WHERE id = ? AND user_id = ?');
        $stmt->execute([(int)$_POST['delete_id'], $currentUser['id']]);
        $notice = $stmt->rowCount() > 0 ? 'Farm deleted.' : 'Farm not found.';
    } elseif ($pdo !== null) {
        $name = trim((string)($_POST['name'] ?? ''));
        $area = filter_var($_POST['area_ha'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Farm name is required (max 100 chars).';
        if (!in_array($_POST['soil_type'] ?? '', ['loamy', 'clay', 'sandy', 'clay_loam'], true)) $errors[] = 'Invalid soil type.';
        if (!in_array($_POST['season'] ?? '', ['wet', 'dry', 'transition'], true)) $errors[] = 'Invalid season.';
        if (!in_array($_POST['water_availability'] ?? '', ['low', 'medium', 'high'], true)) $errors[] = 'Invalid water availability.';
        if ($area === false || $area < 0.01 || $area > 1000) $errors[] = 'Area must be 0.01-1000 hectares.';
        if ($errors === []) {
            $ins = $pdo->prepare('INSERT INTO farms (user_id, name, province, city, barangay, soil_type, season, water_availability, area_ha)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $ins->execute([$currentUser['id'], $name,
                mb_substr(trim((string)($_POST['province'] ?? '')), 0, 80),
                mb_substr(trim((string)($_POST['city'] ?? '')), 0, 80),
                mb_substr(trim((string)($_POST['barangay'] ?? '')), 0, 80),
                $_POST['soil_type'], $_POST['season'], $_POST['water_availability'], $area]);
            $notice = 'Farm saved. You can now select it on the advisory form.';
        }
    }
}
$farms = [];
if ($pdo !== null) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM farms WHERE user_id = ? ORDER BY name');
        $stmt->execute([$currentUser['id']]);
        $farms = $stmt->fetchAll();
    } catch (PDOException $e) { $errors[] = 'Could not load farms.'; }
}
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Farms — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=10">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>My farms</h1>
  <p class="hint">Save farm profiles to fill the advisory form in one click.</p>
</div>
<?php foreach ($errors as $e): ?><div class="error" role="alert"><?= h($e) ?></div><?php endforeach; ?>
<?php if ($notice !== ''): ?><div class="ok" role="status"><?= h($notice) ?></div><?php endif; ?>

<form method="post" action="farms.php" class="card">
  <?= csrf_field() ?>
  <h2>Add a farm</h2>
  <div class="grid">
    <div><label for="name">Farm name</label><input id="name" name="name" required maxlength="100" placeholder="e.g. Home field, Upland plot"></div>
    <div><label for="province"><?= h(t('province')) ?></label><input id="province" name="province" maxlength="80" value="<?= h($currentUser['province'] ?? '') ?>"></div>
    <div><label for="city"><?= h(t('city')) ?></label><input id="city" name="city" maxlength="80" value="<?= h($currentUser['city'] ?? '') ?>"></div>
    <div><label for="barangay"><?= h(t('barangay')) ?></label><input id="barangay" name="barangay" maxlength="80" value="<?= h($currentUser['barangay'] ?? '') ?>"></div>
    <div><label for="soil_type"><?= h(t('soil_type')) ?></label><select id="soil_type" name="soil_type">
      <option value="loamy">Loamy</option><option value="clay">Clay</option><option value="sandy">Sandy</option><option value="clay_loam">Clay loam</option></select></div>
    <div><label for="season"><?= h(t('season')) ?></label><select id="season" name="season">
      <option value="wet">Wet (Jun–Nov)</option><option value="dry" selected>Dry (Dec–May)</option><option value="transition">Transition</option></select></div>
    <div><label for="water_availability"><?= h(t('water_availability')) ?></label><select id="water_availability" name="water_availability">
      <option value="low">Low (rain-fed)</option><option value="medium" selected>Medium (some irrigation)</option><option value="high">High (reliable irrigation)</option></select></div>
    <div><label for="area_ha"><?= h(t('farm_area')) ?></label><input id="area_ha" name="area_ha" type="number" step="0.01" min="0.01" max="1000" value="1" required></div>
  </div>
  <div class="form-actions"><button type="submit"><i data-lucide="save" aria-hidden="true"></i> Save farm</button></div>
</form>

<section class="card">
  <h2>Your farms</h2>
  <?php if ($farms === []): ?><p class="hint mb-0">No farms yet. Add your first farm above — it will appear as a one-click preset on the advisory form.</p><?php endif; ?>
  <?php if ($farms !== []): ?>
  <div class="table-scroll"><table>
    <thead><tr><th>Name</th><th>Location</th><th>Soil</th><th>Season</th><th>Water</th><th>Area</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($farms as $f): ?>
      <tr>
        <td><strong><?= h($f['name']) ?></strong></td>
        <td><?= h(trim(implode(', ', array_filter([$f['barangay'], $f['city'], $f['province']]))) ?: '—') ?></td>
        <td><?= h(enum_label('soil', $f['soil_type'])) ?></td>
        <td><?= h(enum_label('season', $f['season'])) ?></td>
        <td><?= h(enum_label('water', $f['water_availability'])) ?></td>
        <td class="num"><?= h($f['area_ha']) ?> ha</td>
        <td class="td-actions"><form class="inline-form" method="post" action="farms.php" data-confirm="Delete this farm? Past advisories linked to it will keep their data (farm link cleared).">
          <?= csrf_field() ?><input type="hidden" name="delete_id" value="<?= h($f['id']) ?>">
          <button class="btn btn-danger btn-sm" type="submit"><i data-lucide="trash-2" aria-hidden="true"></i> Delete</button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</section>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=10"></script>
</body>
</html>
