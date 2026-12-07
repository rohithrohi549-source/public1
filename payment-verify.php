<?php require_once __DIR__ . '/includes/cart.php'; require_once __DIR__ . '/includes/auth_extra.php';
require_user();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . url('cart.php')); exit; }

$orderId = trim($_POST['razorpay_order_id'] ?? '');
$paymentId = trim($_POST['razorpay_payment_id'] ?? '');
$signature = trim($_POST['razorpay_signature'] ?? '');
$pdo = db();
$fail = function (string $m) { flash_set('danger', $m); header('Location: ' . url('cart.php')); exit; };

if (!verify_csrf()) $fail('Session expired. If money was debited, contact us with your payment ID: ' . $paymentId);
if (!$pdo || !razorpay_ready() || $orderId === '' || $paymentId === '' || $signature === '') $fail('Payment could not be verified.');

$st = $pdo->prepare("SELECT id, product_id, amount, status FROM orders WHERE razorpay_order_id = ? AND user_id = ?");
$st->execute([$orderId, $_SESSION['user_id']]); $rows = $st->fetchAll();
if (!$rows) $fail('Order not found.');

if (!razorpay_signature_ok($orderId, $paymentId, $signature)) {
    $pdo->prepare("UPDATE orders SET status = 'failed' WHERE razorpay_order_id = ? AND user_id = ? AND status = 'created'")->execute([$orderId, $_SESSION['user_id']]);
    $fail('Payment verification failed. If money was debited, contact us with payment ID ' . $paymentId . '.');
}

$total = array_sum(array_map(fn($r) => (float)$r['amount'], $rows));
try {
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE orders SET status = 'paid' WHERE razorpay_order_id = ? AND user_id = ?")->execute([$orderId, $_SESSION['user_id']]);
    $pdo->prepare("INSERT IGNORE INTO payments (order_id, razorpay_payment_id, razorpay_signature, amount, status) VALUES (?,?,?,?, 'verified')")
        ->execute([(int)$rows[0]['id'], $paymentId, $signature, $total]);
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack(); error_log('payment-verify: ' . $e->getMessage());
    $fail('Payment received but we could not record it. Please contact us with payment ID ' . $paymentId . '.');
}

$paid = array_map(fn($r) => (int)$r['product_id'], $rows);
$_SESSION['cart'] = array_values(array_diff(cart_ids(), $paid));
unset($_SESSION['pending_checkout']);
flash_set('success', 'Payment successful! Your templates are ready to download below.');
header('Location: ' . url('user/dashboard.php')); exit;
