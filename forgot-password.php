<?php require_once __DIR__ . '/includes/auth_extra.php';
if (is_user_logged_in()) { header('Location: ' . url('user/dashboard.php')); exit; }
$err = ''; $sent = false; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!verify_csrf()) $err = 'Session expired. Please try again.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Please enter a valid email address.';
    elseif (!($pdo = db())) $err = 'Service unavailable.';
    else {
        ensure_auth_tables($pdo);
        $st = $pdo->prepare('SELECT id, name FROM users WHERE email = ?'); $st->execute([$email]); $u = $st->fetch();
        if ($u) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)'); $st->execute([$u['id']]);
            if ((int)$st->fetchColumn() < 3) { // max 3 reset emails per hour
                $token = bin2hex(random_bytes(32));
                $pdo->prepare('DELETE FROM password_resets WHERE user_id = ? AND expires_at < NOW()')->execute([$u['id']]);
                $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL 1 HOUR)')->execute([$u['id'], hash('sha256', $token)]);
                $link = absolute_url('reset-password.php?token=' . $token);
                send_site_mail($email, 'Reset your ' . SITE_NAME . ' password',
                    "Hi {$u['name']},\n\nWe received a request to reset your password. Open this link to choose a new one (valid for 1 hour):\n\n$link\n\nIf you didn't ask for this, you can ignore this email.\n\n" . SITE_NAME);
            }
        }
        $sent = true; // same message whether or not the email exists
    }
}
$pageTitle = 'Forgot password'; require __DIR__ . '/includes/header.php'; ?>
<section class="fwm-section"><div class="container"><div class="fwm-authbox">
  <h1 class="h3 mb-2">Forgot password?</h1>
  <p class="text-muted small mb-4">Enter your account email and we'll send you a link to reset your password.</p>
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
  <?php if ($sent): ?>
    <div class="alert alert-success">If an account exists for <strong><?= e($email) ?></strong>, a reset link is on its way. Check your inbox (and spam folder).</div>
  <?php else: ?>
  <form method="post"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($email) ?>" required autofocus></div>
    <button class="btn btn-fwm w-100">Send reset link</button>
  </form>
  <?php endif; ?>
  <p class="mt-3 mb-0 small"><a class="fwm-link" href="<?= e(url('login.php')) ?>"><i class="fa-solid fa-arrow-left"></i> Back to login</a></p>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
