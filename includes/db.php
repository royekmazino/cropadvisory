<?php
if (!function_exists('db_config')) {
/**
 * Database connection (MySQL/MariaDB locally, PostgreSQL/Supabase in production).
 *
 * Config precedence: any DB_* environment variable (see config.example.php)
 * wins over includes/config.php. Returns null (instead of dying) when the DB
 * is unreachable so pages degrade gracefully with a generic notice.
 */
function db_config(): array {
    static $cfg = null;
    if ($cfg !== null) return $cfg;

    $useEnv = getenv('DB_DRIVER') !== false || getenv('DB_HOST') !== false
        || getenv('DB_NAME') !== false || getenv('DB_USER') !== false;
    $file = __DIR__ . '/config.php';
    if ($useEnv || !is_file($file)) $file = __DIR__ . '/config.example.php';
    $loaded = require $file;

    $cfg = array_merge([
        'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
        'name' => 'cropadvisory_db', 'user' => 'root', 'pass' => '', 'sslmode' => '',
    ], is_array($loaded) ? $loaded : []);
    return $cfg;
}

/** Active driver: 'mysql' or 'pgsql'. */
function db_driver(): string {
    $d = strtolower((string)(db_config()['driver'] ?? 'mysql'));
    return ($d === 'pgsql' || $d === 'postgres') ? 'pgsql' : 'mysql';
}

function db_pdo(): ?PDO {
    static $pdo = null;
    static $tried = false;
    if ($tried) return $pdo;
    $tried = true;

    $cfg = db_config();
    $driver = db_driver();
    try {
        if ($driver === 'pgsql') {
            $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;connect_timeout=8',
                $cfg['host'], (int)$cfg['port'], $cfg['name']);
            if (!empty($cfg['sslmode'])) $dsn .= ';sslmode=' . $cfg['sslmode'];
            $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Supabase transaction pooler (6543) works with emulated prepares.
                PDO::ATTR_EMULATE_PREPARES   => true,
            ]);
            $pdo->exec("SET TIME ZONE 'Asia/Manila'");
        } else {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $cfg['host'], $cfg['port'], $cfg['name']);
            $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // real prepared statements
            ]);
        }
    } catch (PDOException $e) {
        error_log('CropAdvisory DB connection failed: ' . $e->getMessage());
        $pdo = null;
    }
    return $pdo;
}

/**
 * Run an INSERT and return the new row id. PostgreSQL needs RETURNING id
 * (lastInsertId is unreliable there); MySQL uses lastInsertId().
 */
function db_insert_id(PDO $pdo, string $sql, array $params = []): int {
    if (db_driver() === 'pgsql') {
        $stmt = $pdo->prepare(rtrim($sql, "; \n\r\t") . ' RETURNING id');
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$pdo->lastInsertId();
}

/** Store a diagnosis photo blob (BYTEA on PostgreSQL, MEDIUMBLOB on MySQL). */
function db_photo_store(PDO $pdo, int $diagnosisId, string $mime, string $bytes): void {
    if (db_driver() === 'pgsql') {
        // Base64 avoids NUL bytes / escaping problems in emulated-prepared literals.
        $stmt = $pdo->prepare("INSERT INTO diagnosis_photos (diagnosis_id, mime, data) VALUES (?, ?, decode(?, 'base64'))");
        $stmt->execute([$diagnosisId, $mime, base64_encode($bytes)]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO diagnosis_photos (diagnosis_id, mime, data) VALUES (?, ?, ?)');
        $stmt->execute([$diagnosisId, $mime, $bytes]);
    }
}

/** @return array{mime:string,data:string}|null */
function db_photo_fetch(PDO $pdo, int $diagnosisId): ?array {
    if (db_driver() === 'pgsql') {
        $stmt = $pdo->prepare("SELECT mime, encode(data, 'base64') AS b64 FROM diagnosis_photos WHERE diagnosis_id = ?");
        $stmt->execute([$diagnosisId]);
        $row = $stmt->fetch();
        if (!$row) return null;
        $raw = base64_decode((string)$row['b64'], true);
        return ['mime' => (string)$row['mime'], 'data' => $raw === false ? '' : $raw];
    }
    $stmt = $pdo->prepare('SELECT mime, data FROM diagnosis_photos WHERE diagnosis_id = ?');
    $stmt->execute([$diagnosisId]);
    $row = $stmt->fetch();
    if (!$row) return null;
    $data = $row['data'];
    if (is_resource($data)) $data = stream_get_contents($data);
    return ['mime' => (string)$row['mime'], 'data' => (string)$data];
}
}
