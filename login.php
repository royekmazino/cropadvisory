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
<meta name="theme-color" content="#0e4a2f">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css">
</head>
<body class="auth-page">
<header class="masthead"><div class="landing-wrap masthead-inner"><a class="brand" href="index.php">CropAdvisory</a><div class="masthead-right"><a class="btn btn-sm btn-secondary" href="index.php">Home</a><a class="btn btn-sm" href="register.php">Create Account</a></div></div></header>
<main id="main" class="wrap"><div class="auth-wrap">
  <?php if ($error !== ''): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
  <form method="post" action="login.php">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= h($next) ?>">
    <h2><?= h(t('welcome_back')) ?> <i data-lucide="hand"></i></h2>
    <div class="grid" style="grid-template-columns:1fr">
      <div><label for="identifier"><?= h(t('username')) ?> / <?= h(t('email')) ?></label>
        <input id="identifier" name="identifier" type="text" required value="<?= h($identifier) ?>" autocomplete="username"></div>
      <div><label for="password"><?= h(t('password')) ?></label>
        <input id="password" name="password" type="password" required autocomplete="current-password"></div>
    </div>
    <p><button type="submit" style="width:100%"><?= h(t('login_button')) ?> <i data-lucide="arrow-right"></i></button></p>
    <p class="hint">New to CropAdvisory? <a href="register.php">Create an account</a> — it is saved permanently in the database, so your advisories stay yours.</p>
  </form>
</div></main>
<footer><strong><i data-lucide="wheat"></i> CROPADVISORY</strong></footer>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js"></script>
</body>
</html>
