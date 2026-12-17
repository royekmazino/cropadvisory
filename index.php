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
<title>CropAdvisory — Crop ranking and farm advisory for Filipino farmers</title>
<meta name="description" content="CropAdvisory ranks the crops that fit your soil, season, and water, then computes the fertilizer for your crop stage and farm area.">
<meta name="theme-color" content="#0e4a2f">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css">
</head>
<body class="landing">
<header class="masthead">
  <div class="landing-wrap masthead-inner">
    <a class="brand" href="index.php">CropAdvisory</a>
    <div class="masthead-right">
      <span class="lang-switch" role="group" aria-label="Language">
        <a href="?lang=en"<?= current_lang() === 'en' ? ' aria-current="true"' : '' ?>>EN</a>
        <a href="?lang=tl"<?= current_lang() === 'tl' ? ' aria-current="true"' : '' ?>>TL</a>
        <a href="?lang=ceb"<?= current_lang() === 'ceb' ? ' aria-current="true"' : '' ?>>CEB</a>
      </span>
      <?php if ($loggedIn): ?>
        <a class="btn btn-sm" href="app.php">Open app</a>
      <?php else: ?>
        <a class="btn btn-sm btn-secondary" href="login.php">Log in</a>
        <a class="btn btn-sm" href="register.php">Create account</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main id="main">
  <section class="hero-grid landing-wrap">
    <div class="hero-copy">
      <p class="kicker">Crop advisory for Filipino small-scale farmers</p>
      <h1>Plant the right crop. Feed it right.</h1>
      <p class="lede">Describe your soil, season, water, and the crop you are growing. CropAdvisory ranks the crops that fit your farm, then works out the fertilizer for your stage and area.</p>
      <div class="hero-actions">
        <a class="btn btn-primary" style="width:auto" href="<?= $loggedIn ? 'app.php' : 'login.php' ?>"><?= $loggedIn ? h(t('continue_app')) : h(t('get_started')) ?> <i data-lucide="arrow-right" aria-hidden="true"></i></a>
        <a class="btn btn-secondary" href="#how"><?= h(t('how_it_works')) ?></a>
      </div>
      <?php if ($loggedIn): ?>
        <p class="hint">Logged in as <b><?= h(current_user()['username']) ?></b> · <a href="logout.php">Logout</a></p>
      <?php else: ?>
        <p class="hint">New farmer? <a href="register.php">Create an account</a> · Already registered? <a href="login.php">Login</a></p>
      <?php endif; ?>
    </div>
    <div class="hero-visual">
      <figure class="hero-photo">
        <img src="assets/hero-farmers.jpg" alt="Farmers working in a green Philippine rice field" width="1920" height="1280">
      </figure>
      <div class="ledger-card" aria-label="What CropAdvisory covers">
        <div class="ledger-row"><strong>8</strong><span>core crops with full stage advice</span></div>
        <div class="ledger-row"><strong>22</strong><span>crops ranked from soil-test values</span></div>
        <div class="ledger-row"><strong>2,200</strong><span>dataset rows behind the ranking</span></div>
        <div class="ledger-row"><strong>86.6%</strong><span>held-out accuracy, nearest centroid</span></div>
      </div>
    </div>
  </section>

  <section class="band-dark" id="how">
    <div class="landing-wrap">
      <h2 class="section-title">How CropAdvisory works</h2>
      <ol class="steps-list">
        <li>
          <span class="step-no">Step 1</span>
          <h3>Describe your farm</h3>
          <p>Pick your crop, growth stage, soil, season, water supply, and area. Add a saved farm, your city weather, or soil-test values when you have them.</p>
        </li>
        <li>
          <span class="step-no">Step 2</span>
          <h3>Get your ranking</h3>
          <p>All 8 core crops are scored on soil 35%, season 35%, and water 30%. With 7 soil-test values, another 22 crops are ranked by nearest centroid.</p>
        </li>
        <li>
          <span class="step-no">Step 3</span>
          <h3>Follow the plan</h3>
          <p>See N, P, and K fertilizer for your area and stage, plus soil, season, pest, and disease guidance. Save or print it for the field.</p>
        </li>
      </ol>
    </div>
  </section>

  <section class="landing-wrap features">
    <div class="feature">
      <h3>Know what your soil can carry</h3>
      <p>The ranking matches your soil-test values (N, P, K, temperature, humidity, pH, rainfall) against per-crop averages from a 2,200-row dataset. Scores stay transparent so you can see why a crop ranks where it does.</p>
    </div>
    <div class="feature">
      <h3>Keep records, reminders, and logs</h3>
      <p>Save every advisory, log planting and fertilizer activities, get follow-up and harvest reminders, book a consultation, and keep diagnosis photos in one account.</p>
    </div>
  </section>

  <section class="landing-wrap photo-band">
    <figure><img src="assets/farmer-field.jpg" alt="A Filipino farmer cultivating a lush green rice field" loading="lazy" width="1260" height="840"></figure>
    <figure><img src="assets/farmer-harvest.jpg" alt="A farmer in a conical hat working in a green rice paddy under sunlight" loading="lazy" width="1260" height="840"></figure>
  </section>

  <section class="landing-wrap crops-strip">
    <h2 class="section-title">Core crops with full advice</h2>
    <div class="crop-tags">
      <?php foreach (crop_catalog() as $c): ?>
        <span><?= h($c['name']) ?> · <?= h($c['harvest_days']) ?></span>
      <?php endforeach; ?>
    </div>
    <p class="hint">Guidance only — confirm fertilizer and pesticide decisions with your Municipal Agriculture Office or DA and follow product labels.</p>
  </section>
</main>

<footer class="landing-footer">
  <div class="landing-wrap">
    <p><strong>CropAdvisory</strong> — ICS106 Web Systems and Technologies project. Helps Filipino small-scale farmers choose a crop and follow a stage-specific plan.</p>
    <p>Photos: Darell Dave Rodriguez and Hong Son (Pexels). Dataset: Kaggle “Crop Recommendation” by Abhishek Kumar, via the Hugging Face mirror.</p>
  </div>
</footer>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js"></script>
</body>
</html>
