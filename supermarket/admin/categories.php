<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php?role=admin'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();
$error = $success = '';
$action = $_GET['action'] ?? '';
$editId = (int)($_GET['edit'] ?? 0);

// Handle DELETE
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $db->prepare("DELETE FROM categories WHERE id=?")->execute([$delId]);
    header('Location: categories.php?msg=deleted'); exit;
}

// Handle POST (Add/Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? '🛒');
    $pid  = (int)($_POST['edit_id'] ?? 0);
    $showVeg = isset($_POST['show_veg_tag']) ? 1 : 0;

    if (!$name) {
        $error = 'Category name is required.';
    } else {
        if ($pid) {
            $db->prepare("UPDATE categories SET name=?,icon=?,show_veg_tag=? WHERE id=?")->execute([$name,$icon,$showVeg,$pid]);
            $success = 'Category updated successfully!';
        } else {
            $db->prepare("INSERT INTO categories (name,icon,show_veg_tag) VALUES (?,?,?)")->execute([$name,$icon,$showVeg]);
            $success = 'Category added successfully!';
        }
        $action = ''; $editId = 0;
    }
}

$cats = $db->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON c.id=p.category_id GROUP BY c.id ORDER BY c.name")->fetchAll();

$editCat = null;
if ($editId) {
    $s = $db->prepare("SELECT * FROM categories WHERE id=?"); $s->execute([$editId]); $editCat = $s->fetch();
}

$successMsg = isset($_GET['msg']) && $_GET['msg']==='deleted' ? 'Category deleted.' : $success;

adminHeader('Categories', 'categories');
?>

<div class="page-header-row mb-3">
  <div class="page-header" style="margin-bottom:0">
    <h1>📂 Categories</h1>
    <p>Manage product categories</p>
  </div>
  <a href="categories.php?action=add" class="btn btn-primary">+ Add Category</a>
</div>

<?php if($error): ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if($successMsg): ?><div class="alert alert-success">✅ <?= htmlspecialchars($successMsg) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start">

  <!-- Categories List -->
  <div class="card">
    <div class="card-body" style="padding:0">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>#</th><th>Icon</th><th>Name</th><th>Veg Tag</th><th>Products</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php if(empty($cats)): ?>
            <tr><td colspan="5" class="text-center text-muted" style="padding:28px">No categories yet.</td></tr>
            <?php else: ?>
            <?php foreach($cats as $c): ?>
            <tr>
              <td><?= $c['id'] ?></td>
              <td style="font-size:24px"><?= $c['icon'] ?></td>
              <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
              <td style="font-size:13px"><?= $c['show_veg_tag'] ? '✅ Yes' : '🚫 No' ?></td>
              <td><span class="badge badge-blue"><?= $c['product_count'] ?> products</span></td>
              <td style="display:flex;gap:6px">
                <a href="categories.php?edit=<?= $c['id'] ?>" class="btn btn-outline btn-sm">✏️ Edit</a>
                <a href="categories.php?delete=<?= $c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this category?')">🗑️ Delete</a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Add/Edit Form -->
  <?php if($action === 'add' || $editCat): ?>
  <div class="card" style="position:sticky;top:80px">
    <div class="card-header">
      <h3><?= $editCat ? '✏️ Edit Category' : '+ Add Category' ?></h3>
    </div>
    <div class="card-body">
      <form method="POST" action="categories.php">
        <?php if($editCat): ?><input type="hidden" name="edit_id" value="<?= $editCat['id'] ?>"><?php endif; ?>
        <div class="form-group">
          <label class="form-label">Category Name *</label>
          <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($editCat['name'] ?? '') ?>" placeholder="e.g. Dairy & Eggs" required>
        </div>
        <div class="form-group mb-2">
          <label class="form-label">Emoji Icon</label>
          <input type="text" name="icon" class="form-control" value="<?= htmlspecialchars($editCat['icon'] ?? '🛒') ?>" placeholder="e.g. 🥛">
          <small class="text-muted">Copy any emoji and paste here</small>
        </div>
        <div class="form-group mb-3">
          <label style="cursor:pointer;display:flex;align-items:center;gap:8px" class="form-label">
            <input type="checkbox" name="show_veg_tag" value="1" <?= (!$editCat || !isset($editCat['show_veg_tag']) || $editCat['show_veg_tag']) ? 'checked' : '' ?>>
            Show Veg/Non-Veg Tag on Products in this Category
          </label>
        </div>
        <button type="submit" class="btn btn-primary btn-block"><?= $editCat ? 'Update Category' : 'Add Category' ?></button>
        <a href="categories.php" class="btn btn-outline btn-block mt-1">Cancel</a>
      </form>
    </div>
  </div>
  <?php else: ?>
  <div class="card" style="padding:20px;text-align:center;color:var(--text-lite)">
    <div style="font-size:48px;margin-bottom:12px">📂</div>
    <p>Click <strong>+ Add Category</strong> to add a new category,<br>or click <strong>Edit</strong> on any category.</p>
  </div>
  <?php endif; ?>
</div>

<?php adminFooter(); ?>
