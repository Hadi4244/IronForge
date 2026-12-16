<?php
require_once __DIR__ . '/../includes/order_functions.php';
$admin = require_login();

$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['order_id'] ?? 0);
    $err = change_order_status($id, $_POST['status'] ?? '');
    $err ? flash('danger', $err) : flash('success', 'Order status updated.');
    redirect('order_view.php?id=' . $id);
}

$order = fetch_one('SELECT o.*, c.name customer, c.email, c.phone, c.city FROM orders o JOIN customers c ON c.id = o.customer_id WHERE o.id = ?', [$id]);
if (!$order) { flash('danger', 'Order not found.'); redirect('orders.php'); }
$items = fetch_all('SELECT * FROM order_items WHERE order_id = ?', [$id]);

$pageTitle = 'Order #' . $id;
$active = 'orders';
include __DIR__ . '/includes/header.php';
?>
<p><a href="orders.php" class="link">&larr; Back to orders</a></p>
<section class="grid-2">
  <div class="card">
    <h3>Order IF-<?= str_pad((string)$order['id'], 5, '0', STR_PAD_LEFT) ?></h3>
    <dl class="details">
      <dt>Order ID</dt><dd>#<?= $order['id'] ?></dd>
      <dt>Date</dt><dd><?= e(fmt_date($order['order_date'], true)) ?></dd>
      <dt>Status</dt><dd><?= status_badge($order['status']) ?></dd>
      <dt>Payment</dt><dd><?= e($order['payment_method']) ?></dd>
      <dt>Subtotal</dt><dd><?= money($order['subtotal']) ?></dd>
      <?php if ((float)$order['discount']): ?><dt>Discount</dt><dd>-<?= money($order['discount']) ?> (<?= e($order['promo_code']) ?>)</dd><?php endif; ?>
      <dt>Shipping</dt><dd><?= (float)$order['shipping'] ? money($order['shipping']) : 'Free' ?></dd>
      <dt>Tax</dt><dd><?= money($order['tax']) ?></dd>
      <dt>Total</dt><dd><strong><?= money($order['total']) ?></strong></dd>
    </dl>
    <form method="post" class="inline-form" style="margin-top:14px">
      <?= csrf_field() ?>
      <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
      <select name="status" aria-label="Order status">
        <?php foreach (ORDER_STATUSES as $s): ?><option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-primary" data-confirm-select="cancelled|Cancel this order? Items will be returned to stock.">Update status</button>
    </form>
  </div>
  <div class="card">
    <h3>Customer</h3>
    <dl class="details">
      <dt>Name</dt><dd><?= e($order['customer']) ?></dd>
      <dt>Email</dt><dd><?= e($order['email']) ?></dd>
      <dt>Phone</dt><dd><?= e($order['phone']) ?></dd>
      <dt>City</dt><dd><?= e($order['city']) ?></dd>
      <dt>Ship to</dt><dd><?= e($order['ship_name'] ?: $order['customer']) ?><br><?= e($order['shipping_address']) ?><br><?= e($order['ship_phone']) ?></dd>
    </dl>
  </div>
</section>
<div class="card">
  <h3>Items</h3>
  <div class="table-wrap"><table>
    <thead><tr><th>Product</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr><td data-label="Product"><?= e($it['product_name']) ?><?= $it['variant'] ? ' (' . e($it['variant']) . ')' : '' ?></td><td data-label="Price" class="num"><?= money($it['price']) ?></td><td data-label="Qty" class="num"><?= $it['quantity'] ?></td><td data-label="Subtotal" class="num"><?= money($it['price'] * $it['quantity']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3" class="num">Total</th><th class="num"><?= money($order['total']) ?></th></tr></tfoot>
  </table></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
