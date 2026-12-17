<?php
/**
 * Session-store check (CLI). Run: php tests/session_check.php
 * Verifies the DB-backed session handler round-trips through `php_sessions`
 * when DB_SESSIONS=1 (needs a reachable DB from includes/config.php or env).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/session_store.php';

$pdo = db_pdo();
if ($pdo === null) { fwrite(STDERR, "SKIP: database not reachable\n"); exit(0); }

$handler = new DbSessionHandler($pdo);
$id = 'test_' . bin2hex(random_bytes(8));
$payload = 'user_id|i:42;csrf_token|s:8:"abc12345";';
$ok = $handler->write($id, $payload);
$read = $handler->read($id);
$ok = $ok && $read === $payload;
$handler->write($id, $payload . 'x');
$ok = $ok && $handler->read($id) === $payload . 'x';
$ok = $ok && $handler->destroy($id);
$ok = $ok && $handler->read($id) === '';

echo ($ok ? "PASS" : "FAIL") . " DbSessionHandler round-trip\n";
exit($ok ? 0 : 1);
