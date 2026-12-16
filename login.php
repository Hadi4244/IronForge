<?php
require_once __DIR__ . '/includes/store.php';
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '', 'index.php');
if (customer_current()) redirect($next);

$error = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    throttle('login');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw    = $_POST['password'] ?? '';
    if (($_SESSION['c_lock'] ?? 0) > time()) {
        $error = 'Too many failed attempts. Please try again in ' . ceil(($_SESSION['c_lock'] - time()) / 60) . ' minute(s).';
    } elseif ($email === '' || $pw === '') {
        $error = 'Enter your email and password.';
    } else {
        $c = fetch_one('SELECT id, password_hash FROM customers WHERE email = ?', [$email]);
        if ($c && $c['password_hash'] && password_verify($pw, $c['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['customer_id'] = (int)$c['id'];
            unset($_SESSION['c_attempts'], $_SESSION['c_lock']);
            flash('success', 'Welcome back!');
            redirect($next);
        }
        $_SESSION['c_attempts'] = ($_SESSION['c_attempts'] ?? 0) + 1;
        if ($_SESSION['c_attempts'] >= MAX_LOGIN_ATTEMPTS) {
            $_SESSION['c_lock'] = time() + LOGIN_LOCK_SECONDS; $_SESSION['c_attempts'] = 0;
            $error = 'Too many failed attempts. Login is locked for ' . (LOGIN_LOCK_SECONDS / 60) . ' minutes.';
        } else {
            $error = 'Incorrect email or password. Check your details or sign up for a new account.';
        }
    }
}

$pageTitle = 'Login';
$active = 'login';
$pageHead = 'Log in';
$pageSub  = 'Access your cart, checkout and order history.';
include __DIR__ . '/includes/store_header.php';
?>
<section><div class="wrap"><div class="box form" style="max-width:440px">
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post" novalidate data-validate>
    <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="f"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>"></div>
    <div class="f"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
    <div class="links"><span></span><a href="forgot.php">Forgot password?</a></div>
    <button class="btn full" type="submit">Log in</button>
  </form>
  <p style="margin-top:14px">New here? <a href="signup.php"><u>Create an account</u></a></p>
  <p class="demo">Demo customer: <b>ahmed.raza@example.com</b> / <b>Admin@123</b></p>
</div></div></section>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
