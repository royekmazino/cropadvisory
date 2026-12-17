<?php
declare(strict_types=1);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
$currentUser = require_login();
if (!in_array($currentUser['role'] ?? 'farmer', ['admin', 'technician'], true)) {
    header('Location: app.php');
    exit;
}
$pdo = db_pdo();
$count = static function (string $sql) use ($pdo) {
    try { return $pdo ? (int)$pdo->query($sql)->fetchColumn() : 0; } catch (PDOException $e) { return 0; }
};
$usersTotal = $count('SELECT COUNT(*) FROM users');
$recordsTotal = $count('SELECT COUNT(*) FROM advisory_records');
$pendingConsult = $count("SELECT COUNT(*) FROM consultations WHERE status = 'Pending'");
$diagnosesTotal = $count('SELECT COUNT(*) FROM diagnoses');
$byCity = [];
$userRows = [];
if ($pdo !== null) {
    try {
        $byCity = $pdo->query("SELECT COALESCE(NULLIF(city,''),'(not set)') AS city, COUNT(*) AS n FROM advisory_records GROUP BY city ORDER BY n DESC LIMIT 10")->fetchAll();
        $userRows = $pdo->query('SELECT id, name, username, email, role, province, city, barangay, created_at FROM users ORDER BY created_at DESC')->fetchAll();
    } catch (PDOException $e) { $byCity = []; $userRows = []; }
}
$maxCity = $byCity ? max(array_column($byCity, 'n')) : 1;
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin / MAO — CropAdvisory</title>
<meta name="theme-color" content="#0f5a38">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="app.css?v=4">
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<main id="main" class="wrap">
<div class="page-head">
  <h1>Admin / Municipal Agriculture Office</h1>
  <p class="hint">Counts, advisories by city, and registered accounts.</p>
</div>
<section class="stats-grid">
  <div class="stat-card"><span class="stat-icon"><i data-lucide="users" aria-hidden="true"></i></span><strong><?= h((string)$usersTotal) ?></strong><small>Registered accounts</small></div>
  <div class="stat-card"><span class="stat-icon"><i data-lucide="notebook-pen" aria-hidden="true"></i></span><strong><?= h((string)$recordsTotal) ?></strong><small>Saved advisories</small></div>
  <div class="stat-card"><span class="stat-icon"><i data-lucide="messages-square" aria-hidden="true"></i></span><strong><?= h((string)$pendingConsult) ?></strong><small>Pending consultations</small></div>
  <div class="stat-card"><span class="stat-icon"><i data-lucide="stethoscope" aria-hidden="true"></i></span><strong><?= h((string)$diagnosesTotal) ?></strong><small>Leaf diagnoses submitted</small></div>
</section>

<section class="card">
  <h2>Advisories by city / municipality</h2>
  <?php if ($byCity === []): ?><p class="hint">No advisories yet.</p><?php endif; ?>
  <div class="bar-wrap">
  <?php foreach ($byCity as $r): ?>
    <div class="bar-row"><span><?= h($r['city']) ?></span>
      <span class="bar-track"><span class="bar-fill" style="display:block;width:<?= h((string)(int)round($r['n'] / $maxCity * 100)) ?>%"></span></span>
      <span><?= h($r['n']) ?></span></div>
  <?php endforeach; ?>
  </div>
  <div class="form-actions"><a class="btn btn-secondary" href="consult.php"><i data-lucide="messages-square" aria-hidden="true"></i> Open consultation inbox</a></div>
</section>

<section class="card">
  <h2>Registered accounts</h2>
  <div class="table-scroll"><table>
    <thead><tr><th>ID</th><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Location</th><th>Joined</th></tr></thead>
    <tbody>
    <?php foreach ($userRows as $u): $role = $u['role'] ?? 'farmer'; ?>
      <tr>
        <td class="num"><?= h($u['id']) ?></td>
        <td><strong><?= h($u['name']) ?></strong></td>
        <td><?= h($u['username']) ?></td>
        <td><?= h($u['email']) ?></td>
        <td><span class="badge<?= $role === 'admin' ? ' badge-yellow' : ($role === 'farmer' ? ' badge-muted' : '') ?>"><?= h(enum_label('role', $role)) ?></span></td>
        <td><?= h(trim(implode(', ', array_filter([$u['barangay'], $u['city'], $u['province']]))) ?: '—') ?></td>
        <td class="num"><?= h(substr((string)$u['created_at'], 0, 10)) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</section>
</main>
<script src="assets/vendor/lucide.min.js"></script>
<script src="app.js?v=4"></script>
</body>
</html>
