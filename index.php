<?php require_once __DIR__ . '/includes/header.php';
$pdo = db(); $counts = ['html-templates' => 0, 'elementor-kits' => 0];
if ($pdo) { try { foreach ($pdo->query("SELECT c.slug, COUNT(p.id) n FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.status='published' GROUP BY c.slug") as $r) $counts[$r['slug']] = (int)$r['n']; } catch (PDOException $e) {} } ?>
<section class="fwm-hero"><div class="container text-center">
  <h1>Premium website templates, <span>ready to preview</span></h1>
  <p class="lead"><?= e(SITE_TAGLINE) ?></p>
  <form class="fwm-hero-search" action="<?= e(url('search.php')) ?>" method="get">
    <input type="search" name="q" class="form-control form-control-lg" placeholder="Search HTML templates and Elementor kits…" aria-label="Search">
    <button class="btn btn-fwm btn-lg" type="submit">Search</button>
  </form>
</div></section>

<section class="fwm-section pt-5"><div class="container"><div class="row g-4">
  <div class="col-md-6"><a class="fwm-catcard" href="<?= e(url('html-templates.php')) ?>"><i class="fa-brands fa-html5"></i>
    <div><h3>HTML Templates</h3><p><?= $counts['html-templates'] ?> templates</p></div><i class="fa-solid fa-arrow-right ms-auto"></i></a></div>
  <div class="col-md-6"><a class="fwm-catcard" href="<?= e(url('elementor-kits.php')) ?>"><i class="fa-solid fa-layer-group"></i>
    <div><h3>Elementor Template Kits</h3><p><?= $counts['elementor-kits'] ?> kits</p></div><i class="fa-solid fa-arrow-right ms-auto"></i></a></div>
</div></div></section>

<?php
render_product_section('Featured Templates', get_products(['featured' => true, 'limit' => 4]), url('html-templates.php'));
render_product_section('Latest Uploads', get_products(['limit' => 8]), url('html-templates.php'));
render_product_section('Popular Downloads', get_products(['sort' => 'popular', 'limit' => 4]), url('elementor-kits.php'));
?>

<section class="fwm-section fwm-why"><div class="container">
  <h2 class="text-center mb-5">Why Choose Free Web Mart?</h2>
  <div class="row g-4 text-center">
    <div class="col-md-3 col-6"><i class="fa-solid fa-eye"></i><h5>Live Previews</h5><p>Open the real demo before you download.</p></div>
    <div class="col-md-3 col-6"><i class="fa-solid fa-circle-check"></i><h5>Curated Quality</h5><p>Every template is uploaded and checked by our team.</p></div>
    <div class="col-md-3 col-6"><i class="fa-solid fa-gift"></i><h5>Free &amp; Premium</h5><p>Free downloads and affordable premium options in INR.</p></div>
    <div class="col-md-3 col-6"><i class="fa-solid fa-shield-halved"></i><h5>Secure Downloads</h5><p>Premium files are protected and verified.</p></div>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
