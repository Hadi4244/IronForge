<?php
require_once __DIR__ . '/includes/store.php';
if (customer_current()) redirect('index.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name   = trim($_POST['name'] ?? '');
    $email  = strtolower(trim($_POST['email'] ?? ''));
    $pw     = $_POST['pw'] ?? '';
    $pw2    = $_POST['pw2'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $dob    = trim($_POST['dob'] ?? '');
    $phone  = preg_replace('/[\s-]+/', '', trim($_POST['phone'] ?? ''));
    $city   = trim($_POST['city'] ?? '');
    $addr   = trim($_POST['addr'] ?? '');

    if ($name === '') $errors['name'] = 'Full name is required.';
    elseif (mb_strlen($name) < 3 || mb_strlen($name) > 100) $errors['name'] = 'Name must be 3-100 characters.';
    if ($email === '') $errors['email'] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors['email'] = 'Enter a valid email like name@example.com.';
    elseif (scalar('SELECT COUNT(*) FROM customers WHERE email = ?', [$email])) $errors['email'] = 'An account with this email already exists.';
    if ($pw === '') $errors['pw'] = 'Password is required.';
    elseif (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) $errors['pw'] = 'Use 8+ characters with letters and numbers.';
    if ($pw2 === '') $errors['pw2'] = 'Confirm your password.';
    elseif ($pw2 !== $pw) $errors['pw2'] = 'Passwords do not match.';
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) $errors['gender'] = 'Select a gender.';
    $dobTs = strtotime($dob);
    if ($dob === '' || !$dobTs) $errors['dob'] = 'Date of birth is required.';
    elseif ($dobTs > time() || (int)date('Y') - (int)date('Y', $dobTs) < 13) $errors['dob'] = 'Enter a valid date (age 13 or above).';
    if ($phone === '') $errors['phone'] = 'Phone number is required.';
    elseif (!preg_match('/^(\+92|0)?3\d{9}$/', $phone)) $errors['phone'] = 'Enter a valid mobile number, e.g. 0300 1234567.';
    if ($city === '' || mb_strlen($city) > 60) $errors['city'] = 'City is required.';
    if (mb_strlen($addr) < 5 || mb_strlen($addr) > 250) $errors['addr'] = 'Address is required (at least 5 characters).';

    if (!$errors) {
        q('INSERT INTO customers (name, email, password_hash, gender, dob, phone, city, address, created_at) VALUES (?,?,?,?,?,?,?,?,?)',
          [$name, $email, password_hash($pw, PASSWORD_DEFAULT), $gender, date('Y-m-d', $dobTs), $phone, $city, $addr, now()]);
        flash('success', 'Account created. You can log in now.');
        redirect('login.php');
    }
    flash('danger', 'Please fix the errors below.');
}

$pageTitle = 'Sign Up';
$active = 'signup';
$pageHead = 'Create your account';
$pageSub  = 'Join IronForge to check out faster and track your orders.';
include __DIR__ . '/includes/store_header.php';
?>
<section><div class="wrap"><div class="box form">
  <form method="post" novalidate data-validate>
    <?= csrf_field() ?>
    <div class="f<?= fbad($errors, 'name') ?>"><label for="name">Full name</label><input id="name" name="name" type="text" autocomplete="name" required minlength="3" value="<?= old('name') ?>"><?= ferr($errors, 'name') ?></div>
    <div class="f<?= fbad($errors, 'email') ?>"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required value="<?= old('email') ?>"><?= ferr($errors, 'email') ?></div>
    <div class="row">
      <div class="f<?= fbad($errors, 'pw') ?>"><label for="pw">Password</label><input id="pw" name="pw" type="password" autocomplete="new-password" required minlength="8" data-msg="Use 8+ characters with letters and numbers."><?= ferr($errors, 'pw') ?></div>
      <div class="f<?= fbad($errors, 'pw2') ?>"><label for="pw2">Confirm password</label><input id="pw2" name="pw2" type="password" autocomplete="new-password" required data-match="pw"><?= ferr($errors, 'pw2') ?></div>
    </div>
    <div class="f<?= fbad($errors, 'gender') ?>"><label>Gender</label>
      <?php foreach (['Male', 'Female', 'Other'] as $g): ?><label style="display:inline-block;margin-right:14px;font-weight:400"><input type="radio" name="gender" value="<?= $g ?>" required data-msg="Select a gender." <?= ($_POST['gender'] ?? '') === $g ? 'checked' : '' ?>> <?= $g ?></label><?php endforeach; ?>
      <?= ferr($errors, 'gender') ?></div>
    <div class="row">
      <div class="f<?= fbad($errors, 'dob') ?>"><label for="dob">Date of birth</label><input id="dob" name="dob" type="date" required max="<?= date('Y-m-d') ?>" value="<?= old('dob') ?>"><?= ferr($errors, 'dob') ?></div>
      <div class="f<?= fbad($errors, 'phone') ?>"><label for="phone">Phone number</label><input id="phone" name="phone" type="tel" placeholder="0300 1234567" required pattern="(\+92|0)?[\s\-]?3[0-9]{2}[\s\-]?[0-9]{7}" data-msg="Enter a valid mobile number, e.g. 0300 1234567." value="<?= old('phone') ?>"><?= ferr($errors, 'phone') ?></div>
    </div>
    <div class="f<?= fbad($errors, 'city') ?>"><label for="city">City</label><input id="city" name="city" type="text" required value="<?= old('city') ?>"><?= ferr($errors, 'city') ?></div>
    <div class="f<?= fbad($errors, 'addr') ?>"><label for="addr">Address</label><textarea id="addr" name="addr" rows="3" required minlength="5"><?= old('addr') ?></textarea><?= ferr($errors, 'addr') ?></div>
    <button class="btn full" type="submit">Create account</button>
  </form>
  <p style="margin-top:14px">Already registered? <a href="login.php"><u>Log in</u></a></p>
</div></div></section>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
