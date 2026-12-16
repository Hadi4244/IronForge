<?php
require_once __DIR__ . '/includes/store.php';
$me = require_customer('orders.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('orders.php');
csrf_check();

$id = (int)($_POST['id'] ?? 0);
if (!fetch_one('SELECT id FROM orders WHERE id = ? AND customer_id = ?', [$id, $me['id']])) {
    flash('danger', 'Order not found.');
    redirect('orders.php');
}

$skipped = [];
foreach (fetch_all('SELECT oi.*, p.sizes, p.colors FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE order_id = ?', [$id]) as $it) {
    $parts = $it['variant'] ? explode(' / ', $it['variant']) : [];
    $size  = current(array_intersect($parts, options_list($it['sizes']))) ?: '';
    $color = current(array_intersect($parts, options_list($it['colors']))) ?: '';
    if (!$it['product_id'] || cart_add((int)$it['product_id'], (int)$it['quantity'], $size, $color)) $skipped[] = $it['product_name'];
}
$skipped ? flash('warning', 'Not available right now: ' . implode(', ', $skipped)) : flash('success', 'The items were added to your cart.');
redirect('cart.php');
