<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$cat = ['name' => '', 'slug' => '', 'description' => '', 'status' => 'active'];
if ($id) {
    $cat = fetch_one('SELECT * FROM categories WHERE id = ?', [$id]);
    if (!$cat) { flash('danger', 'Category not found.'); redirect('categories.php'); }
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $cat['name']        = trim($_POST['name'] ?? '');
    $cat['description'] = trim($_POST['description'] ?? '');
    $cat['status']      = ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active';
    $cat['slug']        = slugify(trim($_POST['slug'] ?? '') ?: $cat['name']);

    if ($cat['name'] === '') $errors['name'] = 'Category name is required.';
    elseif (mb_strlen($cat['name']) < 2 || mb_strlen($cat['name']) > 100) $errors['name'] = 'Name must be 2-100 characters.';
    elseif (scalar('SELECT COUNT(*) FROM categories WHERE name = ? AND id <> ?', [$cat['name'], $id])) $errors['name'] = 'A category with this name already exists.';
    if (mb_strlen($cat['description']) > 500) $errors['description'] = 'Description must be at most 500 characters.';
    if (!isset($errors['name']) && scalar('SELECT COUNT(*) FROM categories WHERE slug = ? AND id <> ?', [$cat['slug'], $id])) $errors['slug'] = 'This slug is already used by another category.';

    if (!$errors) {
        if ($id) {
            q('UPDATE categories SET name=?, slug=?, description=?, status=? WHERE id=?', [$cat['name'], $cat['slug'], $cat['description'], $cat['status'], $id]);
            flash('success', 'Category updated successfully.');
        } else {
            q('INSERT INTO categories (name, slug, description, status, created_at) VALUES (?,?,?,?,?)', [$cat['name'], $cat['slug'], $cat['description'], $cat['status'], now()]);
            flash('success', 'Category added successfully.');
        }
        redirect('categories.php');
    }
    flash('danger', 'Please fix the errors below.');
}

$pageTitle = $id ? 'Edit Category' : 'Add Category';
$active = 'categories';
include __DIR__ . '/includes/header.php';
?>
<div class="card narrow">
  <form method="post" novalidate data-validate>
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <div class="field <?= isset($errors['name']) ? 'has-error' : '' ?>">
      <label for="name">Category name *</label>
      <input type="text" id="name" name="name" value="<?= e($cat['name']) ?>" required minlength="2" maxlength="100">
      <small class="err"><?= e($errors['name'] ?? '') ?></small>
    </div>
    <div class="field <?= isset($errors['slug']) ? 'has-error' : '' ?>">
      <label for="slug">Slug (optional)</label>
      <input type="text" id="slug" name="slug" value="<?= e($cat['slug']) ?>" maxlength="120" placeholder="auto-generated from name">
      <small class="err"><?= e($errors['slug'] ?? '') ?></small>
    </div>
    <div class="field <?= isset($errors['description']) ? 'has-error' : '' ?>">
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="4" maxlength="500"><?= e($cat['description']) ?></textarea>
      <small class="err"><?= e($errors['description'] ?? '') ?></small>
    </div>
    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status">
        <option value="active" <?= $cat['status'] === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="inactive" <?= $cat['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
      </select>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary"><?= $id ? 'Save changes' : 'Add category' ?></button>
      <a href="categories.php" class="btn">Cancel</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
