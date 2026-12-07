<?php require_once __DIR__ . '/includes/functions.php';
$msg = ''; $err = ''; $f = ['name' => '', 'email' => '', 'message' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
    if (!verify_csrf()) $err = 'Session expired. Please try again.';
    elseif ($f['name'] === '' || !filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['message']) < 10) $err = 'Please fill in all fields.';
    elseif (!defined('CONTACT_EMAIL')) $err = 'Contact form is not configured yet.';
    else {
        $subject = 'Free Web Mart contact from ' . str_replace(["\r", "\n"], ' ', $f['name']);
        $ok = mail(CONTACT_EMAIL, $subject, $f['message'], 'Reply-To: ' . $f['email'] . "\r\nContent-Type: text/plain; charset=utf-8");
        if ($ok) { $msg = 'Thanks! We will get back to you soon.'; $f = ['name' => '', 'email' => '', 'message' => '']; } else $err = 'Could not send. Please try later.';
    }
}
$pageTitle = 'Contact Us'; require __DIR__ . '/includes/header.php'; ?>
<section class="fwm-pagehead"><div class="container"><h1>Contact Us</h1></div></section>
<section class="fwm-section"><div class="container" style="max-width:640px">
  <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($f['name']) ?>" required></div>
    <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($f['email']) ?>" required></div>
    <div class="mb-3"><label class="form-label">Message</label><textarea class="form-control" name="message" rows="5" required><?= e($f['message']) ?></textarea></div>
    <button class="btn btn-fwm">Send message</button>
  </form>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
