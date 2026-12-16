<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$p = ['category_id' => '', 'name' => '', 'sku' => '', 'description' => '', 'price' => '', 'old_price' => '', 'specs' => '', 'sizes' => '', 'colors' => '', 'featured' => 0, 'art' => null, 'stock' => 0, 'low_stock_threshold' => 5, 'status' => 'active', 'image' => null];
if ($id) {
    $p = fetch_one('SELECT * FROM products WHERE id = ?', [$id]);
    if (!$p) { flash('danger', 'Product not found.'); redirect('products.php'); }
}
$cats = fetch_all("SELECT id, name FROM categories ORDER BY name");
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old = $p;
    $p['category_id']         = (int)($_POST['category_id'] ?? 0);
    $p['name']                = trim($_POST['name'] ?? '');
    $p['sku']                 = strtoupper(trim($_POST['sku'] ?? ''));
    $p['description']         = trim($_POST['description'] ?? '');
    $p['price']               = trim($_POST['price'] ?? '');
    $p['old_price']           = trim($_POST['old_price'] ?? '');
    $p['specs']               = trim($_POST['specs'] ?? '');
    $p['sizes']               = mb_substr(str_replace(['~', '/'], '-', trim($_POST['sizes'] ?? '')), 0, 150);
    $p['colors']              = mb_substr(str_replace(['~', '/'], '-', trim($_POST['colors'] ?? '')), 0, 150);
    $p['featured']            = !empty($_POST['featured']) ? 1 : 0;
    $p['stock']               = trim($_POST['stock'] ?? '');
    $p['low_stock_threshold'] = trim($_POST['low_stock_threshold'] ?? '');
    $p['status']              = ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active';

    if ($p['name'] === '' || mb_strlen($p['name']) < 2 || mb_strlen($p['name']) > 150) $errors['name'] = 'Product name is required (2-150 characters).';
    if (!$p['category_id'] || !scalar('SELECT COUNT(*) FROM categories WHERE id = ?', [$p['category_id']])) $errors['category_id'] = 'Please select a category.';
    if ($p['sku'] === '') $p['sku'] = 'SKU-' . strtoupper(bin2hex(random_bytes(3)));
    if (!preg_match('/^[A-Z0-9_-]{2,40}$/', $p['sku'])) $errors['sku'] = 'SKU may only contain letters, numbers, - and _.';
    elseif (scalar('SELECT COUNT(*) FROM products WHERE sku = ? AND id <> ?', [$p['sku'], $id])) $errors['sku'] = 'This SKU already exists.';
    if (!is_numeric($p['price']) || $p['price'] <= 0 || $p['price'] > 99999999) $errors['price'] = 'Enter a valid price greater than 0.';
    if ($p['old_price'] !== '' && (!is_numeric($p['old_price']) || $p['old_price'] <= $p['price'])) $errors['old_price'] = 'Old (crossed-out) price must be higher than the price, or left empty.';
    if (mb_strlen($p['specs']) > 1500) $errors['specs'] = 'Specifications must be at most 1500 characters.';
    if (!ctype_digit((string)$p['stock'])) $errors['stock'] = 'Inventory quantity must be a whole number (0 or more).';
    if (!ctype_digit((string)$p['low_stock_threshold'])) $errors['low_stock_threshold'] = 'Low stock level must be a whole number.';
    if (mb_strlen($p['description']) > 2000) $errors['description'] = 'Description must be at most 2000 characters.';

    $newImage = null;
    if (!$errors) {
        [$newImage, $imgErr] = handle_image_upload($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        if ($imgErr) $errors['image'] = $imgErr;
    }

    if (!$errors) {
        $image = $old['image'] ?? null;
        if (!empty($_POST['remove_image']) && !$newImage) { delete_image($image); $image = null; }
        if ($newImage) { delete_image($image); $image = $newImage; }

        $oldPrice = $p['old_price'] === '' ? null : (float)$p['old_price'];
        $vals = [$p['category_id'], $p['name'], $p['sku'], $p['description'], $p['specs'] === '' ? null : $p['specs'], (float)$p['price'], $oldPrice, (int)$p['stock'], (int)$p['low_stock_threshold'], $image, (int)$p['featured'], $p['status']];
        if ($id) {
            q('UPDATE products SET category_id=?, name=?, sku=?, description=?, specs=?, price=?, old_price=?, stock=?, low_stock_threshold=?, image=?, featured=?, status=? WHERE id=?', array_merge($vals, [$id]));
            flash('success', 'Product updated successfully.');
        } else {
            q('INSERT INTO products (category_id, name, sku, description, specs, price, old_price, stock, low_stock_threshold, image, featured, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($vals, [now()]));
            flash('success', 'Product added successfully.');
        }
        q('UPDATE products SET sizes = ?, colors = ? WHERE id = ?', [$p['sizes'] ?: null, $p['colors'] ?: null, $id ?: (int)db()->lastInsertId()]);
        if ((int)$p['stock'] <= (int)$p['low_stock_threshold']) flash('warning', 'Heads up: "' . $p['name'] . '" is at or below its low stock level.');
        redirect('products.php');
    }
    $p['image'] = $old['image'] ?? null;
    flash('danger', 'Please fix the errors below.');
}

$pageTitle = $id ? 'Edit Product' : 'Add Product';
$active = 'products';
include __DIR__ . '/includes/header.php';
function fe(array $errors, string $k): string { return isset($errors[$k]) ? 'has-error' : ''; }
?>
<div class="card narrow">
  <form method="post" enctype="multipart/form-data" novalidate data-validate>
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <div class="field <?= fe($errors, 'name') ?>">
      <label for="name">Product name *</label>
      <input type="text" id="name" name="name" value="<?= e($p['name']) ?>" required maxlength="150">
      <small class="err"><?= e($errors['name'] ?? '') ?></small>
    </div>
    <div class="row-2">
      <div class="field <?= fe($errors, 'category_id') ?>">
        <label for="category_id">Category *</label>
        <select id="category_id" name="category_id" required>
          <option value="">-- Select --</option>
          <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $p['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <small class="err"><?= e($errors['category_id'] ?? '') ?></small>
      </div>
      <div class="field <?= fe($errors, 'sku') ?>">
        <label for="sku">SKU (auto if empty)</label>
        <input type="text" id="sku" name="sku" value="<?= e($p['sku']) ?>" maxlength="40">
        <small class="err"><?= e($errors['sku'] ?? '') ?></small>
      </div>
    </div>
    <div class="field <?= fe($errors, 'description') ?>">
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="4" maxlength="2000"><?= e($p['description']) ?></textarea>
      <small class="err"><?= e($errors['description'] ?? '') ?></small>
    </div>
    <div class="field <?= fe($errors, 'specs') ?>">
      <label for="specs">Specifications (one per line, e.g. <em>Weight: 20 kg</em>)</label>
      <textarea id="specs" name="specs" rows="4" maxlength="1500"><?= e($p['specs']) ?></textarea>
      <small class="err"><?= e($errors['specs'] ?? '') ?></small>
    </div>
    <div class="row-2">
      <div class="field"><label for="sizes">Sizes (comma separated, optional)</label><input type="text" id="sizes" name="sizes" value="<?= e($p['sizes']) ?>" placeholder="S,M,L"></div>
      <div class="field"><label for="colors">Colours (comma separated, optional)</label><input type="text" id="colors" name="colors" value="<?= e($p['colors']) ?>" placeholder="Black,Red"></div>
    </div>
    <div class="row-2">
      <div class="field <?= fe($errors, 'old_price') ?>">
        <label for="old_price">Old price (Rs.) - shows a Sale tag</label>
        <input type="number" id="old_price" name="old_price" value="<?= e($p['old_price']) ?>" step="0.01" min="0">
        <small class="hint">Leave empty when the product is not on sale.</small>
        <small class="err"><?= e($errors['old_price'] ?? '') ?></small>
      </div>
      <div class="field">
        <label>Home page</label>
        <label class="check"><input type="checkbox" name="featured" value="1" <?= !empty($p['featured']) ? 'checked' : '' ?>> Show in "Featured products"</label>
      </div>
    </div>
    <div class="row-3">
      <div class="field <?= fe($errors, 'price') ?>">
        <label for="price">Price (Rs.) *</label>
        <input type="number" id="price" name="price" value="<?= e($p['price']) ?>" step="0.01" min="0.01" required>
        <small class="err"><?= e($errors['price'] ?? '') ?></small>
      </div>
      <div class="field <?= fe($errors, 'stock') ?>">
        <label for="stock">Inventory quantity *</label>
        <input type="number" id="stock" name="stock" value="<?= e($p['stock']) ?>" min="0" step="1" required>
        <small class="err"><?= e($errors['stock'] ?? '') ?></small>
      </div>
      <div class="field <?= fe($errors, 'low_stock_threshold') ?>">
        <label for="low_stock_threshold">Low stock alert at *</label>
        <input type="number" id="low_stock_threshold" name="low_stock_threshold" value="<?= e($p['low_stock_threshold']) ?>" min="0" step="1" required>
        <small class="err"><?= e($errors['low_stock_threshold'] ?? '') ?></small>
      </div>
    </div>
    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status">
        <option value="active" <?= $p['status'] === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="inactive" <?= $p['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
      </select>
    </div>
    <div class="field <?= fe($errors, 'image') ?>">
      <label for="image">Product image (JPG, PNG, GIF, WEBP - max 2 MB, auto-resized)</label>
      <div class="img-row">
        <img id="imgPreview" class="thumb big" src="<?= e(product_img($p['image'], $p['art'] ?? null)) ?>" alt="Product image preview">
        <div>
          <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
          <?php if (!empty($p['image'])): ?><label class="check"><input type="checkbox" name="remove_image" value="1"> Remove current image</label><?php endif; ?>
        </div>
      </div>
      <small class="err"><?= e($errors['image'] ?? '') ?></small>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary"><?= $id ? 'Save changes' : 'Add product' ?></button>
      <a href="products.php" class="btn">Cancel</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
