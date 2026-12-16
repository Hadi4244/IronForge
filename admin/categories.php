<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_login();

// Delete (POST + CSRF). Categories that still contain products cannot be removed.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $cat = fetch_one('SELECT name FROM categories WHERE id = ?', [$id]);
    if (!$cat) {
        flash('danger', 'Category not found.');
    } elseif ((int)scalar('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id]) > 0) {
        flash('danger', 'Cannot delete "' . $cat['name'] . '" because it still has products. Move or delete those products first.');
    } else {
        q('DELETE FROM categories WHERE id = ?', [$id]);
        flash('success', 'Category "' . $cat['name'] . '" deleted.');
    }
    redirect('categories.php');
}

$search = trim($_GET['q'] ?? '');
$params = []; $W = '';
if ($search !== '') { $W = 'WHERE c.name LIKE ? OR c.description LIKE ?'; $params = ["%$search%", "%$search%"]; }

[$sort, $dir, $orderBy] = sort_params(['name' => 'c.name', 'products' => 'product_count', 'status' => 'c.status', 'created' => 'c.created_at'], 'name', 'asc');
$total = (int)scalar("SELECT COUNT(*) FROM categories c $W", $params);
$pg = paginate($total);
$cats = fetch_all("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count FROM categories c $W ORDER BY $orderBy LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

$pageTitle = 'Categories';
$active = 'categories';
include __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-head">
    <form method="get" class="inline-form"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search categories" aria-label="Search categories"><button class="btn">Search</button></form>
    <a href="category_form.php" class="btn btn-primary">+ Add Category</a>
  </div>
  <div class="table-wrap"><table>
    <thead><tr>
      <th>#</th><th><?= sort_link('Name', 'name', $sort, $dir) ?></th><th>Description</th>
      <th class="num"><?= sort_link('Products', 'products', $sort, $dir) ?></th>
      <th><?= sort_link('Status', 'status', $sort, $dir) ?></th><th>Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach ($cats as $c): ?>
      <tr>
        <td data-label="#"><?= $c['id'] ?></td>
        <td data-label="Name"><strong><?= e($c['name']) ?></strong><br><span class="muted small"><?= e($c['slug']) ?></span></td>
        <td data-label="Description"><?= e(mb_strimwidth($c['description'] ?? '', 0, 80, '...')) ?></td>
        <td data-label="Products" class="num"><?= $c['product_count'] ?></td>
        <td data-label="Status"><?= status_badge($c['status']) ?></td>
        <td data-label="Actions" class="actions-cell">
          <a class="btn btn-sm" href="category_form.php?id=<?= $c['id'] ?>">Edit</a>
          <form method="post" class="inline-form" data-confirm="Delete category &quot;<?= e($c['name']) ?>&quot;? This cannot be undone.">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>">
            <button class="btn btn-sm btn-danger">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; if (!$cats): ?><tr><td colspan="6" class="empty">No categories found.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?= pagination_html($pg) ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
