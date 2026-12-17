<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/crops.php';
$currentUser = require_login();
$pdo = db_pdo();
$errors = []; $notice = ''; $result = null;

$SYMPTOMS = [
    'yellowing' => 'Yellowing leaves',
    'spots' => 'Dark/leaf spots',
    'mold' => 'White/powdery mold',
    'holes' => 'Holes / chewed leaves',
    'wilting' => 'Wilting',
    'stunted' => 'Stunted growth',
];

function diagnose_suggestion(string $cropCode, array $symptoms, string $colorStats): string {
    $crop = crop_catalog()[$cropCode];
    $advice = [
        'yellowing' => 'Yellowing most often points to nitrogen deficiency or overwatering/root damage. Check soil moisture first; if dry and older leaves yellow first, side-dress nitrogen.',
        'spots' => 'Spots suggest leaf-spot/blight diseases favored by wet leaves. Remove badly infected leaves, avoid overhead watering, improve airflow.',
        'mold' => 'Powdery/white coating suggests fungal disease (e.g. powdery mildew). Remove affected parts, space plants, and consider a registered fungicide per label if it spreads.',
        'holes' => 'Holes/chewed leaves indicate insect feeding. Inspect leaf undersides, handpick, use sticky traps/neem; spray only as a last resort per label.',
        'wilting' => 'Wilting can mean bacterial wilt or root problems, especially if soil is moist. Remove wilted plants with roots, disinfect tools, avoid working wet soil.',
        'stunted' => 'Stunting often links to nutrient deficiency, virus, or nematodes. Check overall vigor/spacing and consider soil testing; no cure for virus-infected plants — remove them.',
    ];
    $parts = ['For ' . $crop['name'] . ', likely issues to rule out: diseases — ' . $crop['diseases'] . '; pests — ' . $crop['pests'] . '.'];
    foreach ($symptoms as $s) {
        if (isset($advice[$s])) $parts[] = $advice[$s];
    }
    if ($colorStats !== '') $parts[] = 'Photo color analysis: ' . $colorStats . '.';
    $parts[] = 'This is a symptom-based suggestion from the photo you provided — not a laboratory diagnosis. For confirmation, bring a sample/photo to your Municipal Agriculture Office or use Consultation.';
    return implode(' ', $parts);
}

