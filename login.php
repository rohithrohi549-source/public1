<?php require_once __DIR__ . '/includes/auth_extra.php';
if (is_user_logged_in()) { header('Location: ' . url('user/dashboard.php')); exit; }
$err = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? ''); $pw = $_POST['password'] ?? '';
    if (!verify_csrf()) $err = 'Session expired. Please try again.';
    elseif (login_throttled('user')) $err = 'Too many attempts. Try again in a few minutes.';
    elseif (!($pdo = db())) $err = 'Service unavailable.';
    else {
        $st = $pdo->prepare('SELECT id, name, password_hash FROM users WHERE email = ?'); $st->execute([$email]); $u = $st->fetch();
        if (password_verify($pw, $u['password_hash'] ?? '$2y$10$usesomesillystringforsaltuYQ3Kx3ZyH6K1sqN1f7c8oUe5vYb8m')  && $u) {
            session_regenerate_id(true); login_clear('user');
            $_SESSION['user_id'] = (int)$u['id']; $_SESSION['user_name'] = $u['name'];
            header('Location: ' . after_login_url()); exit;
        }
        login_fail('user'); $err = 'Invalid email or password.';
    }
}
$flash = flash_get();
$pageTitle = 'Login'; require __DIR__ . '/includes/header.php'; ?>
<section class="fwm-section"><div class="container"><div class="fwm-authbox">
  <h1 class="h3 mb-4">Login</h1>
  <?php if ($flash): ?><div class="alert alert-<?= e($flash['t']) ?>"><?= e($flash['m']) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
  <div class="fwm-social">
    <a class="fwm-socialbtn" href="<?= e(url('oauth/google.php')) ?>">
      <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
      Continue with Google</a>
    <a class="fwm-socialbtn" href="<?= e(url('oauth/apple.php')) ?>"><i class="fa-brands fa-apple"></i> Continue with Apple</a>
  </div>
  <div class="fwm-or"><span>or login with email</span></div>
  <form method="post"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($email) ?>" required></div>
    <div class="mb-3">
      <div class="d-flex justify-content-between align-items-baseline"><label class="form-label">Password</label><a class="fwm-link small" href="<?= e(url('forgot-password.php')) ?>">Forgot password?</a></div>
      <input class="form-control" type="password" name="password" required>
    </div>
    <button class="btn btn-fwm w-100">Login</button>
  </form>
  <p class="mt-3 mb-0 small">New here? <a class="fwm-link" href="<?= e(url('register.php')) ?>">Create an account</a></p>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
