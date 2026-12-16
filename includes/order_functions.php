<?php
require_once __DIR__ . '/functions.php';

/**
 * Change an order's status. Keeps inventory in sync:
 *  - cancelling an order puts the items back in stock
 *  - re-opening a cancelled order takes them out again (only if enough stock)
 * @return string|null error message, or null on success
 */
function change_order_status(int $orderId, string $new): ?string
{
    if (!in_array($new, ORDER_STATUSES, true)) return 'Invalid status.';
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $order = fetch_one('SELECT id, status FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
        if (!$order || $order['status'] === $new) {
            $pdo->rollBack();
            return $order ? null : 'Order not found.';
        }
        $items = fetch_all('SELECT product_id, quantity, product_name FROM order_items WHERE order_id = ? ORDER BY product_id', [$orderId]);
        if ($new === 'cancelled') {
            foreach ($items as $it) {
                if ($it['product_id']) q('UPDATE products SET stock = stock + ? WHERE id = ?', [$it['quantity'], $it['product_id']]);
            }
        } elseif ($order['status'] === 'cancelled') {
            foreach ($items as $it) {
                if (!$it['product_id']) continue;
                $stock = (int)scalar('SELECT stock FROM products WHERE id = ?', [$it['product_id']]);
                if ($stock < $it['quantity']) {
                    $pdo->rollBack();
                    return 'Not enough stock for "' . $it['product_name'] . '" to re-open this order (needs ' . $it['quantity'] . ', have ' . $stock . ').';
                }
                q('UPDATE products SET stock = stock - ? WHERE id = ?', [$it['quantity'], $it['product_id']]);
            }
        }
        q('UPDATE orders SET status = ? WHERE id = ?', [$new, $orderId]);
        $pdo->commit();
        return null;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return 'Could not update the order. Please try again.';
    }
}

/** Shipping and tax rules shared by the cart, checkout and order pages. */
function order_totals(float $subtotal, ?array $coupon = null): array
{
    $disc = $coupon ? (float)round($subtotal * $coupon['percent'] / 100) : 0.0;
    $net  = $subtotal - $disc;
    $ship = ($net <= 0 || $net >= FREE_SHIPPING_OVER) ? 0.0 : (float)SHIPPING_FEE;
    $tax  = (float)round($net * TAX_RATE);
    return ['sub' => $subtotal, 'disc' => $disc, 'code' => $coupon['code'] ?? null, 'ship' => $ship, 'tax' => $tax, 'total' => $net + $ship + $tax];
}

function find_coupon(string $code, float $subtotal): ?array
{
    return fetch_one('SELECT code, percent, min_subtotal FROM coupons WHERE code = ? AND is_active = 1 AND min_subtotal <= ?', [strtoupper(trim($code)), $subtotal]);
}

/**
 * Create an order inside one transaction. $lines come from cart_lines().
 * Product rows are locked (FOR UPDATE) so two customers cannot buy the last item at the same time.
 * @return array [order id|null, error message|null]
 */
function place_order(int $customerId, array $lines, array $ship, string $payment, ?string $promo = null): array
{
    if (!$lines) return [null, 'Your cart is empty.'];
    $need = [];
    foreach ($lines as $l) $need[$l['id']] = ($need[$l['id']] ?? 0) + $l['qty'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        ksort($need);               // same lock order every time, to avoid deadlocks
        $ids  = array_keys($need);
        $in   = implode(',', array_fill(0, count($ids), '?'));
        $rows = [];
        foreach (fetch_all("SELECT id, name, price, stock FROM products WHERE id IN ($in) AND status = 'active' FOR UPDATE", $ids) as $r) {
            $rows[(int)$r['id']] = $r;
        }
        $subtotal = 0.0;
        foreach ($need as $pid => $qty) {
            if (!isset($rows[$pid])) { $pdo->rollBack(); return [null, 'One of the products in your cart is no longer available.']; }
            if ((int)$rows[$pid]['stock'] < $qty) {
                $pdo->rollBack();
                return [null, '"' . $rows[$pid]['name'] . '" does not have enough stock. Please update your cart.'];
            }
            $subtotal += (float)$rows[$pid]['price'] * $qty;
        }
        $t = order_totals($subtotal, $promo ? find_coupon($promo, $subtotal) : null);
        q('INSERT INTO orders (customer_id, order_date, status, subtotal, shipping, tax, discount, promo_code, total, payment_method, ship_name, ship_phone, ship_city, shipping_address, billing_address)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
          [$customerId, now(), 'pending', $t['sub'], $t['ship'], $t['tax'], $t['disc'], $t['code'], $t['total'], $payment, $ship['name'], $ship['phone'], $ship['city'], $ship['address'], $ship['billing']]);
        $orderId = (int)$pdo->lastInsertId();
        foreach ($lines as $l) {
            q('INSERT INTO order_items (order_id, product_id, product_name, variant, quantity, price) VALUES (?,?,?,?,?,?)',
              [$orderId, $l['id'], $rows[$l['id']]['name'], $l['variant'] ?: null, $l['qty'], $rows[$l['id']]['price']]);
        }
        foreach ($need as $pid => $qty) q('UPDATE products SET stock = stock - ? WHERE id = ?', [$qty, $pid]);
        $pdo->commit();
        return [$orderId, null];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return [null, 'Could not place your order. Please try again.'];
    }
}
