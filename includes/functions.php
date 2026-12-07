<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/database.php';

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function format_price(array $p): string {
    return $p['price_type'] === 'free' ? 'FREE' : '₹' . number_format((float)$p['price'], 0);
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): bool { return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']); }

/** Published products only. opts: category (slug), q, sort (latest|popular), featured, limit, offset */
function get_products(array $o = []): array {
    $pdo = db(); if (!$pdo) return [];
    $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p
            JOIN categories c ON c.id = p.category_id WHERE p.status = 'published'";
    $args = [];
    if (!empty($o['category'])) { $sql .= ' AND c.slug = ?'; $args[] = $o['category']; }
    if (!empty($o['featured'])) { $sql .= ' AND p.is_featured = 1'; }
    if (!empty($o['q'])) {
        $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
        $like = '%' . addcslashes($o['q'], '%_\\') . '%'; $args[] = $like; $args[] = $like;
    }
    $sql .= ($o['sort'] ?? 'latest') === 'popular' ? ' ORDER BY p.download_count DESC, p.id DESC' : ' ORDER BY p.created_at DESC, p.id DESC';
    $sql .= ' LIMIT ' . max(1, (int)($o['limit'] ?? 12)) . ' OFFSET ' . max(0, (int)($o['offset'] ?? 0));
    try { $st = $pdo->prepare($sql); $st->execute($args); return $st->fetchAll(); }
    catch (PDOException $e) { error_log($e->getMessage()); return []; }
}
function get_product(int $id): ?array {
    $pdo = db(); if (!$pdo) return null;
    $st = $pdo->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p
        JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.status = 'published'");
    $st->execute([$id]); return $st->fetch() ?: null;
}
function get_product_images(int $id): array {
    $pdo = db(); if (!$pdo) return [];
    $st = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id = ? ORDER BY sort_order, id');
    $st->execute([$id]); return $st->fetchAll(PDO::FETCH_COLUMN);
}
function thumb_url(array $p): string {
    return !empty($p['thumbnail']) ? url('uploads/thumbnails/' . rawurlencode($p['thumbnail'])) : url('assets/images/placeholder.svg');
}
function product_url(array $p): string { return url('product-details.php?id=' . (int)$p['id']); }

function compact_count(int $n): string {
    if ($n >= 1000000) return rtrim(rtrim(number_format($n / 1000000, 1), '0'), '.') . 'M';
    if ($n >= 1000) return rtrim(rtrim(number_format($n / 1000, 1), '0'), '.') . 'K';
    return (string)$n;
}
function category_page(array $p): string { return url($p['category_slug'] === 'html-templates' ? 'html-templates.php' : 'elementor-kits.php'); }

/** Marketplace-style card: banner, title, "by … in …", price, downloads, cart/download + Live Preview. */
function render_product_card(array $p): void {
    $isFree = $p['price_type'] === 'free';
    $hasPreview = !empty($p['preview_url']);
    $buyUrl = $isFree ? url('download.php?id=' . (int)$p['id']) : url('cart.php?add=' . (int)$p['id']);
    $dl = (int)$p['download_count']; ?>
  <div class="col-sm-6 col-lg-3">
    <article class="fwm-card">
      <a class="fwm-thumb" style="display:block;aspect-ratio:2/1;overflow:hidden" href="<?= e(product_url($p)) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(thumb_url($p)) ?>" alt="" loading="lazy" style="width:100%;height:100%;object-fit:cover;object-position:top center;display:block"></a>
      <div class="fwm-card-body">
        <h3 class="fwm-title"><a href="<?= e(product_url($p)) ?>" title="<?= e($p['name']) ?>"><?= e($p['name']) ?></a></h3>
        <div class="fwm-by">by <span><?= e(SITE_NAME) ?></span> in <a href="<?= e(category_page($p)) ?>"><?= e($p['category_name']) ?></a></div>
        <div class="fwm-price-row <?= $isFree ? 'free' : '' ?>"><?= e(format_price($p)) ?></div>
        <div class="fwm-card-foot">
          <div class="fwm-dl"><i class="fa-solid fa-download"></i> <?= e(compact_count($dl)) ?> Downloads</div>
          <div class="fwm-actions">
            <a class="fwm-iconbtn" href="<?= e($buyUrl) ?>" title="<?= $isFree ? 'Download free' : 'Add to cart' ?>" aria-label="<?= $isFree ? 'Download free' : 'Add to cart' ?>"><i class="fa-solid <?= $isFree ? 'fa-download' : 'fa-cart-shopping' ?>"></i></a>
            <?php if ($hasPreview): ?>
              <a class="fwm-previewbtn" href="<?= e(preview_link($p)) ?>" target="_blank" rel="noopener">Live Preview</a>
            <?php else: ?>
              <a class="fwm-previewbtn" href="<?= e(product_url($p)) ?>">View Details</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </article>
  </div>
<?php }

function render_product_section(string $title, array $products, string $more = ''): void { ?>
  <section class="fwm-section"><div class="container">
    <div class="d-flex justify-content-between align-items-end mb-4"><h2><?= e($title) ?></h2>
      <?php if ($more): ?><a href="<?= e($more) ?>" class="fwm-viewall">View all</a><?php endif; ?></div>
    <?php if ($products): ?><div class="row g-4"><?php foreach ($products as $p) render_product_card($p); ?></div>
    <?php else: ?><div class="fwm-empty">No templates here yet. Check back soon.</div><?php endif; ?>
  </div></section>
<?php }

function preview_link(array $p): string { $u = (string)$p['preview_url']; return preg_match('#^https?://#i', $u) ? $u : url($u); }
