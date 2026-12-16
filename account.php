<?php
require_once __DIR__ . '/includes/store.php';
$me = require_customer('account.php');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'profile') {
        $name  = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = preg_replace('/[\s-]+/', '', $_POST['phone'] ?? '');
        $city  = trim($_POST['city'] ?? '');
        $addr  = trim($_POST['address'] ?? '');
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) $errors['name'] = 'Name must be 3-100 characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors['email'] = 'Enter a valid email.';
        elseif (scalar('SELECT COUNT(*) FROM customers WHERE email = ? AND id <> ?', [$email, $me['id']])) $errors['email'] = 'This email is used by another account.';
        if (!preg_match('/^\+?[0-9]{10,14}$/', $phone)) $errors['phone'] = 'Enter a valid phone number.';
        if ($city === '' || mb_strlen($city) > 60) $errors['city'] = 'City is required.';
        if (mb_strlen($addr) < 5 || mb_strlen($addr) > 250) $errors['address'] = 'Enter your address.';
        if (!$errors) {
            q('UPDATE customers SET name=?, email=?, phone=?, city=?, address=? WHERE id=?', [$name, $email, $phone, $city, $addr, $me['id']]);
            flash('success', 'Profile saved.');
            redirect('account.php');
        }
    } else {
        $hash = (string)scalar('SELECT password_hash FROM customers WHERE id = ?', [$me['id']]);
        $new  = $_POST['pw'] ?? '';
        if (!password_verify($_POST['current'] ?? '', $hash)) $errors['current'] = 'Current password is wrong.';
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) $errors['pw'] = 'Use 8+ characters with letters and numbers.';
        if ($new !== ($_POST['pw2'] ?? '')) $errors['pw2'] = 'Passwords do not match.';
        if (!$errors) {
            q('UPDATE customers SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            flash('success', 'Password changed.');
            redirect('account.php');
        }
    }
    flash('danger', 'Please fix the errors below.');
}

$pageTitle = 'My Account';
$active = 'account';
$pageHead = 'My account';
$pageSub  = 'Update your details and password.';
include __DIR__ . '/includes/store_header.php';
?>
<section><div class="wrap two" style="align-items:start">
  <form method="post" class="box" novalidate data-validate>
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <h2 class="t">Profile</h2>
    <?php foreach (['name' => 'Full name', 'email' => 'Email', 'phone' => 'Phone', 'city' => 'City', 'address' => 'Address'] as $k => $label): ?>
      <div class="f<?= fbad($errors, $k) ?>"><label for="<?= $k ?>"><?= $label ?></label><input id="<?= $k ?>" name="<?= $k ?>" type="<?= $k === 'email' ? 'email' : 'text' ?>" required value="<?= old($k, $me[$k]) ?>"><?= ferr($errors, $k) ?></div>
    <?php endforeach; ?>
    <button class="btn full">Save profile</button>
  </form>
  <div>
    <form method="post" class="box" novalidate data-validate>
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <h2 class="t">Change password</h2>
      <?php foreach (['current' => 'Current password', 'pw' => 'New password', 'pw2' => 'Confirm new password'] as $k => $label): ?>
        <div class="f<?= fbad($errors, $k) ?>"><label for="<?= $k ?>"><?= $label ?></label><input id="<?= $k ?>" name="<?= $k ?>" type="password" required><?= ferr($errors, $k) ?></div>
      <?php endforeach; ?>
      <button class="btn full">Change password</button>
    </form>
    <p style="margin-top:16px"><a class="btn ghost full" href="orders.php">View order history</a></p>
  </div>
</div></section>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
