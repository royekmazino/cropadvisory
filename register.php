<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/auth.php';

if (is_logged_in()) { header('Location: app.php'); exit; }

$pdo = db_pdo();
$errors = [];
$values = ['name' => '', 'username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid form security token. Please reload and try again.';
    } else {
        $values['name'] = trim((string)($_POST['name'] ?? ''));
        $values['username'] = trim((string)($_POST['username'] ?? ''));
        $values['email'] = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($values['name'] === '' || mb_strlen($values['name']) > 100) $errors[] = 'Please enter your full name (max 100 characters).';
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $values['username'])) $errors[] = 'Username must be 3-30 letters, numbers, or underscores.';
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 150) $errors[] = 'Please enter a valid email address.';
        if (mb_strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        if ($errors === [] && $pdo === null) {
            $errors[] = 'Database is not connected, so accounts cannot be created right now. Please start MariaDB/MySQL (see README).';
        }
        if ($errors === [] && $pdo !== null) {
            try {
                $dup = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
                $dup->execute([$values['username'], $values['email']]);
                if ($dup->fetch()) {
                    $errors[] = 'That username or email is already registered. Please log in instead.';
                } else {
                    $newId = db_insert_id($pdo,
                        'INSERT INTO users (name, username, email, password_hash) VALUES (?, ?, ?, ?)',
                        [$values['name'], $values['username'], $values['email'],
                         password_hash($password, PASSWORD_DEFAULT)]);
                    login_session($newId);
                    header('Location: app.php');
                    exit;
                }
            } catch (PDOException $e) {
                error_log('CropAdvisory register failed: ' . $e->getMessage());
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create account — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=13">
</head>
<body class="landing auth-page">
<?php require __DIR__ . '/includes/hero_bg.php'; ?>
<div class="auth-shell">
  <div class="auth-head">
    <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true"><i data-lucide="sprout"></i></span> CropAdvisory</a>
    <div class="auth-links">
      <a href="index.php">Home</a>
      <a class="btn btn-sm btn-secondary" href="login.php">Log in</a>
    </div>
  </div>
  <form id="register-form" method="post" action="register.php" class="auth-card">
    <?= csrf_field() ?>
    <h1>Create your account</h1>
    <p class="auth-sub">Save advisories, farms and reminders under one login.</p>
    <?php foreach ($errors as $err): ?><div class="error" role="alert"><?= h($err) ?></div><?php endforeach; ?>
    <div class="field">
      <label for="name"><?= h(t('full_name')) ?></label>
      <input id="name" name="name" type="text" maxlength="100" required value="<?= h($values['name']) ?>" placeholder="e.g. Maria Dela Cruz" autocomplete="name">
    </div>
    <div class="field">
      <label for="username"><?= h(t('username')) ?></label>
      <input id="username" name="username" type="text" required value="<?= h($values['username']) ?>" placeholder="3–30 letters, numbers, or _" autocomplete="username">
    </div>
    <div class="field">
      <label for="email"><?= h(t('email')) ?></label>
      <input id="email" name="email" type="email" required value="<?= h($values['email']) ?>" placeholder="you@example.com" autocomplete="email">
    </div>
    <div class="field">
      <label for="password">Password (min. 8 characters)</label>
      <input id="password" name="password" type="password" required autocomplete="new-password">
    </div>
    <div class="field">
      <label for="confirm_password"><?= h(t('confirm_password')) ?></label>
      <input id="confirm_password" name="confirm_password" type="password" required autocomplete="new-password">
    </div>
    <button type="submit" class="btn-block btn-lg"><?= h(t('register_button')) ?> <i data-lucide="arrow-right" aria-hidden="true"></i></button>
    <p class="auth-foot">Your password is stored only as a secure hash. Already have an account? <a href="login.php">Log in</a>.</p>
  </form>
</div>
<footer>CropAdvisory · ICS106 Web Systems and Technologies project</footer>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=13"></script>
</body>
</html>
