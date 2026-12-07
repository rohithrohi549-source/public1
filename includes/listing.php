<?php // Expects: $listTitle, $listSlug (nullable), $listIntro
require_once __DIR__ . '/functions.php';
$q = trim($_GET['q'] ?? ''); $price = $_GET['price'] ?? ''; $sort = ($_GET['sort'] ?? '') === 'popular' ? 'popular' : 'latest';
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 12;
$products = get_products(['category' => $listSlug, 'q' => $q, 'sort' => $sort, 'limit' => $per + 1, 'offset' => ($page - 1) * $per]);
if (in_array($price, ['free', 'paid'], true)) { $products = array_values(array_filter($products, fn($p) => $p['price_type'] === $price)); }
$hasNext = count($products) > $per; $products = array_slice($products, 0, $per);
$pageTitle = $listTitle; require __DIR__ . '/header.php'; ?>
<section class="fwm-pagehead"><div class="container"><h1><?= e($listTitle) ?></h1><p><?= e($listIntro) ?></p></div></section>
<section class="fwm-section"><div class="container">
  <form class="row g-2 mb-4" method="get">
    <div class="col-md-5"><input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Search in <?= e($listTitle) ?>"></div>
    <div class="col-6 col-md-2"><select class="form-select" name="price"><option value="">All prices</option>
      <option value="free" <?= $price === 'free' ? 'selected' : '' ?>>Free</option><option value="paid" <?= $price === 'paid' ? 'selected' : '' ?>>Paid</option></select></div>
    <div class="col-6 col-md-3"><select class="form-select" name="sort"><option value="latest">Newest</option>
      <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most downloaded</option></select></div>
    <div class="col-md-2"><button class="btn btn-fwm w-100">Filter</button></div>
  </form>
  <?php if ($products): ?><div class="row g-4"><?php foreach ($products as $p) render_product_card($p); ?></div>
  <?php else: ?><div class="fwm-empty">Nothing found. Try another search or filter.</div><?php endif; ?>
  <?php if ($page > 1 || $hasNext): $qs = $_GET; ?>
  <div class="d-flex justify-content-center gap-2 mt-5">
    <?php if ($page > 1): $qs['page'] = $page - 1; ?><a class="btn btn-outline-dark" href="?<?= e(http_build_query($qs)) ?>">Previous</a><?php endif; ?>
    <?php if ($hasNext): $qs['page'] = $page + 1; ?><a class="btn btn-fwm" href="?<?= e(http_build_query($qs)) ?>">Next</a><?php endif; ?>
  </div><?php endif; ?>
</div></section>
<?php require __DIR__ . '/footer.php'; ?>
