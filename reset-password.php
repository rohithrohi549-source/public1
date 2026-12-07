<?php require_once __DIR__ . '/includes/auth_extra.php';
$token = (string)($_GET['token'] ?? $_POST['token'] ?? ''); $err = ''; $row = null;
if (preg_match('/^[a-f0-9]{64}$/', $token) && ($pdo = db())) {
    ensure_auth_tables($pdo);
    $st = $pdo->prepare('SELECT id, user_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW()'); $st->execute([hash('sha256', $token)]); $row = $st->fetch();
}
if ($row && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
    if (!verify_csrf()) $err = 'Session expired. Please try again.';
    elseif (strlen($pw) < 8) $err = 'Password must be at least 8 characters.';
    elseif ($pw !== $pw2) $err = 'Passwords do not match.';
    else {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $row['user_id']]);
        $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$row['user_id']]);
        flash_set('success', 'Your password has been reset. You can log in now.');
        header('Location: ' . url('login.php')); exit;
    }
}
$pageTitle = 'Reset password'; require __DIR__ . '/includes/header.php'; ?>
<section class="fwm-section"><div class="container"><div class="fwm-authbox">
  <h1 class="h3 mb-4">Reset password</h1>
  <?php if (!$row): ?>
    <div class="alert alert-danger">This reset link is invalid or has expired.</div>
    <a class="btn btn-fwm w-100" href="<?= e(url('forgot-password.php')) ?>">Request a new link</a>
  <?php else: ?>
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="mb-3"><label class="form-label">New password (8+ characters)</label><input class="form-control" type="password" name="password" required minlength="8" autofocus></div>
    <div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="password2" required minlength="8"></div>
    <button class="btn btn-fwm w-100">Reset password</button>
  </form>
  <?php endif; ?>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
