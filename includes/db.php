<?php
/**
 * Database connection (MySQL/MariaDB via PDO).
 * Settings come from includes/config.php (git-ignored). Copy
 * config.example.php to config.php and edit credentials there.
 *
 * Returns null (instead of dying) when the DB is unreachable so pages can
 * degrade gracefully with a generic notice - detailed PDO errors are
 * never shown to the user (security: avoid exposing system details).
 */
function db_pdo(): ?PDO {
    static $pdo = null;
    static $tried = false;
    if ($tried) return $pdo;
    $tried = true;

    $configFile = __DIR__ . '/config.php';
    if (!is_file($configFile)) $configFile = __DIR__ . '/config.example.php';
    $cfg = require $configFile;

    try {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $cfg['host'], $cfg['port'], $cfg['name']);
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // real prepared statements
        ]);
    } catch (PDOException $e) {
        error_log('CropAdvisory DB connection failed: ' . $e->getMessage());
        $pdo = null;
    }
    return $pdo;
}
