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
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=4">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head-row">
  <div class="page-head">
    <h1>Saved advisories</h1>
    <p class="hint">Search, review, and manage your saved advisory records.</p>
  </div>
  <?php if ($rows !== []): ?>
    <a class="btn btn-secondary" href="export.php"><i data-lucide="download" aria-hidden="true"></i> Download CSV</a>
  <?php endif; ?>
</div>
<?php if ($notice !== ''): ?><div class="ok" role="status"><?= h($notice) ?></div><?php endif; ?>
<?php if ($pdo === null): ?>
  <div class="notice">Database not connected. Start XAMPP (MySQL), import database.sql, and configure includes/config.php — see README.md.</div>
<?php endif; ?>

<?php if ($cropCounts !== []): ?>
<section class="card">
  <h2>Records by crop</h2>
  <div class="bar-wrap">
  <?php $maxCrop = max(array_column($cropCounts, 'n')); ?>
  <?php foreach ($cropCounts as $cc): ?>
    <div class="bar-row"><span><?= h($cc['crop']) ?></span>
      <span class="bar-track"><span class="bar-fill" style="display:block;width:<?= h((string)(int)round($cc['n'] / $maxCrop * 100)) ?>%"></span></span>
      <span><?= h($cc['n']) ?></span></div>
  <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="card">
  <form method="get" action="records.php" class="filter-form">
    <div>
      <label for="q"><?= h(t('search_records')) ?></label>
      <input id="q" name="q" type="text" value="<?= h($q) ?>" placeholder="Farmer name or crop">
    </div>
    <div>
      <label for="city"><?= h(t('city')) ?></label>
      <select id="city" name="city">
        <option value="">All cities</option>
        <?php foreach ($cities as $cty): ?><option value="<?= h($cty) ?>" <?= $cityFilter === $cty ? 'selected' : '' ?>><?= h($cty) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div><button type="submit"><i data-lucide="search" aria-hidden="true"></i> <?= h(t('search')) ?></button></div>
  </form>
  <div class="live-filter">
    <label for="record-filter">Filter this list</label>
    <input id="record-filter" type="text" placeholder="Type to filter rows instantly">
  </div>
  <div class="table-scroll">
  <table id="records-table">
    <thead><tr>
      <th>ID</th><th>Farmer</th><th>Crop</th><th>Conditions</th>
      <th>Area (ha)</th><th>Score</th><th>Status</th><th>Date</th><th>Actions</th>
    </tr></thead>
    <tbody>
    <?php if ($rows === []): ?>
      <tr><td colspan="9">No records found. <a href="app.php">Get an advisory</a> to create one.</td></tr>
    <?php endif; ?>
    <?php $shortStage = ['seedling' => 'Seedling', 'vegetative' => 'Vegetative', 'flowering' => 'Flowering', 'fruiting' => 'Fruiting']; ?>
    <?php $shortSeason = ['wet' => 'Wet', 'dry' => 'Dry', 'transition' => 'Transition']; ?>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="num"><?= h($r['id']) ?></td>
        <td><?= h($r['farmer_name'] ?: '—') ?></td>
        <td><strong><?= h($r['crop_name']) ?></strong></td>
        <td><?= h($shortStage[$r['growth_stage']] ?? $r['growth_stage']) ?> · <?= h(enum_label('soil', $r['soil_type'])) ?> · <?= h($shortSeason[$r['season']] ?? $r['season']) ?></td>
        <td class="num"><?= h($r['area_ha']) ?></td>
        <td class="num"><?= h($r['suitability_score']) ?></td>
        <td><span class="badge<?= $r['status'] === 'Done' ? '' : ' badge-yellow' ?>"><?= h(enum_label('status', $r['status'])) ?></span></td>
        <td class="num"><?= h(substr((string)$r['created_at'], 0, 10)) ?><br><small><?= h(substr((string)$r['created_at'], 11, 8)) ?></small></td>
        <td class="td-actions"><div class="actions-inner">
          <a class="btn btn-secondary btn-sm" href="detail.php?id=<?= h($r['id']) ?>"><?= h(t('view_btn')) ?></a>
          <form class="inline-form" method="post" action="records.php" data-confirm="Delete record #<?= h($r['id']) ?>? This cannot be undone.">
            <?= csrf_field() ?>
            <input type="hidden" name="delete_id" value="<?= h($r['id']) ?>">
            <button type="submit" class="btn btn-danger btn-sm"><i data-lucide="trash-2" aria-hidden="true"></i> <?= h(t('delete_btn')) ?></button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=4"></script>
</body>
</html>
