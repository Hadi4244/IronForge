<?php
/** Storefront layout (top). Pages set $pageTitle and $active before including it. */
$customer = customer_current();
$cartN    = cart_count();
$nav = ['index' => ['index.php', 'Home'], 'products' => ['products.php', 'Products'], 'about' => ['about.php', 'About Us'],
        'contact' => ['contact.php', 'Contact Us'], 'orders' => ['orders.php', 'My Orders']];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle ?? 'Home') ?> - <?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;800&family=Playfair+Display:wght@600;700&display=swap">
<link rel="stylesheet" href="<?= e(url('assets/css/store.css')) ?>">
</head>
<body>
<header><div class="wrap nav">
  <a class="logo" href="index.php"><b>IRON</b>FORGE</a>
  <form class="search" action="products.php" method="get" role="search"><input type="search" name="q" placeholder="Search gear" aria-label="Search products"></form>
  <button class="burger" type="button" aria-label="Menu">&#9776;</button>
  <nav>
    <?php foreach ($nav as $key => [$href, $label]): ?><a href="<?= $href ?>" class="<?= ($active ?? '') === $key ? 'on' : '' ?>"><?= $label ?></a><?php endforeach; ?>
    <?php if ($customer): ?>
      <a href="account.php" class="<?= ($active ?? '') === 'account' ? 'on' : '' ?>">My Account</a>
      <a href="logout.php">Logout (<?= e(explode(' ', $customer['name'])[0]) ?>)</a>
    <?php else: ?>
      <a href="login.php" class="<?= ($active ?? '') === 'login' ? 'on' : '' ?>">Login</a>
      <a href="signup.php" class="<?= ($active ?? '') === 'signup' ? 'on' : '' ?>">Sign Up</a>
    <?php endif; ?>
    <a href="cart.php" class="<?= ($active ?? '') === 'cart' ? 'on' : '' ?>">&#128722; Cart<span class="badge"><?= $cartN ?></span></a>
  </nav>
</div></header>
<?php if (!empty($pageHead)): ?>
<div class="pagehead"><div class="wrap"><h1><?= e($pageHead) ?></h1><?php if (!empty($pageSub)): ?><p><?= e($pageSub) ?></p><?php endif; ?></div></div><div class="tape"></div>
<?php endif; ?>
<div class="wrap"><?= flash_render() ?></div>
