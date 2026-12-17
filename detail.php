<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/crops.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
$currentUser = require_login();

$pdo = db_pdo();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$notice = '';
$row = null;

if ($pdo !== null && $id) {
    $stmt = $pdo->prepare(
        "SELECT a.*, c.name AS crop_name, c.scientific, c.harvest_days, c.pests, c.diseases, c.tips
         FROM advisory_records a JOIN crops c ON c.id = a.crop_id WHERE a.id = ? AND a.user_id = ?");
    $stmt->execute([$id, $currentUser['id']]);
    $row = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $row !== null && $pdo !== null) {
    if (!verify_csrf()) {
        $notice = 'Invalid form security token. Please reload and try again.';
    } elseif (in_array($_POST['status'] ?? '', ['For monitoring', 'Done'], true)
              && mb_strlen((string)($_POST['notes'] ?? '')) <= 500) {
        $upd = $pdo->prepare('UPDATE advisory_records SET status = ?, notes = ? WHERE id = ? AND user_id = ?');
        $upd->execute([$_POST['status'], trim((string)$_POST['notes']), $id, $currentUser['id']]);
        $notice = 'Record updated.';
        $row['status'] = $_POST['status'];
        $row['notes'] = trim((string)$_POST['notes']);
    } else {
        $notice = 'Invalid status, or notes exceed 500 characters.';
    }
}
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Advisory Record — CropAdvisory</title>
<meta name="theme-color" content="#0e4a2f">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Advisory record</h1>
  <p class="hint">Saved advisory details, notes, and status.</p>
</div>
<?php if ($notice !== ''): ?><div class="ok"><?= h($notice) ?></div><?php endif; ?>

<?php if ($pdo === null): ?>
  <div class="notice">Database not connected — see README.md for XAMPP setup.</div>
<?php elseif ($row === null): ?>
  <div class="error">Record not found. <a href="records.php">Back to records</a></div>
<?php else: ?>
  <section class="card">
    <h2>Record #<?= h($row['id']) ?> — <?= h($row['crop_name']) ?></h2>
    <div class="kv">
      <div><b>Farmer</b><?= h($row['farmer_name'] ?: '—') ?></div>
      <div><b>Scientific name</b><?= h($row['scientific']) ?></div>
      <div><b>Stage / Soil / Season</b><?= h($row['growth_stage']) ?> · <?= h(str_replace('_', ' ', $row['soil_type'])) ?> · <?= h($row['season']) ?></div>
      <div><b>Water availability</b><?= h($row['water_availability']) ?></div>
      <div><b>Problem</b><?= h($row['problem']) ?></div>
      <div><b>Area</b><?= h($row['area_ha']) ?> ha</div>
      <div><b>Suitability score</b><?= h($row['suitability_score']) ?> (<?= h($row['top_recommendation']) ?> ranked first)</div>
      <div><b>Harvest</b><?= h($row['harvest_days']) ?></div>
      <div><b>Created</b><?= h($row['created_at']) ?></div>
    </div>
    <?php
      $calc = build_advisory([
          'crop' => strtolower(strtok($row['crop_name'], ' (')),
          'stage' => $row['growth_stage'], 'soil' => $row['soil_type'],
          'season' => $row['season'], 'water' => $row['water_availability'],
          'problem' => $row['problem'], 'area_ha' => (float)$row['area_ha'],
      ]);
    ?>
    <p><b>Stage advice:</b> <?= h($calc['stage_advice']) ?></p>
    <p><b>Soil advice:</b> <?= h($calc['soil_advice']) ?></p>
    <p><b>Season advice:</b> <?= h($calc['season_advice']) ?></p>
    <p><b>Problem advice:</b> <?= h($calc['problem_advice']) ?></p>
    <p><b>Pests:</b> <?= h($row['pests']) ?> · <b>Diseases:</b> <?= h($row['diseases']) ?></p>
    <p><b>Tips:</b> <?= h($row['tips']) ?></p>
    <p class="hint"><?= h($calc['fertilizer_note']) ?></p>
  </section>

  <form method="post" action="detail.php?id=<?= h($row['id']) ?>">
    <?= csrf_field() ?>
    <h2>Update record</h2>
    <div class="grid">
      <div><label for="status">Status</label>
        <select id="status" name="status">
          <option <?= $row['status'] === 'For monitoring' ? 'selected' : '' ?>>For monitoring</option>
          <option <?= $row['status'] === 'Done' ? 'selected' : '' ?>>Done</option>
        </select></div>
      <div><label for="notes">Notes (max 500 chars)</label>
        <input id="notes" name="notes" type="text" maxlength="500" value="<?= h($row['notes']) ?>"></div>
    </div>
    <p><button type="submit">Save changes</button></p>
  </form>
<?php endif; ?>
</main>
<footer><strong><i data-lucide="wheat"></i> CROPADVISORY</strong></footer>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js"></script>
</body>
</html>
