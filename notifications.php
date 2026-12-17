<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
$currentUser = require_login();
$pdo = db_pdo();
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo !== null) {
    if (!verify_csrf()) {
        $notice = 'Invalid security token.';
    } elseif (isset($_POST['read_id'])) {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
        $stmt->execute([(int)$_POST['read_id'], $currentUser['id']]);
        $notice = 'Marked as read.';
    } elseif (isset($_POST['read_all'])) {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
        $stmt->execute([$currentUser['id']]);
        $notice = 'All notifications marked as read.';
    }
}
$rows = [];
if ($pdo !== null) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY remind_date ASC, created_at DESC');
        $stmt->execute([$currentUser['id']]);
        $rows = $stmt->fetchAll();
    } catch (PDOException $e) { $notice = 'Could not load notifications.'; }
}
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications — CropAdvisory</title><meta name="theme-color" content="#0e4a2f">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css"></head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Notifications & reminders</h1>
  <p class="hint">Follow-up and harvest reminders from your advisories and logs.</p>
</div>
  <?php if ($notice !== ''): ?><div class="ok"><?= h($notice) ?></div><?php endif; ?>
  <div class="notice"><i data-lucide="info"></i> In-app reminders are active. <strong>SMS</strong> delivery is ready to wire to a provider (your mobile number is stored in <a href="settings.php">Settings</a>) but needs an SMS provider account/credits — not enabled in this prototype.</div>

  <section class="card">
    <h2>Your reminders
      <?php if ($rows !== []): ?>
      <form class="inline-form" method="post" action="notifications.php" style="float:right">
        <?= csrf_field() ?><input type="hidden" name="read_all" value="1">
        <button class="btn-secondary" type="submit"><i data-lucide="check-check"></i> Mark all read</button></form>
      <?php endif; ?></h2>
    <?php if ($rows === []): ?>
      <p class="hint">No reminders yet. Save an advisory or log a planting in the <a href="tracker.php">Growth Tracker</a> — follow-up and harvest reminders will appear here.</p>
    <?php endif; ?>
    <?php foreach ($rows as $n): ?>
      <details<?= $n['is_read'] ? '' : ' open' ?>>
        <summary><?= h($n['title']) ?> — <small><?= h($n['remind_date']) ?><?= $n['remind_date'] <= $today ? ' (due)' : '' ?></small><?= $n['is_read'] ? ' ✓' : '' ?></summary>
        <p><?= h($n['message']) ?></p>
        <?php if (!$n['is_read']): ?>
          <form class="inline-form" method="post" action="notifications.php" style="padding:0 1rem 1rem">
            <?= csrf_field() ?><input type="hidden" name="read_id" value="<?= h($n['id']) ?>">
            <button type="submit"><i data-lucide="check"></i> Mark as read</button></form>
        <?php endif; ?>
      </details>
    <?php endforeach; ?>
  </section>
</main>
<footer><strong><i data-lucide="wheat"></i> CROPADVISORY</strong></footer>
<script src="assets/vendor/lucide.min.js"></script><script src="app.js"></script>
</body>
</html>
