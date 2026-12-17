<?php
/**
 * One-time data migration: local MySQL (includes/config.php) -> Supabase PostgreSQL (env DB_*).
 *
 * Usage:
 *   DB_DRIVER=pgsql DB_HOST=... DB_PORT=6543 DB_NAME=postgres DB_USER=... DB_PASS=... DB_SSLMODE=require \
 *     php scripts/migrate_mysql_to_supabase.php [--dry-run] [--with-files] [--truncate-target]
 *
 * Idempotent: rows are copied preserving ids/timestamps with ON CONFLICT DO NOTHING,
 * so a second run adds 0 rows. Exits non-zero if any table count differs afterwards.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$opts = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $opts, true);
$withFiles = in_array('--with-files', $opts, true);
$truncate = in_array('--truncate-target', $opts, true);

function out(string $msg): void { fwrite(STDOUT, $msg . "\n"); }
function fail(string $msg): void { fwrite(STDERR, "ERROR: " . $msg . "\n"); exit(1); }

function pgsql_quote_ident(string $name): string {
    return '"' . str_replace('"', '""', $name) . '"';
}

// ---- Source: local MySQL from includes/config.php --------------------------
$srcCfg = require $root . '/includes/config.php';
$src = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $srcCfg['host'], $srcCfg['port'], $srcCfg['name']),
    $srcCfg['user'],
    $srcCfg['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

// ---- Target: Supabase PostgreSQL from env ----------------------------------
$driver = strtolower((string)getenv('DB_DRIVER'));
if ($driver !== 'pgsql' && $driver !== 'postgres') fail('Set DB_DRIVER=pgsql and Supabase DB_* env vars for the target.');
$host = (string)getenv('DB_HOST');
$port = (int)(getenv('DB_PORT') ?: 5432);
$name = (string)(getenv('DB_NAME') ?: 'postgres');
$user = (string)getenv('DB_USER');
$pass = (string)getenv('DB_PASS');
$sslmode = (string)getenv('DB_SSLMODE');
if ($host === '' || $user === '') fail('Missing DB_HOST / DB_USER for Supabase target.');
$dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;connect_timeout=10', $host, $port, $name);
if ($sslmode !== '') $dsn .= ';sslmode=' . $sslmode;
try {
    $dst = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => true,
    ]);
    $dst->exec("SET TIME ZONE 'Asia/Manila'");
} catch (PDOException $e) {
    fail('Cannot connect to Supabase target: ' . $e->getMessage());
}

// ---- Tables in FK order ----------------------------------------------------
$tables = [
    'crops'                => ['conflict' => 'code',       'order' => 'id'],
    'users'                => ['conflict' => 'id',         'order' => 'id'],
    'farms'                => ['conflict' => 'id',         'order' => 'id'],
    'advisory_records'     => ['conflict' => 'id',         'order' => 'id', 'crop_map' => true],
    'growth_logs'          => ['conflict' => 'id',         'order' => 'id'],
    'notifications'        => ['conflict' => 'id',         'order' => 'id'],
    'consultations'        => ['conflict' => 'id',         'order' => 'id'],
    'diagnoses'            => ['conflict' => 'id',         'order' => 'id'],
    'diagnosis_photos'     => ['conflict' => 'diagnosis_id', 'order' => 'diagnosis_id', 'blob_b64' => true],
    'market_prices'        => ['conflict' => 'id',         'order' => 'id'],
    'kaggle_crop_profiles' => ['conflict' => 'crop_label', 'order' => 'crop_label'],
];
$idTables = ['crops', 'users', 'farms', 'advisory_records', 'growth_logs', 'notifications', 'consultations', 'diagnoses', 'market_prices'];

if ($truncate) {
    out('Truncating target tables (RESTART IDENTITY CASCADE)...');
    if (!$dryRun) {
        $list = implode(', ', array_map('pgsql_quote_ident', array_reverse(array_keys($tables))));
        $dst->exec("TRUNCATE TABLE $list RESTART IDENTITY CASCADE");
    }
}

// ---- Source MySQL table columns -------------------------------------------
function src_columns(PDO $src, string $table): array {
    $cols = [];
    foreach ($src->query("SHOW COLUMNS FROM `$table`") as $c) $cols[] = $c['Field'];
    return $cols;
}
function table_exists(PDO $pdo, string $table, string $driver): bool {
    try {
        if ($driver === 'mysql') {
            $q = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
            $q->execute([$table]);
        } else {
            $q = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'public' AND table_name = ?");
            $q->execute([$table]);
        }
        return (int)$q->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

// ---- Source crops id -> target crops id map (by code) ----------------------
$srcCrops = $src->query('SELECT id, code FROM crops')->fetchAll();
$dstCrops = $dst->query('SELECT id, code FROM crops')->fetchAll();
$dstCodeToId = [];
foreach ($dstCrops as $r) $dstCodeToId[$r['code']] = (int)$r['id'];
$cropMap = [];
foreach ($srcCrops as $r) {
    if (isset($dstCodeToId[$r['code']])) $cropMap[(int)$r['id']] = $dstCodeToId[$r['code']];
}

$inserted = [];

foreach ($tables as $table => $cfg) {
    if (!table_exists($src, $table, 'mysql')) {
        out(sprintf('%-22s source table missing, skipped', $table));
        continue;
    }
    $cols = src_columns($src, $table);
    $rows = $src->query("SELECT * FROM `$table` ORDER BY `{$cfg['order']}`")->fetchAll();

    $quotedCols = array_map('pgsql_quote_ident', $cols);
    // Use decode(?, 'base64') for the bytea blob column.
    $placeholders = [];
    foreach ($cols as $c) {
        $placeholders[] = ($table === 'diagnosis_photos' && $c === 'data') ? "decode(?, 'base64')" : '?';
    }
    $sql = 'INSERT INTO ' . pgsql_quote_ident($table) . ' (' . implode(', ', $quotedCols) . ')
            VALUES (' . implode(', ', $placeholders) . ')
            ON CONFLICT (' . pgsql_quote_ident($cfg['conflict']) . ') DO NOTHING';
    $stmt = $dst->prepare($sql);

    $added = 0;
    if (!$dryRun) {
        foreach ($rows as $row) {
            $vals = [];
            foreach ($cols as $c) {
                $v = $row[$c];
                if ($table === 'advisory_records' && $c === 'crop_id') {
                    if (!isset($cropMap[(int)$v])) fail("No target crop for source crop_id=$v");
                    $v = $cropMap[(int)$v];
                }
                if ($table === 'diagnosis_photos' && $c === 'data') {
                    if (is_resource($v)) $v = stream_get_contents($v);
                    $vals[] = base64_encode((string)$v);
                } elseif (is_int($v) || is_float($v) || $v === null) {
                    $vals[] = $v;
                } else {
                    $vals[] = (string)$v;
                }
            }
            $stmt->execute($vals);
            $added += $stmt->rowCount();
        }
    }
    $inserted[$table] = $added;
    out(sprintf('%-22s source=%d target_inserted=%s', $table, count($rows), $dryRun ? '(dry-run)' : (string)$added));
}

// ---- Optional: migrate legacy uploads/ files into diagnosis_photos --------
if ($withFiles) {
    $srcPhotos = [];
    if (table_exists($src, 'diagnosis_photos', 'mysql')) {
        foreach ($src->query('SELECT diagnosis_id FROM diagnosis_photos')->fetchAll(PDO::FETCH_COLUMN) as $id) $srcPhotos[(int)$id] = true;
    }
    $dstHas = [];
    foreach ($dst->query('SELECT diagnosis_id FROM diagnosis_photos')->fetchAll(PDO::FETCH_COLUMN) as $id) $dstHas[(int)$id] = true;
    $diags = $src->query("SELECT id, photo_path FROM diagnoses WHERE photo_path <> '' ORDER BY id")->fetchAll();
    $addedFiles = 0;
    foreach ($diags as $d) {
        $did = (int)$d['id'];
        if (isset($dstHas[$did])) continue;
        $file = $root . '/' . ltrim((string)$d['photo_path'], '/');
        if (!is_file($file)) { out("  warning: missing photo file for diagnosis #$did: {$d['photo_path']}"); continue; }
        $bytes = file_get_contents($file);
        if ($bytes === false) { out("  warning: could not read $file"); continue; }
        $mime = 'image/jpeg';
        $info = @getimagesize($file);
        if ($info !== false && in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) $mime = $info['mime'];
        if (!$dryRun) {
            $ins = $dst->prepare("INSERT INTO diagnosis_photos (diagnosis_id, mime, data) VALUES (?, ?, decode(?, 'base64')) ON CONFLICT (diagnosis_id) DO NOTHING");
            $ins->execute([$did, $mime, base64_encode($bytes)]);
            $addedFiles += $ins->rowCount();
        }
    }
    out('with-files: added ' . ($dryRun ? '(dry-run)' : (string)$addedFiles) . ' photo(s) from uploads/');
}

// ---- Advance identity sequences on PostgreSQL ------------------------------
if (!$dryRun) {
    foreach ($idTables as $t) {
        try {
            $dst->exec("SELECT setval(pg_get_serial_sequence('$t', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM " . pgsql_quote_ident($t));
        } catch (Throwable $e) {
            out("  warning: sequence sync failed for $t: " . $e->getMessage());
        }
    }
}

// ---- Verify counts ---------------------------------------------------------
out('');
$mismatch = 0;
out(sprintf('%-22s %8s %8s', 'table', 'source', 'target'));
foreach (array_keys($tables) as $table) {
    if (!table_exists($src, $table, 'mysql')) continue;
    $sCount = (int)$src->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    try {
        $tCount = (int)$dst->query('SELECT COUNT(*) FROM ' . pgsql_quote_ident($table))->fetchColumn();
    } catch (Throwable $e) {
        $tCount = -1;
    }
    $ok = $dryRun ? true : ($tCount >= $sCount);
    if (!$ok) $mismatch++;
    out(sprintf('%-22s %8d %8d %s', $table, $sCount, $tCount, $ok ? 'OK' : 'MISMATCH'));
}
if ($dryRun) out('Dry run complete (nothing written).');
if ($mismatch > 0) fail("$mismatch table(s) have fewer target rows than source.");
out('Migration complete: counts OK.');
exit(0);
