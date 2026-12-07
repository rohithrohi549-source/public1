<?php
// Session cart + Razorpay helpers.
require_once __DIR__ . '/functions.php';

defined('RAZORPAY_KEY_ID') || define('RAZORPAY_KEY_ID', '');
defined('RAZORPAY_KEY_SECRET') || define('RAZORPAY_KEY_SECRET', '');

/** Product ids in the cart (paid products only). */
function cart_ids(): array { return array_values(array_unique(array_map('intval', $_SESSION['cart'] ?? []))); }
function cart_count(): int { return count(cart_ids()); }
function cart_add(int $id): void { $ids = cart_ids(); if (!in_array($id, $ids, true)) $ids[] = $id; $_SESSION['cart'] = $ids; }
function cart_remove(int $id): void { $_SESSION['cart'] = array_values(array_diff(cart_ids(), [$id])); }
function cart_clear(): void { $_SESSION['cart'] = []; }

/** Published paid products currently in the cart; drops anything no longer purchasable. */
function cart_products(): array {
    $ids = cart_ids(); $pdo = db();
    if (!$ids || !$pdo) return [];
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE p.id IN ($in) AND p.status = 'published' AND p.price_type = 'paid' AND p.price > 0");
    $st->execute($ids); $rows = $st->fetchAll();
    $_SESSION['cart'] = array_map(fn($r) => (int)$r['id'], $rows);
    return $rows;
}
function cart_total(array $products): float { return array_sum(array_map(fn($p) => (float)$p['price'], $products)); }

/** Product ids the logged-in user has already paid for. */
function owned_product_ids(): array {
    if (!is_user_logged_in() || !($pdo = db())) return [];
    $st = $pdo->prepare("SELECT DISTINCT product_id FROM orders WHERE user_id = ? AND status = 'paid'");
    $st->execute([$_SESSION['user_id']]); return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

function razorpay_ready(): bool { return RAZORPAY_KEY_ID !== '' && RAZORPAY_KEY_SECRET !== ''; }

/** Create a Razorpay order. Amount in rupees. Returns the order array or null. */
function razorpay_create_order(float $amount, string $receipt, array $notes = []): ?array {
    if (!function_exists('curl_init')) { error_log('Razorpay: cURL extension missing'); return null; }
    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 20,
        CURLOPT_USERPWD => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'amount' => (int)round($amount * 100), 'currency' => 'INR',
            'receipt' => substr($receipt, 0, 40), 'notes' => $notes,
        ]),
    ]);
    $body = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $data = json_decode((string)$body, true);
    if ($code !== 200 || empty($data['id'])) { error_log('Razorpay order failed: ' . $code . ' ' . $body); return null; }
    return $data;
}

function razorpay_signature_ok(string $orderId, string $paymentId, string $signature): bool {
    $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, RAZORPAY_KEY_SECRET);
    return hash_equals($expected, $signature);
}

/**
 * One Razorpay order can cover several cart items, so each product gets its own
 * row in `orders` sharing the same razorpay_order_id. The original schema made that
 * column UNIQUE; relax it to a normal index once.
 */
function ensure_orders_schema(PDO $pdo): void {
    try {
        $st = $pdo->query("SHOW INDEX FROM orders WHERE Column_name = 'razorpay_order_id'");
        $idx = $st->fetchAll(); $unique = false; $plain = false;
        foreach ($idx as $i) { if ((int)$i['Non_unique'] === 0) $unique = $i['Key_name']; else $plain = true; }
        if ($unique) $pdo->exec('ALTER TABLE orders DROP INDEX `' . str_replace('`', '', $unique) . '`');
        if (!$plain) $pdo->exec('ALTER TABLE orders ADD INDEX idx_rzp_order (razorpay_order_id)');
    } catch (PDOException $e) { error_log('ensure_orders_schema: ' . $e->getMessage()); }
}
