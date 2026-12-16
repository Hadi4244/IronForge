<?php
require_once __DIR__ . '/../includes/functions.php';
start_session();

if (!empty($_SESSION['admin_id'])) redirect('dashboard.php');

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    throttle('admin');
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    // Simple brute-force protection (per session).
    $lockUntil = $_SESSION['lock_until'] ?? 0;
    if ($lockUntil > time()) {
        $error = 'Too many failed attempts. Please try again in ' . ceil(($lockUntil - time()) / 60) . ' minute(s).';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Please enter your email / username / mobile and password.';
    } else {
        // Email, username or mobile number can be used to log in.
        $admin = fetch_one(
            'SELECT * FROM admins WHERE (email = ? OR username = ? OR mobile = ?) AND is_active = 1 LIMIT 1',
            [$identifier, $identifier, $identifier]
        );
        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);          // prevent session fixation
            unset($_SESSION['attempts'], $_SESSION['lock_until']);   // keep the shop session (cart / customer login) untouched
            $_SESSION['admin_id']      = (int)$admin['id'];
            $_SESSION['last_activity'] = time();
            q('UPDATE admins SET last_login = ? WHERE id = ?', [now(), $admin['id']]);
            if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
            }
            redirect('dashboard.php');
        }
        $_SESSION['attempts'] = ($_SESSION['attempts'] ?? 0) + 1;
        if ($_SESSION['attempts'] >= MAX_LOGIN_ATTEMPTS) {
            $_SESSION['lock_until'] = time() + LOGIN_LOCK_SECONDS;
            $_SESSION['attempts']   = 0;
            $error = 'Too many failed attempts. Login is locked for ' . (LOGIN_LOCK_SECONDS / 60) . ' minutes.';
        } else {
            $error = 'Invalid credentials. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login | <?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
  <div class="login-card">
    <div class="brand center"><span class="logo">IF</span> <span>IRONFORGE <small class="muted">Admin</small></span></div>
    <h2>Admin Login</h2>
    <p class="muted center">Sign in with your email, username or mobile number.</p>

    <?= flash_render() ?>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

    <form method="post" novalidate data-validate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="identifier">Email / Username / Mobile</label>
        <input type="text" id="identifier" name="identifier" value="<?= e($identifier) ?>" required autofocus autocomplete="username">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <div class="pw-wrap">
          <input type="password" id="password" name="password" required autocomplete="current-password">
          <button type="button" class="pw-toggle" data-target="password">Show</button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Login</button>
    </form>
    <p class="muted small center"><a href="../index.php">&larr; Back to the store</a></p>
    <p class="muted small center">Demo: <strong>admin@ironforge.pk</strong> / <strong>Admin@123</strong></p>
  </div>
<script src="assets/js/app.js"></script>
</body>
</html>
