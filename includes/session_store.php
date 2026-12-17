<?php
if (!class_exists('DbSessionHandler')) {
/**
 * DB-backed PHP session handler (table `php_sessions`).
 * Enabled with env DB_SESSIONS=1 so sessions survive across serverless
 * instances on Vercel. Falls back to file sessions when not enabled.
 */
class DbSessionHandler implements SessionHandlerInterface {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function open(string $path, string $name): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    public function read(string $id): string|false {
        try {
            $sql = db_driver() === 'pgsql'
                ? "SELECT convert_from(data, 'UTF8') AS d FROM php_sessions WHERE id = ?"
                : 'SELECT data AS d FROM php_sessions WHERE id = ?';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) return '';
            $data = $row['d'] ?? '';
            if (is_resource($data)) $data = stream_get_contents($data);
            return (string)$data;
        } catch (Throwable $e) {
            error_log('CropAdvisory session read failed: ' . $e->getMessage());
            return '';
        }
    }

    public function write(string $id, string $data): bool {
        try {
            if (db_driver() === 'pgsql') {
                $sql = "INSERT INTO php_sessions (id, data, last_activity) VALUES (?, convert_to(?, 'UTF8'), ?)
                        ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, last_activity = EXCLUDED.last_activity";
            } else {
                $sql = 'INSERT INTO php_sessions (id, data, last_activity) VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE data = VALUES(data), last_activity = VALUES(last_activity)';
            }
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id, $data, time()]);
            return true;
        } catch (Throwable $e) {
            error_log('CropAdvisory session write failed: ' . $e->getMessage());
            return false;
        }
    }

    public function destroy(string $id): bool {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM php_sessions WHERE id = ?');
            $stmt->execute([$id]);
            return true;
        } catch (Throwable $e) {
            error_log('CropAdvisory session destroy failed: ' . $e->getMessage());
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM php_sessions WHERE last_activity < ?');
            $stmt->execute([time() - $max_lifetime]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            error_log('CropAdvisory session gc failed: ' . $e->getMessage());
            return false;
        }
    }
}
}
