<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_login();

// "Sales" counts every order that is not cancelled.
$totalSales = (float)scalar("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'cancelled'");
$totalOrders = (int)scalar('SELECT COUNT(*) FROM orders');
$totalCats   = (int)scalar('SELECT COUNT(*) FROM categories');
$totalProds  = (int)scalar('SELECT COUNT(*) FROM products');
$totalCust   = (int)scalar('SELECT COUNT(*) FROM customers');

// Monthly sales for the last 6 months (grouped in PHP so it works on any DB).
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $months[date('Y-m', strtotime("first day of -$i month"))] = 0.0;
}
$since = date('Y-m-01', strtotime('first day of -5 month'));
foreach (fetch_all("SELECT order_date, total FROM orders WHERE status <> 'cancelled' AND order_date >= ?", [$since]) as $o) {
    $k = substr($o['order_date'], 0, 7);
    if (isset($months[$k])) $months[$k] += (float)$o['total'];
}
$monthLabels = array_map(fn($m) => date('M Y', strtotime($m . '-01')), array_keys($months));

// Orders by status.
$byStatus = array_fill_keys(ORDER_STATUSES, 0);
foreach (fetch_all('SELECT status, COUNT(*) c FROM orders GROUP BY status') as $r) $byStatus[$r['status']] = (int)$r['c'];

$recent = fetch_all('SELECT o.id, o.order_date, o.status, o.total, c.name customer FROM orders o JOIN customers c ON c.id = o.customer_id ORDER BY o.order_date DESC, o.id DESC LIMIT 6');
$lowStock = fetch_all('SELECT id, name, stock, low_stock_threshold FROM products WHERE stock <= low_stock_threshold ORDER BY stock ASC LIMIT 6');

$pageTitle = 'Dashboard';
$active = 'dashboard';
include __DIR__ . '/includes/header.php';
?>
<p class="welcome">Welcome back, <strong><?= e($admin['name']) ?></strong>. Last login: <?= e(fmt_date($admin['last_login'], true)) ?></p>

<section class="stats">
  <a class="stat" href="analytics.php"><div class="stat-ico c1">&#8360;</div><div><span class="stat-label">Total Sales</span><span class="stat-val"><?= money($totalSales) ?></span></div></a>
  <a class="stat" href="orders.php"><div class="stat-ico c2">&#128722;</div><div><span class="stat-label">Orders</span><span class="stat-val"><?= $totalOrders ?></span></div></a>
  <a class="stat" href="categories.php"><div class="stat-ico c3">&#9776;</div><div><span class="stat-label">Categories</span><span class="stat-val"><?= $totalCats ?></span></div></a>
  <a class="stat" href="products.php"><div class="stat-ico c4">&#128230;</div><div><span class="stat-label">Products</span><span class="stat-val"><?= $totalProds ?></span></div></a>
  <a class="stat" href="customers.php"><div class="stat-ico c5">&#128101;</div><div><span class="stat-label">Customers</span><span class="stat-val"><?= $totalCust ?></span></div></a>
</section>

<section class="grid-2">
  <div class="card">
    <div class="card-head"><h3>Sales - last 6 months</h3><a href="analytics.php" class="link">Detailed analytics &rarr;</a></div>
    <div class="chart-box"><canvas id="salesChart" data-chart="bar" data-labels='<?= e(json_encode($monthLabels)) ?>' data-values='<?= e(json_encode(array_values($months))) ?>' data-money="1"></canvas></div>
  </div>
  <div class="card">
    <div class="card-head"><h3>Orders by status</h3><a href="orders.php" class="link">Manage orders &rarr;</a></div>
    <div class="chart-box"><canvas id="statusChart" data-chart="doughnut" data-labels='<?= e(json_encode(array_map('ucfirst', array_keys($byStatus)))) ?>' data-values='<?= e(json_encode(array_values($byStatus))) ?>'></canvas></div>
  </div>
</section>

<section class="grid-2">
  <div class="card">
    <div class="card-head"><h3>Recent orders</h3><a href="orders.php" class="link">View all &rarr;</a></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Status</th><th class="num">Total</th></tr></thead>
      <tbody>
      <?php foreach ($recent as $o): ?>
        <tr>
          <td data-label="Order"><a href="order_view.php?id=<?= $o['id'] ?>">#<?= $o['id'] ?></a></td>
          <td data-label="Customer"><?= e($o['customer']) ?></td>
          <td data-label="Date"><?= e(fmt_date($o['order_date'])) ?></td>
          <td data-label="Status"><?= status_badge($o['status']) ?></td>
          <td data-label="Total" class="num"><?= money($o['total']) ?></td>
        </tr>
      <?php endforeach; if (!$recent): ?><tr><td colspan="5" class="empty">No orders yet.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
  <div class="card">
    <div class="card-head"><h3>Low stock alerts</h3><a href="products.php?stock=low" class="link">View all &rarr;</a></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Product</th><th class="num">In stock</th><th class="num">Alert level</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($lowStock as $p): ?>
        <tr>
          <td data-label="Product"><?= e($p['name']) ?></td>
          <td data-label="In stock" class="num"><span class="<?= $p['stock'] == 0 ? 'text-danger' : 'text-warn' ?>"><?= $p['stock'] ?></span></td>
          <td data-label="Alert level" class="num"><?= $p['low_stock_threshold'] ?></td>
          <td><a class="btn btn-sm" href="product_form.php?id=<?= $p['id'] ?>">Restock</a></td>
        </tr>
      <?php endforeach; if (!$lowStock): ?><tr><td colspan="4" class="empty">All products are well stocked.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
