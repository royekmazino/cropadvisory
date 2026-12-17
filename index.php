<?php
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/crops.php';
$loggedIn = is_logged_in();
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CropAdvisory — Crop ranking and fertilizer advice for Filipino farmers</title>
<meta name="description" content="Tell CropAdvisory your soil, season, water and area. It ranks the crops that fit your farm and works out the fertilizer for your crop stage.">
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=6">
</head>
<body class="landing">
<header class="topbar" id="top">
  <div class="topbar-inner">
    <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true"><i data-lucide="sprout"></i></span> CropAdvisory</a>
    <nav class="top-links" aria-label="Main">
      <a class="top-link" href="#how">How it works</a>
      <a class="top-link" href="#tools">Field tools</a>
      <a class="top-link" href="#crops">Crops</a>
    </nav>
    <div class="top-actions">
      <span class="lang-switch" role="group" aria-label="Language">
        <a href="?lang=en"<?= current_lang() === 'en' ? ' aria-current="true"' : '' ?>>EN</a>
        <a href="?lang=tl"<?= current_lang() === 'tl' ? ' aria-current="true"' : '' ?>>TL</a>
        <a href="?lang=ceb"<?= current_lang() === 'ceb' ? ' aria-current="true"' : '' ?>>CEB</a>
      </span>
      <?php if ($loggedIn): ?>
        <a class="btn btn-sm" href="app.php">Open CropAdvisory</a>
      <?php else: ?>
        <a class="top-login" href="login.php">Log in</a>
        <a class="btn btn-sm" href="register.php">Create account</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main id="main">
  <section class="hero-stage" aria-labelledby="hero-title">
    <div class="hero-media" aria-hidden="true">
      <video id="hero-video" class="hero-video" src="assets/video/hero-1.mp4" poster="assets/video/hero-1.jpg" muted playsinline preload="metadata" tabindex="-1"
        data-clips='["assets/video/hero-1.mp4","assets/video/hero-2.mp4","assets/video/hero-3.mp4","assets/video/hero-4.mp4","assets/video/hero-5.mp4"]'></video>
    </div>
    <div class="hero-content">
      <h1 id="hero-title">Smart crop advisory for Filipino farmers</h1>
      <p class="hero-sub">Personalized crop recommendations, stage-by-stage fertilizer plans, and field guidance for small-scale farmers — from soil and season to harvest.</p>
      <div class="hero-actions">
        <a class="btn-hero-primary" href="<?= $loggedIn ? 'app.php' : 'login.php' ?>"><?= $loggedIn ? 'Open CropAdvisory' : 'Get an advisory' ?> <i data-lucide="arrow-right" aria-hidden="true"></i></a>
        <a class="btn-hero-secondary" href="#how">See how it works</a>
      </div>
    </div>
    <button type="button" class="hero-pause" id="hero-pause" aria-label="Pause background video" hidden><i data-lucide="pause" aria-hidden="true"></i></button>
  </section>

  <section class="landing-section" id="how">
      <h2>How CropAdvisory works</h2>
      <p class="section-lede">Three steps from your farm details to a plan you can save, print and follow.</p>
      <div class="steps">
        <div class="step">
          <span class="step-no">1</span>
          <h3>Describe your farm</h3>
          <p>Choose your crop, growth stage, soil, season, water supply and area. Add a saved farm, your city weather or soil-test values when you have them.</p>
        </div>
        <div class="step">
          <span class="step-no">2</span>
          <h3>Get your ranking</h3>
          <p>All 8 core crops are scored on soil 35%, season 35% and water 30%. With 7 soil-test values, another 22 crops are ranked by nearest match.</p>
        </div>
        <div class="step">
          <span class="step-no">3</span>
          <h3>Follow the plan</h3>
          <p>See N, P and K fertilizer for your area and stage, plus soil, season, pest and disease guidance. Save it to your records or print it for the field.</p>
        </div>
      </div>
  </section>

  <section class="landing-section" id="tools">
      <div class="split">
        <figure class="split-photo">
          <img src="assets/farmer-field.jpg" alt="A Filipino farmer cultivating a green rice field" loading="lazy" width="1260" height="840">
          <figcaption>Guidance for the field, not a textbook. Every number comes from your own inputs.</figcaption>
        </figure>
        <div>
          <h2>Everything else the season needs</h2>
          <p class="section-lede mb-0">Your account keeps your farms, plans and notes together — on the phone you bring to the field.</p>
          <div class="tools">
            <div class="tool"><span class="tool-icon"><i data-lucide="calendar-days" aria-hidden="true"></i></span><div><h3>Planting calendar</h3><p>Indicative planting months for the core crops.</p></div></div>
            <div class="tool"><span class="tool-icon"><i data-lucide="book-open" aria-hidden="true"></i></span><div><h3>Crop library</h3><p>Dataset averages and facts for 22 crops.</p></div></div>
            <div class="tool"><span class="tool-icon"><i data-lucide="clipboard-list" aria-hidden="true"></i></span><div><h3>Growth tracker</h3><p>Log activities and see expected harvest dates.</p></div></div>
            <div class="tool"><span class="tool-icon"><i data-lucide="stethoscope" aria-hidden="true"></i></span><div><h3>Diagnose a leaf</h3><p>Upload a photo and tick symptoms for a likely cause.</p></div></div>
            <div class="tool"><span class="tool-icon"><i data-lucide="messages-square" aria-hidden="true"></i></span><div><h3>Ask a technician</h3><p>Send a question and follow the reply in your account.</p></div></div>
            <div class="tool"><span class="tool-icon"><i data-lucide="chart-column" aria-hidden="true"></i></span><div><h3>Market prices</h3><p>Sample weekly prices for common crops.</p></div></div>
          </div>
        </div>
      </div>
  </section>

  <section class="landing-section crops" id="crops">
      <h2>Core crops with full advice</h2>
      <div class="crop-tags">
        <?php foreach (crop_catalog() as $c): ?>
          <span><?= h($c['name']) ?> <small><?= h($c['harvest_days']) ?></small></span>
        <?php endforeach; ?>
      </div>
      <p class="hint">Guidance only — confirm fertilizer and pesticide decisions with your Municipal Agriculture Office or DA and follow product labels.</p>
  </section>
</main>

<footer class="landing-footer">
  <div class="landing-footer-inner">
    <div>
      <p><strong>CropAdvisory</strong> — ICS106 Web Systems and Technologies project.</p>
      <p>Helps Filipino small-scale farmers choose a crop and follow a stage-specific plan.</p>
    </div>
    <div>
      <p>Photos: Darell Dave Rodriguez and Hong Son (Pexels). Videos: Pexels.</p>
      <p>Dataset: Kaggle “Crop Recommendation” by Abhishek Kumar, via the Hugging Face mirror.</p>
    </div>
  </div>
  <div class="landing-lowdata" id="lowdata-slot"></div>
</footer>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=6"></script>
</body>
</html>
