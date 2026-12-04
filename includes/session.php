<?php
// includes/session.php - include FIRST on every page, before any HTML output.
if (session_status() === PHP_SESSION_NONE) {
    session_name('dentease_v2');                    // same session name as the patient pages
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Log out after 30 minutes of inactivity.
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) {
    session_unset();
    session_destroy();
    session_start();
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Your session expired. Please log in again.'];
}
// Restore the login from a "Remember me" cookie, if there is one
require_once __DIR__ . '/remember.php';
remember_autologin();

$_SESSION['last_activity'] = time();
