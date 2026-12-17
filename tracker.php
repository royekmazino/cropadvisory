<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/crops.php';
$currentUser = require_login();
$pdo = db_pdo();
$notice = ''; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo !== null) {
    if (!verify_csrf()) {
        $errors[] = 'Invalid form security token. Please reload and try again.';
    } elseif (isset($_POST['delete_id'])) {
        $stmt = $pdo->prepare('DELETE FROM growth_logs WHERE id = ? AND user_id = ?');
        $stmt->execute([(int)$_POST['delete_id'], $currentUser['id']]);
        $notice = $stmt->rowCount() > 0 ? 'Log entry deleted.' : 'Entry not found.';
    } else {
        $crop = (string)($_POST['crop_code'] ?? '');
        $stage = (string)($_POST['growth_stage'] ?? '');
        $activity = (string)($_POST['activity'] ?? 'other');
        $date = (string)($_POST['log_date'] ?? '');
        if (!isset(crop_catalog()[$crop])) $errors[] = 'Invalid crop.';
        if (!isset(stage_catalog()[$stage])) $errors[] = 'Invalid growth stage.';
        if (!in_array($activity, ['planting', 'fertilizing', 'spraying', 'weeding', 'irrigation', 'harvest', 'other'], true)) $errors[] = 'Invalid activity.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $errors[] = 'Invalid date.';
        $exp = trim((string)($_POST['expected_harvest'] ?? ''));
        if ($exp !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) $errors[] = 'Invalid expected harvest date.';
        if ($errors === []) {
            if ($exp === '' && $activity === 'planting') {
                $exp = expected_harvest_date(new DateTimeImmutable($date), $crop) ?? '';
            }
            $stmt = $pdo->prepare('INSERT INTO growth_logs (user_id, crop_code, growth_stage, activity, log_date, input_material, input_amount, notes, expected_harvest)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$currentUser['id'], $crop, $stage, $activity, $date,
                mb_substr(trim((string)($_POST['input_material'] ?? '')), 0, 120),
                mb_substr(trim((string)($_POST['input_amount'] ?? '')), 0, 60),
                mb_substr(trim((string)($_POST['notes'] ?? '')), 0, 500),
                $exp !== '' ? $exp : null]);
            $notice = 'Activity logged.' . ($exp !== '' ? ' Expected harvest: ' . $exp . '.' : '');
            if ($exp !== '') {
                create_notification($pdo, (int)$currentUser['id'], 'Harvest approaching: ' . crop_catalog()[$crop]['name'],
                    'Expected harvest on ' . $exp . ' for your logged ' . $crop . ' planting.', $exp);
            }
        }
    }
}
$logs = [];
if ($pdo !== null) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM growth_logs WHERE user_id = ? ORDER BY log_date DESC, id DESC');
        $stmt->execute([$currentUser['id']]);
        $logs = $stmt->fetchAll();
    } catch (PDOException $e) { $errors[] = 'Could not load your growth log.'; }
}
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Growth Tracker — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=10">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Growth tracker</h1>
  <p class="hint">Log farm activities and keep expected harvest dates in view.</p>
</div>
<?php foreach ($errors as $e): ?><div class="error" role="alert"><?= h($e) ?></div><?php endforeach; ?>
<?php if ($notice !== ''): ?><div class="ok" role="status"><?= h($notice) ?></div><?php endif; ?>

<form method="post" action="tracker.php" class="card">
  <?= csrf_field() ?>
  <h2>Log a farm activity</h2>
  <div class="grid">
    <div><label for="crop_code"><?= h(t('crop_plan')) ?></label><select id="crop_code" name="crop_code">
      <?php foreach (crop_catalog() as $code => $c): ?><option value="<?= h($code) ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></div>
    <div><label for="growth_stage"><?= h(t('growth_stage')) ?></label><select id="growth_stage" name="growth_stage">
      <?php foreach (stage_catalog() as $code => $s): ?><option value="<?= h($code) ?>"><?= h($s['label']) ?></option><?php endforeach; ?></select></div>
    <div><label for="activity">Activity</label><select id="activity" name="activity">
      <option value="planting">Planting</option><option value="fertilizing">Fertilizing</option><option value="spraying">Spraying</option>
      <option value="weeding">Weeding</option><option value="irrigation">Irrigation / watering</option><option value="harvest">Harvest</option><option value="other">Other</option></select></div>
    <div><label for="log_date">Date</label><input id="log_date" name="log_date" type="date" required value="<?= h(date('Y-m-d')) ?>"></div>
    <div><label for="input_material">Input used (e.g. Urea 46-0-0)</label><input id="input_material" name="input_material" maxlength="120"></div>
    <div><label for="input_amount">Amount used</label><input id="input_amount" name="input_amount" maxlength="60" placeholder="e.g. 2 bags / 0.5 ha"></div>
    <div><label for="expected_harvest">Expected harvest</label><input id="expected_harvest" name="expected_harvest" type="date"><p class="hint">Blank = auto for planting logs.</p></div>
    <div><label for="notes">Notes</label><input id="notes" name="notes" maxlength="500"></div>
  </div>
  <div class="form-actions"><button type="submit"><i data-lucide="save" aria-hidden="true"></i> Save log entry</button></div>
</form>

<section class="card">
  <h2>Your growth timeline</h2>
  <?php if ($logs === []): ?><p class="hint mb-0">No activities logged yet. Log your planting today — your expected harvest date and reminders will be computed for you.</p><?php endif; ?>
  <?php if ($logs !== []): ?>
  <div class="table-scroll"><table>
    <thead><tr><th>Date</th><th>Crop</th><th>Stage</th><th>Activity</th><th>Input</th><th>Expected harvest</th><th>Notes</th><th><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
    <?php foreach ($logs as $l): ?>
      <tr>
        <td class="num"><?= h($l['log_date']) ?></td>
        <td><strong><?= h(crop_catalog()[$l['crop_code']]['name'] ?? $l['crop_code']) ?></strong></td>
        <td><?= h(enum_label('stage', $l['growth_stage'])) ?></td>
        <td><span class="badge"><?= h(enum_label('activity', $l['activity'])) ?></span></td>
        <td><?= h(trim($l['input_material'] . ' ' . $l['input_amount'])) ?: '—' ?></td>
        <td class="num"><?= h($l['expected_harvest'] ?? '—') ?></td>
        <td><?= h($l['notes']) ?: '—' ?></td>
        <td class="td-actions"><form class="inline-form" method="post" action="tracker.php" data-confirm="Delete this log entry?">
          <?= csrf_field() ?><input type="hidden" name="delete_id" value="<?= h($l['id']) ?>">
          <button class="btn btn-danger btn-sm" type="submit" aria-label="Delete log entry"><i data-lucide="trash-2" aria-hidden="true"></i></button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</section>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=10"></script>
</body>
</html>
