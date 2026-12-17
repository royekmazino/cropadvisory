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
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=13">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head-row">
  <div class="page-head">
    <h1>Notifications &amp; reminders</h1>
    <p class="hint">Follow-up and harvest reminders from your advisories and logs.</p>
  </div>
  <?php if ($rows !== []): ?>
    <form class="inline-form" method="post" action="notifications.php">
      <?= csrf_field() ?><input type="hidden" name="read_all" value="1">
      <button class="btn btn-secondary btn-sm" type="submit"><i data-lucide="check-check" aria-hidden="true"></i> Mark all read</button>
    </form>
  <?php endif; ?>
</div>
<?php if ($notice !== ''): ?><div class="ok" role="status"><?= h($notice) ?></div><?php endif; ?>
<div class="notice"><i data-lucide="info" aria-hidden="true"></i> <span>In-app reminders are active. <strong>SMS</strong> delivery is ready to wire to a provider (your mobile number is stored in <a href="settings.php">Settings</a>) but needs an SMS provider account and credits — not enabled in this prototype.</span></div>

<section class="card">
  <h2>Your reminders</h2>
  <?php if ($rows === []): ?>
    <p class="hint mb-0">No reminders yet. Save an advisory or log a planting in the <a href="tracker.php">Growth Tracker</a> — follow-up and harvest reminders will appear here.</p>
  <?php endif; ?>
  <?php foreach ($rows as $n): $due = $n['remind_date'] <= $today; ?>
    <details class="simple-details"<?= $n['is_read'] ? '' : ' open' ?>>
      <summary>
        <?= h($n['title']) ?>
        <?php if (!$n['is_read']): ?><span class="badge badge-yellow"><?= $due ? 'Due' : 'Unread' ?></span><?php else: ?><span class="badge badge-muted">Read</span><?php endif; ?>
        <small><?= h($n['remind_date']) ?></small>
      </summary>
      <div class="simple-details-body">
        <p><?= h($n['message']) ?></p>
        <?php if (!$n['is_read']): ?>
          <form class="inline-form mt-12" method="post" action="notifications.php">
            <?= csrf_field() ?><input type="hidden" name="read_id" value="<?= h($n['id']) ?>">
            <button type="submit" class="btn btn-secondary btn-sm"><i data-lucide="check" aria-hidden="true"></i> Mark as read</button>
          </form>
        <?php endif; ?>
      </div>
    </details>
  <?php endforeach; ?>
</section>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=13"></script>
</body>
</html>
