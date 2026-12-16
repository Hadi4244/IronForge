<?php
/**
 * Common layout header. Each protected page sets:
 *   $pageTitle  - page title
 *   $active     - key of the active menu item
 * and has already called $admin = require_login();
 */
$lowStockCount = low_stock_count();
$pendingReviews = (int)scalar("SELECT COUNT(*) FROM reviews WHERE status = 'pending'");
$pendingOrders  = (int)scalar("SELECT COUNT(*) FROM orders WHERE status = 'pending'");

$menu = [
    'dashboard'  => ['dashboard.php',  'Dashboard',  '&#9638;', 0],
    'orders'     => ['orders.php',     'Orders',     '&#128722;', $pendingOrders],
    'categories' => ['categories.php', 'Categories', '&#9776;', 0],
    'products'   => ['products.php',   'Products',   '&#128230;', $lowStockCount],
    'customers'  => ['customers.php',  'Customers',  '&#128101;', 0],
    'feedback'   => ['feedback.php',   'Feedback & Reviews', '&#9733;', $pendingReviews],
    'analytics'  => ['analytics.php',  'Analytics',  '&#128200;', 0],
    'profile'    => ['profile.php',    'My Profile', '&#9881;', 0],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Admin') ?> | IronForge Admin</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="icon" href="<?= e(url('assets/images/dumbbell.svg')) ?>">
</head>
<body>
<div class="layout">
  <aside class="sidebar" id="sidebar">
    <div class="brand"><span class="logo">IF</span> <span class="brand-name">IRONFORGE<small>ADMIN PANEL</small></span></div>
    <nav aria-label="Main navigation">
      <?php foreach ($menu as $key => [$href, $label, $icon, $count]): ?>
        <a href="<?= $href ?>" class="<?= ($active ?? '') === $key ? 'active' : '' ?>">
          <span class="ico"><?= $icon ?></span><span class="lbl"><?= $label ?></span>
          <?php if ($count > 0): ?><span class="count" title="<?= $key === 'products' ? 'Low stock products' : 'Needs attention' ?>"><?= $count ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
      <a href="<?= e(url('index.php')) ?>" class="logout" target="_blank" rel="noopener"><span class="ico">&#8599;</span><span class="lbl">View store</span></a>
      <a href="logout.php" class="logout2"><span class="ico">&#10162;</span><span class="lbl">Logout</span></a>
    </nav>
  </aside>
  <div class="overlay" id="overlay"></div>

  <div class="main">
    <header class="topbar">
      <button class="menu-btn" id="menuBtn" aria-label="Toggle menu">&#9776;</button>
      <h1><?= e($pageTitle ?? '') ?></h1>
      <div class="user">
        <?php if ($lowStockCount > 0): ?>
          <a class="low-alert" href="products.php?stock=low" title="Products at or below their low stock level">&#9888; <?= $lowStockCount ?> low stock</a>
        <?php endif; ?>
        <a href="profile.php" class="avatar" title="My profile"><?= e(strtoupper(substr($admin['name'], 0, 1))) ?></a>
        <span class="uname"><?= e($admin['name']) ?></span>
      </div>
    </header>
    <main class="content">
      <?= flash_render() ?>
