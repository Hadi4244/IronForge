<?php
require_once __DIR__ . '/../includes/order_functions.php';
$admin = require_login();

// Update status (POST only, needs login + CSRF token).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'status') {
    csrf_check();
    $err = change_order_status((int)($_POST['order_id'] ?? 0), $_POST['status'] ?? '');
    $err ? flash('danger', $err) : flash('success', 'Order #' . (int)$_POST['order_id'] . ' status updated to ' . ucfirst($_POST['status']) . '.');
    $back = $_POST['back'] ?? '';
    redirect(preg_match('#^/?[\w./-]*orders\.php(\?[\w=&%+.-]*)?$#', $back) ? $back : 'orders.php');
}

// Filters
$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$from   = $_GET['from'] ?? '';
$to     = $_GET['to'] ?? '';

$where = []; $params = [];
if ($search !== '') {
    $where[] = '(CAST(o.id AS CHAR) LIKE ? OR c.name LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%";
}
if (in_array($status, ORDER_STATUSES, true)) { $where[] = 'o.status = ?'; $params[] = $status; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $where[] = 'o.order_date >= ?'; $params[] = $from . ' 00:00:00'; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   { $where[] = 'o.order_date <= ?'; $params[] = $to . ' 23:59:59'; }
$W = $where ? 'WHERE ' . implode(' AND ', $where) : '';

[$sort, $dir, $orderBy] = sort_params(['id' => 'o.id', 'customer' => 'c.name', 'date' => 'o.order_date', 'status' => 'o.status', 'total' => 'o.total'], 'date');

$total = (int)scalar("SELECT COUNT(*) FROM orders o JOIN customers c ON c.id = o.customer_id $W", $params);
$pg = paginate($total);
$orders = fetch_all("SELECT o.id, o.order_date, o.status, o.total, c.name customer FROM orders o JOIN customers c ON c.id = o.customer_id $W ORDER BY $orderBy, o.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

$pageTitle = 'Order Management';
$active = 'orders';
include __DIR__ . '/includes/header.php';
?>
<div class="card">
  <form method="get" class="filters">
    <div class="field"><label for="q">Search</label><input type="text" id="q" name="q" value="<?= e($search) ?>" placeholder="Order ID or customer"></div>
    <div class="field"><label for="status">Status</label>
      <select id="status" name="status"><option value="">All statuses</option>
        <?php foreach (ORDER_STATUSES as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="<?= e($from) ?>"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="<?= e($to) ?>"></div>
    <input type="hidden" name="sort" value="<?= e($sort) ?>"><input type="hidden" name="dir" value="<?= e($dir) ?>">
    <div class="field actions"><button class="btn btn-primary">Filter</button> <a class="btn" href="orders.php">Reset</a></div>
  </form>

  <div class="table-wrap"><table>
    <thead><tr>
      <th><?= sort_link('Order ID', 'id', $sort, $dir) ?></th>
      <th><?= sort_link('Customer', 'customer', $sort, $dir) ?></th>
      <th><?= sort_link('Order Date', 'date', $sort, $dir) ?></th>
      <th><?= sort_link('Status', 'status', $sort, $dir) ?></th>
      <th class="num"><?= sort_link('Total', 'total', $sort, $dir) ?></th>
      <th>Update status</th><th></th>
    </tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td data-label="Order">#<?= $o['id'] ?></td>
        <td data-label="Customer"><?= e($o['customer']) ?></td>
        <td data-label="Date"><?= e(fmt_date($o['order_date'], true)) ?></td>
        <td data-label="Status"><?= status_badge($o['status']) ?></td>
        <td data-label="Total" class="num"><?= money($o['total']) ?></td>
        <td data-label="Update">
          <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
            <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
            <select name="status" aria-label="New status for order <?= $o['id'] ?>">
              <?php foreach (ORDER_STATUSES as $s): ?><option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-primary" data-confirm-select="cancelled|Cancel this order? Items will be returned to stock.">Save</button>
          </form>
        </td>
        <td><a class="btn btn-sm" href="order_view.php?id=<?= $o['id'] ?>">View</a></td>
      </tr>
    <?php endforeach; if (!$orders): ?><tr><td colspan="7" class="empty">No orders found.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?= pagination_html($pg) ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
