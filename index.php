<?php
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/crops.php';
$loggedIn = is_logged_in();
$previewRows = [
    ['Rice (Palay)', 100, true],
    ['Banana (Saging)', 93, false],
    ['Coconut (Niyog)', 78.8, false],
    ['Corn (Mais)', 77.8, false],
];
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
<link rel="stylesheet" href="app.css?v=5">
</head>
<body class="landing">
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true"><i data-lucide="sprout"></i></span> CropAdvisory</a>
    <nav class="top-links" aria-label="Main">
      <a class="top-link" href="#how">How it works</a>
      <a class="top-link" href="#tools">Field tools</a>
      <a class="top-link" href="#crops">Crops</a>
      <span class="lang-switch" role="group" aria-label="Language">
        <a href="?lang=en"<?= current_lang() === 'en' ? ' aria-current="true"' : '' ?>>EN</a>
        <a href="?lang=tl"<?= current_lang() === 'tl' ? ' aria-current="true"' : '' ?>>TL</a>
        <a href="?lang=ceb"<?= current_lang() === 'ceb' ? ' aria-current="true"' : '' ?>>CEB</a>
      </span>
      <?php if ($loggedIn): ?>
        <a class="btn btn-sm" href="app.php">Open CropAdvisory</a>
      <?php else: ?>
        <a href="login.php">Log in</a>
        <a class="btn btn-sm" href="register.php">Create account</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main id="main">
  <section class="hero landing-wrap">
    <div class="hero-grid">
      <div class="hero-copy">
        <p class="kicker"><i data-lucide="sprout" aria-hidden="true"></i> Built for Filipino small-scale farmers</p>
        <h1>Know what to plant. Know what to apply.</h1>
        <p class="lede">Tell us about your soil, the season, your water supply and your farm area. CropAdvisory ranks the crops that fit, then works out the fertilizer for your crop stage.</p>
        <div class="hero-actions">
          <a class="btn btn-lg" href="<?= $loggedIn ? 'app.php' : 'login.php' ?>"><?= $loggedIn ? h(t('continue_app')) : 'Get an advisory' ?> <i data-lucide="arrow-right" aria-hidden="true"></i></a>
          <a class="btn btn-secondary btn-lg" href="#how">How it works</a>
        </div>
        <div class="hero-facts">
          <div class="fact"><strong>8</strong><span>core crops with full advice</span></div>
          <div class="fact"><strong>22</strong><span>crops ranked from soil tests</span></div>
          <div class="fact"><strong>2,200</strong><span>dataset rows behind the ranking</span></div>
          <div class="fact"><strong>86.6%</strong><span>held-out accuracy</span></div>
        </div>
      </div>
      <div class="hero-art">
        <div class="preview-card" aria-label="Sample advisory output">
          <span class="preview-tag"><i></i> Sample advisory</span>
          <div class="preview-head">
            <div>
              <h2>Rice (Palay)</h2>
              <p>Vegetative stage · 1 hectare · wet season</p>
            </div>
            <div class="seal" aria-hidden="true"><strong>100</strong><span>Highly suitable</span></div>
          </div>
          <div class="preview-npk">
            <div class="preview-stat"><span>Nitrogen (N)</span><strong>48 kg</strong></div>
            <div class="preview-stat"><span>Phosphorus (P₂O₅)</span><strong>0 kg</strong></div>
            <div class="preview-stat"><span>Potassium (K₂O)</span><strong>18 kg</strong></div>
          </div>
          <div class="rank-list" aria-hidden="true">
            <?php foreach ($previewRows as $i => [$name, $score, $chosen]): ?>
              <div class="rank-row<?= $chosen ? ' is-chosen' : '' ?>">
                <span class="rank-name"><?= h($name) ?></span>
                <span class="rank-track"><span class="rank-fill<?= $i === 0 ? ' top' : '' ?>" style="width:<?= h((string)$score) ?>%"></span></span>
                <span class="rank-score"><?= h((string)$score) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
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

  <section class="photo-band">
    <figure>
      <img src="assets/hero-farmers.jpg" alt="Farmers working in a green Philippine rice field" loading="lazy" width="1920" height="1280">
    </figure>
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
      <p>Photos: Darell Dave Rodriguez and Hong Son (Pexels).</p>
      <p>Dataset: Kaggle “Crop Recommendation” by Abhishek Kumar, via the Hugging Face mirror.</p>
    </div>
  </div>
  <div class="landing-lowdata" id="lowdata-slot"></div>
</footer>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=5"></script>
</body>
</html>
