<?php
// ─── logout.php ───────────────────────────────────────────────────────
// Location: apps/events/api/logout.php  (3 levels below SITE_ROOT).
// The bootstrap starts the session (name events_sid, private save path).
define('APP_NAME', 'events');
require_once dirname(__DIR__, 3) . '/config/bootstrap.php';

// Destroy the session completely
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    // These params were set by the bootstrap, so they match the login cookie.
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $p['path'],
        'domain'   => $p['domain'],
        'secure'   => $p['secure'],
        'httponly' => $p['httponly'],
        'samesite' => $p['samesite'] ?? 'Lax',
    ]);
}
session_destroy();

header('Location: ../login.php');
exit;