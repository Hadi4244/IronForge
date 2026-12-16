<?php
require_once __DIR__ . '/includes/store.php';

$q     = trim($_GET['q'] ?? '');
$catId = (int)($_GET['cat'] ?? 0);
$sort  = $_GET['sort'] ?? '';

$where = [PRODUCT_VISIBLE]; $params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR c.name LIKE ? OR p.description LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
if ($catId) { $where[] = 'p.category_id = ?'; $params[] = $catId; }
$W = implode(' AND ', $where);

$orders = ['lo' => 'p.price ASC', 'hi' => 'p.price DESC', 'az' => 'p.name ASC', 'new' => 'p.created_at DESC'];
$orderBy = $orders[$sort] ?? 'p.featured DESC';

$total = (int)scalar("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $W", $params);
$pg    = paginate($total, STORE_PER_PAGE);
$list  = fetch_all(PRODUCT_SELECT . " WHERE $W ORDER BY $orderBy, p.id ASC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
$ratings = rating_map(array_column($list, 'id'));
$cats = fetch_all("SELECT id, name FROM categories WHERE status = 'active' ORDER BY name");

$pageTitle = 'Products';
$active = 'products';
$pageHead = 'All products';
$pageSub  = 'Search, filter by category and sort by price.';
include __DIR__ . '/includes/store_header.php';
?>
<section><div class="wrap">
  <form method="get" class="bar">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search products, e.g. dumbbell" aria-label="Search products">
    <?php if ($catId): ?><input type="hidden" name="cat" value="<?= $catId ?>"><?php endif; ?>
    <select name="sort" aria-label="Sort" onchange="this.form.submit()">
      <option value="">Sort: Featured</option>
      <option value="lo"  <?= $sort === 'lo'  ? 'selected' : '' ?>>Price: low to high</option>
      <option value="hi"  <?= $sort === 'hi'  ? 'selected' : '' ?>>Price: high to low</option>
      <option value="az"  <?= $sort === 'az'  ? 'selected' : '' ?>>Name: A to Z</option>
      <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Newest first</option>
    </select>
    <button class="btn">Search</button>
  </form>
  <div class="chips">
    <a class="chip <?= !$catId ? 'on' : '' ?>" href="<?= e(url_with(['cat' => null, 'page' => null])) ?>">All</a>
    <?php foreach ($cats as $c): ?>
      <a class="chip <?= $catId === (int)$c['id'] ? 'on' : '' ?>" href="<?= e(url_with(['cat' => $c['id'], 'page' => null])) ?>"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </div>
  <p class="sub"><?= $total ?> product(s)</p>
  <div class="grid">
    <?php foreach ($list as $p) echo product_card($p, $ratings); ?>
    <?php if (!$list): ?><div class="empty" style="grid-column:1/-1"><h3>No products found</h3><p>Try a different word or category.</p></div><?php endif; ?>
  </div>
  <?= pagination_html($pg) ?>
</div></section>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
