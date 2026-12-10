<?php
// includes/remember.php - "Remember me" (long-lived login cookie) for DentEase.
// The cookie holds "selector:validator". Only a SHA-256 hash of the validator is stored in the
// `auth_tokens` table, so a leaked database cannot be used to log in. The table is created by database/supabase-schema.sql.
require_once __DIR__ . '/pdo.php';

const REMEMBER_COOKIE = 'dentease_remember';
const REMEMBER_DAYS   = 30;

function remember_set_cookie(string $value, int $expires): void
{
    setcookie(REMEMBER_COOKIE, $value, [
        'expires'  => $expires,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** Create a token for this user and send the cookie. Call right after a successful login. */
function remember_issue(int $userId): void
{
    try {
        $selector  = bin2hex(random_bytes(9));      // 18 chars
        $validator = bin2hex(random_bytes(32));
        db()->prepare(
            'INSERT INTO auth_tokens (user_id, selector, token_hash, expires_at)
             VALUES (?, ?, ?, NOW() + INTERVAL \'' . REMEMBER_DAYS . ' days\')'
        )->execute([$userId, $selector, hash('sha256', $validator)]);
        remember_set_cookie($selector . ':' . $validator, time() + REMEMBER_DAYS * 86400);
    } catch (Throwable $e) {
        // table missing or DB problem: the login still works, it just is not remembered
    }
}

/** Delete this browser's token and cookie. Call on logout. */
function remember_forget(): void
{
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if ($cookie !== '') {
        $selector = explode(':', $cookie, 2)[0];
        try {
            db()->prepare('DELETE FROM auth_tokens WHERE selector = ?')->execute([$selector]);
        } catch (Throwable $e) {
        }
        remember_set_cookie('', time() - 3600);
        unset($_COOKIE[REMEMBER_COOKIE]);
    }
}

/** If there is no session but a valid remember cookie, log the user in again. Needs session_start() first. */
function remember_autologin(): void
{
    if (!empty($_SESSION['user_id'])) {
        return;
    }
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if ($cookie === '' || strpos($cookie, ':') === false) {
        return;
    }
    [$selector, $validator] = explode(':', $cookie, 2);

    try {
        $st = db()->prepare(
            'SELECT t.id, t.token_hash, u.user_id, u.full_name, u.email, u.role, u.status
             FROM auth_tokens t JOIN users u ON u.user_id = t.user_id
             WHERE t.selector = ? AND t.expires_at > NOW()'
        );
        $st->execute([$selector]);
        $row = $st->fetch();

        if (!$row || !hash_equals($row['token_hash'], hash('sha256', $validator)) || $row['status'] === 'disabled') {
            if ($row) {
                db()->prepare('DELETE FROM auth_tokens WHERE id = ?')->execute([$row['id']]);
            }
            remember_set_cookie('', time() - 3600);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user_id']    = (int) $row['user_id'];
        $_SESSION['user_name']  = $row['full_name'];
        $_SESSION['user_email'] = $row['email'];
        $_SESSION['role']       = $row['role'];

        // Replace the used token with a fresh one
        db()->prepare('DELETE FROM auth_tokens WHERE id = ?')->execute([$row['id']]);
        remember_issue((int) $row['user_id']);
    } catch (Throwable $e) {
        // table missing: ignore
    }
}
