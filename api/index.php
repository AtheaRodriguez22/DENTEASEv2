<?php
// api/index.php - the single entry point on Vercel (see vercel.json). It runs the PHP page the visitor asked for.
// Vercel's PHP runtime starts one function per request, so this file picks the right page and runs it.

$root = dirname(__DIR__);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if ($path === '/' || $path === '') {
    $path = '/index.php';
}
// Only the public pages can be run. includes/, database/ and api/ are never reachable from the browser.
if (!preg_match('#^/(index\.php|(patient|admin)/[A-Za-z0-9_\-]+\.php)$#', $path)) {
    http_response_code(404);
    echo 'Not found';
    exit;
}
$target = $root . $path;
if (!is_file($target)) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

// Vercel terminates HTTPS in front of PHP; tell the pages they are on HTTPS (secure cookies).
if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
    $_SERVER['HTTPS'] = 'on';
}
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $path;
$_SERVER['SCRIPT_FILENAME'] = $target;

ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS'])) {
    ini_set('session.cookie_secure', '1');
}

require_once $root . '/includes/session-db.php';   // sessions live in Supabase, not on disk
chdir(dirname($target));
require $target;
