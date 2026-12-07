<?php require_once __DIR__ . '/includes/functions.php';
$p = get_product((int)($_GET['id'] ?? 0));
if (!$p) { http_response_code(404); $pageTitle = 'Not found'; require __DIR__ . '/includes/header.php';
  echo '<div class="container py-5 text-center"><h1>Template not found</h1><a class="btn btn-fwm mt-3" href="' . e(url('index.php')) . '">Back to home</a></div>';
  require __DIR__ . '/includes/footer.php'; exit; }
$imgs = get_product_images((int)$p['id']); $pageTitle = $p['name'];
$features = array_filter(array_map('trim', preg_split('/\R/', (string)$p['features'])));
require __DIR__ . '/includes/header.php'; ?>
<section class="fwm-section"><div class="container"><div class="row g-5">
  <div class="col-lg-8">
    <nav class="small mb-3"><a href="<?= e(url($p['category_slug'] === 'html-templates' ? 'html-templates.php' : 'elementor-kits.php')) ?>"><?= e($p['category_name']) ?></a></nav>
    <h1 class="h2 mb-3"><?= e($p['name']) ?></h1>
    <img class="img-fluid rounded border w-100 mb-3" id="mainShot" src="<?= e(thumb_url($p)) ?>" alt="<?= e($p['name']) ?>">
    <?php if ($imgs): ?><div class="row g-2 mb-4"><?php foreach ($imgs as $i): $src = url('uploads/screenshots/' . rawurlencode($i)); ?>
      <div class="col-3"><img class="img-fluid rounded border fwm-shot" src="<?= e($src) ?>" alt="Screenshot" loading="lazy"></div><?php endforeach; ?></div><?php endif; ?>
    <h2 class="h5">Description</h2><p><?= nl2br(e($p['description'])) ?></p>
    <?php if ($features): ?><h2 class="h5 mt-4">Features &amp; Specifications</h2>
      <ul class="fwm-features"><?php foreach ($features as $f): ?><li><i class="fa-solid fa-check"></i> <?= e($f) ?></li><?php endforeach; ?></ul><?php endif; ?>
  </div>
  <div class="col-lg-4"><div class="fwm-buybox">
    <div class="fwm-price <?= $p['price_type'] === 'free' ? 'free' : '' ?>"><?= e(format_price($p)) ?></div>
    <?php if ($p['price_type'] === 'free'): ?>
      <a class="btn btn-fwm w-100 mb-2" href="<?= e(url('download.php?id=' . (int)$p['id'])) ?>"><i class="fa-solid fa-download"></i> Download Free</a>
    <?php else: ?>
      <a class="btn btn-fwm w-100 mb-2" href="<?= e(url('cart.php?add=' . (int)$p['id'])) ?>"><i class="fa-solid fa-cart-shopping"></i> Add to Cart</a>
    <?php endif; ?>
    <?php if (!empty($p['preview_url'])): ?><a class="btn btn-outline-dark w-100" target="_blank" rel="noopener" href="<?= e(preview_link($p)) ?>"><i class="fa-solid fa-eye"></i> Live Preview</a><?php endif; ?>
    <ul class="list-unstyled small mt-3 mb-0">
      <li><b>Category:</b> <?= e($p['category_name']) ?></li>
      <li><b>Uploaded:</b> <?= e(date('d M Y', strtotime($p['created_at']))) ?></li>
      <li><b>Downloads:</b> <?= (int)$p['download_count'] ?></li>
    </ul>
  </div></div>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
