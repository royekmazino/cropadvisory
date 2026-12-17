<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
$currentUser = require_login();
$pdo = db_pdo();
$byCrop = [];
if ($pdo !== null) {
    try {
        $rows = $pdo->query('SELECT * FROM market_prices ORDER BY crop_name, price_date')->fetchAll();
        foreach ($rows as $r) $byCrop[$r['crop_name']][] = $r;
    } catch (PDOException $e) { $byCrop = []; }
}
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Market Prices — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=11">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Market prices</h1>
  <p class="hint">Sample weekly prices — confirm today's price at your local market.</p>
</div>
<div class="notice"><i data-lucide="info" aria-hidden="true"></i> <span>Prices shown are <strong>sample/reference values</strong> seeded for this student prototype (weekly trend illustration). Before selling, confirm today's actual price at your local public market or DA price monitoring.</span></div>
<?php if ($byCrop === []): ?>
  <section class="card"><p class="hint mb-0">No price data yet. Import <code>database.sql</code> / <code>database_features.sql</code> to seed market prices.</p></section>
<?php endif; ?>
<div class="price-grid">
<?php foreach ($byCrop as $crop => $series): ?>
  <?php $latest = end($series); $max = max(array_column($series, 'price')); $lastIdx = count($series) - 1; ?>
  <section class="card">
    <div class="card-head">
      <h2><?= h($crop) ?></h2>
      <span class="badge badge-yellow">₱<?= h($latest['price']) ?> / <?= h($latest['unit']) ?></span>
    </div>
    <p class="hint mb-8"><?= h($latest['market']) ?> · <?= h($latest['price_date']) ?></p>
    <?php foreach ($series as $i => $p): ?>
      <div class="bar-row"><span><?= h($p['price_date']) ?></span>
        <span class="bar-track"><span class="bar-fill<?= $i === $lastIdx ? ' top' : '' ?>" style="display:block;width:<?= h((string)(int)round($p['price'] / $max * 100)) ?>%"></span></span>
        <span>₱<?= h($p['price']) ?></span></div>
    <?php endforeach; ?>
  </section>
<?php endforeach; ?>
</div>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=11"></script>
</body>
</html>
