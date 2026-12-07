<?php require_once __DIR__ . '/../includes/functions.php'; require_once __DIR__ . '/../includes/auth_extra.php'; require_user();
$purchases = [];
if ($pdo = db()) {
    $st = $pdo->prepare("SELECT o.product_id, MAX(o.created_at) AS bought_at, MAX(o.amount) AS amount, p.name, p.thumbnail, p.id
        FROM orders o JOIN products p ON p.id = o.product_id
        WHERE o.user_id = ? AND o.status = 'paid' GROUP BY o.product_id, p.name, p.thumbnail, p.id ORDER BY bought_at DESC");
    $st->execute([$_SESSION['user_id']]); $purchases = $st->fetchAll();
}
$flash = flash_get();
$pageTitle = 'My Account'; require __DIR__ . '/../includes/header.php'; ?>
<section class="fwm-section"><div class="container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Welcome, <?= e($_SESSION['user_name'] ?? '') ?></h1>
    <a class="btn btn-outline-dark btn-sm" href="<?= e(url('logout.php')) ?>">Logout</a>
  </div>
  <?php if ($flash): ?><div class="alert alert-<?= e($flash['t']) ?>"><?= e($flash['m']) ?></div><?php endif; ?>

  <h2 class="h5 mt-4 mb-3">My Purchases</h2>
  <?php if (!$purchases): ?>
    <div class="fwm-empty">You haven't bought any premium templates yet.</div>
  <?php else: ?>
    <div class="fwm-cartlist">
      <?php foreach ($purchases as $p): ?>
      <div class="fwm-cartitem">
        <a class="fwm-cartthumb" href="<?= e(product_url($p)) ?>"><img src="<?= e(thumb_url($p)) ?>" alt=""></a>
        <div class="flex-grow-1 min-w-0">
          <h3 class="h6 mb-1 text-truncate"><?= e($p['name']) ?></h3>
          <div class="fwm-by">Purchased <?= e(date('d M Y', strtotime($p['bought_at']))) ?> · ₹<?= number_format((float)$p['amount'], 0) ?></div>
        </div>
        <a class="btn btn-fwm btn-sm" href="<?= e(url('download.php?id=' . (int)$p['product_id'])) ?>"><i class="fa-solid fa-download"></i> Download</a>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
