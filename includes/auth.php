<?php
/**
 * Authentication helpers.
 * Accounts live in the MySQL `users` table (passwords stored only as
 * password_hash() digests - never plaintext). Login state lives in the
 * PHP session; the session id is regenerated on login/register to
 * prevent session fixation.
 */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';

/** Currently logged-in user row, or null when logged out / DB unavailable. */
function current_user(): ?array {
    static $user = null;
    static $checked = false;
    if ($checked) return $user;
    $checked = true;

    $uid = $_SESSION['user_id'] ?? null;
    if (!$uid || !ctype_digit((string)$uid)) return null;

    $pdo = db_pdo();
    if ($pdo === null) return null;
    try {
        $stmt = $pdo->prepare('SELECT id, name, username, email, role, phone, province, city, barangay, created_at FROM users WHERE id = ?');
        $stmt->execute([(int)$uid]);
        $row = $stmt->fetch();
        $user = $row ?: null;
        if (!$user) unset($_SESSION['user_id']); // stale session for a deleted account
    } catch (PDOException $e) {
        error_log('CropAdvisory current_user failed: ' . $e->getMessage());
        $user = null;
    }
    return $user;
}

function is_logged_in(): bool {
    return current_user() !== null;
}

/**
 * Require a logged-in user. Redirects to login.php otherwise, remembering
 * the intended local destination (?next=...) so the user returns there
 * after logging in. Only simple local page paths are accepted as `next`.
 */
function require_login(): array {
    $user = current_user();
    if ($user !== null) return $user;

    $next = 'app.php';
    $candidate = $_SERVER['REQUEST_URI'] ?? '';
    $path = parse_url((string)$candidate, PHP_URL_PATH) ?: '';
    $base = basename($path);
    if (in_array($base, ['app.php', 'records.php', 'detail.php'], true)) {
        $next = $base;
        $query = parse_url((string)$candidate, PHP_URL_QUERY);
        if ($query) $next .= '?' . $query;
    }
    header('Location: login.php?next=' . urlencode($next));
    exit;
}

/** Start a fresh authenticated session for the given user id. */
function login_session(int $userId): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    unset($_SESSION['csrf_token']); // rotate CSRF token with the new session
}

/** End the session completely (also expires the session cookie). */
function logout_session(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Validate a post-login redirect target (local app pages only). */
function safe_next($next): string {
    $next = (string)($next ?? '');
    $base = basename(parse_url($next, PHP_URL_PATH) ?: '');
    if (!in_array($base, ['app.php', 'records.php', 'detail.php'], true)) {
        return 'app.php';
    }
    $query = parse_url($next, PHP_URL_QUERY);
    return $query ? $base . '?' . $query : $base;
}
