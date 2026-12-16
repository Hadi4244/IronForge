<?php
/** CSV line with every fputcsv() argument spelled out (PHP 8.4 warns when $escape is left to its default). */
function csv_row($h, array $r): void { fputcsv($h, $r, ',', '"', '\\'); }
require_once __DIR__ . '/../includes/functions.php';
$admin = require_login();

$periods = ['30' => 'Last 30 days', '90' => 'Last 90 days', '180' => 'Last 6 months', '365' => 'Last 12 months', 'all' => 'All time'];
$period = $_GET['period'] ?? '90';
if (!isset($periods[$period])) $period = '90';
$since = $period === 'all' ? '1970-01-01 00:00:00' : date('Y-m-d 00:00:00', strtotime("-$period days"));

// Only non-cancelled orders count as sales.
$kpi = fetch_one("SELECT COUNT(*) orders, COALESCE(SUM(total),0) revenue FROM orders WHERE status <> 'cancelled' AND order_date >= ?", [$since]);
$units = (int)scalar("SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> 'cancelled' AND o.order_date >= ?", [$since]);
$aov = $kpi['orders'] ? $kpi['revenue'] / $kpi['orders'] : 0;
$cancelled = (int)scalar("SELECT COUNT(*) FROM orders WHERE status = 'cancelled' AND order_date >= ?", [$since]);
$newCust = (int)scalar('SELECT COUNT(*) FROM customers WHERE created_at >= ?', [$since]);

$top = fetch_all("SELECT oi.product_name name, SUM(oi.quantity) units, SUM(oi.quantity * oi.price) revenue
                  FROM order_items oi JOIN orders o ON o.id = oi.order_id
                  WHERE o.status <> 'cancelled' AND o.order_date >= ? GROUP BY oi.product_name ORDER BY units DESC, revenue DESC LIMIT 10", [$since]);

$byCat = fetch_all("SELECT COALESCE(c.name, 'Uncategorized') name, SUM(oi.quantity * oi.price) revenue
                    FROM order_items oi JOIN orders o ON o.id = oi.order_id
                    LEFT JOIN products p ON p.id = oi.product_id LEFT JOIN categories c ON c.id = p.category_id
                    WHERE o.status <> 'cancelled' AND o.order_date >= ? GROUP BY COALESCE(c.name, 'Uncategorized') ORDER BY revenue DESC", [$since]);

// Sales per month (grouped in PHP).
$monthly = [];
foreach (fetch_all("SELECT order_date, total FROM orders WHERE status <> 'cancelled' AND order_date >= ? ORDER BY order_date", [$since]) as $o) {
    $k = substr($o['order_date'], 0, 7);
    $monthly[$k] = ($monthly[$k] ?? 0) + (float)$o['total'];
}
ksort($monthly);

// CSV report download.
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sales_report_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    csv_row($out, ['Sales report', $periods[$period], 'Generated ' . date('d M Y H:i')]);
    csv_row($out, []);
    csv_row($out, ['Total revenue', $kpi['revenue']]);
    csv_row($out, ['Orders', $kpi['orders']]);
    csv_row($out, ['Units sold', $units]);
    csv_row($out, ['Average order value', round($aov, 2)]);
    csv_row($out, ['Cancelled orders', $cancelled]);
    csv_row($out, []);
    csv_row($out, ['Month', 'Sales']);
    foreach ($monthly as $m => $v) csv_row($out, [date('M Y', strtotime("$m-01")), $v]);
    csv_row($out, []);
    csv_row($out, ['Top products', 'Units', 'Revenue']);
    foreach ($top as $t) csv_row($out, [$t['name'], $t['units'], $t['revenue']]);
    csv_row($out, []);
    csv_row($out, ['Category', 'Revenue']);
    foreach ($byCat as $c) csv_row($out, [$c['name'], $c['revenue']]);
    fclose($out);
    exit;
}

$pageTitle = 'Analytics & Reports';
$active = 'analytics';
include __DIR__ . '/includes/header.php';
?>
<div class="card no-print">
  <form method="get" class="filters">
    <div class="field"><label for="period">Period</label>
      <select id="period" name="period" onchange="this.form.submit()">
        <?php foreach ($periods as $k => $l): ?><option value="<?= $k ?>" <?= $period === (string)$k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
      </select></div>
    <div class="field actions">
      <a class="btn" href="<?= e(url_with(['export' => 'csv'])) ?>">Download CSV report</a>
      <button type="button" class="btn btn-primary" onclick="window.print()">Print report</button>
    </div>
  </form>
</div>

<h2 class="print-only">Sales report - <?= e($periods[$period]) ?></h2>
<section class="stats">
  <div class="stat"><div class="stat-ico c1">&#8360;</div><div><span class="stat-label">Revenue</span><span class="stat-val"><?= money($kpi['revenue']) ?></span></div></div>
  <div class="stat"><div class="stat-ico c2">&#128722;</div><div><span class="stat-label">Orders</span><span class="stat-val"><?= $kpi['orders'] ?></span></div></div>
  <div class="stat"><div class="stat-ico c3">&#128230;</div><div><span class="stat-label">Units sold</span><span class="stat-val"><?= $units ?></span></div></div>
  <div class="stat"><div class="stat-ico c4">&#8776;</div><div><span class="stat-label">Avg. order value</span><span class="stat-val"><?= money($aov) ?></span></div></div>
  <div class="stat"><div class="stat-ico c5">&#128101;</div><div><span class="stat-label">New customers</span><span class="stat-val"><?= $newCust ?></span></div></div>
</section>

<section class="grid-2">
  <div class="card">
    <h3>Sales per month</h3>
    <div class="chart-box"><canvas data-chart="bar" data-labels='<?= e(json_encode(array_map(fn($m) => date('M Y', strtotime("$m-01")), array_keys($monthly)))) ?>' data-values='<?= e(json_encode(array_values($monthly))) ?>' data-money="1"></canvas></div>
  </div>
  <div class="card">
    <h3>Revenue by category</h3>
    <div class="chart-box"><canvas data-chart="doughnut" data-labels='<?= e(json_encode(array_column($byCat, 'name'))) ?>' data-values='<?= e(json_encode(array_map('floatval', array_column($byCat, 'revenue')))) ?>' data-money="1"></canvas></div>
  </div>
</section>

<div class="card">
  <div class="card-head"><h3>Popular products (top 10)</h3><span class="muted small"><?= $cancelled ?> cancelled order(s) excluded</span></div>
  <div class="table-wrap"><table>
    <thead><tr><th>#</th><th>Product</th><th class="num">Units sold</th><th class="num">Revenue</th></tr></thead>
    <tbody>
    <?php foreach ($top as $i => $t): ?>
      <tr><td data-label="#"><?= $i + 1 ?></td><td data-label="Product"><?= e($t['name']) ?></td><td data-label="Units" class="num"><?= $t['units'] ?></td><td data-label="Revenue" class="num"><?= money($t['revenue']) ?></td></tr>
    <?php endforeach; if (!$top): ?><tr><td colspan="4" class="empty">No sales in this period.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
