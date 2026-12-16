<?php
require_once __DIR__ . '/includes/store.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $back   = safe_next($_POST['back'] ?? '', 'cart.php');

    if ($action === 'add') {
        $err = cart_add((int)($_POST['id'] ?? 0), (int)($_POST['qty'] ?? 1), (string)($_POST['size'] ?? ''), (string)($_POST['color'] ?? ''));
        $err ? flash('danger', $err) : flash('success', 'Added to cart.');
        redirect($back);
    }
    if ($action === 'update') {
        cart_set((string)($_POST['key'] ?? ''), (int)($_POST['qty'] ?? 1));
        flash('success', 'Cart updated.');
    }
    if ($action === 'remove') {
        cart_set((string)($_POST['key'] ?? ''), 0);
        flash('success', 'Item removed.');
    }
    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        flash('success', 'Cart cleared.');
    }
    if ($action === 'promo') {
        $c = find_coupon((string)($_POST['code'] ?? ''), cart_subtotal(cart_lines()));
        if ($c) { $_SESSION['promo'] = $c['code']; flash('success', $c['code'] . ' applied: ' . $c['percent'] . '% off.'); }
        else flash('danger', 'That code is not valid for this cart.');
    }
    if ($action === 'promo_remove') { unset($_SESSION['promo']); flash('success', 'Promo code removed.'); }
    redirect('cart.php');
}

$lines = cart_lines();
$t = order_totals(cart_subtotal($lines), cart_coupon(cart_subtotal($lines)));

$pageTitle = 'Cart';
$active = 'cart';
$pageHead = 'Your cart';
include __DIR__ . '/includes/store_header.php';
?>
<section><div class="wrap">
<?php if (!$lines): ?>
  <div class="empty box"><h2>Your cart is empty</h2><p style="margin:8px 0 16px">Add some gear to get started.</p><a class="btn" href="products.php">Shop products</a></div>
<?php else: ?>
  <div class="layout">
    <div class="tw"><table>
      <tr><th>Item</th><th>Price</th><th>Quantity</th><th>Subtotal</th><th></th></tr>
      <?php foreach ($lines as $l): ?>
      <tr>
        <td style="display:flex;gap:10px;align-items:center"><img src="<?= e($l['img']) ?>" alt=""><a href="product.php?id=<?= $l['id'] ?>"><b><?= e($l['name']) ?></b><br><small class="muted"><?= e($l['variant']) ?></small></a></td>
        <td><?= e(money($l['price'])) ?></td>
        <td>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="key" value="<?= e($l['key']) ?>">
            <input class="qtyin" type="number" name="qty" min="1" max="<?= min(MAX_QTY_PER_ITEM, max(1, $l['stock'])) ?>" value="<?= $l['qty'] ?>" aria-label="Quantity for <?= e($l['name']) ?>">
            <button class="btn sm ghost">Update</button>
          </form>
          <?php if ($l['stock'] < $l['qty']): ?><div class="stock none small">Only <?= $l['stock'] ?> in stock</div><?php endif; ?>
        </td>
        <td><?= e(money($l['subtotal'])) ?></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="key" value="<?= e($l['key']) ?>"><button class="btn dark sm">Remove</button></form></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <div class="box sum">
      <h3>Order summary</h3>
      <div><span>Subtotal</span><span><?= e(money($t['sub'])) ?></span></div>
      <?php if ($t['disc']): ?><div><span>Discount (<?= e($t['code']) ?>)</span><span>-<?= e(money($t['disc'])) ?></span></div><?php endif; ?>
      <div><span>Shipping</span><span><?= $t['ship'] ? e(money($t['ship'])) : 'Free' ?></span></div>
      <div><span>Tax (<?= (int)round(TAX_RATE * 100) ?>%)</span><span><?= e(money($t['tax'])) ?></span></div>
      <div class="tot"><span>Total</span><span><?= e(money($t['total'])) ?></span></div>
      <p class="sub" style="margin:8px 0">Free shipping on orders over <?= e(money(FREE_SHIPPING_OVER)) ?>.</p>
      <form method="post" class="promo">
        <?= csrf_field() ?>
        <?php if ($t['code']): ?><input type="hidden" name="action" value="promo_remove"><button class="btn ghost full">Remove <?= e($t['code']) ?></button>
        <?php else: ?><input type="hidden" name="action" value="promo"><input name="code" placeholder="Promo code" aria-label="Promo code" required><button class="btn dark">Apply</button><?php endif; ?>
      </form>
      <?php if (!$t['code']): ?><p class="hint">Try IRON10, or FORGE15 on orders over Rs. 20,000.</p><?php endif; ?>
      <a class="btn full" href="checkout.php">Proceed to Checkout</a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn ghost full" style="margin-top:8px">Clear cart</button></form>
    </div>
  </div>
<?php endif; ?>
</div></section>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
