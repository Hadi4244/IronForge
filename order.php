<?php
require_once __DIR__ . '/includes/store.php';
$me = require_customer('orders.php');
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$o = fetch_one('SELECT * FROM orders WHERE id = ? AND customer_id = ?', [$id, $me['id']]);
if (!$o) { flash('danger', 'Order not found.'); redirect('orders.php'); }

/* A customer may cancel an order only while it is still pending; stock goes back to the shelf. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    csrf_check();
    if ($o['status'] !== 'pending') {
        flash('danger', 'This order is already being processed and can no longer be cancelled online. Please contact us.');
    } else {
        $err = change_order_status($id, 'cancelled');
        $err ? flash('danger', $err) : flash('success', 'Your order was cancelled.');
    }
    redirect('order.php?id=' . $id);
}

$items = fetch_all('SELECT oi.*, p.image, p.art FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?', [$id]);
$steps = ['pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
$k = array_search($o['status'], array_keys($steps), true);
$code = 'IF-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);

$pageTitle = 'Order ' . $code;
$active = 'orders';
include __DIR__ . '/includes/store_header.php';
?>
<section><div class="wrap">
  <?php if (!empty($_GET['new'])): ?><div class="alert alert-success"><b>Order placed!</b> Thank you, <?= e(explode(' ', $me['name'])[0]) ?>. We will confirm it shortly and update the status below.</div><?php endif; ?>
  <h2 class="t">Order <?= e($code) ?></h2>
  <p class="sub">Placed on <?= e(fmt_date($o['order_date'], true)) ?> - Payment: <?= e($o['payment_method']) ?></p>

  <?php if ($o['status'] === 'cancelled'): ?>
    <div class="steps"><div class="cancelled">Cancelled</div></div>
  <?php else: ?>
    <div class="steps"><?php $i = 0; foreach ($steps as $label): ?><div class="<?= $i <= $k ? 'done' : '' ?>"><?= $label ?></div><?php $i++; endforeach; ?></div>
  <?php endif; ?>

  <?php if ($o['status'] !== 'cancelled'): ?>
    <div class="box track">
      <div><b>Tracking number</b><br>IFX<?= date('ymd', strtotime($o['order_date'])) . str_pad((string)$id, 5, '0', STR_PAD_LEFT) ?></div>
      <div><b><?= $o['status'] === 'delivered' ? 'Delivery' : 'Estimated delivery' ?></b><br><?= $o['status'] === 'delivered' ? 'Delivered' : e(fmt_date(date('Y-m-d', strtotime($o['order_date'] . ' +3 days'))) . ' to ' . fmt_date(date('Y-m-d', strtotime($o['order_date'] . ' +5 days')))) ?></div>
      <div><b>Need help?</b><br><a href="contact.php?subject=<?= urlencode('Help with order ' . $code) ?>"><u>Contact support</u></a></div>
    </div>
  <?php endif; ?>
  <form method="post" action="reorder.php" style="margin-bottom:16px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn">Reorder these items</button></form>
  <div class="layout">
    <div class="tw"><table>
      <tr><th>Item</th><th>Price</th><th>Qty</th><th>Subtotal</th></tr>
      <?php foreach ($items as $it): ?>
        <tr>
          <td style="display:flex;gap:10px;align-items:center"><img src="<?= e(product_img($it['image'], $it['art'])) ?>" alt=""><?php if ($it['product_id']): ?><a href="product.php?id=<?= (int)$it['product_id'] ?>"><b><?= e($it['product_name']) ?></b></a><?php else: ?><b><?= e($it['product_name']) ?></b><?php endif; ?><?php if ($it['variant']): ?> <small class="muted"><?= e($it['variant']) ?></small><?php endif; ?></td>
          <td><?= e(money($it['price'])) ?></td><td><?= (int)$it['quantity'] ?></td><td><?= e(money($it['price'] * $it['quantity'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </table></div>
    <div>
      <div class="box sum">
        <h3>Payment summary</h3>
        <div><span>Subtotal</span><span><?= e(money($o['subtotal'])) ?></span></div>
        <?php if ((float)$o['discount']): ?><div><span>Discount (<?= e($o['promo_code']) ?>)</span><span>-<?= e(money($o['discount'])) ?></span></div><?php endif; ?>
        <div><span>Shipping</span><span><?= (float)$o['shipping'] ? e(money($o['shipping'])) : 'Free' ?></span></div>
        <div><span>Tax</span><span><?= e(money($o['tax'])) ?></span></div>
        <div class="tot"><span>Total</span><span><?= e(money($o['total'])) ?></span></div>
      </div>
      <div class="box" style="margin-top:16px"><h3>Shipping to</h3><p><?= e($o['ship_name']) ?><br><?= e($o['shipping_address']) ?><br><?= e($o['ship_phone']) ?></p><h3 style="margin-top:10px">Billing address</h3><p><?= e($o['billing_address'] ?: $o['shipping_address']) ?></p></div>
      <?php if ($o['status'] === 'pending'): ?>
        <form method="post" style="margin-top:16px" onsubmit="return confirm('Cancel this order?');">
          <?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= $id ?>">
          <button class="btn ghost full">Cancel order</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
  <p style="margin-top:20px"><a class="btn ghost" href="orders.php">Back to my orders</a></p>
</div></section>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
