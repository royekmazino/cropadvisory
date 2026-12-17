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
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Crop Library — CropAdvisory</title><meta name="theme-color" content="#0e4a2f">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css"></head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Crop library</h1>
  <p class="hint">Dataset averages for 22 crops and detailed facts for the 8 core crops.</p>
</div>
  <section class="card">
    <h2>All 22 crops in the dataset</h2>
    <p class="hint">Average conditions per crop computed from <code>data/Crop_recommendation.csv</code> (100 rows per crop): soil N/P/K (kg/ha), temperature (°C), humidity (%), soil pH, rainfall (mm). Use these ideal ranges when filling the soil-test section on the advisory form.</p>
    <p><label for="record-filter" style="display:inline">Filter crops:</label>
      <input id="record-filter" type="text" style="max-width:320px;display:inline-block" placeholder="Type to filter rows instantly"></p>
    <div class="table-scroll"><table id="records-table">
      <thead><tr><th>Crop</th><th>N</th><th>P</th><th>K</th><th>Temp °C</th><th>Humidity %</th><th>pH</th><th>Rainfall mm</th></tr></thead>
      <tbody>
      <?php foreach ($profiles['crops'] as $label => $p): $m = $p['mean']; ?>
        <tr><td><strong><?= h(ucfirst($label)) ?></strong></td>
          <td><?= h($m['Nitrogen']) ?></td><td><?= h($m['phosphorus']) ?></td><td><?= h($m['potassium']) ?></td>
          <td><?= h($m['temperature']) ?></td><td><?= h($m['humidity']) ?></td><td><?= h($m['ph']) ?></td><td><?= h($m['rainfall']) ?></td></tr>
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
          <td><?= h($c['season_text']) ?></td><td><?= h($c['harvest_days']) ?></td>
          <td><?= h($c['pests']) ?></td><td><?= h($c['diseases']) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
  </section>
</main>
<footer><strong><i data-lucide="wheat"></i> CROPADVISORY</strong></footer>
<script src="assets/vendor/lucide.min.js"></script><script src="app.js"></script>
</body>
</html>
