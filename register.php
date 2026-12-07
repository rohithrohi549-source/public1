<?php require_once __DIR__ . '/includes/functions.php';
if (is_user_logged_in()) { header('Location: ' . url('user/dashboard.php')); exit; }
$err = ''; $name = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
    if (!verify_csrf()) $err = 'Session expired. Please try again.';
    elseif ($name === '' || mb_strlen($name) > 100) $err = 'Please enter your name.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $err = 'Please enter a valid email.';
    elseif (strlen($pw) < 8) $err = 'Password must be at least 8 characters.';
    elseif ($pw !== $pw2) $err = 'Passwords do not match.';
    elseif (!($pdo = db())) $err = 'Service unavailable.';
    else {
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ?'); $st->execute([$email]);
        if ($st->fetch()) $err = 'That email is already registered.';
        else {
            $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)')->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$pdo->lastInsertId(); $_SESSION['user_name'] = $name;
            header('Location: ' . after_login_url()); exit;
        }
    }
}
$pageTitle = 'Register'; require __DIR__ . '/includes/header.php'; ?>
<section class="fwm-section"><div class="container"><div class="fwm-authbox">
  <h1 class="h3 mb-4">Create account</h1>
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($name) ?>" required maxlength="100"></div>
    <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($email) ?>" required></div>
    <div class="mb-3"><label class="form-label">Password (8+ characters)</label><input class="form-control" type="password" name="password" required minlength="8"></div>
    <div class="mb-3"><label class="form-label">Confirm password</label><input class="form-control" type="password" name="password2" required minlength="8"></div>
    <button class="btn btn-fwm w-100">Register</button>
  </form>
  <p class="mt-3 mb-0 small">Already registered? <a class="fwm-link" href="<?= e(url('login.php')) ?>">Login</a></p>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
