<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/crops.php';
$currentUser = require_login();

$features = [
    'Nitrogen' => ['label' => 'Nitrogen N (kg/ha)', 'id' => 'k-Nitrogen', 'placeholder' => 'e.g. 90', 'min' => '0', 'max' => '500'],
    'phosphorus' => ['label' => 'Phosphorus P (kg/ha)', 'id' => 'k-phosphorus', 'placeholder' => 'e.g. 42', 'min' => '0', 'max' => '500'],
    'potassium' => ['label' => 'Potassium K (kg/ha)', 'id' => 'k-potassium', 'placeholder' => 'e.g. 43', 'min' => '0', 'max' => '500'],
    'temperature' => ['label' => 'Temperature (°C)', 'id' => 'k-temperature', 'placeholder' => 'e.g. 25', 'min' => '-10', 'max' => '60'],
    'humidity' => ['label' => 'Humidity (%)', 'id' => 'k-humidity', 'placeholder' => 'e.g. 80', 'min' => '0', 'max' => '100'],
    'ph' => ['label' => 'Soil pH', 'id' => 'k-ph', 'placeholder' => 'e.g. 6.5', 'min' => '0', 'max' => '14'],
    'rainfall' => ['label' => 'Rainfall (mm)', 'id' => 'k-rainfall', 'placeholder' => 'e.g. 200', 'min' => '0', 'max' => '2000'],
];
$values = array_fill_keys(array_keys($features), '');
$errors = [];
$fieldErrors = [];
$ranking = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid form security token. Please reload the page and try again.';
    } else {
        foreach (array_keys($features) as $f) {
            $values[$f] = trim((string)($_POST[$f] ?? ''));
        }
        $kv = validate_kaggle_input($_POST);
        if ($kv['ok']) {
            $ranking = kaggle_rank_crops($kv['data']);
        } else {
            $errors = $kv['errors'];
            $fieldErrors = $kv['field_errors'];
        }
    }
}
$errAttr = static function (string $key) use ($fieldErrors): string {
    return empty($fieldErrors[$key]) ? '' : ' aria-invalid="true" aria-describedby="err-' . $key . '"';
};
$errMsg = static function (string $key) use ($fieldErrors): string {
    if (empty($fieldErrors[$key])) return '';
    return '<p class="field-error" id="err-' . h($key) . '">' . h(implode(' ', $fieldErrors[$key])) . '</p>';
};
$cityDefault = (string)($currentUser['city'] ?? '');
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Soil Test Match — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=13">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Soil test match</h1>
  <p class="hint">Enter your 7 soil-test values — or fill temperature, humidity and rainfall from your city's weather — to see which of 22 crops fit your conditions best.</p>
</div>

<?php foreach ($errors as $e): ?><div class="error" role="alert"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" action="soiltest.php" class="card form-card">
  <?= csrf_field() ?>
  <div class="panel" style="border-top:0;padding:0">
    <h2 class="mt-0">Soil test &amp; weather</h2>
    <p class="hint mt-0">No soil test yet? Use your city weather for temperature, humidity and rainfall, and fill sample values for the rest.</p>
    <div class="weather-row">
      <div class="grow"><label for="k-city">Your city (for weather auto-fill)</label>
        <input id="k-city" type="text" placeholder="e.g. Lucena, Quezon" value="<?= h($cityDefault) ?>"></div>
      <button type="button" class="btn-secondary btn-sm" id="weather-btn"><i data-lucide="cloud-sun" aria-hidden="true"></i> Use city weather</button>
      <button type="button" class="btn-secondary btn-sm" id="presets-btn"><i data-lucide="flask-conical" aria-hidden="true"></i> Fill sample values</button>
    </div>
    <p class="hint" id="weather-note" aria-live="polite">Weather from Open-Meteo (free, no key). Rainfall = next 7-day forecast total.</p>
    <div class="weather-picks" id="weather-picks" hidden></div>
    <div class="grid mt-12">
      <?php foreach ($features as $name => $f): ?>
        <div><label for="<?= h($f['id']) ?>"><?= h($f['label']) ?></label>
          <input id="<?= h($f['id']) ?>" name="<?= h($name) ?>" type="number" step="any" min="<?= h($f['min']) ?>" max="<?= h($f['max']) ?>" inputmode="decimal" value="<?= h($values[$name]) ?>" placeholder="<?= h($f['placeholder']) ?>"<?= $errAttr($name) ?>><?= $errMsg($name) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="form-actions">
    <button type="submit" class="btn-block btn-lg"><i data-lucide="flask-conical" aria-hidden="true"></i> Rank 22 crops</button>
  </div>
</form>

<?php if ($ranking !== null): ?>
  <section class="card">
    <h2><i data-lucide="flask-conical" aria-hidden="true"></i> Soil-test match — 22 crops</h2>
    <div class="top-pick"><i data-lucide="trophy" aria-hidden="true"></i> <span><b>Top match for your soil:</b> <?= h(ucfirst($ranking[0]['label'])) ?> — <?= h($ranking[0]['score']) ?></span></div>
    <p class="hint mb-10">Matched against per-crop averages from the 2,200-row crop dataset using N/P/K, temperature, humidity, pH and rainfall. Score = 100 / (1 + standardized distance).</p>
    <?php foreach ($ranking as $i => $r): ?>
      <div class="bar-row">
        <span><?= h(ucfirst($r['label'])) ?></span>
        <span class="bar-track"><span class="bar-fill<?= $i === 0 ? ' top' : '' ?>" style="display:block;width:<?= h((string)(int)round($r['score'])) ?>%"></span></span>
        <span><?= h($r['score']) ?></span>
      </div>
    <?php endforeach; ?>
    <p class="hint">For these 22 crops this is a starting point only — confirm before planting with your Municipal Agriculture Office. The 8 crops with full fertilizer and stage advice are in <a href="library.php">the field guide</a>.</p>
  </section>
<?php else: ?>
  <section class="card empty-result">
    <span class="empty-icon"><i data-lucide="flask-conical" aria-hidden="true"></i></span>
    <h2>Your 22-crop match will appear here</h2>
    <p>Fill in the 7 values above and click <b>Rank 22 crops</b>. The closest match to your soil and weather is listed first.</p>
  </section>
<?php endif; ?>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=13"></script>
</body>
</html>
