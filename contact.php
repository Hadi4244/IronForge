<?php
require_once __DIR__ . '/includes/store.php';
$me = customer_current();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name    = trim($_POST['name'] ?? '');
    $email   = strtolower(trim($_POST['email'] ?? ''));
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if (mb_strlen($name) < 3 || mb_strlen($name) > 100) $errors['name'] = 'Enter your name (3-100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors['email'] = 'Enter a valid email address.';
    if ($subject === '' || mb_strlen($subject) > 150) $errors['subject'] = 'Enter a subject (max 150 characters).';
    if (mb_strlen($message) < 10 || mb_strlen($message) > 2000) $errors['message'] = 'Message must be 10 to 2000 characters.';
    if (!$errors) {
        // Goes to the admin panel under Feedback & Reviews, where it can be answered.
        q("INSERT INTO reviews (customer_id, guest_name, guest_email, type, subject, message, status, created_at) VALUES (?,?,?,?,?,?,?,?)",
          [$me['id'] ?? null, $name, $email, 'feedback', $subject, $message, 'pending', now()]);
        flash('success', 'Thanks! Your message has been sent. We reply within one working day.');
        redirect('contact.php');
    }
    flash('danger', 'Please fix the errors below.');
}

$pageTitle = 'Contact Us';
$active = 'contact';
$pageHead = 'Contact us';
$pageSub  = 'Questions about gear, delivery or warranty? We are happy to help.';
include __DIR__ . '/includes/store_header.php';
?>
<section><div class="wrap two" style="align-items:start">
  <div class="box">
    <h2 class="t">Send a message</h2>
    <form method="post" novalidate data-validate>
      <?= csrf_field() ?>
      <div class="f<?= fbad($errors, 'name') ?>"><label for="name">Your name</label><input id="name" name="name" type="text" required minlength="3" value="<?= old('name', $me['name'] ?? '') ?>"><?= ferr($errors, 'name') ?></div>
      <div class="f<?= fbad($errors, 'email') ?>"><label for="email">Email</label><input id="email" name="email" type="email" required value="<?= old('email', $me['email'] ?? '') ?>"><?= ferr($errors, 'email') ?></div>
      <div class="f<?= fbad($errors, 'subject') ?>"><label for="subject">Subject</label><input id="subject" name="subject" type="text" required maxlength="150" value="<?= old('subject', $_GET['subject'] ?? '') ?>"><?= ferr($errors, 'subject') ?></div>
      <div class="f<?= fbad($errors, 'message') ?>"><label for="message">Message</label><textarea id="message" name="message" rows="5" required minlength="10" maxlength="2000" data-msg="Message must be at least 10 characters."><?= old('message') ?></textarea><?= ferr($errors, 'message') ?></div>
      <button class="btn full" type="submit">Send message</button>
    </form>
  </div>
  <div>
    <h2 class="t">Visit or call</h2>
    <div class="info">
      <div><b>Email</b><br>support@ironforge.pk</div>
      <div><b>Phone</b><br>+92 300 1234567</div>
      <div><b>Address</b><br>Shop 12, Fitness Plaza, Main Boulevard, Lahore, Punjab</div>
      <div><b>Hours</b><br>Mon - Sat, 10:00 am - 9:00 pm</div>
    </div>
    <iframe title="Store location map" loading="lazy" src="https://www.openstreetmap.org/export/embed.html?bbox=74.30%2C31.50%2C74.36%2C31.54&amp;layer=mapnik&amp;marker=31.52%2C74.33"></iframe>
  </div>
</div></section>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
