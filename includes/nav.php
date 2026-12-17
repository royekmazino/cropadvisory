<?php
/**
 * Shared top navigation for logged-in pages.
 * Expects auth.php already loaded (current_user() available via require).
 * Shows unread-notification count and language switcher (EN/TL/CEB).
 * Language links keep the current query string (id, q, record, ...).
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
$navQuery = $_GET;
unset($navQuery['lang']);
$navMoreLinks = [
    ['prices.php', 'chart-column', 'nav_prices'],
    ['consult.php', 'messages-square', 'nav_consult'],
    ['diagnose.php', 'search-check', 'nav_diagnose'],
    ['calendar.php', 'calendar-days', 'nav_calendar'],
    ['library.php', 'library', 'nav_library'],
    ['farms.php', 'map-pin', 'nav_farms'],
    ['settings.php', 'settings', 'nav_settings'],
];
$navLangUrl = static function (string $lang) use ($navBase, $navQuery): string {
    return $navBase . '?' . http_build_query(array_merge($navQuery, ['lang' => $lang]));
};
$navActive = static function (string $page) use ($navBase): string {
    return $page === $navBase ? ' aria-current="page"' : '';
};
?>
<a class="skip-link" href="#main"><?= h(t('skip_to_content')) ?></a>
<nav class="site-nav" aria-label="<?= h(t('nav_main')) ?>">
  <a class="nav-brand" href="app.php"><i data-lucide="wheat" aria-hidden="true"></i> CropAdvisory</a>
  <button type="button" class="nav-toggle" id="nav-toggle" aria-expanded="false" aria-controls="nav-menu">
    <i data-lucide="menu" aria-hidden="true"></i><span><?= h(t('nav_menu')) ?></span>
  </button>
  <div class="nav-menu" id="nav-menu">
    <div class="nav-primary">
      <a href="app.php"<?= $navActive('app.php') ?>><i data-lucide="sprout" aria-hidden="true"></i> <?= h(t('nav_advisory')) ?></a>
      <a href="records.php"<?= $navActive('records.php') ?>><i data-lucide="save" aria-hidden="true"></i> <?= h(t('nav_saved')) ?></a>
      <a href="tracker.php"<?= $navActive('tracker.php') ?>><i data-lucide="clipboard-list" aria-hidden="true"></i> <?= h(t('nav_tracker')) ?></a>
      <details class="nav-more">
        <summary><i data-lucide="ellipsis" aria-hidden="true"></i> <?= h(t('nav_more')) ?> <i data-lucide="chevron-down" aria-hidden="true"></i></summary>
        <div class="nav-more-menu">
          <?php foreach ($navMoreLinks as [$href, $icon, $key]): ?>
            <a href="<?= h($href) ?>"<?= $navActive($href) ?>><i data-lucide="<?= h($icon) ?>" aria-hidden="true"></i> <?= h(t($key)) ?></a>
          <?php endforeach; ?>
          <a href="notifications.php"<?= $navActive('notifications.php') ?>><i data-lucide="bell" aria-hidden="true"></i> <?= h(t('nav_notifications')) ?><?php if ($navNotifCount > 0): ?> <span class="badge"><?= h((string)$navNotifCount) ?></span><?php endif; ?></a>
          <?php if ($navUser && in_array($navUser['role'] ?? 'farmer', ['admin', 'technician'], true)): ?>
            <a href="admin.php"<?= $navActive('admin.php') ?>><i data-lucide="shield" aria-hidden="true"></i> <?= h(t('nav_admin')) ?></a>
          <?php endif; ?>
        </div>
      </details>
    </div>
    <div class="nav-right">
      <span class="lang-switch" role="group" aria-label="<?= h(t('nav_language')) ?>">
        <a href="<?= h($navLangUrl('en')) ?>"<?= current_lang() === 'en' ? ' aria-current="true"' : '' ?>>EN</a>
        <a href="<?= h($navLangUrl('tl')) ?>"<?= current_lang() === 'tl' ? ' aria-current="true"' : '' ?>>TL</a>
        <a href="<?= h($navLangUrl('ceb')) ?>"<?= current_lang() === 'ceb' ? ' aria-current="true"' : '' ?>>CEB</a>
      </span>
      <?php if ($navUser): ?>
        <span class="nav-user"><i data-lucide="user" aria-hidden="true"></i> <?= h($navUser['username']) ?></span>
        <a class="nav-logout" href="logout.php"><i data-lucide="log-out" aria-hidden="true"></i> <?= h(t('nav_logout')) ?></a>
      <?php endif; ?>
    </div>
  </div>
</nav>
