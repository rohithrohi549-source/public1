<?php require_once __DIR__ . '/includes/cart.php'; require_once __DIR__ . '/includes/auth_extra.php';

// Old "Buy now" links (checkout.php?id=X) still work: add to cart, then show the cart.
if (isset($_GET['id'])) { header('Location: ' . url('cart.php?add=' . (int)$_GET['id'])); exit; }

if (!is_user_logged_in()) {
    $_SESSION['after_login'] = 'checkout.php';
    flash_set('info', 'Please log in or create an account to complete your purchase.');
    header('Location: ' . url('login.php')); exit;
}

$owned = owned_product_ids();
$items = array_values(array_filter(cart_products(), fn($p) => !in_array((int)$p['id'], $owned, true)));
if (!$items) { flash_set('info', 'Your cart is empty' . ($owned ? ' (items you already own were skipped).' : '.')); header('Location: ' . url('cart.php')); exit; }

$total = cart_total($items);
$ids = array_map(fn($p) => (int)$p['id'], $items);
$error = ''; $rzpOrder = null;
$pdo = db();

if (!razorpay_ready()) {
    $error = 'Online payment is not set up yet. Add your Razorpay keys in includes/config.local.php.';
} elseif (!$pdo) {
    $error = 'Service unavailable. Please try again shortly.';
} else {
    // Reuse the pending Razorpay order on refresh, if the cart hasn't changed.
    $sig = md5(implode(',', $ids) . '|' . $total);
    $pending = $_SESSION['pending_checkout'] ?? null;
    if ($pending && $pending['sig'] === $sig && $pending['user'] === (int)$_SESSION['user_id']) {
        $rzpOrder = $pending['order_id'];
    } else {
        ensure_orders_schema($pdo);
        $o = razorpay_create_order($total, 'fwm_u' . $_SESSION['user_id'] . '_' . time(), ['user_id' => (string)$_SESSION['user_id'], 'products' => implode(',', $ids)]);
        if (!$o) {
            $error = 'Could not start the payment. Please try again in a moment.';
        } else {
            $rzpOrder = $o['id'];
            $ins = $pdo->prepare("INSERT INTO orders (user_id, product_id, amount, currency, status, razorpay_order_id) VALUES (?,?,?,'INR','created',?)");
            foreach ($items as $p) $ins->execute([$_SESSION['user_id'], (int)$p['id'], (float)$p['price'], $rzpOrder]);
            $_SESSION['pending_checkout'] = ['sig' => $sig, 'user' => (int)$_SESSION['user_id'], 'order_id' => $rzpOrder];
        }
    }
}

$email = '';
if ($pdo) { $st = $pdo->prepare('SELECT email FROM users WHERE id = ?'); $st->execute([$_SESSION['user_id']]); $email = (string)$st->fetchColumn(); }

$pageTitle = 'Checkout'; require __DIR__ . '/includes/header.php'; ?>
<section class="fwm-pagehead"><div class="container">
  <h1 class="h3 mb-1"><i class="fa-solid fa-lock me-2"></i>Checkout</h1>
  <p>Review your order and pay securely.</p>
</div></section>

<section class="fwm-section"><div class="container"><div class="row g-4">
  <div class="col-lg-8">
    <div class="fwm-cartlist">
      <?php foreach ($items as $p): ?>
      <div class="fwm-cartitem">
        <span class="fwm-cartthumb"><img src="<?= e(thumb_url($p)) ?>" alt=""></span>
        <div class="flex-grow-1 min-w-0">
          <h2 class="h6 mb-1 text-truncate"><?= e($p['name']) ?></h2>
          <div class="fwm-by">in <?= e($p['category_name']) ?></div>
        </div>
        <div class="fw-bold"><?= e(format_price($p)) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <a class="fwm-link d-inline-block mt-3" href="<?= e(url('cart.php')) ?>"><i class="fa-solid fa-arrow-left"></i> Back to cart</a>
  </div>

  <div class="col-lg-4"><div class="fwm-buybox">
    <h2 class="h5 mb-3">Payment</h2>
    <div class="small text-muted mb-2">Billed to <b><?= e($_SESSION['user_name'] ?? '') ?></b><?= $email ? ' · ' . e($email) : '' ?></div>
    <hr>
    <div class="d-flex justify-content-between fw-bold fs-5 mb-3"><span>Total</span><span>₹<?= number_format($total, 2) ?></span></div>
    <?php if ($error): ?>
      <div class="alert alert-warning small mb-0"><?= e($error) ?></div>
    <?php else: ?>
      <button id="payBtn" class="btn btn-fwm w-100 py-2"><i class="fa-solid fa-lock"></i> Pay ₹<?= number_format($total, 2) ?></button>
      <div id="payMsg" class="small text-danger mt-2"></div>
      <div class="small text-muted mt-3"><i class="fa-solid fa-shield-halved text-success"></i> Payments are processed by Razorpay. We never see your card details.</div>
      <form id="verifyForm" method="post" action="<?= e(url('payment-verify.php')) ?>" class="d-none"><?= csrf_field() ?>
        <input type="hidden" name="razorpay_order_id"><input type="hidden" name="razorpay_payment_id"><input type="hidden" name="razorpay_signature">
      </form>
    <?php endif; ?>
  </div></div>
</div></div></section>

<?php if (!$error): ?>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function () {
  var opts = {
    key: <?= json_encode(RAZORPAY_KEY_ID) ?>,
    order_id: <?= json_encode($rzpOrder) ?>,
    amount: <?= (int)round($total * 100) ?>,
    currency: 'INR',
    name: <?= json_encode(SITE_NAME) ?>,
    description: <?= json_encode(count($items) . ' template' . (count($items) > 1 ? 's' : '')) ?>,
    prefill: { name: <?= json_encode($_SESSION['user_name'] ?? '') ?>, email: <?= json_encode($email) ?> },
    theme: { color: '#2e9e4f' },
    handler: function (r) {
      var f = document.getElementById('verifyForm');
      f.razorpay_order_id.value = r.razorpay_order_id;
      f.razorpay_payment_id.value = r.razorpay_payment_id;
      f.razorpay_signature.value = r.razorpay_signature;
      f.submit();
    },
    modal: { ondismiss: function () { document.getElementById('payMsg').textContent = 'Payment was cancelled. You can try again.'; } }
  };
  document.getElementById('payBtn').addEventListener('click', function () {
    if (typeof Razorpay === 'undefined') { document.getElementById('payMsg').textContent = 'Payment window could not load. Check your connection and retry.'; return; }
    var rzp = new Razorpay(opts);
    rzp.on('payment.failed', function (r) { document.getElementById('payMsg').textContent = 'Payment failed: ' + (r.error && r.error.description ? r.error.description : 'please try again.'); });
    rzp.open();
  });
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
