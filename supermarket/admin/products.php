<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php?role=admin'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();
$error = $success = '';
$action = $_GET['action'] ?? '';
$editId = (int)($_GET['edit'] ?? 0);

// ──────────────────────────────────────────────
// Helper: handle image upload
// Returns the saved path (relative) or null
// ──────────────────────────────────────────────
function handleImageUpload($fileKey, $oldImage = null) {
    if (empty($_FILES[$fileKey]['name'])) return $oldImage; // no new file

    $file      = $_FILES[$fileKey];
    $allowed   = ['image/jpeg','image/png','image/gif','image/webp'];
    $maxSize   = 2 * 1024 * 1024; // 2 MB

    if (!in_array($file['type'], $allowed)) {
        throw new Exception('Only JPG, PNG, GIF, WEBP images allowed.');
    }
    if ($file['size'] > $maxSize) {
        throw new Exception('Image too large. Max size: 2MB.');
    }

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'prod_' . time() . '_' . rand(100,999) . '.' . strtolower($ext);
    $dest     = '../images/products/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new Exception('Failed to save the image. Check folder permissions.');
    }

    // Delete old image if exists
    if ($oldImage && $oldImage !== 'images/products/default.png' && file_exists('../' . $oldImage)) {
        @unlink('../' . $oldImage);
    }

    return 'images/products/' . $filename;
}

// ──────────────────────────────────────────────
// Delete product
// ──────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    // Delete image file too
    $row = $db->prepare("SELECT image FROM products WHERE id=?");
    $row->execute([$delId]); $row = $row->fetch();
    if ($row && $row['image'] && file_exists('../' . $row['image'])) {
        @unlink('../' . $row['image']);
    }
    $db->prepare("DELETE FROM products WHERE id=?")->execute([$delId]);
    header('Location: products.php?msg=deleted'); exit;
}

