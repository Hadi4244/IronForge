<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_login();

// Actions: approve / reject / delete (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if (!scalar('SELECT COUNT(*) FROM reviews WHERE id = ?', [$id])) {
        flash('danger', 'Item not found.');
    } elseif ($action === 'approve') {
        q("UPDATE reviews SET status = 'approved' WHERE id = ?", [$id]); flash('success', 'Item approved and published.');
    } elseif ($action === 'reject') {
        q("UPDATE reviews SET status = 'rejected' WHERE id = ?", [$id]); flash('success', 'Item rejected.');
    } elseif ($action === 'delete') {
        q('DELETE FROM reviews WHERE id = ?', [$id]); flash('success', 'Item deleted.');
    }
    $back = $_POST['back'] ?? '';
    redirect(preg_match('#^/?[\w./-]*feedback\.php(\?[\w=&%+.-]*)?$#', $back) ? $back : 'feedback.php');
}

$status = $_GET['status'] ?? '';
$type   = $_GET['type'] ?? '';
$search = trim($_GET['q'] ?? '');
$where = []; $params = [];
if (in_array($status, ['pending', 'approved', 'rejected'], true)) { $where[] = 'r.status = ?'; $params[] = $status; }
if (in_array($type, ['review', 'feedback'], true)) { $where[] = 'r.type = ?'; $params[] = $type; }
if ($search !== '') { $where[] = '(r.message LIKE ? OR r.subject LIKE ? OR IFNULL(c.name, r.guest_name) LIKE ? OR p.name LIKE ?)'; array_push($params, "%$search%", "%$search%", "%$search%", "%$search%"); }
$W = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int)scalar("SELECT COUNT(*) FROM reviews r LEFT JOIN customers c ON c.id = r.customer_id LEFT JOIN products p ON p.id = r.product_id $W", $params);
$pg = paginate($total);
$items = fetch_all("SELECT r.*, COALESCE(c.name, r.guest_name, 'Guest') customer, p.name product FROM reviews r LEFT JOIN customers c ON c.id = r.customer_id LEFT JOIN products p ON p.id = r.product_id $W ORDER BY CASE r.status WHEN 'pending' THEN 0 ELSE 1 END, r.created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

$pageTitle = 'Feedback & Reviews';
$active = 'feedback';
include __DIR__ . '/includes/header.php';
?>
<div class="card">
  <form method="get" class="filters">
    <div class="field"><label for="q">Search</label><input id="q" name="q" value="<?= e($search) ?>" placeholder="Text, customer or product"></div>
    <div class="field"><label for="type">Type</label>
      <select id="type" name="type"><option value="">All</option><option value="review" <?= $type === 'review' ? 'selected' : '' ?>>Product reviews</option><option value="feedback" <?= $type === 'feedback' ? 'selected' : '' ?>>General feedback</option></select></div>
    <div class="field"><label for="status">Status</label>
      <select id="status" name="status"><option value="">All</option>
        <?php foreach (['pending', 'approved', 'rejected'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field actions"><button class="btn btn-primary">Filter</button> <a class="btn" href="feedback.php">Reset</a></div>
  </form>

  <?php foreach ($items as $r): ?>
  <article class="review">
    <div class="review-head">
      <div>
        <strong><?= e($r['customer']) ?></strong>
        <span class="muted small"> &middot; <?= e(fmt_date($r['created_at'], true)) ?></span><br>
        <?php if ($r['type'] === 'review'): ?>
          <?= stars((int)$r['rating']) ?> <span class="muted small">on <?= e($r['product'] ?? 'a deleted product') ?></span>
        <?php else: ?><span class="badge badge-processing">General feedback</span><?php endif; ?>
      </div>
      <?= status_badge($r['status']) ?>
    </div>
    <?php if ($r['subject']): ?><h4><?= e($r['subject']) ?></h4><?php endif; ?>
    <p><?= nl2br(e($r['message'])) ?></p>
    <?php if ($r['admin_reply']): ?>
      <div class="reply"><strong>Admin reply</strong> <span class="muted small">(<?= e(fmt_date($r['replied_at'], true)) ?>)</span><br><?= nl2br(e($r['admin_reply'])) ?></div>
    <?php endif; ?>
    <div class="review-actions">
      <?php foreach ([['approve', 'Approve', 'btn-success', 'approved'], ['reject', 'Reject', '', 'rejected']] as [$act, $lbl, $cls, $skip]): if ($r['status'] === $skip) continue; ?>
        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $act ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>"><button class="btn btn-sm <?= $cls ?>"><?= $lbl ?></button></form>
      <?php endforeach; ?>
      <a class="btn btn-sm" href="feedback_edit.php?id=<?= $r['id'] ?>"><?= $r['admin_reply'] ? 'Edit / Reply' : 'Edit / Respond' ?></a>
      <form method="post" class="inline-form" data-confirm="Delete this item permanently?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>"><button class="btn btn-sm btn-danger">Delete</button></form>
    </div>
  </article>
  <?php endforeach; if (!$items): ?><p class="empty">No feedback or reviews found.</p><?php endif; ?>
  <?= pagination_html($pg) ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
