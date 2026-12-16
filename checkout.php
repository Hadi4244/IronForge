<?php
require_once __DIR__ . '/includes/store.php';
$me    = require_customer('checkout.php');
$lines = cart_lines();
$errors = [];
$payments = ['Cash on Delivery', 'Card', 'JazzCash / Easypaisa'];

if ($lines && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $addr  = trim($_POST['address'] ?? '');
    $city  = trim($_POST['city'] ?? '');
    $pay   = $_POST['pay'] ?? '';

    if (mb_strlen($name) < 3 || mb_strlen($name) > 100) $errors['name'] = 'Enter your full name (3-100 characters).';
    if (!preg_match('/^[0-9+\-\s]{10,15}$/', $phone)) $errors['phone'] = 'Enter a valid phone number (10-15 digits).';
    if (mb_strlen($addr) < 5 || mb_strlen($addr) > 200) $errors['address'] = 'Enter your street address.';
    if ($city === '' || mb_strlen($city) > 60) $errors['city'] = 'Enter your city.';
    if (!in_array($pay, $payments, true)) $errors['pay'] = 'Choose a payment method.';
    if ($pay === 'Card') {   // card details are only checked, never stored
        if (!preg_match('/^\d{16}$/', preg_replace('/\s+/', '', $_POST['cnum'] ?? ''))) $errors['cnum'] = 'Card number must be 16 digits.';
        $exp = trim($_POST['cexp'] ?? '');
        if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $exp, $m)) $errors['cexp'] = 'Use MM/YY.';
        elseif ((int)('20' . $m[2]) * 100 + (int)$m[1] < (int)date('Ym')) $errors['cexp'] = 'This card has expired.';
        if (!preg_match('/^\d{3,4}$/', $_POST['ccvv'] ?? '')) $errors['ccvv'] = 'CVV must be 3 or 4 digits.';
    }

    $billing = !empty($_POST['same']) ? $addr . ', ' . $city : trim($_POST['billing'] ?? '');
    if (mb_strlen($billing) < 5 || mb_strlen($billing) > 255) $errors['billing'] = 'Enter your billing address.';

    if (!$errors) {
        [$orderId, $err] = place_order((int)$me['id'], $lines, ['name' => $name, 'phone' => $phone, 'city' => $city, 'address' => $addr, 'billing' => $billing], $pay, $_SESSION['promo'] ?? null);
        if ($orderId) {
            $_SESSION['cart'] = [];
            unset($_SESSION['promo']);
            redirect('order.php?id=' . $orderId . '&new=1');
        }
        flash('danger', $err);
        redirect('cart.php');
    }
    flash('danger', 'Please fix the errors below.');
}

$t = order_totals(cart_subtotal($lines), cart_coupon(cart_subtotal($lines)));
$same = $_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($_POST['same']);
$payNow = $_POST['pay'] ?? 'Cash on Delivery';

$pageTitle = 'Checkout';
$active = 'cart';
$pageHead = 'Checkout';
$pageSub  = 'Review your order and enter delivery details.';
include __DIR__ . '/includes/store_header.php';
?>
<section><div class="wrap">
<?php if (!$lines): ?>
  <div class="empty box"><h2>Nothing to check out</h2><p style="margin:8px 0 16px">Your cart is empty.</p><a class="btn" href="products.php">Shop products</a></div>
