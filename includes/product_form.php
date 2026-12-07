<?php // Shared add/edit form. Expects $product (array|null). Run inside ob_start() so redirects work.
require_once __DIR__ . '/uploads.php';
$pdo = db();
if (!$pdo) { echo '<div class="alert alert-danger">Database not connected.</div>'; return; }
$editing = !empty($product);
$cats = $pdo->query('SELECT id, name, slug FROM categories ORDER BY id')->fetchAll();
$v = $editing ? $product : ['name' => '', 'category_id' => (int)($cats[0]['id'] ?? 1), 'description' => '', 'features' => '', 'price_type' => 'free', 'price' => '0', 'preview_url' => '', 'status' => 'published', 'is_featured' => 0];
$images = [];
if ($editing) { $st = $pdo->prepare('SELECT id, image_path FROM product_images WHERE product_id = ? ORDER BY sort_order, id'); $st->execute([$product['id']]); $images = $st->fetchAll(); }
$errors = []; $postedPrev = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { $errors[] = 'The upload is bigger than the server allows (post_max_size). Use smaller files.'; }
    elseif (!verify_csrf()) { $errors[] = 'Session expired. Reload the page and try again.'; }
    else {
        $postedPrev = trim($_POST['preview_url'] ?? '');
        $v = array_merge($v, [
            'name' => trim($_POST['name'] ?? ''), 'category_id' => (int)($_POST['category_id'] ?? 0),
            'description' => trim($_POST['description'] ?? ''), 'features' => trim($_POST['features'] ?? ''),
            'price_type' => ($_POST['price_type'] ?? '') === 'paid' ? 'paid' : 'free', 'price' => (float)($_POST['price'] ?? 0),
            'preview_url' => $postedPrev, 'status' => ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft',
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0]);
        $catMap = []; foreach ($cats as $c) $catMap[(int)$c['id']] = $c['slug'];
        if ($v['name'] === '' || mb_strlen($v['name']) > 190) $errors[] = 'Product name is required (max 190 characters).';
        if (!isset($catMap[$v['category_id']])) $errors[] = 'Choose a valid category.';
        if ($v['description'] === '') $errors[] = 'Description is required.';
        if ($v['price_type'] === 'paid') { if ($v['price'] <= 0 || $v['price'] > 100000) $errors[] = 'Paid products need a price between 1 and 100000 INR.'; } else { $v['price'] = 0; }
        if ($postedPrev !== '' && (!filter_var($postedPrev, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $postedPrev) || strlen($postedPrev) > 500)) $errors[] = 'Live Preview URL must be a valid http(s) link.';
        $thumbF = $_FILES['thumbnail'] ?? ['error' => UPLOAD_ERR_NO_FILE]; $hasThumb = $thumbF['error'] !== UPLOAD_ERR_NO_FILE;
        $zipF = $_FILES['zipfile'] ?? ['error' => UPLOAD_ERR_NO_FILE]; $hasZip = $zipF['error'] !== UPLOAD_ERR_NO_FILE;
        if (!$editing && !$hasThumb) $errors[] = 'Thumbnail image is required.';
        if (!$editing && !$hasZip) $errors[] = 'ZIP file is required.';
        $shots = files_array('screenshots'); $remove = array_map('intval', (array)($_POST['remove_shots'] ?? []));
        if (count($images) - count($remove) + count($shots) > 8) $errors[] = 'A product can have at most 8 screenshots.';

        if (!$errors) {
            $newFiles = []; $oldFiles = []; $inTx = false; $warn = '';
            try {
                $thumbName = $editing ? $product['thumbnail'] : null; $zipName = $editing ? $product['zip_path'] : null;
                if ($hasThumb) { $n = save_image($thumbF, ROOT_PATH . '/uploads/thumbnails'); $newFiles[] = ROOT_PATH . '/uploads/thumbnails/' . $n; if ($thumbName) $oldFiles[] = ROOT_PATH . '/uploads/thumbnails/' . basename($thumbName); $thumbName = $n; }
                if ($hasZip) { $n = save_zip($zipF); $newFiles[] = ROOT_PATH . '/private/products/' . $n; if ($zipName) $oldFiles[] = ROOT_PATH . '/private/products/' . basename($zipName); $zipName = $n; }
                $shotNames = [];
                foreach ($shots as $f) { $n = save_image($f, ROOT_PATH . '/uploads/screenshots'); $newFiles[] = ROOT_PATH . '/uploads/screenshots/' . $n; $shotNames[] = $n; }
                $pdo->beginTransaction(); $inTx = true;
                if ($editing) {
                    $id = (int)$product['id'];
                    $pdo->prepare('UPDATE products SET category_id=?, name=?, description=?, features=?, price_type=?, price=?, thumbnail=?, preview_url=?, zip_path=?, status=?, is_featured=? WHERE id=?')
                        ->execute([$v['category_id'], $v['name'], $v['description'], $v['features'], $v['price_type'], $v['price'], $thumbName, $postedPrev, $zipName, $v['status'], $v['is_featured'], $id]);
                    foreach ($images as $im) if (in_array((int)$im['id'], $remove, true)) {
                        $pdo->prepare('DELETE FROM product_images WHERE id = ? AND product_id = ?')->execute([$im['id'], $id]);
                        $oldFiles[] = ROOT_PATH . '/uploads/screenshots/' . basename($im['image_path']);
                    }
                } else {
                    $pdo->prepare('INSERT INTO products (category_id, name, description, features, price_type, price, thumbnail, preview_url, zip_path, status, is_featured) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                        ->execute([$v['category_id'], $v['name'], $v['description'], $v['features'], $v['price_type'], $v['price'], $thumbName, $postedPrev, $zipName, $v['status'], $v['is_featured']]);
                    $id = (int)$pdo->lastInsertId();
                }
                $ord = count($images);
                foreach ($shotNames as $n) $pdo->prepare('INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?,?,?)')->execute([$id, $n, $ord++]);
                $pdo->commit(); $inTx = false;
                foreach ($oldFiles as $f) if (is_file($f)) @unlink($f);
                if ($catMap[$v['category_id']] === 'html-templates' && $postedPrev === '') {
                    try {
                        $rel = $hasZip ? extract_preview(ROOT_PATH . '/private/products/' . $zipName, $id) : find_preview_index($id);
                        $pdo->prepare('UPDATE products SET preview_url = ? WHERE id = ?')->execute([$rel ?? '', $id]);
                        if (!$rel) $warn = ' No index.html was found in the ZIP, so there is no live preview.';
                    } catch (Throwable $e) { error_log($e->getMessage()); $warn = ' Saved, but the live preview could not be created: ' . $e->getMessage(); }
                }
                $_SESSION['flash'] = 'Template saved.' . $warn;
                if (ob_get_level()) ob_end_clean();
                header('Location: manage-products.php'); exit;
            } catch (Throwable $e) {
                if ($inTx && $pdo->inTransaction()) $pdo->rollBack();
                foreach ($newFiles as $f) if (is_file($f)) @unlink($f);
                error_log($e->getMessage());
                $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Could not save. Please try again.';
            }
        }
    }
}
$showPrev = (strpos((string)$v['preview_url'], 'previews/') === 0) ? '' : (string)$v['preview_url'];
?>
<h1 class="h3 mb-4"><?= $editing ? 'Edit Template' : 'Add New Template' ?></h1>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="row g-3"><?= csrf_field() ?>
  <div class="col-lg-8">
    <div class="mb-3"><label class="form-label">Product name</label><input class="form-control" name="name" maxlength="190" required value="<?= e($v['name']) ?>"></div>
    <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="5" required><?= e($v['description']) ?></textarea></div>
    <div class="mb-3"><label class="form-label">Features &amp; specifications <span class="text-muted">(one per line)</span></label><textarea class="form-control" name="features" rows="6"><?= e($v['features']) ?></textarea></div>
    <div class="mb-3"><label class="form-label">Live Preview URL <span class="text-muted">(optional)</span></label>
      <input class="form-control" type="url" name="preview_url" placeholder="https://…" value="<?= e($showPrev) ?>">
      <div class="form-text">HTML templates: leave blank and the preview is built automatically from the ZIP (it needs an index.html). Elementor kits: paste an external demo link if you have one.</div></div>
  </div>
  <div class="col-lg-4">
    <div class="mb-3"><label class="form-label">Main category</label><select class="form-select" name="category_id"><?php foreach ($cats as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= (int)$v['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label d-block">Price type</label>
      <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="price_type" value="free" id="pf" <?= $v['price_type'] === 'free' ? 'checked' : '' ?>><label class="form-check-label" for="pf">Free</label></div>
      <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="price_type" value="paid" id="pp" <?= $v['price_type'] === 'paid' ? 'checked' : '' ?>><label class="form-check-label" for="pp">Paid</label></div></div>
    <div class="mb-3"><label class="form-label">Price (INR)</label><input class="form-control" type="number" step="1" min="0" name="price" id="price" value="<?= e((float)$v['price'] > 0 ? (string)(int)$v['price'] : '') ?>"></div>
    <div class="mb-3"><label class="form-label">Thumbnail <?= $editing ? '(upload to replace)' : '' ?></label>
      <?php if ($editing && $product['thumbnail']): ?><div class="mb-2"><img src="<?= e(thumb_url($product)) ?>" style="max-width:160px" class="rounded border" alt=""></div><?php endif; ?>
      <input class="form-control" type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp" <?= $editing ? '' : 'required' ?>><div class="form-text">JPG, PNG or WEBP, max 3 MB.</div></div>
    <div class="mb-3"><label class="form-label">Screenshots <?= $editing ? '(add more)' : '' ?></label>
      <input class="form-control" type="file" name="screenshots[]" multiple accept="image/jpeg,image/png,image/webp"><div class="form-text">Up to 8 images, max 3 MB each.</div>
      <?php if ($images): ?><div class="row g-2 mt-1"><?php foreach ($images as $im): ?><div class="col-4"><img class="img-fluid rounded border" src="<?= e(url('uploads/screenshots/' . rawurlencode($im['image_path']))) ?>" alt="">
        <label class="small d-block"><input type="checkbox" name="remove_shots[]" value="<?= (int)$im['id'] ?>"> remove</label></div><?php endforeach; ?></div><?php endif; ?></div>
    <div class="mb-3"><label class="form-label">Template ZIP <?= $editing ? '(upload to replace)' : '' ?></label>
      <input class="form-control" type="file" name="zipfile" accept=".zip,application/zip" <?= $editing ? '' : 'required' ?>><div class="form-text">.zip, max 100 MB. Stored privately.</div></div>
    <div class="mb-3"><label class="form-label">Status</label><select class="form-select" name="status">
      <option value="published" <?= $v['status'] === 'published' ? 'selected' : '' ?>>Publish</option><option value="draft" <?= $v['status'] === 'draft' ? 'selected' : '' ?>>Draft</option></select></div>
    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_featured" id="ft" <?= !empty($v['is_featured']) ? 'checked' : '' ?>><label class="form-check-label" for="ft">Show in Featured Templates</label></div>
    <button class="btn btn-fwm w-100"><?= $editing ? 'Save changes' : 'Save template' ?></button>
  </div>
</form>
<script>(function(){var p=document.getElementById('price');function s(){var paid=document.querySelector('input[name=price_type]:checked').value==='paid';p.disabled=!paid;p.required=paid;}document.querySelectorAll('input[name=price_type]').forEach(function(r){r.addEventListener('change',s)});s();})();</script>
