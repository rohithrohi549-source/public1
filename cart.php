<?php require_once __DIR__ . '/includes/cart.php'; require_once __DIR__ . '/includes/auth_extra.php';

// Add to cart: cart.php?add=ID (used by the cart icon on cards and "Add to Cart" on product pages)
if (isset($_GET['add'])) {
    $p = get_product((int)$_GET['add']);
    if (!$p) { flash_set('warning', 'That template is no longer available.'); }
    elseif ($p['price_type'] === 'free') { header('Location: ' . url('download.php?id=' . (int)$p['id'])); exit; }
    elseif (in_array((int)$p['id'], owned_product_ids(), true)) { flash_set('info', 'You already own "' . $p['name'] . '". Download it from My Account.'); }
    else { cart_add((int)$p['id']); flash_set('success', '"' . $p['name'] . '" was added to your cart.'); }
    header('Location: ' . url('cart.php')); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    if (isset($_POST['remove'])) cart_remove((int)$_POST['remove']);
    if (isset($_POST['clear'])) cart_clear();
    header('Location: ' . url('cart.php')); exit;
}

$items = cart_products();
$owned = owned_product_ids();
$total = cart_total($items);
$flash = flash_get();
$pageTitle = 'Cart'; require __DIR__ . '/includes/header.php'; ?>
<section class="fwm-pagehead"><div class="container">
  <h1 class="h3 mb-1"><i class="fa-solid fa-cart-shopping me-2"></i>Your Cart</h1>
  <p><?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?></p>
</div></section>

<section class="fwm-section"><div class="container">
  <?php if ($flash): ?><div class="alert alert-<?= e($flash['t']) ?>"><?= e($flash['m']) ?></div><?php endif; ?>

  <?php if (!$items): ?>
    <div class="fwm-empty">
      <i class="fa-solid fa-cart-shopping fa-2x mb-3 d-block"></i>
      Your cart is empty.
      <div class="mt-3"><a class="btn btn-fwm" href="<?= e(url('html-templates.php')) ?>">Browse templates</a></div>
    </div>
  <?php else: ?>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="fwm-cartlist">
        <?php foreach ($items as $p): $isOwned = in_array((int)$p['id'], $owned, true); ?>
        <div class="fwm-cartitem">
          <a href="<?= e(product_url($p)) ?>" class="fwm-cartthumb"><img src="<?= e(thumb_url($p)) ?>" alt=""></a>
          <div class="flex-grow-1 min-w-0">
            <h2 class="h6 mb-1 text-truncate"><a class="text-decoration-none" href="<?= e(product_url($p)) ?>"><?= e($p['name']) ?></a></h2>
            <div class="fwm-by">in <?= e($p['category_name']) ?> · Single-site licence</div>
            <?php if ($isOwned): ?><span class="badge text-bg-success mt-1">Already purchased</span><?php endif; ?>
          </div>
          <div class="text-end">
            <div class="fw-bold mb-1"><?= e(format_price($p)) ?></div>
            <form method="post"><?= csrf_field() ?>
              <button class="btn btn-link btn-sm text-danger p-0" name="remove" value="<?= (int)$p['id'] ?>"><i class="fa-regular fa-trash-can"></i> Remove</button>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="d-flex justify-content-between mt-3">
        <a class="fwm-link" href="<?= e(url('html-templates.php')) ?>"><i class="fa-solid fa-arrow-left"></i> Continue shopping</a>
        <form method="post"><?= csrf_field() ?><button class="btn btn-link btn-sm text-muted p-0" name="clear" value="1">Clear cart</button></form>
      </div>
    </div>

    <div class="col-lg-4"><div class="fwm-buybox">
      <h2 class="h5 mb-3">Order Summary</h2>
      <div class="d-flex justify-content-between small mb-2"><span>Items (<?= count($items) ?>)</span><span>₹<?= number_format($total, 2) ?></span></div>
      <hr>
      <div class="d-flex justify-content-between fw-bold fs-5 mb-3"><span>Total</span><span>₹<?= number_format($total, 2) ?></span></div>
      <a class="btn btn-fwm w-100 py-2" href="<?= e(url('checkout.php')) ?>"><i class="fa-solid fa-lock"></i> Proceed to Payment</a>
      <?php if (!is_user_logged_in()): ?><p class="small text-muted mt-2 mb-0">You'll be asked to log in or register before paying, so your downloads stay in your account.</p><?php endif; ?>
      <div class="small text-muted mt-3"><i class="fa-solid fa-shield-halved text-success"></i> Secure payment by Razorpay · UPI, cards, net banking, wallets</div>
    </div></div>
  </div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
