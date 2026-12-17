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
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=12">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head-row">
  <div class="page-head">
    <h1>Advisory record</h1>
    <p class="hint">Saved advisory details, notes, and status.</p>
  </div>
  <a class="btn btn-secondary btn-sm" href="records.php"><i data-lucide="arrow-left" aria-hidden="true"></i> All records</a>
</div>
<?php if ($notice !== ''): ?><div class="ok" role="status"><?= h($notice) ?></div><?php endif; ?>

<?php if ($pdo === null): ?>
  <div class="notice">Database not connected — see README.md for XAMPP setup.</div>
<?php elseif ($row === null): ?>
  <div class="error">Record not found. <a href="records.php">Back to records</a></div>
<?php else: ?>
  <?php
    $calc = build_advisory([
        'crop' => strtolower(strtok($row['crop_name'], ' (')),
        'stage' => $row['growth_stage'], 'soil' => $row['soil_type'],
        'season' => $row['season'], 'water' => $row['water_availability'],
        'problem' => $row['problem'], 'area_ha' => (float)$row['area_ha'],
    ]);
  ?>
  <section class="card">
    <div class="record-head">
      <div>
        <h2><?= h($row['crop_name']) ?></h2>
        <p class="meta">Record #<?= h($row['id']) ?> · saved <?= h($row['created_at']) ?> · <span class="badge<?= $row['status'] === 'Done' ? '' : ' badge-yellow' ?>"><?= h(enum_label('status', $row['status'])) ?></span></p>
      </div>
      <div class="score-badge" aria-label="Suitability score <?= h($row['suitability_score']) ?> out of 100">
        <strong><?= h(rtrim(rtrim(number_format((float)$row['suitability_score'], 1), '0'), '.')) ?></strong>
        <span>suitability</span>
      </div>
    </div>
    <div class="kv">
      <div><b>Farmer</b><?= h($row['farmer_name'] ?: '—') ?></div>
      <div><b>Scientific name</b><i><?= h($row['scientific']) ?></i></div>
      <div><b>Growth stage</b><?= h(enum_label('stage', $row['growth_stage'])) ?></div>
      <div><b>Soil</b><?= h(enum_label('soil', $row['soil_type'])) ?></div>
      <div><b>Season</b><?= h(enum_label('season', $row['season'])) ?></div>
      <div><b>Water availability</b><?= h(enum_label('water', $row['water_availability'])) ?></div>
      <div><b>Problem</b><?= h(enum_label('problem', $row['problem'])) ?></div>
      <div><b>Area</b><?= h($row['area_ha']) ?> ha</div>
      <div><b>Harvest window</b><?= h($row['harvest_days']) ?></div>
      <div><b>Top pick for these conditions</b><?= h($row['top_recommendation']) ?></div>
    </div>

    <div class="advice-grid">
      <div class="advice-item">
        <h3>Stage — <?= h($calc['stage_label']) ?></h3>
        <p><?= h($calc['stage_advice']) ?></p>
      </div>
      <div class="advice-item">
        <h3>Soil — <?= h(enum_label('soil', $row['soil_type'])) ?></h3>
        <p><?= h($calc['soil_advice']) ?></p>
      </div>
      <div class="advice-item">
        <h3>Season — <?= h(enum_label('season', $row['season'])) ?></h3>
        <p><?= h($calc['season_advice']) ?></p>
      </div>
      <div class="advice-item">
        <h3>Problem — <?= h(enum_label('problem', $row['problem'])) ?></h3>
        <p><?= h($calc['problem_advice']) ?></p>
      </div>
      <div class="advice-item">
        <h3>Pests and diseases</h3>
        <p><b>Pests:</b> <?= h($row['pests']) ?><br><b>Diseases:</b> <?= h($row['diseases']) ?></p>
      </div>
      <div class="advice-item">
        <h3>Field tips</h3>
        <p><?= h($row['tips']) ?></p>
      </div>
    </div>

    <div class="callout"><strong>Fertilizer plan:</strong> <?= h($calc['fertilizer_note']) ?></div>
    <?php if (trim((string)$row['notes']) !== ''): ?>
      <div class="callout callout-neutral"><strong>Your notes:</strong> <?= h($row['notes']) ?></div>
    <?php endif; ?>

    <div class="result-actions no-print">
      <a class="btn btn-secondary" href="records.php">Back to saved advisories</a>
      <a class="btn btn-secondary" href="app.php">New advisory</a>
    </div>
  </section>

  <form method="post" action="detail.php?id=<?= h($row['id']) ?>" class="card">
    <?= csrf_field() ?>
    <h2>Update record</h2>
    <div class="grid">
      <div><label for="status">Status</label>
        <select id="status" name="status">
          <option value="For monitoring" <?= $row['status'] === 'For monitoring' ? 'selected' : '' ?>>For monitoring</option>
          <option value="Done" <?= $row['status'] === 'Done' ? 'selected' : '' ?>>Done</option>
        </select></div>
      <div><label for="notes">Notes (max 500 characters)</label>
        <input id="notes" name="notes" type="text" maxlength="500" value="<?= h($row['notes']) ?>" placeholder="e.g. Applied first urea side-dressing"></div>
    </div>
    <div class="form-actions">
      <button type="submit"><i data-lucide="save" aria-hidden="true"></i> Save changes</button>
    </div>
  </form>
<?php endif; ?>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=12"></script>
</body>
</html>
