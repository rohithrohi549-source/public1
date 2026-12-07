<?php ob_start(); $adminTitle = 'Edit Template'; require __DIR__ . '/../includes/admin_header.php';
$pdo = db(); $product = null;
if ($pdo) { $st = $pdo->prepare('SELECT * FROM products WHERE id = ?'); $st->execute([(int)($_GET['id'] ?? 0)]); $product = $st->fetch() ?: null; }
if (!$product) { echo '<div class="alert alert-warning">Template not found. <a href="manage-products.php">Back to list</a></div>'; }
else { require __DIR__ . '/../includes/product_form.php'; }
require __DIR__ . '/../includes/admin_footer.php';
