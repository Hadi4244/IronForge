<?php
/* Password recovery: the customer proves identity with email + phone + date of birth.
   (Works on free hosting, where sending email is usually blocked.) */
require_once __DIR__ . '/includes/store.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    throttle('forgot');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = preg_replace('/[\s-]+/', '', $_POST['phone'] ?? '');
    $dob   = $_POST['dob'] ?? '';
    $pw    = $_POST['pw'] ?? '';
    if (($_SESSION['f_lock'] ?? 0) > time()) {
        $error = 'Too many attempts. Please try again in a few minutes.';
    } elseif (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw) || $pw !== ($_POST['pw2'] ?? '')) {
        $error = 'The new passwords must match and have 8+ characters with letters and numbers.';
    } else {
        $c = fetch_one('SELECT id FROM customers WHERE email = ? AND phone = ? AND dob = ?', [$email, $phone, $dob]);
        if ($c) {
            q('UPDATE customers SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $c['id']]);
            unset($_SESSION['f_tries'], $_SESSION['c_lock']);
            flash('success', 'Password reset. Please log in.');
            redirect('login.php');
        }
        $_SESSION['f_tries'] = ($_SESSION['f_tries'] ?? 0) + 1;
        if ($_SESSION['f_tries'] >= MAX_LOGIN_ATTEMPTS) { $_SESSION['f_lock'] = time() + LOGIN_LOCK_SECONDS; $_SESSION['f_tries'] = 0; }
        $error = 'Those details do not match an account.';
    }
}

$pageTitle = 'Reset password';
$active = 'login';
$pageHead = 'Reset your password';
$pageSub  = 'Enter the details you signed up with.';
include __DIR__ . '/includes/store_header.php';
?>
<section><div class="wrap"><form method="post" class="box form" data-validate>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <?php foreach (['email' => ['Email', 'email'], 'phone' => ['Phone number', 'tel'], 'dob' => ['Date of birth', 'date'], 'pw' => ['New password', 'password'], 'pw2' => ['Confirm new password', 'password']] as $k => [$label, $type]): ?>
    <div class="f"><label for="<?= $k ?>"><?= $label ?></label><input id="<?= $k ?>" name="<?= $k ?>" type="<?= $type ?>" required <?= $type === 'password' ? '' : 'value="' . old($k) . '"' ?>></div>
  <?php endforeach; ?>
  <button class="btn full">Reset password</button>
</form></div></section>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
