<?php
// Shared admin session handling. Include this before any output.
const ADMIN_IDLE_LIMIT = 1800; // seconds (30 minutes)

ini_set('session.gc_maxlifetime', (string) ADMIN_IDLE_LIMIT);
session_start([
    'cookie_lifetime' => 0,
    'cookie_secure'   => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict'
]);

/** Returns 'ok', 'guest' or 'timeout', and refreshes the idle timer when 'ok'. */
function admin_status(): string
{
    if (!isset($_SESSION['user_id']) || empty($_SESSION['admin_logged_in'])) {
        return 'guest';
    }
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > ADMIN_IDLE_LIMIT) {
        session_unset();
        session_destroy();
        return 'timeout';
    }
    $_SESSION['last_activity'] = time();
    return 'ok';
}

/** For admin pages: sends anyone who is not logged in to the login page. */
function require_admin_page(): void
{
    $status = admin_status();
    if ($status !== 'ok') {
        header('Location: admin-login.php' . ($status === 'timeout' ? '?timeout=1' : ''));
        exit;
    }
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
