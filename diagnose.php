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

        $photoRel = ''; $colorStats = '';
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
                    $dir = __DIR__ . '/uploads';
                    if (!is_dir($dir)) mkdir($dir, 0755, true);
                    $fname = bin2hex(random_bytes(10)) . '.' . $mimeMap[$info['mime']];
                    if (move_uploaded_file($file['tmp_name'], $dir . '/' . $fname)) {
                        $photoRel = 'uploads/' . $fname;
                        $colorStats = analyze_photo_colors($dir . '/' . $fname);
                    } else {
                        $errors[] = 'Could not save the uploaded photo.';
                    }
                }
            }
        }
        if ($errors === [] && $pdo !== null) {
            $suggestion = diagnose_suggestion($crop, $symptoms, $colorStats);
            try {
                $ins = $pdo->prepare('INSERT INTO diagnoses (user_id, crop_code, symptoms, description, photo_path, color_stats, suggestion)
                                       VALUES (?, ?, ?, ?, ?, ?, ?)');
                $ins->execute([$currentUser['id'], $crop, implode(',', $symptoms), $description, $photoRel, $colorStats, $suggestion]);
                $result = $suggestion;
                $notice = 'Diagnosis saved #' . $pdo->lastInsertId() . '. A technician can also review your photo via Consultation.';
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
if ($pdo !== null && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    try {
        $stmt = $pdo->prepare('SELECT * FROM diagnoses WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([$currentUser['id']]);
        $rows = $stmt->fetchAll();
    } catch (PDOException $e) { $rows = []; }
}
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Diagnose Crop — CropAdvisory</title><meta name="theme-color" content="#0e4a2f">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css"></head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Diagnose a crop</h1>
  <p class="hint">Upload a leaf photo and tick visible symptoms for a likely cause.</p>
</div>
  <?php foreach ($errors as $e): ?><div class="error"><?= h($e) ?></div><?php endforeach; ?>
  <?php if ($notice !== ''): ?><div class="ok"><?= h($notice) ?></div><?php endif; ?>

  <form method="post" action="diagnose.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <h2><i data-lucide="leaf"></i> Photo-based crop check</h2>
    <p class="hint">Upload a clear photo of the sick leaf (JPG/PNG/WEBP, max 5 MB) and tick what you see.
    The system analyzes the photo's colors and matches your symptoms to likely diseases for your crop.
    This is a guide, not a lab diagnosis — a technician can confirm via <a href="consult.php">Consultation</a>.</p>
    <div class="grid">
      <div><label for="crop_code"><?= h(t('crop_plan')) ?></label><select id="crop_code" name="crop_code">
        <?php foreach (crop_catalog() as $code => $c): ?><option value="<?= h($code) ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></div>
      <div><label for="photo">Photo of sick leaf</label><input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"></div>
      <div><label for="description">Describe what you see</label><input id="description" name="description" maxlength="500" placeholder="e.g. yellow spots spreading from lower leaves"></div>
    </div>
    <p><label>Symptoms you can see (select all that apply)</label></p>
    <div class="grid">
      <?php foreach ($SYMPTOMS as $key => $label): ?>
        <label style="text-transform:none;font-size:.95rem;color:var(--ink)"><input type="checkbox" name="symptoms[]" value="<?= h($key) ?>" style="width:auto"> <?= h($label) ?></label>
      <?php endforeach; ?>
    </div>
    <p><button type="submit"><i data-lucide="search-check"></i> Analyze &amp; suggest</button></p>
  </form>

  <?php if ($result !== null): ?>
    <section class="card"><h2><i data-lucide="stethoscope"></i> Suggested diagnosis</h2><p><?= h($result) ?></p></section>
  <?php endif; ?>

  <section class="card">
    <h2>Your past diagnoses</h2>
    <?php if ($rows === []): ?><p class="hint">No diagnoses yet — submit your first leaf photo above.</p><?php endif; ?>
    <?php foreach ($rows as $d): ?>
      <details>
        <summary><?= h(crop_catalog()[$d['crop_code']]['name'] ?? $d['crop_code']) ?> — <?= h($d['created_at']) ?></summary>
        <p><strong>Symptoms:</strong> <?= h(str_replace(',', ', ', $d['symptoms'])) ?><br>
        <strong>Description:</strong> <?= h($d['description'] ?: '—') ?><br>
        <strong>Suggestion:</strong> <?= h($d['suggestion']) ?></p>
        <?php if ($d['photo_path'] && is_file(__DIR__ . '/' . $d['photo_path'])): ?>
          <p><img src="<?= h($d['photo_path']) ?>" alt="Uploaded leaf photo" style="max-width:320px;border-radius:12px;border:1px solid var(--line)"></p>
        <?php endif; ?>
      </details>
    <?php endforeach; ?>
  </section>
</main>
<footer><strong><i data-lucide="wheat"></i> CROPADVISORY</strong></footer>
<script src="assets/vendor/lucide.min.js"></script><script src="app.js"></script>
</body>
</html>
