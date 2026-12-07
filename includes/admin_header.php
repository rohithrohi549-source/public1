<?php require_once __DIR__ . '/functions.php'; require_admin();
$cur = basename($_SERVER['SCRIPT_NAME']);
$menu = [['dashboard.php','Dashboard','gauge'],['add-product.php','Add New Template','plus'],['manage-products.php','Manage Templates','table-list'],
         ['orders.php','Orders','receipt'],['downloads.php','Downloads','download'],['customers.php','Customers','users'],['settings.php','Settings','gear'],['logout.php','Logout','right-from-bracket']]; ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title><?= e($adminTitle ?? 'Admin') ?> | Free Web Mart Admin</title><link rel="icon" href="<?= e(url('assets/images/favicon.ico')) ?>" sizes="any"><link rel="icon" type="image/png" href="<?= e(url('assets/images/favicon.png')) ?>"><link rel="apple-touch-icon" href="<?= e(url('assets/images/apple-touch-icon.png')) ?>">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet"></head>
<body class="fwm-admin">
<div class="d-lg-flex">
  <aside class="fwm-side">
    <div class="d-flex justify-content-between align-items-center p-3">
      <a href="<?= e(url('admin/dashboard.php')) ?>"><img class="fwm-logo-side" src="<?= e(url('assets/images/logo-dark.png')) ?>" alt="Free Web Mart" width="149" height="44"></a>
      <button class="btn btn-sm btn-outline-light d-lg-none" data-bs-toggle="collapse" data-bs-target="#sidemenu" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
    </div>
    <nav id="sidemenu" class="collapse d-lg-block"><?php foreach ($menu as $m): ?>
      <a class="<?= $cur === $m[0] ? 'active' : '' ?>" href="<?= e(url('admin/' . $m[0])) ?>"><i class="fa-solid fa-<?= $m[2] ?>"></i> <?= e($m[1]) ?></a><?php endforeach; ?></nav>
  </aside>
  <main class="fwm-main flex-grow-1 p-4">
