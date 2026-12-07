<?php require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0); $pdo = db(); $p = null;
if ($pdo) { $st = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'published'"); $st->execute([$id]); $p = $st->fetch(); }
if (!$p) { http_response_code(404); exit('Not found.'); }
$allowed = $p['price_type'] === 'free';
if (!$allowed && is_user_logged_in()) {
    $q = $pdo->prepare("SELECT 1 FROM orders WHERE user_id = ? AND product_id = ? AND status = 'paid' LIMIT 1"); $q->execute([$_SESSION['user_id'], $id]); $allowed = (bool)$q->fetchColumn();
}
if (!$allowed) { header('Location: ' . product_url($p)); exit; }
$path = ROOT_PATH . '/private/products/' . basename($p['zip_path']);
if (!is_file($path)) { http_response_code(404); exit('File is missing. Please contact support.'); }
$pdo->prepare('UPDATE products SET download_count = download_count + 1 WHERE id = ?')->execute([$id]);
$pdo->prepare('INSERT INTO downloads (product_id, user_id, ip_address) VALUES (?,?,?)')->execute([$id, $_SESSION['user_id'] ?? null, substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45)]);
$fname = trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $p['name']), '-') ?: 'template';
while (ob_get_level()) ob_end_clean();
header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="' . $fname . '.zip"');
header('Content-Length: ' . filesize($path)); header('X-Content-Type-Options: nosniff');
readfile($path); exit;
