<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/crops.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
$currentUser = require_login();

$pdo = db_pdo();
$farms = [];
if ($pdo !== null) {
    try {
        $fs = $pdo->prepare('SELECT * FROM farms WHERE user_id = ? ORDER BY name');
        $fs->execute([$currentUser['id']]);
        $farms = $fs->fetchAll();
    } catch (PDOException $e) {
        $farms = [];
    }
}
$dbWarning = ($pdo === null);
$catalog = crop_catalog();

$statRecords = '—';
if ($pdo !== null) {
    try {
        $statRecords = (string)$pdo->query('SELECT COUNT(*) FROM advisory_records')->fetchColumn();
    } catch (PDOException $e) {
        $statRecords = '—';
    }
}

$values = [
    'farmer_name' => '', 'crop' => 'rice', 'stage' => 'vegetative',
    'soil' => 'loamy', 'season' => 'dry', 'water' => 'medium',
    'problem' => 'none', 'area_ha' => '1',
];
$errors = [];
$result = null;
$savedId = null;
$kaggleRanking = null;
$kaggleValues = ['Nitrogen' => '', 'phosphorus' => '', 'potassium' => '', 'temperature' => '',
                 'humidity' => '', 'ph' => '', 'rainfall' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid form security token. Please reload the page and try again.';
    } else {
        $v = validate_advisory_input($_POST);
        $values = array_merge($values, array_map(
            static fn($x) => is_float($x) ? (string)$x : $x, $v['data']));
        // Optional Kaggle soil-test recommender (independent of the main form).
        $kaggleProvided = false;
        foreach (array_keys($kaggleValues) as $f) {
            $kaggleValues[$f] = trim((string)($_POST[$f] ?? ''));
            if ($kaggleValues[$f] !== '') $kaggleProvided = true;
        }
        if ($kaggleProvided) {
            $kv = validate_kaggle_input($_POST);
            if ($kv['ok']) {
                $kaggleRanking = kaggle_rank_crops($kv['data']);
            } else {
                $errors = array_merge($errors, $kv['errors']);
            }
        }
        if (!$v['ok']) {
            $errors = array_merge($errors, $v['errors']);
        } else {
            $result = build_advisory($v['data']);
            // Persist the request (CREATE) when MySQL is available.
            if ($pdo !== null) {
                try {
                    $stmt = $pdo->prepare('SELECT id FROM crops WHERE code = ?');
                    $stmt->execute([$v['data']['crop']]);
                    $cropId = $stmt->fetchColumn();
                    if ($cropId !== false) {
                        $locProvince = mb_substr(trim((string)($_POST['province'] ?? ($currentUser['province'] ?? ''))), 0, 80);
                        $locCity = mb_substr(trim((string)($_POST['city'] ?? ($currentUser['city'] ?? ''))), 0, 80);
                        $locBarangay = mb_substr(trim((string)($_POST['barangay'] ?? ($currentUser['barangay'] ?? ''))), 0, 80);
                        $farmId = null;
                        $farmRaw = filter_var($_POST['farm_id'] ?? null, FILTER_VALIDATE_INT);
                        if ($farmRaw) {
                            $fv = $pdo->prepare('SELECT id FROM farms WHERE id = ? AND user_id = ?');
                            $fv->execute([$farmRaw, $currentUser['id']]);
                            if ($fv->fetch()) $farmId = $farmRaw;
                        }
                        $storeScore = $kaggleRanking !== null ? $kaggleRanking[0]['score'] : $result['chosen_score'];
                        $storeTop = $kaggleRanking !== null ? ucfirst($kaggleRanking[0]['label']) : $result['ranking'][0]['name'];
                        $ins = $pdo->prepare(
                            'INSERT INTO advisory_records
                             (crop_id, user_id, farm_id, province, city, barangay, farmer_name, growth_stage, soil_type, season,
                              water_availability, problem, area_ha, suitability_score, top_recommendation)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                        $ins->execute([
                            $cropId, $currentUser['id'], $farmId, $locProvince, $locCity, $locBarangay,
                            $v['data']['farmer_name'], $v['data']['stage'],
                            $v['data']['soil'], $v['data']['season'], $v['data']['water'],
                            $v['data']['problem'], $v['data']['area_ha'],
                            $storeScore, $storeTop,
                        ]);
                        $savedId = (int)$pdo->lastInsertId();
                        // In-app reminders (see notifications.php)
                        create_notification($pdo, (int)$currentUser['id'],
                            'Check your ' . $result['crop']['name'],
                            'Follow-up check for your advisory #' . $savedId . ': inspect leaves and growth stage.',
                            (new DateTimeImmutable('+7 days'))->format('Y-m-d'));
                        $expHarvest = expected_harvest_date(new DateTimeImmutable('today'), $v['data']['crop']);
                        if ($expHarvest !== null) {
                            create_notification($pdo, (int)$currentUser['id'],
                                'Harvest approaching: ' . $result['crop']['name'],
                                'Expected harvest around ' . $expHarvest . '. Prepare tools and market plans.',
                                (new DateTimeImmutable($expHarvest))->modify('-7 days')->format('Y-m-d'));
                        }
                    }
                } catch (PDOException $e) {
                    error_log('CropAdvisory insert failed: ' . $e->getMessage());
                    $errors[] = 'Advisory computed, but saving to the database failed. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CropAdvisory — Crop Suitability &amp; Advisory</title>
<link rel="stylesheet" href="app.css">
</head>
<body>
<header>
  <h1><i data-lucide="wheat"></i> CropAdvisory</h1>
  <p><?= h(t('hero_sub')) ?></p>
</header>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">

<section class="stats-grid" aria-label="Project statistics">
  <div class="stat-card"><span class="stat-icon"><i data-lucide="sprout"></i></span><strong>8</strong><small>Core crops with full advisory</small></div>
  <div class="stat-card"><span class="stat-icon"><i data-lucide="layers"></i></span><strong>22</strong><small>Crops ranked for your soil test</small></div>
  <div class="stat-card"><span class="stat-icon"><i data-lucide="chart-column"></i></span><strong>2,200</strong><small>Dataset rows analyzed</small></div>
  <div class="stat-card"><span class="stat-icon"><i data-lucide="save"></i></span><strong><?= h($statRecords) ?></strong><small>Saved advisories in database</small></div>
</section>

<?php if ($dbWarning): ?>
  <div class="notice">Database not connected — showing built-in crop data and results will not be saved.
  Start XAMPP (Apache + MySQL), import <b>database.sql</b>, and copy <b>includes/config.example.php</b> to <b>includes/config.php</b> (see README.md).</div>
<?php endif; ?>

<?php foreach ($errors as $err): ?><div class="error"><?= h($err) ?></div><?php endforeach; ?>
<?php if ($savedId !== null): ?>
  <div class="ok">Saved as advisory record #<?= h($savedId) ?>.
  <a href="detail.php?id=<?= h($savedId) ?>">View record</a> · <a href="records.php">All records</a></div>
<?php endif; ?>

<div class="work-grid"><div class="work-col">
<form id="advisory-form" method="post" action="app.php">
  <?= csrf_field() ?>
  <h2><?= h(t('describe_farm')) ?></h2>
  <div class="grid">
    <div><label for="farmer_name"><?= h(t('farmer_name')) ?></label>
      <input id="farmer_name" name="farmer_name" type="text" maxlength="100" value="<?= h($values['farmer_name']) ?>" placeholder="e.g. Juan Dela Cruz"></div>
    <div><label for="crop"><?= h(t('crop_plan')) ?></label>
      <select id="crop" name="crop">
        <?php foreach ($catalog as $code => $c): ?>
          <option value="<?= h($code) ?>" <?= $values['crop'] === $code ? 'selected' : '' ?>><?= h($c['name']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label for="stage"><?= h(t('growth_stage')) ?></label>
      <select id="stage" name="stage">
        <?php foreach (stage_catalog() as $code => $s): ?>
          <option value="<?= h($code) ?>" <?= $values['stage'] === $code ? 'selected' : '' ?>><?= h($s['label']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label for="soil"><?= h(t('soil_type')) ?></label>
      <select id="soil" name="soil">
        <?php foreach (soil_advice_map() as $code => $label): ?>
          <option value="<?= h($code) ?>" <?= $values['soil'] === $code ? 'selected' : '' ?>><?= h(ucfirst(str_replace('_', ' ', $code))) ?></option>
        <?php endforeach; ?>
      </select><p class="hint" id="soil-hint"></p></div>
    <div><label for="season"><?= h(t('season')) ?></label>
      <select id="season" name="season">
        <option value="wet" <?= $values['season'] === 'wet' ? 'selected' : '' ?>>Wet (tag-ulan, Jun-Nov)</option>
        <option value="dry" <?= $values['season'] === 'dry' ? 'selected' : '' ?>>Dry (tag-araw, Dec-May)</option>
        <option value="transition" <?= $values['season'] === 'transition' ? 'selected' : '' ?>>Transition</option>
      </select><p class="hint" id="season-hint"></p></div>
    <div><label for="water"><?= h(t('water_availability')) ?></label>
      <select id="water" name="water">
        <option value="low" <?= $values['water'] === 'low' ? 'selected' : '' ?>>Low (rain-fed, no irrigation)</option>
        <option value="medium" <?= $values['water'] === 'medium' ? 'selected' : '' ?>>Medium (some irrigation)</option>
        <option value="high" <?= $values['water'] === 'high' ? 'selected' : '' ?>>High (reliable irrigation)</option>
      </select></div>
    <div><label for="problem"><?= h(t('problem')) ?></label>
      <select id="problem" name="problem">
        <?php foreach (['none' => 'None', 'pests' => 'Pest infestation', 'disease' => 'Disease symptoms',
                        'yellowing' => 'Yellowing leaves', 'wilting' => 'Wilting', 'low_yield' => 'Low yield'] as $code => $label): ?>
          <option value="<?= h($code) ?>" <?= $values['problem'] === $code ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label for="area_ha"><?= h(t('farm_area')) ?></label>
      <input id="area_ha" name="area_ha" type="number" step="0.01" min="0.01" max="1000" value="<?= h($values['area_ha']) ?>" required></div>
  </div>
  <h3><i data-lucide="map-pin"></i> <?= h(t('farm_location')) ?> &amp; saved farm (optional)</h3>
  <div class="grid">
    <div><label for="farm_id">Saved farm</label>
      <select id="farm_id" name="farm_id">
        <option value="">— No specific farm —</option>
        <?php foreach ($farms as $f): ?>
          <option value="<?= h($f['id']) ?>" data-soil="<?= h($f['soil_type']) ?>" data-season="<?= h($f['season']) ?>"
            data-water="<?= h($f['water_availability']) ?>" data-area="<?= h($f['area_ha']) ?>"
            data-province="<?= h($f['province']) ?>" data-city="<?= h($f['city']) ?>" data-barangay="<?= h($f['barangay']) ?>">
            <?= h($f['name']) ?><?= $f['city'] !== '' ? ' — ' . h($f['city']) : '' ?></option>
        <?php endforeach; ?>
      </select><p class="hint"><a href="farms.php">Manage your farms</a></p></div>
    <div><label for="province"><?= h(t('province')) ?></label>
      <input id="province" name="province" type="text" maxlength="80" value="<?= h($currentUser['province'] ?? '') ?>" placeholder="e.g. Quezon"></div>
    <div><label for="city"><?= h(t('city')) ?></label>
      <input id="city" name="city" type="text" maxlength="80" value="<?= h($currentUser['city'] ?? '') ?>" placeholder="e.g. Lucena"></div>
    <div><label for="barangay"><?= h(t('barangay')) ?></label>
      <input id="barangay" name="barangay" type="text" maxlength="80" value="<?= h($currentUser['barangay'] ?? '') ?>" placeholder="e.g. Mayao Crossing"></div>
  </div>

  <h3><i data-lucide="flask-conical"></i> Soil-test data — for your crop recommendation (22 crops)</h3>
  <p class="hint">Fill in all 7 soil-test values to get crops ranked for <strong>your soil</strong>. No soil test yet?
  Use <b>Use my city weather</b> for temperature/humidity/rainfall and <b>Fill sample soil-test values</b> as a starting point, then adjust.</p>
  <div class="weather-row">
    <div class="grow"><label for="k-city"><i data-lucide="cloud-sun"></i> Your city (weather auto-fill)</label>
      <input id="k-city" type="text" placeholder="e.g. Lucena, Quezon" value="<?= h($currentUser['city'] ?? '') ?>"></div>
    <button type="button" class="btn-secondary" id="weather-btn"><i data-lucide="cloud-sun"></i> Use my city weather</button>
    <button type="button" class="btn-secondary" id="presets-btn"><i data-lucide="flask-conical"></i> Fill sample soil-test values</button>
  </div>
  <p class="hint" id="weather-note">Weather from Open-Meteo (free, no key). Rainfall = next 7-day forecast total.</p>
  <div class="grid">
    <div><label for="k-Nitrogen">Nitrogen N (kg/ha)</label><input id="k-Nitrogen" name="Nitrogen" type="number" step="any" min="0" value="<?= h($kaggleValues['Nitrogen']) ?>" placeholder="e.g. 90"></div>
    <div><label for="k-phosphorus">Phosphorus P (kg/ha)</label><input id="k-phosphorus" name="phosphorus" type="number" step="any" min="0" value="<?= h($kaggleValues['phosphorus']) ?>" placeholder="e.g. 42"></div>
    <div><label for="k-potassium">Potassium K (kg/ha)</label><input id="k-potassium" name="potassium" type="number" step="any" min="0" value="<?= h($kaggleValues['potassium']) ?>" placeholder="e.g. 43"></div>
    <div><label for="k-temperature">Temperature (°C)</label><input id="k-temperature" name="temperature" type="number" step="any" value="<?= h($kaggleValues['temperature']) ?>" placeholder="e.g. 25"></div>
    <div><label for="k-humidity">Humidity (%)</label><input id="k-humidity" name="humidity" type="number" step="any" min="0" max="100" value="<?= h($kaggleValues['humidity']) ?>" placeholder="e.g. 80"></div>
    <div><label for="k-ph">Soil pH</label><input id="k-ph" name="ph" type="number" step="any" min="0" max="14" value="<?= h($kaggleValues['ph']) ?>" placeholder="e.g. 6.5"></div>
    <div><label for="k-rainfall">Rainfall (mm)</label><input id="k-rainfall" name="rainfall" type="number" step="any" min="0" value="<?= h($kaggleValues['rainfall']) ?>" placeholder="e.g. 200"></div>
  </div>
  <p><button type="submit"><?= h(t('get_button')) ?> <i data-lucide="arrow-right"></i></button></p>
  <p class="hint">How it works: your inputs are validated on the server, your soil-test values rank all
  crops for your soil, fertilizer for your crop/stage/area is calculated, and the request is saved to the database.</p>
</form>
</div><div class="work-col work-results">

<?php if ($kaggleRanking !== null): ?>
  <section class="card">
    <h2><i data-lucide="flask-conical"></i> Soil-test-based recommendation (22 crops)</h2>
    <div class="top-pick"><i data-lucide="trophy"></i> <b>Top recommendation for your soil:</b>
      <?= h(ucfirst($kaggleRanking[0]['label'])) ?> — <?= h($kaggleRanking[0]['score']) ?></div>
    <p class="hint">Matched against per-crop averages from the crop dataset (2,200 rows) using your soil-test
    values (N/P/K, temperature, humidity, pH, rainfall). Score = 100 / (1 + standardized distance).</p>
    <?php foreach ($kaggleRanking as $i => $r): ?>
      <div class="bar-row">
        <span><?= h(ucfirst($r['label'])) ?></span>
        <span class="bar-track"><span class="bar-fill<?= $i === 0 ? ' top' : '' ?>"
          style="display:block;width:<?= h((int)round($r['score'])) ?>%"></span></span>
        <span><?= h($r['score']) ?></span>
      </div>
    <?php endforeach; ?>
    <p class="hint">The detailed advisory below covers the 8 core crops; for other crops use this ranking as a starting point and consult your Municipal Agriculture Office.</p>
  </section>
<?php endif; ?>

<?php if ($result !== null): ?>

  <section class="card">
    <h2>Advisory for <?= h($result['crop']['name']) ?> — <?= h($result['stage_label']) ?></h2>
    <div class="kv">
      <div><b>Scientific name</b><?= h($result['crop']['scientific']) ?></div>
      <div><b>Season</b><?= h($result['crop']['season_text']) ?></div>
      <div><b>Harvest</b><?= h($result['crop']['harvest_days']) ?></div>
      <div><b>Soil pH / Temp</b><?= h($result['crop']['ph']) ?> · <?= h($result['crop']['temperature']) ?></div>
      <div><b>Water</b><?= h($result['crop']['water']) ?></div>
      <div><b>Spacing</b><?= h($result['crop']['spacing']) ?></div>
      <div><b>Fertilizer this stage</b>N <?= h($result['fertilizer']['N']) ?> kg · P₂O₅ <?= h($result['fertilizer']['P']) ?> kg · K₂O <?= h($result['fertilizer']['K']) ?> kg</div>
    </div>
    <p><b>Stage:</b> <?= h($result['stage_advice']) ?></p>
    <p><b>Soil:</b> <?= h($result['soil_advice']) ?></p>
    <p><b>Season:</b> <?= h($result['season_advice']) ?></p>
    <p><b>Problem:</b> <?= h($result['problem_advice']) ?></p>
    <p><b>Pests:</b> <?= h($result['crop']['pests']) ?></p>
    <p><b>Diseases:</b> <?= h($result['crop']['diseases']) ?></p>
    <p><b>Tips:</b> <?= h($result['crop']['tips']) ?></p>
    <p class="hint"><?= h($result['fertilizer_note']) ?></p>
    <p class="no-print"><button type="button" class="btn-secondary" onclick="window.print()"><i data-lucide="printer"></i> Print / save this advisory</button></p>
  </section>
<?php endif; ?>

<?php if ($result === null && $kaggleRanking === null): ?>
  <section class="card empty-result">
    <span class="leaf-icon"><i data-lucide="leaf"></i></span>
    <h2><?= h(t('empty_result_heading')) ?></h2>
    <p>Fill in your farm details and soil-test values on the left, then click <b>“Get advisory &amp; crop ranking”</b> — crops ranked for your soil and your personalized advisory will show up here.</p>
  </section>
<?php endif; ?>
</div></div>

<section class="card" id="how">
  <h2>How CropAdvisory works</h2>
  <div class="steps-grid">
    <div class="step-card"><span class="step-num">1</span><h3><i data-lucide="clipboard-list"></i> Tell us about your farm</h3>
      <p>Soil type, season, water availability, farm area — plus optional soil-test values (N, P, K, pH, rainfall) if you have them.</p></div>
    <div class="step-card"><span class="step-num">2</span><h3><i data-lucide="trophy"></i> Get your crop ranking</h3>
      <p>All crops are scored and ranked from most to least suitable for your exact conditions — no guesswork.</p></div>
    <div class="step-card"><span class="step-num">3</span><h3><i data-lucide="tractor"></i> Plant with a plan</h3>
      <p>Follow the fertilizer, watering, and pest/disease advice for your crop's growth stage. Print it and bring it to the field!</p></div>
  </div>
</section>

<section class="card">
  <h2><i data-lucide="wheat"></i> From our fields</h2>
  <div class="photo-grid">
    <figure><img src="assets/farmer-field.jpg" alt="A Filipino farmer cultivating a lush green rice field" loading="lazy">
      <figcaption>A farmer cultivates a lush green rice field in the Philippines.<br><small>Photo: Darell Dave Rodriguez · Pexels</small></figcaption></figure>
    <figure><img src="assets/farmer-harvest.jpg" alt="A farmer in a conical hat working in a vibrant green rice paddy under sunlight" loading="lazy">
      <figcaption>A farmer in a conical hat works in a vibrant green rice paddy under the sun.<br><small>Photo: Hong Son · Pexels</small></figcaption></figure>
  </div>
</section>

<section class="card">
  <h2>Frequently asked questions</h2>
  <details><summary>Where does the recommendation data come from?</summary>
    <p>Your recommendation matches your soil-test values (N/P/K, temperature, humidity, pH, rainfall) against per-crop averages from a 2,200-row crop dataset (22 crops) in <code>data/</code>. The detailed advisory for the 8 core crops uses general PhilRice/DA-style agronomy guidance.</p></details>
  <details><summary>How accurate is it?</summary>
    <p>On held-out dataset test rows, the nearest-centroid method scored 86.6%. In a comparison experiment (<code>ml_comparison.py</code>), Decision Tree reached 98.9% and Random Forest 99.5% on the same split. Real-world accuracy depends on correct soil-test inputs.</p></details>
  <details><summary>Do I need a soil test to use CropAdvisory?</summary>
    <p>The detailed advisory works from soil type, season, and water availability, but the crop recommendation ranking needs soil-test values. Use weather auto-fill and sample presets as a starting point if you have no soil test yet.</p></details>
  <details><summary>Can this replace advice from our Municipal Agriculturist?</summary>
    <p>No — CropAdvisory is a helpful guide based on general recommendations. For decisions on your actual farm (especially fertilizer rates and pesticide use), always confirm with your Municipal Agriculture Office / DA and follow product labels.</p></details>
</section>

<section class="card">
  <h2>Supported crops — click a card to select it</h2>
  <div class="crop-grid">
    <?php $cropIcons = ['rice' => 'sprout', 'corn' => 'wheat', 'tomato' => 'cherry', 'banana' => 'banana', 'mango' => 'citrus', 'coconut' => 'tree-palm', 'eggplant' => 'bean', 'okra' => 'leafy-green']; ?>
    <?php foreach ($catalog as $code => $c): ?>
      <div class="card crop-card" data-crop="<?= h($code) ?>">
        <span class="crop-icon"><i data-lucide="<?= h($cropIcons[$code] ?? 'leaf') ?>"></i></span>
        <h3><?= h($c['name']) ?></h3>
        <p class="hint"><i><?= h($c['scientific']) ?></i> · <?= h($c['harvest_days']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>
</main>
<footer><strong><i data-lucide="wheat"></i> CROPADVISORY</strong></footer>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js"></script>
</body>
</html>
