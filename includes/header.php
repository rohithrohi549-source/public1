<?php require_once __DIR__ . '/functions.php';
$pageTitle = isset($pageTitle) ? $pageTitle . ' | ' . SITE_NAME : SITE_NAME . ' – ' . SITE_TAGLINE; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<link rel="icon" href="<?= e(url('assets/images/favicon.ico')) ?>" sizes="any"><link rel="icon" type="image/png" href="<?= e(url('assets/images/favicon.png')) ?>"><link rel="apple-touch-icon" href="<?= e(url('assets/images/apple-touch-icon.png')) ?>">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<style><?php $fwmCss = ROOT_PATH . '/assets/css/style.css'; if (is_readable($fwmCss)) { readfile($fwmCss); } ?></style>
</head>
<body>
<nav class="navbar navbar-expand-lg fwm-nav sticky-top">
  <div class="container">
    <a class="navbar-brand" href="<?= e(url('index.php')) ?>"><img class="fwm-logo-img" src="<?= e(url('assets/images/logo-light.png')) ?>" alt="Free Web Mart" width="149" height="44"></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
        <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php')) ?>">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('html-templates.php')) ?>">HTML Templates</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('elementor-kits.php')) ?>">Elementor Kits</a></li>
      </ul>
      <form class="fwm-search d-flex me-lg-3 mb-2 mb-lg-0" action="<?= e(url('search.php')) ?>" method="get" role="search">
        <input class="form-control" type="search" name="q" placeholder="Search templates…" aria-label="Search" value="<?= e($_GET['q'] ?? '') ?>">
        <button class="btn" type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
      </form>
      <?php $fwmCartN = count(array_unique((array)($_SESSION['cart'] ?? []))); ?>
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <a class="btn btn-fwm-plan btn-sm" href="<?= e(url('pricing.php')) ?>"><i class="fa-solid fa-crown me-1"></i>Choose Your Plan</a>
        <a class="fwm-carticon" href="<?= e(url('cart.php')) ?>" aria-label="Cart (<?= $fwmCartN ?> items)"><i class="fa-solid fa-cart-shopping"></i><?php if ($fwmCartN): ?><span><?= $fwmCartN ?></span><?php endif; ?></a>
        <?php if (is_user_logged_in()): ?>
          <a class="btn btn-outline-dark btn-sm" href="<?= e(url('user/dashboard.php')) ?>">My Account</a>
        <?php else: ?>
          <a class="btn btn-outline-dark btn-sm" href="<?= e(url('login.php')) ?>">Login</a>
          <a class="btn btn-fwm btn-sm" href="<?= e(url('register.php')) ?>">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
<?php if (!db()): ?><div class="alert alert-warning rounded-0 mb-0 text-center">Database not connected. Check <code>includes/config.local.php</code>.</div><?php endif; ?>
