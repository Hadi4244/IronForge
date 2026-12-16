<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_login();

$errors = [];
$form = ['name' => $admin['name'], 'username' => $admin['username'], 'email' => $admin['email'], 'mobile' => $admin['mobile']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'details') {
        $form = [
            'name'     => trim($_POST['name'] ?? ''),
            'username' => trim($_POST['username'] ?? ''),
            'email'    => strtolower(trim($_POST['email'] ?? '')),
            'mobile'   => preg_replace('/[\s-]+/', '', trim($_POST['mobile'] ?? '')),
        ];
        if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 100) $errors['name'] = 'Name must be 2-100 characters.';
        if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $form['username'])) $errors['username'] = 'Username: 3-30 letters, numbers, dot or underscore.';
        elseif (scalar('SELECT COUNT(*) FROM admins WHERE username = ? AND id <> ?', [$form['username'], $admin['id']])) $errors['username'] = 'This username is already taken.';
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
        elseif (scalar('SELECT COUNT(*) FROM admins WHERE email = ? AND id <> ?', [$form['email'], $admin['id']])) $errors['email'] = 'This email is already in use.';
        if (!preg_match('/^\+?[0-9]{10,15}$/', $form['mobile'])) $errors['mobile'] = 'Enter a valid mobile number (10-15 digits).';
        elseif (scalar('SELECT COUNT(*) FROM admins WHERE mobile = ? AND id <> ?', [$form['mobile'], $admin['id']])) $errors['mobile'] = 'This mobile number is already in use.';

        if (!$errors) {
            q('UPDATE admins SET name=?, username=?, email=?, mobile=? WHERE id=?', [$form['name'], $form['username'], $form['email'], $form['mobile'], $admin['id']]);
            flash('success', 'Profile updated successfully.');
            redirect('profile.php');
        }
        flash('danger', 'Profile not saved - please fix the errors below.');
    }

    if ($action === 'password') {
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $con = $_POST['confirm_password'] ?? '';
        $hash = scalar('SELECT password_hash FROM admins WHERE id = ?', [$admin['id']]);

        if (!password_verify($cur, $hash)) $errors['current_password'] = 'Current password is incorrect.';
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) $errors['new_password'] = 'New password must be at least 8 characters with letters and numbers.';
        elseif ($new === $cur) $errors['new_password'] = 'New password must be different from the current one.';
        if ($new !== $con) $errors['confirm_password'] = 'Passwords do not match.';

        if (!$errors) {
            q('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
            session_regenerate_id(true);
            flash('success', 'Password changed successfully.');
            redirect('profile.php');
        }
        flash('danger', 'Password not changed - please fix the errors below.');
    }
}

$pageTitle = 'My Profile';
$active = 'profile';
include __DIR__ . '/includes/header.php';
function pe(array $errors, string $k): string { return isset($errors[$k]) ? 'has-error' : ''; }
?>
<section class="grid-2">
  <div class="card">
    <h3>Account details</h3>
    <form method="post" novalidate data-validate>
      <?= csrf_field() ?><input type="hidden" name="action" value="details">
      <div class="field <?= pe($errors, 'name') ?>"><label for="name">Full name</label><input id="name" name="name" value="<?= e($form['name']) ?>" required maxlength="100"><small class="err"><?= e($errors['name'] ?? '') ?></small></div>
      <div class="field <?= pe($errors, 'username') ?>"><label for="username">Username</label><input id="username" name="username" value="<?= e($form['username']) ?>" required maxlength="30"><small class="err"><?= e($errors['username'] ?? '') ?></small></div>
      <div class="field <?= pe($errors, 'email') ?>"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($form['email']) ?>" required><small class="err"><?= e($errors['email'] ?? '') ?></small></div>
      <div class="field <?= pe($errors, 'mobile') ?>"><label for="mobile">Mobile</label><input id="mobile" name="mobile" value="<?= e($form['mobile']) ?>" required placeholder="03001234567"><small class="err"><?= e($errors['mobile'] ?? '') ?></small></div>
      <button class="btn btn-primary">Save details</button>
    </form>
  </div>
  <div class="card">
    <h3>Change password</h3>
    <form method="post" novalidate data-validate>
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div class="field <?= pe($errors, 'current_password') ?>"><label for="current_password">Current password</label><input type="password" id="current_password" name="current_password" required autocomplete="current-password"><small class="err"><?= e($errors['current_password'] ?? '') ?></small></div>
      <div class="field <?= pe($errors, 'new_password') ?>"><label for="new_password">New password</label><input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password"><small class="hint">At least 8 characters, with letters and numbers.</small><small class="err"><?= e($errors['new_password'] ?? '') ?></small></div>
      <div class="field <?= pe($errors, 'confirm_password') ?>"><label for="confirm_password">Confirm new password</label><input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password"><small class="err"><?= e($errors['confirm_password'] ?? '') ?></small></div>
      <button class="btn btn-primary">Change password</button>
    </form>
    <p class="muted small" style="margin-top:14px">Passwords are stored securely using PHP's <code>password_hash()</code> (bcrypt).</p>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
