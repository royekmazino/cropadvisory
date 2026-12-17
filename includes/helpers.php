<?php
/** Small shared helpers: output encoding + CSRF protection. */
date_default_timezone_set('Asia/Manila');
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443)
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
    if (getenv('DB_SESSIONS') === '1') {
        require_once __DIR__ . '/db.php';
        require_once __DIR__ . '/session_store.php';
        $sessionPdo = db_pdo();
        if ($sessionPdo !== null) {
            session_set_save_handler(new DbSessionHandler($sessionPdo), true);
        }
    }
    session_start([
        'cookie_httponly' => true,   // JS cannot read the session cookie
        'cookie_samesite' => 'Lax',  // basic CSRF hardening
        'cookie_secure'   => $https, // HTTPS-only cookie on Vercel
        'use_strict_mode' => true,   // reject uninitialized session ids
    ]);
}

/** Language preference: ?lang=en|tl|ceb is stored in a 1-year cookie. */
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'tl', 'ceb'], true)) {
    setcookie('lang', $_GET['lang'], time() + 31536000, '/');
    $_COOKIE['lang'] = $_GET['lang'];
}
require_once __DIR__ . '/lang.php';

/** Escape a value for safe HTML output. */
function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): bool {
    $sent = (string)($_POST['csrf_token'] ?? '');
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $sent);
}

/** Human-readable label for a stored enum/code value. */
function enum_label(string $group, ?string $value): string {
    static $maps = [
        'stage' => [
            'seedling' => 'Seedling / Early growth', 'vegetative' => 'Vegetative (leaf growth)',
            'flowering' => 'Flowering', 'fruiting' => 'Fruiting / Maturity',
        ],
        'soil' => ['loamy' => 'Loamy', 'clay' => 'Clay', 'sandy' => 'Sandy', 'clay_loam' => 'Clay loam'],
        'season' => ['wet' => 'Wet season (Jun-Nov)', 'dry' => 'Dry season (Dec-May)', 'transition' => 'Transition'],
        'water' => [
            'low' => 'Low (rain-fed)', 'medium' => 'Medium (some irrigation)', 'high' => 'High (reliable irrigation)',
        ],
        'problem' => [
            'none' => 'None', 'pests' => 'Pest infestation', 'disease' => 'Disease symptoms',
            'yellowing' => 'Yellowing leaves', 'wilting' => 'Wilting', 'low_yield' => 'Low yield',
        ],
        'status' => ['For monitoring' => 'For monitoring', 'Done' => 'Done'],
        'role' => ['farmer' => 'Farmer', 'technician' => 'Technician', 'admin' => 'Admin'],
        'activity' => [
            'planting' => 'Planting', 'fertilizing' => 'Fertilizing', 'spraying' => 'Spraying',
            'weeding' => 'Weeding', 'irrigation' => 'Irrigation / watering', 'harvest' => 'Harvest', 'other' => 'Other',
        ],
    ];
    $value = (string)$value;
    return $maps[$group][$value] ?? ucfirst(str_replace('_', ' ', $value));
}

/** Queue a one-time session message ('ok' or 'error'). */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type === 'error' ? 'error' : 'ok', 'message' => (string)$message];
}

/** @return list<array{type:string,message:string}> */
function pull_flashes(): array {
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($flashes) ? array_values($flashes) : [];
}

/** Strict Y-m-d calendar date check (rejects 2026-02-30, 2026-13-01). */
function valid_date(string $value): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return false;
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $dt !== false && $dt->format('Y-m-d') === $value;
}

/** Neutralize spreadsheet formula prefixes in CSV cells. */
function csv_safe($value): string {
    $s = (string)$value;
    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) return "'" . $s;
    return $s;
}
