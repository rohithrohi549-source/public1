<?php require_once __DIR__ . '/../includes/functions.php'; require_admin();
$pdo = db();
if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    if (verify_csrf()) $pdo->prepare("UPDATE products SET status = IF(status='published','draft','published') WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
    header('Location: manage-products.php'); exit;
}
$adminTitle = 'Manage Templates'; require __DIR__ . '/../includes/admin_header.php';
$rows = $pdo ? $pdo->query('SELECT p.*, c.name AS cat FROM products p JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC')->fetchAll() : [];
$flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']); ?>
<div class="d-flex justify-content-between align-items-center mb-4"><h1 class="h3 m-0">Manage Templates</h1><a class="btn btn-fwm" href="add-product.php"><i class="fa-solid fa-plus"></i> Add New</a></div>
<?php if ($flash): ?><div class="alert alert-info"><?= e($flash) ?></div><?php endif; ?>
<div class="table-responsive bg-white border rounded"><table class="table align-middle mb-0">
  <thead><tr><th></th><th>Name</th><th>Category</th><th>Price</th><th>Status</th><th>Downloads</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr>
    <td style="width:70px"><img src="<?= e(thumb_url($r)) ?>" width="60" class="rounded" alt=""></td>
    <td><?= e($r['name']) ?></td><td><?= e($r['cat']) ?></td><td><?= e(format_price($r)) ?></td>
    <td><span class="badge <?= $r['status'] === 'published' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= e($r['status']) ?></span></td>
    <td><?= (int)$r['download_count'] ?></td>
    <td class="text-end text-nowrap">
      <a class="btn btn-sm btn-outline-dark" href="edit-product.php?id=<?= (int)$r['id'] ?>">Edit</a>
      <form class="d-inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <button class="btn btn-sm btn-outline-secondary"><?= $r['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button></form>
      <form class="d-inline" method="post" action="delete-product.php" onsubmit="return confirm('Delete this template and its files permanently?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <button class="btn btn-sm btn-outline-danger">Delete</button></form>
    </td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No templates yet. Click "Add New".</td></tr><?php endif; ?>
</tbody></table></div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