function analyze_photo_colors(string $path): string {
    if (!extension_loaded('gd')) return '';
    $raw = @file_get_contents($path);
    if ($raw === false) return '';
    $img = @imagecreatefromstring($raw);
    if ($img === false) return '';
    $w = imagesx($img); $h = imagesy($img);
    if ($w === 0 || $h === 0) return '';
    $small = imagecreatetruecolor(40, 40);
    imagecopyresampled($small, $img, 0, 0, 0, 0, 40, 40, $w, $h);
    $rSum = $gSum = $bSum = $yellow = $brown = 0; $n = 0;
    for ($x = 0; $x < 40; $x++) {
        for ($y = 0; $y < 40; $y++) {
            $c = imagecolorat($small, $x, $y);
            $r = ($c >> 16) & 0xFF; $g = ($c >> 8) & 0xFF; $b = $c & 0xFF;
            $rSum += $r; $gSum += $g; $bSum += $b; $n++;
            if ($r > 140 && $g > 140 && $b < 110) $yellow++;
            if ($r > 70 && $r < 190 && $g > 45 && $g < 130 && $b < 100) $brown++;
        }
    }
    if ($n === 0) return '';
    return sprintf('average RGB (%d, %d, %d); yellowish pixels ~%d%%; brown/dry pixels ~%d%%',
        round($rSum / $n), round($gSum / $n), round($bSum / $n), round($yellow * 100 / $n), round($brown * 100 / $n));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid form security token. Please reload and try again.';
    } else {
        $crop = (string)($_POST['crop_code'] ?? '');
        $symptoms = array_values(array_intersect((array)($_POST['symptoms'] ?? []), array_keys($SYMPTOMS)));
        $description = mb_substr(trim((string)($_POST['description'] ?? '')), 0, 500);
        if (!isset(crop_catalog()[$crop])) $errors[] = 'Invalid crop.';
        if ($symptoms === []) $errors[] = 'Select at least one symptom you can see.';

        $photoRel = ''; $colorStats = ''; $photoTmp = ''; $photoMime = ''; $photoExt = ''; $photoBytes = null;
        if (isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['photo'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Photo upload failed (error code ' . (int)$file['error'] . ').';
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $errors[] = 'Photo must be 5 MB or smaller.';
            } else {
                $info = @getimagesize($file['tmp_name']);
                $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if ($info === false || !isset($mimeMap[$info['mime']])) {
                    $errors[] = 'Please upload a JPG, PNG, or WEBP photo.';
                } else {
                    $photoTmp = $file['tmp_name'];
                    $photoMime = $info['mime'];
                    $photoExt = $mimeMap[$info['mime']];
                    $colorStats = analyze_photo_colors($photoTmp); // '' when GD is unavailable (e.g. Vercel)
                    $raw = @file_get_contents($photoTmp);
                    if ($raw === false) {
                        $errors[] = 'Could not read the uploaded photo.';
                    } else {
                        $photoBytes = $raw;
                    }
                }
            }
        }
        if ($errors === [] && $pdo !== null) {
            $suggestion = diagnose_suggestion($crop, $symptoms, $colorStats);
            // Legacy local copy (uploads/ is not writable on Vercel; DB blob is the source of truth).
            $isVercel = getenv('VERCEL') !== false && getenv('VERCEL') !== '';
            if ($photoBytes !== null && !$isVercel) {
                $dir = __DIR__ . '/uploads';
                if (is_dir($dir) || @mkdir($dir, 0755, true)) {
                    $fname = bin2hex(random_bytes(10)) . '.' . $photoExt;
                    if (@move_uploaded_file($photoTmp, $dir . '/' . $fname)) {
                        $photoRel = 'uploads/' . $fname;
                    }
                }
            }
            try {
                $diagId = db_insert_id($pdo,
                    'INSERT INTO diagnoses (user_id, crop_code, symptoms, description, photo_path, color_stats, suggestion)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$currentUser['id'], $crop, implode(',', $symptoms), $description, $photoRel, $colorStats, $suggestion]);
                if ($photoBytes !== null && $photoBytes !== '') {
                    try {
                        db_photo_store($pdo, $diagId, $photoMime, $photoBytes);
                    } catch (PDOException $e) {
                        error_log('CropAdvisory photo store failed: ' . $e->getMessage());
                    }
                }
                $result = $suggestion;
                $notice = 'Diagnosis saved #' . $diagId . '. For confirmation, show the leaf to your Municipal Agriculture Office technician.';
            } catch (PDOException $e) {
                error_log('CropAdvisory diagnosis insert failed: ' . $e->getMessage());
                $errors[] = 'Could not save diagnosis. Please try again.';
            }
        } elseif ($errors === [] && $pdo === null) {
            $errors[] = 'Database is not connected, so diagnosis cannot be saved right now.';
        }
    }
}
$rows = [];
if ($pdo !== null) {
    try {
        $stmt = $pdo->prepare(
            'SELECT d.*, (SELECT COUNT(*) FROM diagnosis_photos dp WHERE dp.diagnosis_id = d.id) AS has_photo
             FROM diagnoses d WHERE d.user_id = ? ORDER BY d.created_at DESC');
        $stmt->execute([$currentUser['id']]);
        $rows = $stmt->fetchAll();
    } catch (PDOException $e) { $rows = []; }
}
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Diagnose Crop — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=12">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Diagnose a crop</h1>
  <p class="hint">Upload a leaf photo and tick visible symptoms for a likely cause.</p>
</div>
<?php foreach ($errors as $e): ?><div class="error" role="alert"><?= h($e) ?></div><?php endforeach; ?>
<?php if ($notice !== ''): ?><div class="ok" role="status"><?= h($notice) ?></div><?php endif; ?>

<form method="post" action="diagnose.php" enctype="multipart/form-data" class="card">
  <?= csrf_field() ?>
  <h2>Photo-based crop check</h2>
  <p class="hint mb-14">Upload a clear photo of the sick leaf (JPG/PNG/WEBP, max 5 MB) and tick what you see. The system analyzes the photo's colors and matches your symptoms to likely diseases for your crop. This is a guide, not a lab diagnosis — bring a sample to your Municipal Agriculture Office technician for confirmation.</p>
  <div class="grid">
    <div><label for="crop_code"><?= h(t('crop_plan')) ?></label><select id="crop_code" name="crop_code">
      <?php foreach (crop_catalog() as $code => $c): ?><option value="<?= h($code) ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></div>
    <div><label for="photo">Photo of sick leaf</label><input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"></div>
    <div><label for="description">Describe what you see</label><input id="description" name="description" maxlength="500" placeholder="e.g. yellow spots spreading from lower leaves"></div>
  </div>
  <fieldset>
    <legend>Symptoms you can see (select all that apply)</legend>
    <div class="check-grid">
      <?php foreach ($SYMPTOMS as $key => $label): ?>
        <label><input type="checkbox" name="symptoms[]" value="<?= h($key) ?>"><span><?= h($label) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <div class="form-actions"><button type="submit"><i data-lucide="search-check" aria-hidden="true"></i> Analyze &amp; suggest</button></div>
</form>

<?php if ($result !== null): ?>
  <section class="card">
    <h2><i data-lucide="stethoscope" aria-hidden="true"></i> Suggested diagnosis</h2>
    <p class="mb-0"><?= h($result) ?></p>
  </section>
<?php endif; ?>

<section class="card">
  <h2>Your past diagnoses</h2>
  <?php if ($rows === []): ?><p class="hint">No diagnoses yet — submit your first leaf photo above.</p><?php endif; ?>
  <?php foreach ($rows as $d): ?>
    <details class="simple-details">
      <summary><?= h(crop_catalog()[$d['crop_code']]['name'] ?? $d['crop_code']) ?> <small><?= h($d['created_at']) ?></small></summary>
      <div class="simple-details-body">
        <p><b>Symptoms:</b> <?= h(str_replace(',', ', ', $d['symptoms'])) ?></p>
        <p><b>Description:</b> <?= h($d['description'] ?: '—') ?></p>
        <p><b>Suggestion:</b> <?= h($d['suggestion']) ?></p>
        <?php if ((int)($d['has_photo'] ?? 0) > 0): ?>
          <img class="photo" src="photo.php?id=<?= h($d['id']) ?>" alt="Uploaded leaf photo" loading="lazy">
        <?php elseif ($d['photo_path'] && is_file(__DIR__ . '/' . $d['photo_path'])): ?>
          <img class="photo" src="<?= h($d['photo_path']) ?>" alt="Uploaded leaf photo" loading="lazy">
        <?php endif; ?>
      </div>
    </details>
  <?php endforeach; ?>
</section>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=12"></script>
</body>
</html>
