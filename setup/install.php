<?php
// One-time admin setup. Protected by SETUP_KEY (from config.local.php) and locks itself after use.
require_once __DIR__ . '/../includes/functions.php';
$lock = ROOT_PATH . '/private/setup.lock';
function setup_page(string $body): void {
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="bg-light"><div class="container py-5" style="max-width:520px"><div class="card shadow-sm"><div class="card-body p-4">'
        . $body . '</div></div></div></body></html>';
    exit;
}
if (file_exists($lock)) { http_response_code(403); setup_page('<h1 class="h4">Setup already completed</h1><p>Delete the <code>setup</code> folder from your server.</p>'); }
if (!defined('SETUP_KEY') || strlen(SETUP_KEY) < 16 || SETUP_KEY === 'change-this-to-a-long-random-string') {
    setup_page('<h1 class="h4">Setup key required</h1><p>In <code>includes/config.local.php</code> set <code>SETUP_KEY</code> to a random string of 16+ characters, then reload this page.</p>');
}
$pdo = db();
if (!$pdo) setup_page('<h1 class="h4">Database not connected</h1><p>Check <code>includes/config.local.php</code> and that you imported <code>free_web_mart.sql</code>.</p>');
try { $count = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn(); }
catch (PDOException $e) { setup_page('<h1 class="h4">Tables missing</h1><p>Import <code>database/free_web_mart.sql</code> in phpMyAdmin first.</p>'); }
if ($count > 0) { http_response_code(403); setup_page('<h1 class="h4">An admin already exists</h1><p>Setup is disabled. Delete the <code>setup</code> folder.</p>'); }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
    if (!verify_csrf()) $err = 'Session expired. Reload and try again.';
    elseif (!hash_equals(SETUP_KEY, (string)($_POST['setup_key'] ?? ''))) { $err = 'Wrong setup key.'; usleep(500000); }
    elseif (!preg_match('/^[A-Za-z0-9_.-]{4,40}$/', $user)) $err = 'Username: 4-40 letters, numbers, . _ -';
    elseif (strlen($pw) < 12) $err = 'Password must be at least 12 characters.';
    elseif ($pw !== $pw2) $err = 'Passwords do not match.';
    else {
        $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')->execute([$user, password_hash($pw, PASSWORD_DEFAULT)]);
        file_put_contents($lock, 'completed ' . date('c'));
        setup_page('<h1 class="h4 text-success">Admin created</h1><p>Now <b>delete the <code>setup</code> folder</b> and remove <code>SETUP_KEY</code> from your config. Then log in at <a href="' . e(url('admin/')) . '">/admin/</a>.</p>');
    }
}
setup_page('<h1 class="h4 mb-3">Create the first administrator</h1>' . ($err ? '<div class="alert alert-danger">' . e($err) . '</div>' : '') .
 '<form method="post" autocomplete="off">' . csrf_field() .
 '<div class="mb-3"><label class="form-label">Setup key</label><input class="form-control" type="password" name="setup_key" required></div>
  <div class="mb-3"><label class="form-label">Admin username</label><input class="form-control" name="username" required minlength="4" maxlength="40"></div>
  <div class="mb-3"><label class="form-label">Password (12+ characters)</label><input class="form-control" type="password" name="password" required minlength="12"></div>
  <div class="mb-3"><label class="form-label">Confirm password</label><input class="form-control" type="password" name="password2" required minlength="12"></div>
  <button class="btn btn-success w-100">Create admin</button></form>');
  


