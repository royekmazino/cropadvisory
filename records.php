<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
$currentUser = require_login();

$pdo = db_pdo();
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $notice = 'Invalid form security token. Please reload and try again.';
    } elseif (isset($_POST['delete_id']) && ctype_digit((string)$_POST['delete_id']) && $pdo !== null) {
        $stmt = $pdo->prepare('DELETE FROM advisory_records WHERE id = ? AND user_id = ?');
        $stmt->execute([(int)$_POST['delete_id'], $currentUser['id']]);
        $notice = $stmt->rowCount() > 0
            ? 'Record #' . (int)$_POST['delete_id'] . ' deleted.'
            : 'Record not found (or it belongs to another account).';
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$cityFilter = trim((string)($_GET['city'] ?? ''));
$cropCounts = [];
$cities = [];
$rows = [];
if ($pdo !== null) {
    try {
        if ($q !== '') {
            $stmt = $pdo->prepare(
                "SELECT a.id, a.farmer_name, c.name AS crop_name, a.growth_stage, a.soil_type,
                        a.season, a.area_ha, a.suitability_score, a.top_recommendation,
                        a.status, a.created_at
                 FROM advisory_records a JOIN crops c ON c.id = a.crop_id
                 WHERE (a.farmer_name LIKE ? OR c.name LIKE ?) AND a.user_id = ? AND (? = '' OR a.city = ?)
                 ORDER BY a.created_at DESC");
            $stmt->execute(['%' . $q . '%', '%' . $q . '%', $currentUser['id'], $cityFilter, $cityFilter]);
        } else {
            $stmt = $pdo->prepare(
                "SELECT a.id, a.farmer_name, c.name AS crop_name, a.growth_stage, a.soil_type,
                        a.season, a.area_ha, a.suitability_score, a.top_recommendation,
                        a.status, a.created_at
                 FROM advisory_records a JOIN crops c ON c.id = a.crop_id
                 WHERE a.user_id = ? AND (? = '' OR a.city = ?)
                 ORDER BY a.created_at DESC");
            $stmt->execute([$currentUser['id'], $cityFilter, $cityFilter]);
        }
        $rows = $stmt->fetchAll();
        try {
            $cs = $pdo->prepare("SELECT c.name AS crop, COUNT(*) AS n FROM advisory_records a JOIN crops c ON c.id = a.crop_id WHERE a.user_id = ? GROUP BY c.name ORDER BY n DESC");
            $cs->execute([$currentUser['id']]);
            $cropCounts = $cs->fetchAll();
            $ct = $pdo->prepare("SELECT DISTINCT city FROM advisory_records WHERE user_id = ? AND city <> '' ORDER BY city");
            $ct->execute([$currentUser['id']]);
            $cities = array_column($ct->fetchAll(), 'city');
        } catch (PDOException $e) { /* chart is optional */ }
    } catch (PDOException $e) {
        error_log('CropAdvisory list failed: ' . $e->getMessage());
        $notice = 'Could not load records from the database.';
    }
}
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Saved Advisories — CropAdvisory</title>
<meta name="theme-color" content="#0e4a2f">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Saved advisories</h1>
  <p class="hint">Search, review, and manage your saved advisory records.</p>
</div>
<?php if ($notice !== ''): ?><div class="ok"><?= h($notice) ?></div><?php endif; ?>
<?php if ($pdo === null): ?>
  <div class="notice">Database not connected. Start XAMPP (MySQL), import database.sql, and configure includes/config.php — see README.md.</div>
<?php endif; ?>

<section class="card">
  <h2><?= h(t('records_title')) ?></h2>
  <?php $maxCrop = $cropCounts ? max(array_column($cropCounts, 'n')) : 1; ?>
  <?php foreach ($cropCounts as $cc): ?>
    <div class="bar-row"><span><?= h($cc['crop']) ?></span>
      <span class="bar-track"><span class="bar-fill" style="display:block;width:<?= h((string)(int)round($cc['n'] / $maxCrop * 100)) ?>%"></span></span>
      <span><?= h($cc['n']) ?></span></div>
  <?php endforeach; ?>
  <p><a class="btn" href="export.php"><i data-lucide="download"></i> Download my records (CSV)</a></p>
  <form method="get" action="records.php" class="grid">
    <div><label for="q"><?= h(t('search_records')) ?></label>
      <input id="q" name="q" type="text" value="<?= h($q) ?>" placeholder="Search..."></div>
    <div><label for="city"><?= h(t('city')) ?></label>
      <select id="city" name="city"><option value="">All cities</option>
      <?php foreach ($cities as $cty): ?><option value="<?= h($cty) ?>" <?= $cityFilter === $cty ? 'selected' : '' ?>><?= h($cty) ?></option><?php endforeach; ?></select></div>
    <div><label>&nbsp;</label><button type="submit"><?= h(t('search')) ?></button></div>
  </form>
  <p class="hint"><label for="record-filter" style="display:inline">Live filter:</label>
    <input id="record-filter" type="text" style="max-width:320px;display:inline-block" placeholder="Type to filter rows instantly"></p>
  <div class="table-scroll">
  <table id="records-table">
    <thead><tr>
      <th>ID</th><th>Farmer</th><th>Crop</th><th>Stage / Soil / Season</th>
      <th>Area (ha)</th><th>Score</th><th>Top pick</th><th>Status</th><th>Date</th><th>Actions</th>
    </tr></thead>
    <tbody>
    <?php if ($rows === []): ?>
      <tr><td colspan="10">No records found. <a href="index.php">Generate an advisory</a> to create one.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['id']) ?></td>
        <td><?= h($r['farmer_name'] ?: '—') ?></td>
        <td><?= h($r['crop_name']) ?></td>
        <td><?= h($r['growth_stage']) ?> / <?= h(str_replace('_', ' ', $r['soil_type'])) ?> / <?= h($r['season']) ?></td>
        <td><?= h($r['area_ha']) ?></td>
        <td><?= h($r['suitability_score']) ?></td>
        <td><?= h($r['top_recommendation']) ?></td>
        <td><span class="badge"><?= h($r['status']) ?></span></td>
        <td><?= h($r['created_at']) ?></td>
        <td class="actions"><div class="actions-inner">
          <a class="btn" href="detail.php?id=<?= h($r['id']) ?>"><?= h(t('view_btn')) ?></a>
          <form class="inline-form" method="post" action="records.php" data-confirm="Delete record #<?= h($r['id']) ?>? This cannot be undone.">
            <?= csrf_field() ?>
            <input type="hidden" name="delete_id" value="<?= h($r['id']) ?>">
            <button type="submit" class="btn btn-danger"><i data-lucide="trash-2"></i> <?= h(t('delete_btn')) ?></button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
</main>
<footer><strong><i data-lucide="wheat"></i> CROPADVISORY</strong></footer>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js"></script>
</body>
</html>
