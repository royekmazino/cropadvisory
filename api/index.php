<?php
/**
 * Vercel front controller for vercel-php (PHP built-in server router).
 * All requests hit this function; static assets fall through to the built-in
 * server, and top-level *.php pages are executed from the project root.
 * Files under includes/, api/ or other folders are never executed directly.
 */
$root = dirname(__DIR__);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if ($path === '' || $path === '/') $path = '/index.php';
$candidate = realpath($root . $path);

if ($candidate !== false && str_starts_with($candidate, $root . DIRECTORY_SEPARATOR) && is_file($candidate)) {
    $isTopLevelPhp = dirname($candidate) === $root && str_ends_with($candidate, '.php');
    if ($isTopLevelPhp) {
        chdir($root);
        $_SERVER['SCRIPT_FILENAME'] = $candidate;
        $_SERVER['SCRIPT_NAME'] = '/' . basename($candidate);
        $_SERVER['PHP_SELF'] = '/' . basename($candidate);
        require $candidate;
        return true;
    }
    if (str_ends_with(strtolower($candidate), '.php')) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Not found';
        return true;
    }
    return false; // static asset: let the PHP built-in server stream it
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'Not found';
return true;
