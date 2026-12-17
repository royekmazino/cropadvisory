<?php
/**
 * Environment-aware database config.
 *
 * Local dev: copy this file to config.php and fill in your local MySQL values
 * (config.php is git-ignored and never committed).
 * Vercel / Supabase: set env vars DB_DRIVER=pgsql, DB_HOST, DB_PORT, DB_NAME,
 * DB_USER, DB_PASS, DB_SSLMODE=require (DB_SESSIONS=1 for DB-backed sessions).
 * When any DB_* env var is present it takes precedence over config.php.
 */
$driver = strtolower((string)(getenv('DB_DRIVER') ?: 'mysql'));
$defaultPort = $driver === 'pgsql' ? 5432 : 3306;

return [
    'driver'  => $driver,
    'host'    => getenv('DB_HOST') ?: '127.0.0.1',
    'port'    => (int)(getenv('DB_PORT') ?: $defaultPort),
    'name'    => getenv('DB_NAME') ?: 'cropadvisory_db',
    'user'    => getenv('DB_USER') ?: 'root',
    'pass'    => getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : '',
    'sslmode' => getenv('DB_SSLMODE') ?: '',
];
