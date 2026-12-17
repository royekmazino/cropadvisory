<?php
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/auth.php';
$loggedIn = is_logged_in();
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CropAdvisory — Smart Crop Recommendation &amp; Advisory System</title>
<link rel="stylesheet" href="app.css">
</head>
<body class="landing">
<header class="hero">
  <span class="hero-eyebrow"><i data-lucide="map-pin"></i> For Filipino Farmers</span>
  <h1><i data-lucide="wheat"></i> CropAdvisory</h1>
  <p class="hero-title-sub"><?= h(t('hero_sub')) ?></p>
  <p class="hero-desc"><?= h(t('hero_desc')) ?></p>
  <div class="hero-buttons">
    <a class="btn btn-hero" href="<?= $loggedIn ? 'app.php' : 'login.php' ?>"><?= h($loggedIn ? t('continue_app') : t('get_started')) ?> <i data-lucide="arrow-right"></i></a>
    <a class="btn btn-hero btn-ghost" href="app.php#how"><i data-lucide="play"></i> <?= h(t('how_it_works')) ?></a>
  </div>
  <?php if ($loggedIn): ?>
    <p class="hero-credit"><i data-lucide="user"></i> Logged in as <b><?= h(current_user()['username']) ?></b> · <a href="logout.php"><i data-lucide="log-out"></i> Logout</a></p>
  <?php else: ?>
    <p class="hero-credit">New farmer? <a href="register.php">Create an account</a> · Already registered? <a href="login.php">Login</a></p>
  <?php endif; ?>
  <svg class="hero-wave" viewBox="0 0 1440 70" preserveAspectRatio="none" aria-hidden="true"><path d="M0,38 C360,92 1080,-12 1440,38 L1440,70 L0,70 Z" fill="#eef5ec"></path></svg>
</header>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js"></script>
</body>
</html>
