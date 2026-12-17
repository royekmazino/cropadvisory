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

$values = [
    'farmer_name' => '', 'crop' => 'rice', 'stage' => 'vegetative',
    'soil' => 'loamy', 'season' => 'dry', 'water' => 'medium',
    'problem' => 'none', 'area_ha' => '1',
];
$location = [
    'province' => $currentUser['province'] ?? '',
    'city' => $currentUser['city'] ?? '',
    'barangay' => $currentUser['barangay'] ?? '',
];
$errors = [];
$fieldErrors = [];
$result = null;
$savedId = null;
$kaggleRanking = null;
$kaggleValues = ['Nitrogen' => '', 'phosphorus' => '', 'potassium' => '', 'temperature' => '',
                 'humidity' => '', 'ph' => '', 'rainfall' => ''];
$selectedFarm = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid form security token. Please reload the page and try again.';
    } else {
        $v = validate_advisory_input($_POST);
        $values = array_merge($values, array_map(
            static fn($x) => is_float($x) ? (string)$x : $x, $v['data']));
        $fieldErrors = $v['field_errors'];
        $errors = array_merge($errors, $v['errors']);

        foreach (['province', 'city', 'barangay'] as $lf) {
            $location[$lf] = mb_substr(trim((string)($_POST[$lf] ?? $location[$lf])), 0, 80);
        }
        $selectedFarm = (string)($_POST['farm_id'] ?? '');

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
                $fieldErrors = array_merge($fieldErrors, $kv['field_errors']);
            }
        }

        if ($v['ok']) {
            $result = build_advisory($v['data']);
            // Persist the request (CREATE) when MySQL is available, then PRG.
            if ($errors === [] && $pdo !== null) {
                try {
                    $stmt = $pdo->prepare('SELECT id FROM crops WHERE code = ?');
                    $stmt->execute([$v['data']['crop']]);
                    $cropId = $stmt->fetchColumn();
                    if ($cropId === false) {
                        $errors[] = 'Selected crop is not set up in the database.';
                    } else {
                        $farmId = null;
                        $farmRaw = filter_var($_POST['farm_id'] ?? null, FILTER_VALIDATE_INT);
                        if ($farmRaw) {
                            $fv = $pdo->prepare('SELECT id FROM farms WHERE id = ? AND user_id = ?');
                            $fv->execute([$farmRaw, $currentUser['id']]);
                            if ($fv->fetch()) $farmId = $farmRaw;
                        }
                        $savedId = db_insert_id($pdo,
                            'INSERT INTO advisory_records
                             (crop_id, user_id, farm_id, province, city, barangay, farmer_name, growth_stage, soil_type, season,
                              water_availability, problem, area_ha, suitability_score, top_recommendation)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                            [
                                $cropId, $currentUser['id'], $farmId,
                                $location['province'], $location['city'], $location['barangay'],
                                $v['data']['farmer_name'], $v['data']['stage'],
                                $v['data']['soil'], $v['data']['season'], $v['data']['water'],
                                $v['data']['problem'], $v['data']['area_ha'],
                                $result['chosen_score'], $result['ranking'][0]['name'],
                            ]);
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
                        if ($kaggleRanking !== null) {
                            $_SESSION['kaggle_by_record'][$savedId] = $kaggleRanking;
                        }
                        set_flash('ok', 'Saved as advisory record #' . $savedId . '.');
                        header('Location: app.php?record=' . $savedId . '#results');
                        exit;
                    }
                } catch (PDOException $e) {
                    error_log('CropAdvisory insert failed: ' . $e->getMessage());
                    $errors[] = 'Advisory computed, but saving to the database failed. Please try again.';
                }
            }
        }
    }
} elseif (isset($_GET['record'])) {
    $rid = filter_var($_GET['record'], FILTER_VALIDATE_INT);
    if (!$rid || $pdo === null) {
        $errors[] = 'Record not found.';
    } else {
        try {
            $rs = $pdo->prepare(
                'SELECT a.*, c.code AS crop_code, c.name AS crop_name
                 FROM advisory_records a JOIN crops c ON c.id = a.crop_id
                 WHERE a.id = ? AND a.user_id = ?');
            $rs->execute([$rid, $currentUser['id']]);
            $row = $rs->fetch();
            if (!$row) {
                $errors[] = 'Record not found. It may have been deleted or belongs to another account.';
            } else {
                $savedId = (int)$row['id'];
                $values = [
                    'farmer_name' => $row['farmer_name'], 'crop' => $row['crop_code'],
                    'stage' => $row['growth_stage'], 'soil' => $row['soil_type'],
                    'season' => $row['season'], 'water' => $row['water_availability'],
                    'problem' => $row['problem'],
                    'area_ha' => rtrim(rtrim(number_format((float)$row['area_ha'], 2, '.', ''), '0'), '.'),
                ];
                $location = [
                    'province' => $row['province'] ?? '', 'city' => $row['city'] ?? '',
                    'barangay' => $row['barangay'] ?? '',
                ];
                $result = build_advisory([
                    'farmer_name' => $row['farmer_name'], 'crop' => $row['crop_code'],
                    'stage' => $row['growth_stage'], 'soil' => $row['soil_type'],
                    'season' => $row['season'], 'water' => $row['water_availability'],
                    'problem' => $row['problem'], 'area_ha' => (float)$row['area_ha'],
                ]);
                if (!empty($_SESSION['kaggle_by_record'][$savedId])) {
                    $kaggleRanking = $_SESSION['kaggle_by_record'][$savedId];
                    unset($_SESSION['kaggle_by_record'][$savedId]);
                }
            }
        } catch (PDOException $e) {
            error_log('CropAdvisory record load failed: ' . $e->getMessage());
            $errors[] = 'Could not load the saved record.';
        }
    }
}
$flashes = pull_flashes();

$fieldIds = [
    'Nitrogen' => 'k-Nitrogen', 'phosphorus' => 'k-phosphorus', 'potassium' => 'k-potassium',
    'temperature' => 'k-temperature', 'humidity' => 'k-humidity', 'ph' => 'k-ph', 'rainfall' => 'k-rainfall',
];
$fieldLabels = [
    'farmer_name' => 'Farmer name', 'crop' => 'Crop', 'stage' => 'Growth stage', 'soil' => 'Soil type',
    'season' => 'Season', 'water' => 'Water availability', 'problem' => 'Current problem', 'area_ha' => 'Farm area',
    'Nitrogen' => 'Nitrogen', 'phosphorus' => 'Phosphorus', 'potassium' => 'Potassium',
    'temperature' => 'Temperature', 'humidity' => 'Humidity', 'ph' => 'Soil pH', 'rainfall' => 'Rainfall',
];
$errAttr = static function (string $key) use ($fieldErrors): string {
    return empty($fieldErrors[$key]) ? '' : ' aria-invalid="true" aria-describedby="err-' . $key . '"';
};
$errMsg = static function (string $key) use ($fieldErrors): string {
    if (empty($fieldErrors[$key])) return '';
    return '<p class="field-error" id="err-' . h($key) . '">' . h(implode(' ', $fieldErrors[$key])) . '</p>';
};
$soilTestOpen = false;
foreach (array_keys($fieldIds) as $kf) {
    if (!empty($fieldErrors[$kf])) { $soilTestOpen = true; break; }
}
$areaText = $result !== null
    ? rtrim(rtrim(number_format((float)($result['input']['area_ha'] ?? 1), 2, '.', ''), '0'), '.')
    : '';
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Get an advisory — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=10">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap app-wrap">
  <div class="page-head">
    <h1>Get an advisory</h1>
    <p class="hint">Tell us about your farm and we will rank the best crops and compute the fertilizer for your stage and area.</p>
  </div>

  <?php if ($dbWarning): ?>
    <div class="notice">Database not connected — showing built-in crop data and results will not be saved. Start XAMPP (Apache + MySQL), import <b>database.sql</b>, and copy <b>includes/config.example.php</b> to <b>includes/config.php</b> (see README.md).</div>
  <?php endif; ?>

  <?php foreach ($flashes as $f): ?>
    <div class="<?= $f['type'] === 'error' ? 'error' : 'ok' ?>" role="status"><?= h($f['message']) ?></div>
  <?php endforeach; ?>

  <?php if ($errors !== []): ?>
    <div class="error-summary" id="error-summary" role="alert" tabindex="-1">
      <h2>There is a problem</h2>
      <ul>
        <?php foreach ($errors as $err): ?><li><?= h($err) ?></li><?php endforeach; ?>
      </ul>
      <?php if ($fieldErrors !== []): ?>
        <p class="error-links">Go to:
          <?php $first = true; foreach ($fieldErrors as $field => $msgs): ?>
            <?php if (!$first): ?> · <?php endif; ?><a href="#<?= h($fieldIds[$field] ?? $field) ?>"><?= h($fieldLabels[$field] ?? $field) ?></a>
          <?php $first = false; endforeach; ?>
        </p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="work-grid<?= $result !== null ? ' has-result' : '' ?>">
    <div class="work-col">
      <form id="advisory-form" method="post" action="app.php" class="card form-card">
        <?= csrf_field() ?>

        <section class="form-section">
          <h2>Crop &amp; farm</h2>
          <div class="grid">
            <div>
              <label for="farmer_name"><?= h(t('farmer_name')) ?></label>
              <input id="farmer_name" name="farmer_name" type="text" maxlength="100" value="<?= h($values['farmer_name']) ?>" placeholder="e.g. Juan Dela Cruz" autocomplete="name"<?= $errAttr('farmer_name') ?>>
              <?= $errMsg('farmer_name') ?>
            </div>
            <div>
              <label for="crop"><?= h(t('crop_plan')) ?></label>
              <select id="crop" name="crop"<?= $errAttr('crop') ?>>
                <?php foreach ($catalog as $code => $c): ?>
                  <option value="<?= h($code) ?>" <?= $values['crop'] === $code ? 'selected' : '' ?>><?= h($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <?= $errMsg('crop') ?>
            </div>
            <div>
              <label for="stage"><?= h(t('growth_stage')) ?></label>
              <select id="stage" name="stage"<?= $errAttr('stage') ?>>
                <?php $stageShort = ['seedling' => 'Seedling', 'vegetative' => 'Vegetative', 'flowering' => 'Flowering', 'fruiting' => 'Fruiting']; ?>
                <?php foreach (stage_catalog() as $code => $s): ?>
                  <option value="<?= h($code) ?>" <?= $values['stage'] === $code ? 'selected' : '' ?>><?= h($stageShort[$code] ?? $s['label']) ?></option>
                <?php endforeach; ?>
              </select>
              <?= $errMsg('stage') ?>
            </div>
            <div>
              <label for="area_ha"><?= h(t('farm_area')) ?></label>
              <input id="area_ha" name="area_ha" type="number" step="0.01" min="0.01" max="1000" inputmode="decimal" value="<?= h($values['area_ha']) ?>" required<?= $errAttr('area_ha') ?>>
              <?= $errMsg('area_ha') ?>
            </div>
            <div>
              <label for="soil"><?= h(t('soil_type')) ?></label>
              <select id="soil" name="soil"<?= $errAttr('soil') ?>>
                <?php foreach (soil_advice_map() as $code => $label): ?>
                  <option value="<?= h($code) ?>" <?= $values['soil'] === $code ? 'selected' : '' ?>><?= h(enum_label('soil', $code)) ?></option>
                <?php endforeach; ?>
              </select>
              <p class="hint" id="soil-hint"></p>
              <?= $errMsg('soil') ?>
            </div>
            <div>
              <label for="season"><?= h(t('season')) ?></label>
              <select id="season" name="season"<?= $errAttr('season') ?>>
                <option value="wet" <?= $values['season'] === 'wet' ? 'selected' : '' ?>>Wet (Jun-Nov)</option>
                <option value="dry" <?= $values['season'] === 'dry' ? 'selected' : '' ?>>Dry (Dec-May)</option>
                <option value="transition" <?= $values['season'] === 'transition' ? 'selected' : '' ?>>Transition</option>
              </select>
              <p class="hint" id="season-hint"></p>
              <?= $errMsg('season') ?>
            </div>
            <div>
              <label for="water"><?= h(t('water_availability')) ?></label>
              <select id="water" name="water"<?= $errAttr('water') ?>>
                <option value="low" <?= $values['water'] === 'low' ? 'selected' : '' ?>>Low (rain-fed)</option>
                <option value="medium" <?= $values['water'] === 'medium' ? 'selected' : '' ?>>Medium (some)</option>
                <option value="high" <?= $values['water'] === 'high' ? 'selected' : '' ?>>High (reliable)</option>
              </select>
              <?= $errMsg('water') ?>
            </div>
            <div>
              <label for="problem"><?= h(t('problem')) ?></label>
              <select id="problem" name="problem"<?= $errAttr('problem') ?>>
                <?php foreach (['none', 'pests', 'disease', 'yellowing', 'wilting', 'low_yield'] as $code): ?>
                  <option value="<?= h($code) ?>" <?= $values['problem'] === $code ? 'selected' : '' ?>><?= h(enum_label('problem', $code)) ?></option>
                <?php endforeach; ?>
              </select>
              <?= $errMsg('problem') ?>
            </div>
          </div>
          <div class="field-block">
            <label for="farm_id">Saved farm (optional)</label>
            <select id="farm_id" name="farm_id">
              <option value="">— No specific farm —</option>
              <?php foreach ($farms as $f): ?>
                <option value="<?= h($f['id']) ?>" <?= $selectedFarm === (string)$f['id'] ? 'selected' : '' ?>
                  data-soil="<?= h($f['soil_type']) ?>" data-season="<?= h($f['season']) ?>"
                  data-water="<?= h($f['water_availability']) ?>" data-area="<?= h($f['area_ha']) ?>"
                  data-province="<?= h($f['province']) ?>" data-city="<?= h($f['city']) ?>" data-barangay="<?= h($f['barangay']) ?>">
                  <?= h($f['name']) ?><?= $f['city'] !== '' ? ' — ' . h($f['city']) : '' ?></option>
              <?php endforeach; ?>
            </select>
            <p class="hint"><a href="farms.php">Manage your farms</a> — choosing a farm fills soil, season, water, area and location.</p>
          </div>
        </section>

        <details class="panel">
          <summary><i data-lucide="map-pin" aria-hidden="true"></i> Farm location <span class="opt">Optional</span><i data-lucide="chevron-down" class="chev" aria-hidden="true"></i></summary>
          <div class="panel-body">
            <div class="grid">
              <div><label for="province"><?= h(t('province')) ?></label>
                <input id="province" name="province" type="text" maxlength="80" value="<?= h($location['province']) ?>" placeholder="e.g. Quezon"></div>
              <div><label for="city"><?= h(t('city')) ?></label>
                <input id="city" name="city" type="text" maxlength="80" value="<?= h($location['city']) ?>" placeholder="e.g. Lucena"></div>
              <div><label for="barangay"><?= h(t('barangay')) ?></label>
                <input id="barangay" name="barangay" type="text" maxlength="80" value="<?= h($location['barangay']) ?>" placeholder="e.g. Mayao Crossing"></div>
            </div>
          </div>
        </details>

        <details class="panel"<?= $soilTestOpen ? ' open' : '' ?>>
          <summary><i data-lucide="flask-conical" aria-hidden="true"></i> Soil-test data <span class="opt">Optional · ranks 22 crops</span><i data-lucide="chevron-down" class="chev" aria-hidden="true"></i></summary>
          <div class="panel-body">
            <p class="hint mt-0">Fill in all 7 values to rank 22 crops for your soil. No soil test yet? Use your city weather for temperature, humidity and rainfall, and fill sample values for the rest.</p>
            <div class="weather-row">
              <div class="grow"><label for="k-city">Your city (for weather auto-fill)</label>
                <input id="k-city" type="text" placeholder="e.g. Lucena, Quezon" value="<?= h($location['city'] ?: ($currentUser['city'] ?? '')) ?>"></div>
              <button type="button" class="btn-secondary btn-sm" id="weather-btn"><i data-lucide="cloud-sun" aria-hidden="true"></i> Use city weather</button>
              <button type="button" class="btn-secondary btn-sm" id="presets-btn"><i data-lucide="flask-conical" aria-hidden="true"></i> Fill sample values</button>
            </div>
            <p class="hint" id="weather-note" aria-live="polite">Weather from Open-Meteo (free, no key). Rainfall = next 7-day forecast total.</p>
            <div class="weather-picks" id="weather-picks" hidden></div>
            <div class="grid mt-12">
              <div><label for="k-Nitrogen">Nitrogen N (kg/ha)</label><input id="k-Nitrogen" name="Nitrogen" type="number" step="any" min="0" max="500" inputmode="decimal" value="<?= h($kaggleValues['Nitrogen']) ?>" placeholder="e.g. 90"<?= $errAttr('Nitrogen') ?>><?= $errMsg('Nitrogen') ?></div>
              <div><label for="k-phosphorus">Phosphorus P (kg/ha)</label><input id="k-phosphorus" name="phosphorus" type="number" step="any" min="0" max="500" inputmode="decimal" value="<?= h($kaggleValues['phosphorus']) ?>" placeholder="e.g. 42"<?= $errAttr('phosphorus') ?>><?= $errMsg('phosphorus') ?></div>
              <div><label for="k-potassium">Potassium K (kg/ha)</label><input id="k-potassium" name="potassium" type="number" step="any" min="0" max="500" inputmode="decimal" value="<?= h($kaggleValues['potassium']) ?>" placeholder="e.g. 43"<?= $errAttr('potassium') ?>><?= $errMsg('potassium') ?></div>
              <div><label for="k-temperature">Temperature (°C)</label><input id="k-temperature" name="temperature" type="number" step="any" min="-10" max="60" inputmode="decimal" value="<?= h($kaggleValues['temperature']) ?>" placeholder="e.g. 25"<?= $errAttr('temperature') ?>><?= $errMsg('temperature') ?></div>
              <div><label for="k-humidity">Humidity (%)</label><input id="k-humidity" name="humidity" type="number" step="any" min="0" max="100" inputmode="decimal" value="<?= h($kaggleValues['humidity']) ?>" placeholder="e.g. 80"<?= $errAttr('humidity') ?>><?= $errMsg('humidity') ?></div>
              <div><label for="k-ph">Soil pH</label><input id="k-ph" name="ph" type="number" step="any" min="0" max="14" inputmode="decimal" value="<?= h($kaggleValues['ph']) ?>" placeholder="e.g. 6.5"<?= $errAttr('ph') ?>><?= $errMsg('ph') ?></div>
              <div><label for="k-rainfall">Rainfall (mm)</label><input id="k-rainfall" name="rainfall" type="number" step="any" min="0" max="2000" inputmode="decimal" value="<?= h($kaggleValues['rainfall']) ?>" placeholder="e.g. 200"<?= $errAttr('rainfall') ?>><?= $errMsg('rainfall') ?></div>
            </div>
          </div>
        </details>

        <div class="form-actions">
          <button type="submit" class="btn-block btn-lg">Get my advisory <i data-lucide="arrow-right" aria-hidden="true"></i></button>
        </div>
      </form>
    </div>

    <div class="work-col work-results">
      <?php if ($kaggleRanking !== null): ?>
        <section class="card kaggle-card">
          <h2><i data-lucide="flask-conical" aria-hidden="true"></i> Soil-test match — 22 crops</h2>
          <div class="top-pick"><i data-lucide="trophy" aria-hidden="true"></i> <span><b>Top match for your soil:</b> <?= h(ucfirst($kaggleRanking[0]['label'])) ?> — <?= h($kaggleRanking[0]['score']) ?></span></div>
          <p class="hint mb-10">Matched against per-crop averages from the 2,200-row crop dataset using N/P/K, temperature, humidity, pH and rainfall. Score = 100 / (1 + standardized distance).</p>
          <?php foreach ($kaggleRanking as $i => $r): ?>
            <div class="bar-row">
              <span><?= h(ucfirst($r['label'])) ?></span>
              <span class="bar-track"><span class="bar-fill<?= $i === 0 ? ' top' : '' ?>" style="display:block;width:<?= h((string)(int)round($r['score'])) ?>%"></span></span>
              <span><?= h($r['score']) ?></span>
            </div>
          <?php endforeach; ?>
          <p class="hint">Detailed advice below covers the 8 core crops; for others use this ranking as a starting point and consult your Municipal Agriculture Office.</p>
        </section>
      <?php endif; ?>

      <?php if ($result !== null): ?>
        <section class="card result-card" id="results" tabindex="-1" aria-labelledby="results-title">
          <div class="result-head">
            <div>
              <h2 id="results-title">Advisory for <?= h($result['crop']['name']) ?></h2>
              <p class="meta"><?= h($result['stage_label']) ?> · <?= h($areaText) ?> ha<?= $result['input']['farmer_name'] !== '' ? ' · ' . h($result['input']['farmer_name']) : '' ?></p>
            </div>
            <div class="score-badge" aria-label="Suitability score <?= h($result['chosen_score']) ?> out of 100, <?= h($result['chosen_rating']) ?>">
              <strong><?= h($result['chosen_score']) ?></strong>
              <span><?= h($result['chosen_rating']) ?></span>
            </div>
          </div>
          <div class="result-body">
            <div class="kpi-row" aria-label="Fertilizer needed for this stage and area">
              <div class="kpi"><span>Nitrogen (N)</span><strong><?= h($result['fertilizer']['N']) ?> kg</strong></div>
              <div class="kpi"><span>Phosphorus (P₂O₅)</span><strong><?= h($result['fertilizer']['P']) ?> kg</strong></div>
              <div class="kpi"><span>Potassium (K₂O)</span><strong><?= h($result['fertilizer']['K']) ?> kg</strong></div>
            </div>

            <h3>Crop ranking for your conditions</h3>
            <div class="rank-list">
              <?php foreach ($result['ranking'] as $i => $r): ?>
                <div class="rank-row<?= $r['code'] === $result['crop_code'] ? ' is-chosen' : '' ?>">
                  <span class="rank-name"><?= h($r['name']) ?><?= $r['code'] === $result['crop_code'] ? ' <small>(chosen)</small>' : '' ?></span>
                  <span class="rank-track" aria-hidden="true"><span class="rank-fill<?= $i === 0 ? ' top' : '' ?>" style="width:<?= h((string)$r['score']) ?>%"></span></span>
                  <span class="rank-score"><?= h($r['score']) ?></span>
                  <span class="rank-rating"><?= h($r['rating']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>

            <details class="advice-block" open>
              <summary>Fertilizer advice</summary>
              <p><?= h($result['fertilizer_note']) ?></p>
            </details>
            <details class="advice-block" open>
              <summary>Stage — <?= h($result['stage_label']) ?></summary>
              <p><?= h($result['stage_advice']) ?></p>
            </details>
            <details class="advice-block" open>
              <summary>Soil — <?= h(enum_label('soil', $result['input']['soil'])) ?></summary>
              <p><?= h($result['soil_advice']) ?></p>
            </details>
            <details class="advice-block" open>
              <summary>Season — <?= h(enum_label('season', $result['input']['season'])) ?></summary>
              <p><?= h($result['season_advice']) ?></p>
            </details>
            <details class="advice-block" open>
              <summary>Problem — <?= h(enum_label('problem', $result['input']['problem'])) ?></summary>
              <p><?= h($result['problem_advice']) ?></p>
            </details>
            <details class="advice-block" open>
              <summary>Pests, diseases and tips</summary>
              <p><b>Pests:</b> <?= h($result['crop']['pests']) ?></p>
              <p><b>Diseases:</b> <?= h($result['crop']['diseases']) ?></p>
              <p><b>Tips:</b> <?= h($result['crop']['tips']) ?></p>
            </details>

            <div class="result-actions no-print">
              <button type="button" class="btn-secondary" onclick="window.print()"><i data-lucide="printer" aria-hidden="true"></i> Print / save this advisory</button>
              <?php if ($savedId !== null): ?>
                <a class="btn btn-secondary" href="detail.php?id=<?= h($savedId) ?>">View saved record</a>
              <?php endif; ?>
              <a class="btn btn-secondary" href="app.php">New advisory</a>
            </div>
          </div>
        </section>
      <?php elseif ($kaggleRanking === null): ?>
        <section class="card empty-result">
          <span class="empty-icon"><i data-lucide="leaf" aria-hidden="true"></i></span>
          <h2><?= h(t('empty_result_heading')) ?></h2>
          <p>Fill in <b>Crop &amp; farm</b> and click <b>Get my advisory</b>. Your crop ranking and fertilizer plan will show up on this side.</p>
        </section>
      <?php endif; ?>
    </div>
  </div>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=10"></script>
</body>
</html>
