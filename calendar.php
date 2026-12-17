<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/crops.php';
$currentUser = require_login();

// Indicative Philippine planting months per crop (general guidance).
$PLANTING = [
    'rice'     => [6, 7, 8, 9, 10, 11],
    'corn'     => [11, 12, 1, 2, 6, 7],
    'tomato'   => [10, 11, 12, 1],
    'banana'   => [6, 7, 8],
    'mango'    => [11, 12, 1],
    'coconut'  => [6, 7, 8],
    'eggplant' => [11, 12, 1, 2],
    'okra'     => [2, 3, 4, 5, 8, 9, 10],
];
$MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$nowMonth = (int)date('n');
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Planting Calendar — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=12">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Planting calendar</h1>
  <p class="hint">Indicative planting months for the core crops in the Philippines.</p>
</div>
<section class="card">
  <h2>When to plant</h2>
  <p class="hint mb-10">Adjust to your local rain onset and your Municipal Agriculture Office calendar. Mango months mark the flower-induction period (harvest usually Apr–Jun).</p>
  <div class="legend">
    <span><i class="lg-on"></i> Best planting month</span>
    <span><i class="lg-now"></i> Current month</span>
  </div>
  <div class="table-scroll"><table class="cal-table">
    <thead><tr><th>Crop</th><?php foreach ($MONTHS as $i => $m): ?><th<?= ($i + 1) === $nowMonth ? ' class="now"' : '' ?>><?= h($m) ?></th><?php endforeach; ?><th>Harvest</th></tr></thead>
    <tbody>
    <?php foreach ($PLANTING as $code => $months): $c = crop_catalog()[$code]; ?>
      <tr>
        <td><strong><?= h($c['name']) ?></strong></td>
        <?php for ($m = 1; $m <= 12; $m++): $on = in_array($m, $months, true); ?>
          <td class="<?= $on ? 'on' : 'off' ?><?= $m === $nowMonth ? ' now' : '' ?>"><?php if ($on): ?><span aria-hidden="true">✓</span><span class="sr-only">best planting month</span><?php else: ?><span aria-hidden="true">·</span><span class="sr-only">not a main planting month</span><?php endif; ?></td>
        <?php endfor; ?>
        <td class="harvest"><?= h($c['harvest_days']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="hint">Tip: log your actual planting in the <a href="tracker.php">Growth Tracker</a> to get a computed expected harvest date and reminders.</p>
</section>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=12"></script>
</body>
</html>
