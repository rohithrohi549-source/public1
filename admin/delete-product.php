<?php require_once __DIR__ . '/../includes/functions.php'; require_admin(); require_once __DIR__ . '/../includes/uploads.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) { header('Location: manage-products.php'); exit; }
$pdo = db(); $id = (int)($_POST['id'] ?? 0);
if ($pdo && $id) {
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ?'); $st->execute([$id]); $p = $st->fetch();
    if ($p) {
        $imgs = get_product_images($id);
        try {
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            if ($p['thumbnail']) @unlink(ROOT_PATH . '/uploads/thumbnails/' . basename($p['thumbnail']));
            foreach ($imgs as $i) @unlink(ROOT_PATH . '/uploads/screenshots/' . basename($i));
            @unlink(ROOT_PATH . '/private/products/' . basename($p['zip_path']));
            rrmdir(ROOT_PATH . '/previews/html/' . $id);
            $_SESSION['flash'] = 'Template deleted.';
        } catch (PDOException $e) { $_SESSION['flash'] = 'This template has orders, so it cannot be deleted. Unpublish it instead.'; }
    }
}
header('Location: manage-products.php'); exit;
