<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/crops.php';
$currentUser = require_login();
$profiles = kaggle_profiles_data();
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Crop Library — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=10">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Crop library</h1>
  <p class="hint">Dataset averages for 22 crops and detailed facts for the 8 core crops.</p>
</div>
<section class="card">
  <h2>All 22 crops in the dataset</h2>
  <p class="hint mb-12">Average conditions per crop computed from <code>data/Crop_recommendation.csv</code> (100 rows per crop): soil N/P/K (kg/ha), temperature (°C), humidity (%), soil pH and rainfall (mm). Use these ranges when filling the soil-test section on the advisory form.</p>
  <div class="live-filter">
    <label for="record-filter">Filter crops</label>
    <input id="record-filter" type="text" placeholder="Type to filter rows instantly">
  </div>
  <div class="table-scroll"><table id="records-table">
    <thead><tr><th>Crop</th><th>N</th><th>P</th><th>K</th><th>Temp °C</th><th>Humidity %</th><th>pH</th><th>Rainfall mm</th></tr></thead>
    <tbody>
    <?php foreach ($profiles['crops'] as $label => $p): $m = $p['mean']; ?>
      <tr><td><strong><?= h(ucfirst($label)) ?></strong></td>
        <td class="num"><?= h($m['Nitrogen']) ?></td><td class="num"><?= h($m['phosphorus']) ?></td><td class="num"><?= h($m['potassium']) ?></td>
        <td class="num"><?= h($m['temperature']) ?></td><td class="num"><?= h($m['humidity']) ?></td><td class="num"><?= h($m['ph']) ?></td><td class="num"><?= h($m['rainfall']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</section>

<section class="card">
  <h2>Core crops with detailed advisory</h2>
  <div class="table-scroll"><table>
    <thead><tr><th>Crop</th><th>Season</th><th>Harvest</th><th>Common pests</th><th>Common diseases</th></tr></thead>
    <tbody>
    <?php foreach (crop_catalog() as $c): ?>
      <tr><td><strong><?= h($c['name']) ?></strong><br><small><i><?= h($c['scientific']) ?></i></small></td>
        <td><?= h($c['season_text']) ?></td><td class="num"><?= h($c['harvest_days']) ?></td>
        <td><?= h($c['pests']) ?></td><td><?= h($c['diseases']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</section>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=10"></script>
</body>
</html>