// ──────────────────────────────────────────────
// Add / Update product (POST)
// ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $catId = (int)$_POST['category_id'];
    $price = floatval($_POST['price']);
    $mrp   = floatval($_POST['mrp']);
    $stock = (int)$_POST['stock'];
    $unit  = trim($_POST['unit'] ?? '1 pc');
    $desc  = trim($_POST['description'] ?? '');
    $pid   = (int)($_POST['edit_id'] ?? 0);
    $vtype = $_POST['veg_type'] ?? 'veg';
    $unitType = $_POST['pricing_unit_type'] ?? 'per_piece';
    $mdate = empty($_POST['mfg_date']) ? null : $_POST['mfg_date'];
    $edate = empty($_POST['expiry_date']) ? null : $_POST['expiry_date'];
    $slife = trim($_POST['shelf_life'] ?? '');

    if (!$name || !$catId || $price <= 0) {
        $error = 'Name, category, and price are required.';
    } else {
        try {
            // Fetch old image if editing
            $oldImage = null;
            if ($pid) {
                $s = $db->prepare("SELECT image FROM products WHERE id=?");
                $s->execute([$pid]);
                $oldImage = $s->fetchColumn();
            }

            $imagePath = handleImageUpload('product_image', $oldImage);

            if ($pid) {
                $db->prepare("UPDATE products SET category_id=?,name=?,description=?,price=?,mrp=?,stock=?,unit=?,image=?,veg_type=?,mfg_date=?,expiry_date=?,shelf_life=?,pricing_unit_type=? WHERE id=?")
                   ->execute([$catId,$name,$desc,$price,$mrp,$stock,$unit,$imagePath,$vtype,$mdate,$edate,$slife,$unitType,$pid]);
                $success = 'Product updated successfully!';
            } else {
                $db->prepare("INSERT INTO products (category_id,name,description,price,mrp,stock,unit,image,veg_type,mfg_date,expiry_date,shelf_life,pricing_unit_type) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
                   ->execute([$catId,$name,$desc,$price,$mrp,$stock,$unit,$imagePath,$vtype,$mdate,$edate,$slife,$unitType]);
                $pid = $db->lastInsertId();
                $success = 'Product added successfully!';
            }
            
            // Handle variants
            $db->prepare("DELETE FROM product_variants WHERE product_id=?")->execute([$pid]);
            if (!empty($_POST['variant_size'])) {
                $stmtVar = $db->prepare("INSERT INTO product_variants (product_id, size_name, price, mrp, stock) VALUES (?,?,?,?,?)");
                foreach ($_POST['variant_size'] as $index => $size) {
                    if (trim($size) !== '') {
                        $vp = floatval($_POST['variant_price'][$index] ?? 0);
                        $vmrp = floatval($_POST['variant_mrp'][$index] ?? 0);
                        $vs = (int)($_POST['variant_stock'][$index] ?? 0);
                        $stmtVar->execute([$pid, trim($size), $vp, $vmrp, $vs]);
                    }
                }
            }
            $action = ''; $editId = 0;

        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// ──────────────────────────────────────────────
// Fetch products with filters
// ──────────────────────────────────────────────
$catFilter = (int)($_GET['cat'] ?? 0);
$search    = trim($_GET['q'] ?? '');
$sql = "SELECT p.*, c.name as cat_name FROM products p JOIN categories c ON p.category_id=c.id WHERE 1=1";
$params = [];
if ($catFilter) { $sql .= " AND p.category_id=?"; $params[] = $catFilter; }
if ($search)    { $sql .= " AND p.name LIKE ?"; $params[] = "%$search%"; }
$sql .= " ORDER BY p.category_id, p.name";
$stmt = $db->prepare($sql); $stmt->execute($params);
$products = $stmt->fetchAll();

$cats = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$editProduct = null;
if ($editId) {
    $s = $db->prepare("SELECT * FROM products WHERE id=?"); $s->execute([$editId]); $editProduct = $s->fetch();
}

$successMsg = isset($_GET['msg']) && $_GET['msg']==='deleted' ? 'Product deleted.' : $success;
adminHeader('Products', 'products');
?>

<div class="page-header-row mb-2">
  <div class="page-header" style="margin-bottom:0">
    <h1>🛒 Products</h1>
    <p><?= count($products) ?> products</p>
  </div>
  <a href="products.php?action=add" class="btn btn-primary">+ Add Product</a>
</div>

<?php if($error): ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if($successMsg): ?><div class="alert alert-success">✅ <?= htmlspecialchars($successMsg) ?></div><?php endif; ?>

<!-- Filters -->
<form method="GET" action="products.php" style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap">
  <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" class="form-control" style="flex:1;max-width:280px" placeholder="Search products...">
  <select name="cat" class="form-control" style="max-width:200px">
    <option value="">All Categories</option>
    <?php foreach($cats as $c): ?>
    <option value="<?= $c['id'] ?>" <?= $catFilter==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-primary">Filter</button>
  <a href="products.php" class="btn btn-outline">Clear</a>
</form>

<div style="display:grid;grid-template-columns:<?= ($action==='add'||$editProduct) ? '1fr 400px' : '1fr' ?>;gap:24px;align-items:start">

  <!-- Product Table -->
  <div class="card">
    <div class="card-body" style="padding:0">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>ID</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php if(empty($products)): ?>
            <tr><td colspan="7" class="text-center text-muted" style="padding:28px">No products found.</td></tr>
            <?php else: ?>
            <?php foreach($products as $p):
              $imgSrc = (!empty($p['image']) && file_exists('../' . $p['image']))
                        ? '../' . $p['image']
                        : null;
            ?>
            <tr>
              <td><?= $p['id'] ?></td>
              <td>
                <?php if($imgSrc): ?>
                  <img src="<?= htmlspecialchars($imgSrc) ?>" alt="product" style="width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid var(--border)">
                <?php else: ?>
                  <div style="width:48px;height:48px;border-radius:8px;background:var(--bg-page);display:flex;align-items:center;justify-content:center;font-size:22px;border:1px solid var(--border)">🛒</div>
                <?php endif; ?>
              </td>
              <td>
                <div style="font-weight:600"><?= htmlspecialchars($p['name']) ?></div>
                <div style="font-size:12px;color:var(--text-lite)"><?= htmlspecialchars($p['unit']) ?> · ₹<?= number_format($p['price'],2) ?> / <?= str_replace('per_', '', $p['pricing_unit_type'] ?? 'piece') ?></div>
              </td>
              <td><?= htmlspecialchars($p['cat_name']) ?></td>
              <td>
                <div style="font-weight:700;color:var(--primary)">₹<?= number_format($p['price'],2) ?></div>
                <?php if($p['mrp'] > $p['price']): ?>
                <div style="font-size:12px;text-decoration:line-through;color:var(--text-lite)">₹<?= number_format($p['mrp'],2) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <?php if($p['stock'] <= 0): ?>
                  <span class="badge badge-red">Out</span>
                <?php elseif($p['stock'] <= 5): ?>
                  <span class="badge badge-yellow">⚠️ <?= $p['stock'] ?></span>
                <?php else: ?>
                  <span class="badge badge-green"><?= $p['stock'] ?></span>
                <?php endif; ?>
              </td>
              <td style="display:flex;gap:4px;">
                <a href="products.php?edit=<?= $p['id'] ?>" class="btn btn-outline btn-sm">✏️ Edit</a>
                <a href="products.php?delete=<?= $p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this product and its image?')">🗑️</a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Add / Edit Form -->
  <?php if($action === 'add' || $editProduct): ?>
  <div class="card" style="position:sticky;top:80px">
    <div class="card-header"><h3><?= $editProduct ? '✏️ Edit Product' : '+ New Product' ?></h3></div>
    <div class="card-body">

      <!-- Current image preview -->
      <?php if($editProduct && !empty($editProduct['image']) && file_exists('../' . $editProduct['image'])): ?>
      <div style="margin-bottom:14px;text-align:center">
        <img src="../<?= htmlspecialchars($editProduct['image']) ?>" alt="Current"
             style="max-height:120px;max-width:100%;border-radius:10px;border:1px solid var(--border);object-fit:cover">
        <div style="font-size:12px;color:var(--text-lite);margin-top:6px">Current image</div>
      </div>
      <?php endif; ?>

      <form method="POST" action="products.php" enctype="multipart/form-data">
        <?php if($editProduct): ?><input type="hidden" name="edit_id" value="<?= $editProduct['id'] ?>"><?php endif; ?>

        <div class="form-group">
          <label class="form-label">Product Name *</label>
          <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($editProduct['name'] ?? '') ?>" required placeholder="e.g. Fresh Tomatoes">
        </div>

        <div class="form-group">
          <label class="form-label">Category *</label>
          <select name="category_id" class="form-control" required>
            <option value="">Select category</option>
            <?php foreach($cats as $c): ?>
            <option value="<?= $c['id'] ?>" <?= ($editProduct['category_id']??0)==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- 📸 Image Upload -->
        <div class="form-group">
          <label class="form-label">📸 Product Image <small class="text-muted">(JPG/PNG/WEBP, max 2MB)</small></label>
          <div id="drop-zone" style="border:2px dashed var(--border);border-radius:10px;padding:20px;text-align:center;cursor:pointer;transition:border-color 0.2s;background:var(--bg-page)" onclick="document.getElementById('product_image').click()">
            <div id="preview-wrap">
              <div style="font-size:36px;margin-bottom:8px">🖼️</div>
              <div style="font-size:13px;color:var(--text-lite)">Click to choose image from your computer<br><small>or drag & drop here</small></div>
            </div>
            <img id="img-preview" src="#" alt="Preview" style="display:none;max-height:120px;max-width:100%;border-radius:8px;object-fit:cover">
          </div>
          <input type="file" id="product_image" name="product_image" accept="image/*" style="display:none" onchange="previewImage(this)">
          <div id="file-name" style="font-size:12px;color:var(--primary);margin-top:6px;text-align:center"></div>
          <?php if($editProduct && !empty($editProduct['image'])): ?>
          <small class="text-muted">Leave blank to keep current image</small>
          <?php endif; ?>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Selling Price (₹) *</label>
            <input type="number" step="0.01" min="0" name="price" class="form-control" value="<?= $editProduct['price'] ?? '' ?>" required placeholder="0.00">
          </div>
          <div class="form-group">
            <label class="form-label">MRP (₹)</label>
            <input type="number" step="0.01" min="0" name="mrp" class="form-control" value="<?= $editProduct['mrp'] ?? '' ?>" placeholder="0.00">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Pricing Type *</label>
            <select name="pricing_unit_type" class="form-control" required>
              <option value="per_piece" <?= ($editProduct['pricing_unit_type']??'per_piece')=='per_piece'?'selected':'' ?>>Per Piece (1, 2, 3..)</option>
              <option value="per_dozen" <?= ($editProduct['pricing_unit_type']??'')=='per_dozen'?'selected':'' ?>>Per Dozen</option>
              <option value="per_kg" <?= ($editProduct['pricing_unit_type']??'')=='per_kg'?'selected':'' ?>>Per Kg (0.5, 1.25..)</option>
              <option value="per_gram" <?= ($editProduct['pricing_unit_type']??'')=='per_gram'?'selected':'' ?>>Per Gram</option>
              <option value="per_liter" <?= ($editProduct['pricing_unit_type']??'')=='per_liter'?'selected':'' ?>>Per Liter</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Stock (qty/kg/L)</label>
            <input type="number" step="0.001" min="0" name="stock" class="form-control" value="<?= $editProduct['stock'] ?? 0 ?>">
          </div>
        </div>
        
        <div class="form-group">
          <label class="form-label">Unit Description <small class="text-muted">(e.g., 500g Pack)</small></label>
          <input type="text" name="unit" class="form-control" value="<?= htmlspecialchars($editProduct['unit'] ?? '1 pc') ?>">
        </div>
        
        <div class="form-group" style="background:var(--bg-page);padding:16px;border-radius:8px;border:1px solid var(--border)">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <label class="form-label" style="margin:0;font-weight:700">📦 Packet Sizes / Variants (Optional)</label>
            <button type="button" class="btn btn-outline btn-sm" onclick="addVariantRow()">+ Add Size</button>
          </div>
          <p style="font-size:12px;color:var(--text-lite);margin-bottom:12px">Add specific pack sizes (e.g., 500g, 1kg). If defined, customers must select from these options and cannot enter custom weights. The base price and stock above will be ignored by customers.</p>
          <div id="variants-container">
            <?php
            $existingVariants = [];
            if($editProduct) {
                $existingVariants = $db->query("SELECT * FROM product_variants WHERE product_id=".$editProduct['id']." ORDER BY id ASC")->fetchAll();
            }
            foreach($existingVariants as $v):
            ?>
            <div class="variant-row" style="display:flex;gap:10px;margin-bottom:10px;align-items:center">
              <input type="text" name="variant_size[]" class="form-control" placeholder="Size (e.g. 500g)" value="<?= htmlspecialchars($v['size_name']) ?>" required>
              <input type="number" step="0.01" name="variant_price[]" class="form-control" placeholder="Price (₹)" value="<?= $v['price'] ?>" required>
              <input type="number" step="0.01" name="variant_mrp[]" class="form-control" placeholder="MRP (₹)" value="<?= $v['mrp'] ?>">
              <input type="number" name="variant_stock[]" class="form-control" placeholder="Stock" value="<?= $v['stock'] ?>">
              <button type="button" class="btn btn-danger btn-sm" onclick="this.parentElement.remove()">🗑️</button>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Veg / Non-Veg / Egg *</label>
          <select name="veg_type" class="form-control" required>
            <option value="veg" <?= ($editProduct['veg_type']??'veg')=='veg'?'selected':'' ?>>🟢 Veg</option>
            <option value="non_veg" <?= ($editProduct['veg_type']??'')=='non_veg'?'selected':'' ?>>🔴 Non-Veg</option>
            <option value="egg" <?= ($editProduct['veg_type']??'')=='egg'?'selected':'' ?>>🟡 Contains Egg</option>
          </select>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">MFG Date</label>
            <input type="date" name="mfg_date" class="form-control" value="<?= $editProduct['mfg_date'] ?? '' ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Expiry Date</label>
            <input type="date" name="expiry_date" class="form-control" value="<?= $editProduct['expiry_date'] ?? '' ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Shelf Life</label>
            <input type="text" name="shelf_life" class="form-control" value="<?= htmlspecialchars($editProduct['shelf_life'] ?? '') ?>" placeholder="e.g. 6 Months">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="2" placeholder="Short product description"><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-block"><?= $editProduct ? 'Update Product' : 'Add Product' ?></button>
        <a href="products.php" class="btn btn-outline btn-block mt-1">Cancel</a>
      </form>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
function previewImage(input) {
  const preview = document.getElementById('img-preview');
  const wrap    = document.getElementById('preview-wrap');
  const label   = document.getElementById('file-name');
  const zone    = document.getElementById('drop-zone');

  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = e => {
      preview.src = e.target.result;
      preview.style.display = 'block';
      wrap.style.display    = 'none';
      label.textContent     = '✅ ' + input.files[0].name;
      zone.style.borderColor = 'var(--primary)';
    };
    reader.readAsDataURL(input.files[0]);
  }
}

// Drag & Drop support
const dropZone = document.getElementById('drop-zone');
if (dropZone) {
  dropZone.addEventListener('dragover', e => {
    e.preventDefault();
    dropZone.style.borderColor = 'var(--primary)';
    dropZone.style.background  = 'var(--primary-light)';
  });
  dropZone.addEventListener('dragleave', () => {
    dropZone.style.borderColor = 'var(--border)';
    dropZone.style.background  = 'var(--bg-page)';
  });
  dropZone.addEventListener('drop', e => {
    e.preventDefault();
    const fileInput = document.getElementById('product_image');
    fileInput.files = e.dataTransfer.files;
    previewImage(fileInput);
    dropZone.style.background = 'var(--bg-page)';
  });
}

function addVariantRow() {
    const div = document.createElement('div');
    div.className = 'variant-row';
    div.style = 'display:flex;gap:10px;margin-bottom:10px;align-items:center';
    div.innerHTML = `
      <input type="text" name="variant_size[]" class="form-control" placeholder="Size (e.g. 500g)" required>
      <input type="number" step="0.01" name="variant_price[]" class="form-control" placeholder="Price (₹)" required>
      <input type="number" step="0.01" name="variant_mrp[]" class="form-control" placeholder="MRP (₹)">
      <input type="number" name="variant_stock[]" class="form-control" placeholder="Stock" value="0">
      <button type="button" class="btn btn-danger btn-sm" onclick="this.parentElement.remove()">🗑️</button>
    `;
    document.getElementById('variants-container').appendChild(div);
}
</script>

<?php adminFooter(); ?>
