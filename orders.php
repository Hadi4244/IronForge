<?php
require_once __DIR__ . '/includes/store.php';
$me = require_customer('orders.php');

$orders = fetch_all('SELECT o.id, o.order_date, o.status, o.total, (SELECT COALESCE(SUM(quantity), 0) FROM order_items WHERE order_id = o.id) AS items
                     FROM orders o WHERE o.customer_id = ? ORDER BY o.order_date DESC, o.id DESC LIMIT 100', [$me['id']]);

$pageTitle = 'My Orders';
$active = 'orders';
$pageHead = 'My orders';
$pageSub  = 'Track the status of everything you have ordered.';
include __DIR__ . '/includes/store_header.php';
?>
<section><div class="wrap">
<?php if (!$orders): ?>
  <div class="empty box"><h2>No orders yet</h2><p style="margin:8px 0 16px">When you place an order it will appear here.</p><a class="btn" href="products.php">Shop products</a></div>
<?php else: ?>
  <div class="tw"><table>
    <tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td><b>IF-<?= str_pad((string)$o['id'], 5, '0', STR_PAD_LEFT) ?></b></td>
        <td><?= e(fmt_date($o['order_date'])) ?></td>
        <td><?= (int)$o['items'] ?></td>
        <td><?= e(money($o['total'])) ?></td>
        <td><span class="st st-<?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span></td>
        <td><div class="inline"><a class="btn sm ghost" href="order.php?id=<?= (int)$o['id'] ?>">View</a><form method="post" action="reorder.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><button class="btn sm">Reorder</button></form></div></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
<?php endif; ?>
</div></section>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
