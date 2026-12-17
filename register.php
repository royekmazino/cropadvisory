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
                    $ins = $pdo->prepare('INSERT INTO users (name, username, email, password_hash) VALUES (?, ?, ?, ?)');
                    $ins->execute([
                        $values['name'], $values['username'], $values['email'],
                        password_hash($password, PASSWORD_DEFAULT),
                    ]);
                    login_session((int)$pdo->lastInsertId());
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
<title>Create Account — CropAdvisory</title>
<meta name="theme-color" content="#0e4a2f">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css">
</head>
<body class="auth-page">
<header class="masthead"><div class="landing-wrap masthead-inner"><a class="brand" href="index.php">CropAdvisory</a><div class="masthead-right"><a class="btn btn-sm btn-secondary" href="index.php">Home</a><a class="btn btn-sm" href="login.php">Login</a></div></div></header>
<main id="main" class="wrap"><div class="auth-wrap">
  <?php foreach ($errors as $err): ?><div class="error"><?= h($err) ?></div><?php endforeach; ?>
  <form id="register-form" method="post" action="register.php">
    <?= csrf_field() ?>
    <h2>Create account</h2>
    <div class="grid" style="grid-template-columns:1fr">
      <div><label for="name"><?= h(t('full_name')) ?></label>
        <input id="name" name="name" type="text" maxlength="100" required value="<?= h($values['name']) ?>" placeholder="e.g. Maria Dela Cruz"></div>
      <div><label for="username"><?= h(t('username')) ?></label>
        <input id="username" name="username" type="text" required value="<?= h($values['username']) ?>" placeholder="3-30 letters, numbers, or _"></div>
      <div><label for="email"><?= h(t('email')) ?></label>
        <input id="email" name="email" type="email" required value="<?= h($values['email']) ?>" placeholder="you@example.com"></div>
      <div><label for="password">Password (min. 8 characters)</label>
        <input id="password" name="password" type="password" required autocomplete="new-password"></div>
      <div><label for="confirm_password"><?= h(t('confirm_password')) ?></label>
        <input id="confirm_password" name="confirm_password" type="password" required autocomplete="new-password"></div>
    </div>
    <p><button type="submit" style="width:100%"><?= h(t('register_button')) ?> <i data-lucide="arrow-right"></i></button></p>
    <p class="hint">Your password is stored only as a secure hash in the database — never in plain text.
    Already have an account? <a href="login.php">Login here</a>.</p>
  </form>
</div></main>
<footer><strong><i data-lucide="wheat"></i> CROPADVISORY</strong></footer>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js"></script>
</body>
</html>
