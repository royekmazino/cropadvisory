<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
$currentUser = require_login();
$pdo = db_pdo();
$notice = ''; $errors = [];
$user = $currentUser;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo !== null) {
    if (!verify_csrf()) {
        $errors[] = 'Invalid form security token. Please reload and try again.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'profile') {
            $name = trim((string)($_POST['name'] ?? ''));
            if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Full name is required (max 100 chars).';
            if ($errors === []) {
                $upd = $pdo->prepare('UPDATE users SET name = ?, phone = ?, province = ?, city = ?, barangay = ? WHERE id = ?');
                $upd->execute([$name,
                    mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 30),
                    mb_substr(trim((string)($_POST['province'] ?? '')), 0, 80),
                    mb_substr(trim((string)($_POST['city'] ?? '')), 0, 80),
                    mb_substr(trim((string)($_POST['barangay'] ?? '')), 0, 80),
                    $currentUser['id']]);
                $notice = 'Profile saved. Your city/location will pre-fill the advisory form.';
                $user = array_merge($user, ['name' => $name, 'phone' => $_POST['phone'] ?? '',
                    'province' => $_POST['province'] ?? '', 'city' => $_POST['city'] ?? '', 'barangay' => $_POST['barangay'] ?? '']);
            }
        } elseif ($action === 'password') {
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->execute([$currentUser['id']]);
            $hash = $stmt->fetchColumn();
            if (!$hash || !password_verify((string)($_POST['current_password'] ?? ''), $hash)) {
                $errors[] = 'Current password is incorrect.';
            } elseif (mb_strlen((string)($_POST['new_password'] ?? '')) < 8) {
                $errors[] = 'New password must be at least 8 characters.';
            } elseif ((string)$_POST['new_password'] !== (string)($_POST['confirm_password'] ?? '')) {
                $errors[] = 'New passwords do not match.';
            } else {
                $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $upd->execute([password_hash((string)$_POST['new_password'], PASSWORD_DEFAULT), $currentUser['id']]);
                $notice = 'Password changed successfully.';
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
<title>Settings — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=12">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Settings</h1>
  <p class="hint">Profile, location, and password.</p>
</div>
<?php foreach ($errors as $e): ?><div class="error" role="alert"><?= h($e) ?></div><?php endforeach; ?>
<?php if ($notice !== ''): ?><div class="ok" role="status"><?= h($notice) ?></div><?php endif; ?>

<div class="split-2">
  <form method="post" action="settings.php" class="card">
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <h2>Profile &amp; farm location</h2>
    <p class="hint mb-14">Username <strong><?= h($user['username']) ?></strong> · Email <strong><?= h($user['email']) ?></strong> · Role <strong><?= h(enum_label('role', $user['role'] ?? 'farmer')) ?></strong></p>
    <div class="grid">
      <div><label for="name"><?= h(t('full_name')) ?></label><input id="name" name="name" required maxlength="100" value="<?= h($user['name'] ?? '') ?>"></div>
      <div><label for="phone">Mobile number</label><input id="phone" name="phone" maxlength="30" value="<?= h($user['phone'] ?? '') ?>" placeholder="09XX XXX XXXX"><p class="hint">Stored for future SMS alerts.</p></div>
      <div><label for="province"><?= h(t('province')) ?></label><input id="province" name="province" maxlength="80" value="<?= h($user['province'] ?? '') ?>"></div>
      <div><label for="city"><?= h(t('city')) ?></label><input id="city" name="city" maxlength="80" value="<?= h($user['city'] ?? '') ?>" placeholder="e.g. Lucena"></div>
      <div><label for="barangay"><?= h(t('barangay')) ?></label><input id="barangay" name="barangay" maxlength="80" value="<?= h($user['barangay'] ?? '') ?>"></div>
    </div>
    <div class="form-actions"><button type="submit"><i data-lucide="save" aria-hidden="true"></i> Save profile</button></div>
  </form>

  <form method="post" action="settings.php" class="card">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <h2>Change password</h2>
    <p class="hint mb-14">Use at least 8 characters. You will stay logged in after changing it.</p>
    <div class="grid-1">
      <div><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password"></div>
      <div><label for="new_password">New password (min. 8 characters)</label><input id="new_password" name="new_password" type="password" required autocomplete="new-password"></div>
      <div><label for="confirm_password"><?= h(t('confirm_password')) ?></label><input id="confirm_password" name="confirm_password" type="password" required autocomplete="new-password"></div>
    </div>
    <div class="form-actions"><button type="submit"><i data-lucide="key-round" aria-hidden="true"></i> Change password</button></div>
  </form>
</div>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=12"></script>
</body>
</html>
