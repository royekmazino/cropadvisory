<?php
/**
 * Shared app shell: sidebar navigation + mobile top bar for logged-in pages.
 * Expects auth.php already loaded (current_user() available via require).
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
$navActiveBase = $navBase === 'detail.php' ? 'records.php' : $navBase;
$navQuery = $_GET;
unset($navQuery['lang']);
$navLangUrl = static function (string $lang) use ($navBase, $navQuery): string {
    return $navBase . '?' . http_build_query(array_merge($navQuery, ['lang' => $lang]));
};
$navActive = static function (string $page) use ($navActiveBase): string {
    return $page === $navActiveBase ? ' aria-current="page"' : '';
};
$navGroups = [
    'Advisory' => [
        ['app.php', 'sprout', 'nav_advisory'],
        ['records.php', 'notebook-pen', 'nav_saved'],
        ['tracker.php', 'clipboard-list', 'nav_tracker'],
    ],
    'Field tools' => [
        ['calendar.php', 'calendar-days', 'nav_calendar'],
        ['library.php', 'book-open', 'nav_library'],
        ['prices.php', 'chart-column', 'nav_prices'],
        ['diagnose.php', 'stethoscope', 'nav_diagnose'],
        ['consult.php', 'messages-square', 'nav_consult'],
    ],
    'Account' => [
        ['farms.php', 'map-pin', 'nav_farms'],
        ['notifications.php', 'bell', 'nav_notifications'],
        ['settings.php', 'settings', 'nav_settings'],
    ],
];
$isStaff = $navUser && in_array($navUser['role'] ?? 'farmer', ['admin', 'technician'], true);
$navRole = enum_label('role', $navUser['role'] ?? 'farmer');
?>
<a class="skip-link" href="#main"><?= h(t('skip_to_content')) ?></a>
<aside class="sidebar" id="nav-menu" aria-label="<?= h(t('nav_main')) ?>">
  <div class="sidebar-head">
    <a class="brand" href="app.php"><span class="brand-mark" aria-hidden="true"><i data-lucide="sprout"></i></span> CropAdvisory</a>
    <button type="button" class="sidebar-close" id="nav-close" aria-label="Close menu"><i data-lucide="x" aria-hidden="true"></i></button>
  </div>
  <nav class="side-nav">
    <?php foreach ($navGroups as $groupLabel => $links): ?>
      <p class="side-label"><?= h($groupLabel) ?></p>
      <?php foreach ($links as [$href, $icon, $key]): ?>
        <a class="side-link" href="<?= h($href) ?>"<?= $navActive($href) ?>>
          <i data-lucide="<?= h($icon) ?>" aria-hidden="true"></i> <?= h(t($key)) ?>
          <?php if ($href === 'notifications.php' && $navNotifCount > 0): ?><span class="side-count"><?= h((string)$navNotifCount) ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <?php if ($isStaff): ?>
      <p class="side-label">Office</p>
      <a class="side-link" href="admin.php"<?= $navActive('admin.php') ?>><i data-lucide="shield" aria-hidden="true"></i> <?= h(t('nav_admin')) ?></a>
    <?php endif; ?>
  </nav>
  <div class="sidebar-foot">
    <div id="lowdata-slot"></div>
    <span class="lang-switch" role="group" aria-label="<?= h(t('nav_language')) ?>">
      <a href="<?= h($navLangUrl('en')) ?>"<?= current_lang() === 'en' ? ' aria-current="true"' : '' ?>>EN</a>
      <a href="<?= h($navLangUrl('tl')) ?>"<?= current_lang() === 'tl' ? ' aria-current="true"' : '' ?>>TL</a>
      <a href="<?= h($navLangUrl('ceb')) ?>"<?= current_lang() === 'ceb' ? ' aria-current="true"' : '' ?>>CEB</a>
    </span>
    <?php if ($navUser): ?>
      <div class="side-user">
        <span class="avatar" aria-hidden="true"><?= h(mb_substr($navUser['username'], 0, 1)) ?></span>
        <span class="side-user-name"><?= h($navUser['username']) ?><small><?= h($navRole) ?></small></span>
        <a class="side-logout" href="logout.php" aria-label="<?= h(t('nav_logout')) ?>" title="<?= h(t('nav_logout')) ?>"><i data-lucide="log-out" aria-hidden="true"></i></a>
      </div>
    <?php endif; ?>
  </div>
</aside>
<div class="nav-backdrop" id="nav-backdrop" hidden></div>
<header class="mobile-bar">
  <a class="brand" href="app.php"><span class="brand-mark" aria-hidden="true"><i data-lucide="sprout"></i></span> CropAdvisory</a>
  <button type="button" class="nav-toggle" id="nav-toggle" aria-expanded="false" aria-controls="nav-menu">
    <i data-lucide="menu" aria-hidden="true"></i><span><?= h(t('nav_menu')) ?></span>
  </button>
</header>
