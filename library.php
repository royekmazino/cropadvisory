<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/crops.php';
$currentUser = require_login();
$profiles = kaggle_profiles_data();
$core = crop_catalog();

// Plain-language words for the dataset averages so the page reads like a guide, not a table.
$tempWord = static fn(float $v): string => $v >= 28 ? 'Hot' : ($v >= 22 ? 'Warm' : 'Cool');
$humWord  = static fn(float $v): string => $v >= 80 ? 'Very humid' : ($v >= 60 ? 'Humid' : 'Dry air');
$phWord   = static fn(float $v): string => $v < 6 ? 'Acidic soil' : ($v < 7 ? 'Slightly acidic' : 'Neutral to alkaline');
$rainWord = static fn(float $v): string => $v >= 150 ? 'High rain' : ($v >= 90 ? 'Moderate rain' : 'Low rain');
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Crop Field Guide — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=12">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Crop field guide</h1>
  <p class="hint">What each crop needs, when to plant it, and what to watch for — written for the field.</p>
</div>

<div class="page-head-row"><div class="page-head"><h2 style="margin:0">The 8 crops CropAdvisory advises on</h2></div></div>
<div class="guide-grid">
<?php foreach ($core as $c): ?>
  <article class="card guide-card">
    <div class="guide-head">
      <div>
        <h2><?= h($c['name']) ?></h2>
        <p class="guide-sci"><?= h($c['scientific']) ?></p>
      </div>
      <span class="badge badge-yellow" title="Days from planting to harvest"><?= h($c['harvest_days']) ?></span>
    </div>
    <div class="kv guide-facts">
      <div><b>Planting season</b><?= h($c['season_text']) ?></div>
      <div><b>Soil pH</b><?= h($c['ph']) ?></div>
      <div><b>Temperature</b><?= h($c['temperature']) ?></div>
      <div><b>Spacing</b><?= h($c['spacing']) ?></div>
    </div>
    <p class="guide-water"><i data-lucide="droplets" aria-hidden="true"></i> <span><b>Water:</b> <?= h($c['water']) ?></span></p>
    <details class="panel">
      <summary><i data-lucide="bug" aria-hidden="true"></i> Pests, diseases &amp; tips <i data-lucide="chevron-down" class="chev" aria-hidden="true"></i></summary>
      <div class="panel-body">
        <p><b>Common pests:</b> <?= h($c['pests']) ?></p>
        <p><b>Common diseases:</b> <?= h($c['diseases']) ?></p>
        <p><b>Field tips:</b> <?= h($c['tips']) ?></p>
      </div>
    </details>
  </article>
<?php endforeach; ?>
</div>

<section class="card">
  <h2>Also in the soil-test matcher</h2>
  <p class="hint mb-0">The soil-test section on the advisory form compares your values with 22 crops from a 2,200-row crop dataset. Each card sums up the conditions that crop prefers — the words are plain language, the number is the rounded dataset average.</p>
  <div class="guide-mini-grid">
  <?php foreach ($profiles['crops'] as $label => $p): $m = $p['mean']; ?>
    <article class="guide-mini">
      <h3><?= h(ucfirst($label)) ?></h3>
      <div class="chip-row">
        <span class="chip"><?= h($tempWord((float)$m['temperature'])) ?> · <?= h((string)round((float)$m['temperature'], 1)) ?>°C</span>
        <span class="chip"><?= h($humWord((float)$m['humidity'])) ?> · <?= h((string)round((float)$m['humidity'])) ?>%</span>
        <span class="chip"><?= h($phWord((float)$m['ph'])) ?> · pH <?= h((string)round((float)$m['ph'], 1)) ?></span>
        <span class="chip"><?= h($rainWord((float)$m['rainfall'])) ?> · ~<?= h((string)round((float)$m['rainfall'])) ?> mm</span>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</section>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=12"></script>
</body>
</html>
