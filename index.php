<?php
require_once __DIR__ . '/includes/store.php';

$cats = fetch_all("SELECT c.id, c.name, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = 'active') AS n
                   FROM categories c WHERE c.status = 'active' ORDER BY c.name");
$featured = fetch_all(PRODUCT_SELECT . " WHERE " . PRODUCT_VISIBLE . " AND p.featured = 1 ORDER BY p.id LIMIT 4");
$deals    = fetch_all(PRODUCT_SELECT . " WHERE " . PRODUCT_VISIBLE . " AND p.old_price IS NOT NULL AND p.old_price > p.price ORDER BY (p.old_price - p.price) / p.old_price DESC LIMIT 4");
$ratings  = rating_map(array_merge(array_column($featured, 'id'), array_column($deals, 'id')));

$pageTitle = 'Home';
$active = 'index';
include __DIR__ . '/includes/store_header.php';
?>
<div class="hero"><div class="wrap">
  <div>
    <h1>Train hard. Buy gear that keeps up.</h1>
    <p>Dumbbells, barbells, treadmills and recovery tools for your home gym, with free shipping over <?= e(money(FREE_SHIPPING_OVER)) ?>.</p>
    <div class="btns"><a class="btn" href="products.php">Shop now</a><a class="btn ghost" href="about.php">Our story</a></div>
  </div>
  <img src="assets/images/hero.svg" alt="Barbell loaded with plates">
</div></div>
<div class="tape"></div>

<section><div class="wrap">
  <h2 class="t">Shop by category</h2><p class="sub">Find what your training needs.</p>
  <div class="cats">
    <?php foreach ($cats as $c): ?>
      <a class="cat" href="products.php?cat=<?= (int)$c['id'] ?>"><h3><?= e($c['name']) ?></h3><span><?= (int)$c['n'] ?> items</span></a>
    <?php endforeach; ?>
  </div>
</div></section>

<section style="padding-top:0"><div class="wrap">
  <h2 class="t">Featured products</h2><p class="sub">Our most popular gear this month.</p>
  <div class="grid"><?php foreach ($featured as $p) echo product_card($p, $ratings); ?></div>
</div></section>

<section style="padding-top:0"><div class="wrap"><div class="deal">
  <div><h2>Season sale: up to 20% off</h2><p>Selected weights, cardio and accessories at reduced prices. While stock lasts.</p></div>
  <a class="btn dark" href="products.php?sort=lo">See all deals</a>
</div></div></section>

<section style="padding-top:0"><div class="wrap">
  <h2 class="t">On sale now</h2><p class="sub">Price drops on gear you will use every week.</p>
  <div class="grid"><?php foreach ($deals as $p) echo product_card($p, $ratings); ?></div>
</div></section>

<section style="padding-top:0"><div class="wrap"><div class="perks">
  <div class="perk"><b>Free shipping</b><p>On orders over <?= e(money(FREE_SHIPPING_OVER)) ?>.</p></div>
  <div class="perk"><b>Warranty</b><p>Up to 1 year on all equipment.</p></div>
  <div class="perk"><b>Easy returns</b><p>7 days if unused and boxed.</p></div>
  <div class="perk"><b>Cash on delivery</b><p>Pay when your gear arrives.</p></div>
</div></div></section>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
