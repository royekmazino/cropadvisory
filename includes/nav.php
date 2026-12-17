<?php
/**
 * Shared top navigation for logged-in pages.
 * Expects auth.php already loaded (current_user() available via require).
 * Shows unread-notification count and language switcher (EN/TL/CEB).
 */
$navUser = current_user();
$navNotifCount = 0;
$navPdo = db_pdo();
if ($navUser && $navPdo !== null) {
    try {
        $ns = $navPdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $ns->execute([$navUser['id']]);
        $navNotifCount = (int)$ns->fetchColumn();
    } catch (PDOException $e) {
        $navNotifCount = 0;
    }
}
$navBase = basename(parse_url($_SERVER['REQUEST_URI'] ?? 'app.php', PHP_URL_PATH) ?: 'app.php');
?>
<nav>
  <a href="index.php"><i data-lucide="house"></i> <?= h(t('nav_home')) ?></a>
  <a href="app.php"><i data-lucide="sprout"></i> <?= h(t('nav_advisory')) ?></a>
  <a href="records.php"><i data-lucide="save"></i> <?= h(t('nav_saved')) ?></a>
  <a href="tracker.php"><i data-lucide="clipboard-list"></i> <?= h(t('nav_tracker')) ?></a>
  <a href="prices.php"><i data-lucide="chart-column"></i> <?= h(t('nav_prices')) ?></a>
  <a href="consult.php"><i data-lucide="messages-square"></i> <?= h(t('nav_consult')) ?></a>
  <a href="diagnose.php"><i data-lucide="search-check"></i> <?= h(t('nav_diagnose')) ?></a>
  <a href="calendar.php"><i data-lucide="calendar-days"></i> <?= h(t('nav_calendar')) ?></a>
  <a href="library.php"><i data-lucide="library"></i> <?= h(t('nav_library')) ?></a>
  <a href="notifications.php"><i data-lucide="bell"></i> <?= h(t('nav_notifications')) ?><?= $navNotifCount > 0 ? ' <span class="badge">' . h((string)$navNotifCount) . '</span>' : '' ?></a>
  <a href="settings.php"><i data-lucide="settings"></i> <?= h(t('nav_settings')) ?></a>
  <?php if ($navUser && in_array($navUser['role'] ?? 'farmer', ['admin', 'technician'], true)): ?>
    <a href="admin.php"><i data-lucide="shield"></i> <?= h(t('nav_admin')) ?></a>
  <?php endif; ?>
  <?php if ($navUser): ?>
    <span class="nav-user"><i data-lucide="user"></i> <?= h($navUser['username']) ?></span>
    <a href="logout.php"><i data-lucide="log-out"></i> <?= h(t('nav_logout')) ?></a>
  <?php endif; ?>
  <span class="lang-switch">
    <a href="<?= h($navBase) ?>?lang=en">EN</a><a href="<?= h($navBase) ?>?lang=tl">TL</a><a href="<?= h($navBase) ?>?lang=ceb">CEB</a>
  </span>
</nav>
