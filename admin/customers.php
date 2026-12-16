<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_login();

$search = trim($_GET['q'] ?? '');
$city   = trim($_GET['city'] ?? '');

$where = []; $params = [];
if ($search !== '') {
    $where[] = '(c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%");
}
if ($city !== '') { $where[] = 'c.city = ?'; $params[] = $city; }
$W = $where ? 'WHERE ' . implode(' AND ', $where) : '';

[$sort, $dir, $orderBy] = sort_params(['name' => 'c.name', 'city' => 'c.city', 'email' => 'c.email', 'orders' => 'order_count', 'spent' => 'total_spent', 'joined' => 'c.created_at'], 'joined');
$total = (int)scalar("SELECT COUNT(*) FROM customers c $W", $params);
$pg = paginate($total);
$customers = fetch_all(
    "SELECT c.*, (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS order_count,
            (SELECT COALESCE(SUM(o.total),0) FROM orders o WHERE o.customer_id = c.id AND o.status <> 'cancelled') AS total_spent
     FROM customers c $W ORDER BY $orderBy, c.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
$cities = array_column(fetch_all('SELECT DISTINCT city FROM customers ORDER BY city'), 'city');

$pageTitle = 'Customers';
$active = 'customers';
include __DIR__ . '/includes/header.php';
?>
<div class="card">
  <form method="get" class="filters">
    <div class="field"><label for="q">Search</label><input id="q" type="text" name="q" value="<?= e($search) ?>" placeholder="Name, email or phone"></div>
    <div class="field"><label for="city">City</label>
      <select id="city" name="city"><option value="">All cities</option>
        <?php foreach ($cities as $ct): ?><option <?= $city === $ct ? 'selected' : '' ?>><?= e($ct) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field actions"><button class="btn btn-primary">Filter</button> <a class="btn" href="customers.php">Reset</a></div>
  </form>
  <div class="table-wrap"><table>
    <thead><tr>
      <th>#</th><th><?= sort_link('Name', 'name', $sort, $dir) ?></th><th><?= sort_link('City', 'city', $sort, $dir) ?></th>
      <th><?= sort_link('Email', 'email', $sort, $dir) ?></th><th>Phone</th>
      <th class="num"><?= sort_link('Orders', 'orders', $sort, $dir) ?></th><th class="num"><?= sort_link('Total spent', 'spent', $sort, $dir) ?></th>
      <th><?= sort_link('Joined', 'joined', $sort, $dir) ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($customers as $c): ?>
      <tr>
        <td data-label="#"><?= $c['id'] ?></td>
        <td data-label="Name"><strong><?= e($c['name']) ?></strong></td>
        <td data-label="City"><?= e($c['city']) ?></td>
        <td data-label="Email"><?= e($c['email']) ?></td>
        <td data-label="Phone"><?= e($c['phone']) ?></td>
        <td data-label="Orders" class="num"><?= $c['order_count'] ?></td>
        <td data-label="Spent" class="num"><?= money($c['total_spent']) ?></td>
        <td data-label="Joined"><?= e(fmt_date($c['created_at'])) ?></td>
      </tr>
    <?php endforeach; if (!$customers): ?><tr><td colspan="8" class="empty">No customers found.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?= pagination_html($pg) ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