<?php else: ?>
  <form method="post" novalidate data-validate>
    <?= csrf_field() ?>
    <div class="layout">
      <div class="box">
        <h2 class="t">Shipping details</h2>
        <div class="f<?= fbad($errors, 'name') ?>"><label for="name">Full name</label><input id="name" name="name" type="text" required minlength="3" value="<?= old('name', $me['name']) ?>"><?= ferr($errors, 'name') ?></div>
        <div class="f"><label>Email</label><input type="email" value="<?= e($me['email']) ?>" disabled><span class="hint">Order updates are tied to your account email.</span></div>
        <div class="f<?= fbad($errors, 'phone') ?>"><label for="phone">Phone</label><input id="phone" name="phone" type="tel" required pattern="[0-9+\-\s]{10,15}" data-msg="Enter a valid phone number (10-15 digits)." value="<?= old('phone', $me['phone']) ?>"><?= ferr($errors, 'phone') ?></div>
        <div class="f<?= fbad($errors, 'address') ?>"><label for="address">Street address</label><textarea id="address" name="address" rows="2" required minlength="5"><?= old('address', $me['address']) ?></textarea><?= ferr($errors, 'address') ?></div>
        <div class="f<?= fbad($errors, 'city') ?>"><label for="city">City</label><input id="city" name="city" type="text" required value="<?= old('city', $me['city']) ?>"><?= ferr($errors, 'city') ?></div>

        <h2 class="t" style="margin-top:12px">Billing details</h2>
        <p style="margin-bottom:10px"><label><input type="checkbox" name="same" value="1" <?= $same ? 'checked' : '' ?>> Same as shipping address</label></p>
        <div class="f billing<?= fbad($errors, 'billing') ?>"><label for="billing">Billing address</label><textarea id="billing" name="billing" rows="2"><?= old('billing') ?></textarea><?= ferr($errors, 'billing') ?></div>

        <h2 class="t" style="margin-top:12px">Payment method</h2>
        <div class="pay">
          <?php foreach ($payments as $pm): ?>
            <label><input type="radio" name="pay" value="<?= e($pm) ?>" <?= $payNow === $pm ? 'checked' : '' ?>><?= e($pm === 'Card' ? 'Credit / debit card' : ($pm === 'JazzCash / Easypaisa' ? 'JazzCash / Easypaisa wallet' : 'Cash on delivery')) ?></label>
          <?php endforeach; ?>
        </div>
        <?= ferr($errors, 'pay') ?>
        <div id="cardbox" style="display:<?= $payNow === 'Card' ? 'block' : 'none' ?>">
          <div class="f<?= fbad($errors, 'cnum') ?>"><label for="cnum">Card number</label><input id="cnum" name="cnum" type="text" inputmode="numeric" placeholder="1234 5678 9012 3456" autocomplete="off" pattern="[0-9 ]{16,19}" data-msg="Card number must be 16 digits."><?= ferr($errors, 'cnum') ?></div>
          <div class="row">
            <div class="f<?= fbad($errors, 'cexp') ?>"><label for="cexp">Expiry (MM/YY)</label><input id="cexp" name="cexp" type="text" placeholder="08/28" autocomplete="off" pattern="(0[1-9]|1[0-2])/[0-9]{2}" data-msg="Use MM/YY."><?= ferr($errors, 'cexp') ?></div>
            <div class="f<?= fbad($errors, 'ccvv') ?>"><label for="ccvv">CVV</label><input id="ccvv" name="ccvv" type="password" inputmode="numeric" maxlength="4" autocomplete="off" pattern="[0-9]{3,4}" data-msg="CVV must be 3 or 4 digits."><?= ferr($errors, 'ccvv') ?></div>
          </div>
          <p class="hint">Demo store: card details are checked but never saved.</p>
        </div>
      </div>
      <div class="box sum">
        <h3>Order summary</h3>
        <?php foreach ($lines as $l): ?><div><span><?= e($l['name']) ?><?= $l['variant'] ? ' (' . e($l['variant']) . ')' : '' ?> x <?= $l['qty'] ?></span><span><?= e(money($l['subtotal'])) ?></span></div><?php endforeach; ?>
        <div><span>Subtotal</span><span><?= e(money($t['sub'])) ?></span></div>
        <?php if ($t['disc']): ?><div><span>Discount (<?= e($t['code']) ?>)</span><span>-<?= e(money($t['disc'])) ?></span></div><?php endif; ?>
        <div><span>Shipping</span><span><?= $t['ship'] ? e(money($t['ship'])) : 'Free' ?></span></div>
        <div><span>Tax (<?= (int)round(TAX_RATE * 100) ?>%)</span><span><?= e(money($t['tax'])) ?></span></div>
        <div class="tot"><span>Total</span><span><?= e(money($t['total'])) ?></span></div>
        <button class="btn full" type="submit" style="margin-top:12px">Place order</button>
        <p class="hint" style="margin-top:8px"><a href="cart.php"><u>Back to cart</u></a></p>
      </div>
    </div>
  </form>
<?php endif; ?>
</div></section>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
