<div class="tape"></div>
<footer><div class="wrap"><div class="fg">
  <div><h3>IronForge Fitness</h3><p>Home and commercial gym equipment, delivered across Pakistan. Built to be dropped, loaded and used daily.</p></div>
  <div><h3>Shop</h3>
    <?php foreach (fetch_all("SELECT id, name FROM categories WHERE status = 'active' ORDER BY name LIMIT 6") as $fc): ?>
      <a href="products.php?cat=<?= (int)$fc['id'] ?>"><?= e($fc['name']) ?></a>
    <?php endforeach; ?>
  </div>
  <div><h3>Company</h3><a href="about.php">About Us</a><a href="contact.php">Contact Us</a><a href="orders.php">My Orders</a><a class="admin-link" href="admin/login.php">Admin panel</a></div>
  <div><h3>Follow us</h3><a href="https://www.facebook.com" target="_blank" rel="noopener">Facebook</a><a href="https://www.instagram.com" target="_blank" rel="noopener">Instagram</a><a href="https://www.youtube.com" target="_blank" rel="noopener">YouTube</a><a href="https://www.tiktok.com" target="_blank" rel="noopener">TikTok</a></div>
</div>
<div class="copy">&copy; <?= date('Y') ?> IronForge Fitness. All rights reserved.</div></div></footer>
<script src="<?= e(url('assets/js/store.js')) ?>"></script>
</body>
</html>
