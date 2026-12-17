<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/crops.php';
$currentUser = require_login();
$pdo = db_pdo();
$isStaff = in_array($currentUser['role'] ?? 'farmer', ['technician', 'admin'], true);
$notice = ''; $errors = [];

$SERVICES = ['Municipal Agriculturist Office', 'Rice Specialist', 'Vegetable Specialist', 'Coconut Specialist', 'Soil Testing / Fertilizer Advice', 'General Farm Advice'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo !== null) {
    if (!verify_csrf()) {
        $errors[] = 'Invalid form security token. Please reload and try again.';
    } elseif (isset($_POST['reply_id'])) {
        if (!$isStaff) {
            $errors[] = 'Only technicians/admin can reply.';
        } else {
            $reply = trim((string)($_POST['tech_reply'] ?? ''));
            $status = in_array($_POST['status'] ?? '', ['Confirmed', 'Replied', 'Done'], true) ? $_POST['status'] : 'Replied';
            if ($reply === '') $errors[] = 'Reply text is required.';
            if ($errors === []) {
                $upd = $pdo->prepare('UPDATE consultations SET tech_reply = ?, status = ? WHERE id = ?');
                $upd->execute([$reply, $status, (int)$_POST['reply_id']]);
                $notice = 'Reply saved.';
            }
        }
    } else {
        $service = (string)($_POST['service'] ?? '');
        $topic = trim((string)($_POST['topic'] ?? ''));
        $crop = (string)($_POST['crop_code'] ?? '');
        $date = trim((string)($_POST['preferred_date'] ?? ''));
        if (!in_array($service, $SERVICES, true)) $errors[] = 'Invalid service.';
        if ($topic === '' || mb_strlen($topic) > 150) $errors[] = 'Topic is required (max 150 chars).';
        if ($crop !== '' && !isset(crop_catalog()[$crop])) $errors[] = 'Invalid crop.';
        if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $errors[] = 'Invalid preferred date.';
        if ($errors === []) {
            $ins = $pdo->prepare('INSERT INTO consultations (user_id, service, preferred_date, crop_code, topic, message)
                                   VALUES (?, ?, ?, ?, ?, ?)');
            $ins->execute([$currentUser['id'], $service, $date !== '' ? $date : null, $crop, $topic,
                mb_substr(trim((string)($_POST['message'] ?? '')), 0, 2000)]);
            $notice = 'Consultation request sent. Status: Pending — our staff will confirm/reply here.';
        }
    }
}
$rows = [];
if ($pdo !== null) {
    try {
        if ($isStaff) {
            $stmt = $pdo->query("SELECT c.*, u.username FROM consultations c JOIN users u ON u.id = c.user_id ORDER BY c.created_at DESC");
        } else {
            $stmt = $pdo->prepare("SELECT c.*, u.username FROM consultations c JOIN users u ON u.id = c.user_id WHERE c.user_id = ? ORDER BY c.created_at DESC");
            $stmt->execute([$currentUser['id']]);
        }
        $rows = $stmt->fetchAll();
    } catch (PDOException $e) { $errors[] = 'Could not load consultations.'; }
}
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Expert Consultation — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=11">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Consultation</h1>
  <p class="hint">Message an agriculturist or specialist and follow replies here.</p>
</div>
<?php foreach ($errors as $e): ?><div class="error" role="alert"><?= h($e) ?></div><?php endforeach; ?>
<?php if ($notice !== ''): ?><div class="ok" role="status"><?= h($notice) ?></div><?php endif; ?>

<form method="post" action="consult.php" class="card">
  <?= csrf_field() ?>
  <h2>Book or message a technician</h2>
  <div class="grid grid-2">
    <div><label for="service">Who do you need?</label><select id="service" name="service">
      <?php foreach ($SERVICES as $s): ?><option><?= h($s) ?></option><?php endforeach; ?></select></div>
    <div><label for="preferred_date">Preferred date (optional)</label><input id="preferred_date" name="preferred_date" type="date"></div>
    <div><label for="crop_code">Crop (optional)</label><select id="crop_code" name="crop_code">
      <option value="">— Not crop-specific —</option>
      <?php foreach (crop_catalog() as $code => $c): ?><option value="<?= h($code) ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></div>
    <div><label for="topic">Topic</label><input id="topic" name="topic" required maxlength="150" placeholder="e.g. Yellowing rice leaves"></div>
    <div class="field-block span-all"><label for="message">Message / details</label><textarea id="message" name="message" maxlength="2000" placeholder="Describe your farm concern..."></textarea></div>
  </div>
  <div class="form-actions"><button type="submit"><i data-lucide="send" aria-hidden="true"></i> Send request</button></div>
</form>

<section class="card">
  <h2><?= $isStaff ? 'All consultation requests' : 'Your consultations' ?></h2>
  <?php if ($rows === []): ?><p class="hint">No requests yet. Send your first consultation above.</p><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <details class="simple-details">
      <summary>
        <?= h($r['topic']) ?>
        <span class="badge<?= $r['status'] === 'Pending' ? ' badge-yellow' : '' ?>"><?= h($r['status']) ?></span>
        <small><?= h($r['service']) ?> · <?= h($r['created_at']) ?></small>
      </summary>
      <div class="simple-details-body">
        <div class="kv mb-10">
          <div><b>From</b><?= h($r['username']) ?></div>
          <div><b>Crop</b><?= h($r['crop_code'] !== '' ? (crop_catalog()[$r['crop_code']]['name'] ?? $r['crop_code']) : '—') ?></div>
          <div><b>Preferred date</b><?= h($r['preferred_date'] ?? '—') ?></div>
        </div>
        <p><b>Message:</b> <?= h($r['message'] ?: '—') ?></p>
        <p><b>Technician reply:</b> <?= h($r['tech_reply'] ?: 'Waiting for technician...') ?></p>
        <?php if ($isStaff): ?>
          <form method="post" action="consult.php" class="mt-12">
            <?= csrf_field() ?><input type="hidden" name="reply_id" value="<?= h($r['id']) ?>">
            <div class="grid">
              <div><label for="tech_reply_<?= h($r['id']) ?>">Reply</label><input id="tech_reply_<?= h($r['id']) ?>" name="tech_reply" required maxlength="2000" value="<?= h($r['tech_reply'] ?? '') ?>"></div>
              <div><label for="status_<?= h($r['id']) ?>">Status</label><select id="status_<?= h($r['id']) ?>" name="status">
                <option <?= $r['status'] === 'Confirmed' ? 'selected' : '' ?>>Confirmed</option>
                <option <?= $r['status'] === 'Replied' ? 'selected' : '' ?>>Replied</option>
                <option <?= $r['status'] === 'Done' ? 'selected' : '' ?>>Done</option></select></div>
            </div>
            <div class="form-actions"><button type="submit" class="btn-sm"><i data-lucide="reply" aria-hidden="true"></i> Save reply</button></div>
          </form>
        <?php endif; ?>
      </div>
    </details>
  <?php endforeach; ?>
</section>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=11"></script>
</body>
</html>
