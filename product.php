<?php
require_once __DIR__ . '/includes/store.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$p  = fetch_one(PRODUCT_SELECT . " WHERE p.id = ? AND " . PRODUCT_VISIBLE, [$id]);

if (!$p) {
    http_response_code(404);
    $pageTitle = 'Product not found'; $active = 'products';
    include __DIR__ . '/includes/store_header.php';
    echo '<section><div class="wrap"><div class="empty box"><h2>Product not found</h2><p style="margin:8px 0 16px">This product does not exist or is no longer sold.</p><a class="btn" href="products.php">Back to products</a></div></div></section>';
    include __DIR__ . '/includes/store_footer.php';
    exit;
}

/* Customer review (needs a login; admin approves it before it is public) */
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
    csrf_check();
    $me = require_customer('product.php?id=' . $id);
    $rating  = (int)($_POST['rating'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if ($rating < 1 || $rating > 5) $errors['rating'] = 'Choose a rating from 1 to 5.';
    if (mb_strlen($subject) > 150) $errors['subject'] = 'Title is too long (max 150 characters).';
    if (mb_strlen($message) < 10 || mb_strlen($message) > 1000) $errors['message'] = 'Review must be 10 to 1000 characters.';
    if (!$errors) {
        q("INSERT INTO reviews (customer_id, product_id, type, rating, subject, message, status, created_at) VALUES (?,?,?,?,?,?,?,?)",
          [$me['id'], $id, 'review', $rating, $subject === '' ? null : $subject, $message, 'pending', now()]);
        flash('success', 'Thanks! Your review was sent and will appear once our team approves it.');
        redirect('product.php?id=' . $id . '#reviews');
    }
}

$rating = rating_map([$id])[$id] ?? null;
$reviews = fetch_all("SELECT r.*, c.name AS customer FROM reviews r LEFT JOIN customers c ON c.id = r.customer_id
                      WHERE r.product_id = ? AND r.type = 'review' AND r.status = 'approved' ORDER BY r.created_at DESC LIMIT 20", [$id]);
$related = fetch_all(PRODUCT_SELECT . " WHERE " . PRODUCT_VISIBLE . " AND p.id <> ? ORDER BY (p.category_id = ?) DESC, p.featured DESC, p.id LIMIT 4", [$id, (int)$p['category_id']]);
$relRatings = rating_map(array_column($related, 'id'));
$specs = array_filter(array_map('trim', explode("\n", (string)$p['specs'])));
$img   = product_img($p['image'], $p['art']);
$stock = (int)$p['stock'];
$me    = customer_current();

$pageTitle = $p['name'];
$active = 'products';
include __DIR__ . '/includes/store_header.php';
?>
<section><div class="wrap">
  <p style="margin-bottom:18px"><a href="products.php">&larr; Back to products</a></p>
  <div class="detail">
    <div class="gal">
      <div class="main"><img id="big" src="<?= e($img) ?>" alt="<?= e($p['name']) ?>"></div>
      <?php $extra = glob(ROOT_DIR . '/assets/photos/' . preg_replace('/[^a-z0-9_-]/', '', (string)$p['art']) . '-[0-9].{jpg,jpeg,png,webp}', GLOB_BRACE) ?: []; ?>
      <?php if ($extra && !$p['image']): ?><div class="thumbs">
        <img class="on" src="<?= e($img) ?>" alt="View 1">
        <?php foreach ($extra as $i => $file): ?><img src="<?= e(url('assets/photos/' . basename($file))) ?>" alt="View <?= $i + 2 ?>"><?php endforeach; ?>
      </div><?php endif; ?>
    </div>
    <div>
      <small><?= e($p['category'] ?? 'Gear') ?> &middot; SKU <?= e($p['sku']) ?></small>
      <h1><?= e($p['name']) ?></h1>
      <?php if ($rating): ?><div><span class="stars"><?= rating_stars($rating['avg']) ?></span> <?= $rating['avg'] ?> (<?= $rating['n'] ?> review<?= $rating['n'] > 1 ? 's' : '' ?>)</div>
      <?php else: ?><div class="muted small">No reviews yet</div><?php endif; ?>
      <div class="price" style="font-size:1.7rem;margin:10px 0"><?= e(money($p['price'])) ?><?= sale_tag($p) ? '<s>' . e(money($p['old_price'])) . '</s>' : '' ?></div>
      <p><?= nl2br(e($p['description'])) ?></p>
      <?php if ($specs): ?><h3 style="margin-top:14px">Specifications</h3><ul><?php foreach ($specs as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($stock <= 0): ?><p class="stock none">Out of stock</p>
      <?php elseif ($stock <= (int)$p['low_stock_threshold']): ?><p class="stock low">Only <?= $stock ?> left - order soon</p>
      <?php else: ?><p class="stock ok">In stock</p><?php endif; ?>
      <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
        <?php if ($stock > 0): $maxQ = min(MAX_QTY_PER_ITEM, $stock); ?>
        <form method="post" action="cart.php" class="inline">
          <?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="back" value="product.php?id=<?= $id ?>">
          <?php foreach (['size' => options_list($p['sizes']), 'color' => options_list($p['colors'])] as $field => $opts): if ($opts): ?>
            <label class="opt"><?= ucfirst($field) ?><select name="<?= $field ?>"><?php foreach ($opts as $o): ?><option><?= e($o) ?></option><?php endforeach; ?></select></label>
          <?php endif; endforeach; ?>
          <div class="qty"><button type="button" data-step="-1" data-for="qty" aria-label="Decrease">&minus;</button><input id="qty" class="qtyin" name="qty" type="number" min="1" max="<?= $maxQ ?>" value="1" aria-label="Quantity"><button type="button" data-step="1" data-for="qty" aria-label="Increase">+</button></div>
          <button class="btn">Add to Cart</button>
        </form>
        <?php endif; ?>
        <button type="button" class="btn ghost" data-fav="<?= $id ?>">&#9829; Favourite</button>
      </div>
    </div>
  </div>
</div></section>

<section id="reviews" style="padding-top:0"><div class="wrap two" style="align-items:start">
  <div>
    <h2 class="t">Customer reviews</h2>
    <?php foreach ($reviews as $r): ?>
      <div class="review">
        <span class="stars"><?= rating_stars((float)$r['rating']) ?></span> <strong><?= e($r['customer'] ?? 'Customer') ?></strong> <span class="muted small">&middot; <?= e(fmt_date($r['created_at'])) ?></span>
        <?php if ($r['subject']): ?><h4><?= e($r['subject']) ?></h4><?php endif; ?>
        <p><?= nl2br(e($r['message'])) ?></p>
        <?php if ($r['admin_reply']): ?><div class="reply"><strong>IronForge replied:</strong> <?= nl2br(e($r['admin_reply'])) ?></div><?php endif; ?>
      </div>
    <?php endforeach; if (!$reviews): ?><p class="muted">No reviews yet. Be the first to review this product.</p><?php endif; ?>
  </div>
  <div class="box">
    <h2 class="t">Write a review</h2>
    <?php if (!$me): ?>
      <p>Please <a href="login.php?next=<?= urlencode('product.php?id=' . $id) ?>"><u>log in</u></a> to review this product.</p>
    <?php else: ?>
    <form method="post" class="rform" novalidate data-validate>
      <?= csrf_field() ?><input type="hidden" name="action" value="review"><input type="hidden" name="id" value="<?= $id ?>">
      <div class="f<?= fbad($errors, 'rating') ?>"><label for="rating">Rating</label>
        <select id="rating" name="rating" required data-msg="Choose a rating from 1 to 5.">
          <option value="">Select...</option>
          <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= (int)($_POST['rating'] ?? 0) === $i ? 'selected' : '' ?>><?= $i ?> star<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?>
        </select><?= ferr($errors, 'rating') ?></div>
      <div class="f<?= fbad($errors, 'subject') ?>"><label for="subject">Title (optional)</label><input id="subject" name="subject" maxlength="150" value="<?= old('subject') ?>"><?= ferr($errors, 'subject') ?></div>
      <div class="f<?= fbad($errors, 'message') ?>"><label for="message">Your review</label><textarea id="message" name="message" rows="4" required minlength="10" maxlength="1000" data-msg="Write at least 10 characters."><?= old('message') ?></textarea><?= ferr($errors, 'message') ?></div>
      <button class="btn full">Submit review</button>
      <p class="hint" style="margin-top:8px">Reviews are checked by our team before they appear.</p>
    </form>
    <?php endif; ?>
  </div>
</div></section>

<section style="padding-top:0"><div class="wrap">
  <h2 class="t">You may also like</h2>
  <div class="grid" style="margin-top:16px"><?php foreach ($related as $rp) echo product_card($rp, $relRatings); ?></div>
</div></section>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
