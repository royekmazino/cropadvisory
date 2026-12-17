<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/auth.php';

if (is_logged_in()) { header('Location: app.php'); exit; }

$pdo = db_pdo();
$error = '';
$next = safe_next($_GET['next'] ?? 'app.php');
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $next = safe_next($_POST['next'] ?? 'app.php');
    if (!verify_csrf()) {
        $error = 'Invalid form security token. Please reload and try again.';
    } elseif ($pdo === null) {
        $error = 'Database is not connected, so login is unavailable right now. Please start MariaDB/MySQL (see README).';
    } else {
        $identifier = trim((string)($_POST['identifier'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        try {
            $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE username = ? OR email = ?');
            $stmt->execute([$identifier, $identifier]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password_hash'])) {
                login_session((int)$user['id']);
                header('Location: ' . $next);
                exit;
            }
            $error = 'Invalid username/email or password. Please try again.';
        } catch (PDOException $e) {
            error_log('CropAdvisory login failed: ' . $e->getMessage());
            $error = 'Login failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=11">
</head>
<body class="landing auth-page">
<?php require __DIR__ . '/includes/hero_bg.php'; ?>
<div class="auth-shell">
  <div class="auth-head">
    <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true"><i data-lucide="sprout"></i></span> CropAdvisory</a>
    <div class="auth-links">
      <a href="index.php">Home</a>
      <a class="btn btn-sm" href="register.php">Create account</a>
    </div>
  </div>
  <form method="post" action="login.php" class="auth-card">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= h($next) ?>">
    <h1><?= h(t('welcome_back')) ?></h1>
    <p class="auth-sub">Log in to see your saved advisories, farms and reminders.</p>
    <?php if ($error !== ''): ?><div class="error" role="alert"><?= h($error) ?></div><?php endif; ?>
    <div class="field">
      <label for="identifier"><?= h(t('username')) ?> or <?= h(t('email')) ?></label>
      <input id="identifier" name="identifier" type="text" required value="<?= h($identifier) ?>" autocomplete="username" autofocus>
    </div>
    <div class="field">
      <label for="password"><?= h(t('password')) ?></label>
      <input id="password" name="password" type="password" required autocomplete="current-password">
    </div>
    <button type="submit" class="btn-block btn-lg"><?= h(t('login_button')) ?> <i data-lucide="arrow-right" aria-hidden="true"></i></button>
    <p class="auth-foot">New to CropAdvisory? <a href="register.php">Create an account</a> — your advisories stay tied to your login.</p>
  </form>
</div>
<footer>CropAdvisory · ICS106 Web Systems and Technologies project</footer>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=11"></script>
</body>
</html>
