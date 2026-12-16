<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $p = fetch_one('SELECT name, image FROM products WHERE id = ?', [$id]);
    if ($p) {
        // Order history keeps the product name/price, so deleting is safe.
        q('UPDATE order_items SET product_id = NULL WHERE product_id = ?', [$id]);
        q('DELETE FROM reviews WHERE product_id = ?', [$id]);
        q('DELETE FROM products WHERE id = ?', [$id]);
        delete_image($p['image']);
        flash('success', 'Product "' . $p['name'] . '" deleted.');
    } else {
        flash('danger', 'Product not found.');
    }
    redirect('products.php');
}

$search = trim($_GET['q'] ?? '');
$catId  = (int)($_GET['category'] ?? 0);
$stock  = $_GET['stock'] ?? '';

$where = []; $params = [];
if ($search !== '') { $where[] = '(p.name LIKE ? OR p.sku LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($catId) { $where[] = 'p.category_id = ?'; $params[] = $catId; }
if ($stock === 'low')  $where[] = 'p.stock <= p.low_stock_threshold AND p.stock > 0';
if ($stock === 'out')  $where[] = 'p.stock = 0';
$W = $where ? 'WHERE ' . implode(' AND ', $where) : '';

[$sort, $dir, $orderBy] = sort_params(['name' => 'p.name', 'price' => 'p.price', 'stock' => 'p.stock', 'created' => 'p.created_at', 'category' => 'c.name'], 'created');
$total = (int)scalar("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id $W", $params);
$pg = paginate($total);
$products = fetch_all("SELECT p.*, c.name category FROM products p LEFT JOIN categories c ON c.id = p.category_id $W ORDER BY $orderBy, p.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
$cats = fetch_all('SELECT id, name FROM categories ORDER BY name');

$pageTitle = 'Products';
$active = 'products';
include __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-head"><h3>All products</h3><a href="product_form.php" class="btn btn-primary">+ Add Product</a></div>
  <form method="get" class="filters">
    <div class="field"><label for="q">Search</label><input type="text" id="q" name="q" value="<?= e($search) ?>" placeholder="Name or SKU"></div>
    <div class="field"><label for="category">Category</label>
      <select id="category" name="category"><option value="">All categories</option>
        <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $catId == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label for="stock">Stock level</label>
      <select id="stock" name="stock">
        <option value="">All</option>
        <option value="low" <?= $stock === 'low' ? 'selected' : '' ?>>Low stock</option>
        <option value="out" <?= $stock === 'out' ? 'selected' : '' ?>>Out of stock</option>
      </select></div>
    <div class="field actions"><button class="btn btn-primary">Filter</button> <a class="btn" href="products.php">Reset</a></div>
  </form>

  <div class="table-wrap"><table>
    <thead><tr>
      <th>Image</th><th><?= sort_link('Name', 'name', $sort, $dir) ?></th><th><?= sort_link('Category', 'category', $sort, $dir) ?></th>
      <th class="num"><?= sort_link('Price', 'price', $sort, $dir) ?></th><th class="num"><?= sort_link('Stock', 'stock', $sort, $dir) ?></th>
      <th>Status</th><th>Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach ($products as $p):
        $low = $p['stock'] <= $p['low_stock_threshold']; ?>
      <tr>
        <td data-label="Image"><img class="thumb" src="<?= e(product_img($p['image'], $p['art'])) ?>" alt="<?= e($p['name']) ?>"></td>
        <td data-label="Name"><strong><?= e($p['name']) ?></strong><?= $p['featured'] ? ' <span class="badge badge-processing">Featured</span>' : '' ?><?= (!empty($p['old_price']) && $p['old_price'] > $p['price']) ? ' <span class="badge badge-pending">Sale</span>' : '' ?><br><span class="muted small">SKU: <?= e($p['sku']) ?></span></td>
        <td data-label="Category"><?= e($p['category'] ?? 'Uncategorized') ?></td>
        <td data-label="Price" class="num"><?= money($p['price']) ?></td>
        <td data-label="Stock" class="num">
          <?php if ($p['stock'] == 0): ?><span class="badge badge-cancelled">Out of stock</span>
          <?php elseif ($low): ?><span class="badge badge-pending"><?= $p['stock'] ?> - Low</span>
          <?php else: ?><?= $p['stock'] ?><?php endif; ?>
        </td>
        <td data-label="Status"><?= status_badge($p['status']) ?></td>
        <td data-label="Actions" class="actions-cell">
          <a class="btn btn-sm" href="product_form.php?id=<?= $p['id'] ?>">Edit</a>
          <form method="post" class="inline-form" data-confirm="Delete product &quot;<?= e($p['name']) ?>&quot;? This cannot be undone.">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button class="btn btn-sm btn-danger">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; if (!$products): ?><tr><td colspan="7" class="empty">No products found.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?= pagination_html($pg) ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
