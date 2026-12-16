<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$r = fetch_one('SELECT r.*, IFNULL(c.name, r.guest_name) customer, p.name product FROM reviews r LEFT JOIN customers c ON c.id = r.customer_id LEFT JOIN products p ON p.id = r.product_id WHERE r.id = ?', [$id]);
if (!$r) { flash('danger', 'Item not found.'); redirect('feedback.php'); }
$r['customer'] = $r['customer'] ?? 'Guest';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $r['subject']     = trim($_POST['subject'] ?? '');
    $r['message']     = trim($_POST['message'] ?? '');
    $r['admin_reply'] = trim($_POST['admin_reply'] ?? '');
    $r['status']      = in_array($_POST['status'] ?? '', ['pending', 'approved', 'rejected'], true) ? $_POST['status'] : $r['status'];

    if ($r['message'] === '' || mb_strlen($r['message']) > 2000) $errors['message'] = 'Message is required (max 2000 characters).';
    if (mb_strlen($r['subject']) > 150) $errors['subject'] = 'Subject is too long (max 150 characters).';
    if (mb_strlen($r['admin_reply']) > 2000) $errors['admin_reply'] = 'Reply is too long (max 2000 characters).';

    if (!$errors) {
        $orig = fetch_one('SELECT admin_reply, replied_at FROM reviews WHERE id = ?', [$id]);
        $repliedAt = $r['admin_reply'] === '' ? null : (($orig['admin_reply'] ?? '') === $r['admin_reply'] ? $orig['replied_at'] : now());
        q('UPDATE reviews SET subject=?, message=?, status=?, admin_reply=?, replied_at=? WHERE id=?',
          [$r['subject'], $r['message'], $r['status'], $r['admin_reply'] === '' ? null : $r['admin_reply'], $repliedAt, $id]);
        flash('success', 'Saved successfully.');
        redirect('feedback.php');
    }
    flash('danger', 'Please fix the errors below.');
}

$pageTitle = 'Edit / Respond';
$active = 'feedback';
include __DIR__ . '/includes/header.php';
?>
<div class="card narrow">
  <p class="muted">From <strong><?= e($r['customer']) ?></strong><?= !empty($r['guest_email']) ? ' (' . e($r['guest_email']) . ')' : '' ?> &middot; <?= e(fmt_date($r['created_at'], true)) ?>
    <?php if ($r['type'] === 'review'): ?> &middot; <?= stars((int)$r['rating']) ?> on <?= e($r['product'] ?? 'a deleted product') ?><?php endif; ?></p>
  <form method="post" novalidate data-validate>
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <div class="field <?= isset($errors['subject']) ? 'has-error' : '' ?>"><label for="subject">Subject / title</label><input id="subject" name="subject" value="<?= e($r['subject']) ?>" maxlength="150"><small class="err"><?= e($errors['subject'] ?? '') ?></small></div>
    <div class="field <?= isset($errors['message']) ? 'has-error' : '' ?>"><label for="message">Customer message (editable, e.g. to remove inappropriate words)</label><textarea id="message" name="message" rows="4" required maxlength="2000"><?= e($r['message']) ?></textarea><small class="err"><?= e($errors['message'] ?? '') ?></small></div>
    <div class="field <?= isset($errors['admin_reply']) ? 'has-error' : '' ?>"><label for="admin_reply">Your response (shown publicly under the item)</label><textarea id="admin_reply" name="admin_reply" rows="4" maxlength="2000"><?= e($r['admin_reply']) ?></textarea><small class="err"><?= e($errors['admin_reply'] ?? '') ?></small></div>
    <div class="field"><label for="status">Status</label>
      <select id="status" name="status"><?php foreach (['pending', 'approved', 'rejected'] as $s): ?><option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
    <div class="form-actions"><button class="btn btn-primary">Save</button><a class="btn" href="feedback.php">Cancel</a></div>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
