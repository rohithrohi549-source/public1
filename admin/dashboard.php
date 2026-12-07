<?php $adminTitle = 'Dashboard'; require __DIR__ . '/../includes/admin_header.php';
$s = array_fill_keys(['products','html','elementor','free','paid','downloads','orders','revenue'], 0);
if ($pdo = db()) { try {
  $s = $pdo->query("SELECT
    (SELECT COUNT(*) FROM products) products,
    (SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id WHERE c.slug='html-templates') html,
    (SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id WHERE c.slug='elementor-kits') elementor,
    (SELECT COUNT(*) FROM products WHERE price_type='free') free,
    (SELECT COUNT(*) FROM products WHERE price_type='paid') paid,
    (SELECT COUNT(*) FROM downloads) downloads,
    (SELECT COUNT(*) FROM orders) orders,
    (SELECT COALESCE(SUM(amount),0) FROM orders WHERE status='paid') revenue")->fetch();
} catch (PDOException $e) { error_log($e->getMessage()); } }
$cards = [['Total Products',$s['products'],'box'],['HTML Templates',$s['html'],'code'],['Elementor Kits',$s['elementor'],'layer-group'],
  ['Free Products',$s['free'],'gift'],['Paid Products',$s['paid'],'indian-rupee-sign'],['Total Downloads',$s['downloads'],'download'],
  ['Total Orders',$s['orders'],'receipt'],['Revenue','₹' . number_format((float)$s['revenue'], 2),'wallet']]; ?>
<h1 class="h3 mb-4">Dashboard</h1>
<div class="row g-3"><?php foreach ($cards as $c): ?>
  <div class="col-6 col-xl-3"><div class="fwm-stat"><i class="fa-solid fa-<?= $c[2] ?>"></i><div><div class="n"><?= e($c[1]) ?></div><div class="l"><?= e($c[0]) ?></div></div></div></div>
<?php endforeach; ?></div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
