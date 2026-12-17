<?php
/** Small shared helpers: output encoding + CSRF protection. */
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,   // JS cannot read the session cookie
        'cookie_samesite' => 'Lax',  // basic CSRF hardening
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
