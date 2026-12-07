<?php require_once __DIR__ . '/../includes/functions.php';
if (is_admin_logged_in()) { header('Location: dashboard.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? '';
    if (!verify_csrf()) $err = 'Session expired. Please try again.';
    elseif (login_throttled('admin')) $err = 'Too many attempts. Try again in a few minutes.';
    elseif (!($pdo = db())) $err = 'Service unavailable.';
    else {
        $st = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE username = ?'); $st->execute([$u]); $a = $st->fetch();
        $dummy = '$2y$10$abcdefghijklmnopqrstuuK8q3q0m1Z9XJ0o5s0m0t0t0t0t0t0t0'; // equalises timing for unknown users
        if ($a && password_verify($pw, $a['password_hash'])) {
            session_regenerate_id(true); login_clear('admin');
            $_SESSION['admin_id'] = (int)$a['id']; $_SESSION['admin_name'] = $a['username'];
            $pdo->prepare('UPDATE admins SET last_login = NOW() WHERE id = ?')->execute([$a['id']]);
            header('Location: dashboard.php'); exit;
        }
        if (!$a) password_verify($pw, $dummy);
        login_fail('admin'); $err = 'Invalid username or password.';
    }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Admin Login | Free Web Mart</title><link rel="icon" href="<?= e(url('assets/images/favicon.ico')) ?>" sizes="any"><link rel="icon" type="image/png" href="<?= e(url('assets/images/favicon.png')) ?>"><link rel="apple-touch-icon" href="<?= e(url('assets/images/apple-touch-icon.png')) ?>">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet"></head>
<body class="bg-light"><div class="container py-5"><div class="fwm-authbox">
  <img class="d-block mx-auto mb-3" src="<?= e(url('assets/images/logo-light.png')) ?>" alt="Free Web Mart" width="190" height="56">
  <h1 class="h4 mb-4">Admin Login</h1>
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
  <form method="post" autocomplete="off"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" required autofocus></div>
    <div class="mb-3"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required></div>
    <button class="btn btn-fwm w-100">Login</button>
  </form>
</div></div></body></html>
