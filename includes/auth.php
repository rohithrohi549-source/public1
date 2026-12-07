<?php
require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}
function is_user_logged_in(): bool { return !empty($_SESSION['user_id']); }
function is_admin_logged_in(): bool { return !empty($_SESSION['admin_id']); }
function require_admin(): void { if (!is_admin_logged_in()) { header('Location: ' . BASE_URL . '/admin/index.php'); exit; } }
/** Where to send a user right after login/registration (e.g. back to checkout). */
function after_login_url(): string {
    $t = $_SESSION['after_login'] ?? ''; unset($_SESSION['after_login']);
    return BASE_URL . '/' . (preg_match('#^[a-z0-9_/-]+\.php$#i', $t) ? $t : 'user/dashboard.php');
}
function require_user(): void { if (!is_user_logged_in()) { header('Location: ' . BASE_URL . '/login.php'); exit; } }

// Simple login throttle (5 failures -> 5 minute lock). Per session; a server-side limiter can be added later.
function login_throttled(string $k): bool { return (($_SESSION['throttle'][$k]['until'] ?? 0) > time()); }
function login_fail(string $k): void {
    $t = $_SESSION['throttle'][$k] ?? ['n' => 0, 'until' => 0]; $t['n']++;
    if ($t['n'] >= 5) { $t['n'] = 0; $t['until'] = time() + 300; }
    $_SESSION['throttle'][$k] = $t; usleep(400000);
}
function login_clear(string $k): void { unset($_SESSION['throttle'][$k]); }
