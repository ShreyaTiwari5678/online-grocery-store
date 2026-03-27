<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php?role=admin'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();
$error = $success = '';
$action = $_GET['action'] ?? '';
$editId = (int)($_GET['edit'] ?? 0);

// Helper: handle image upload
function handleImageUpload($fileKey, $oldImage = null) {
    if (empty($_FILES[$fileKey]['name'])) return $oldImage;

    $file      = $_FILES[$fileKey];
    $allowed   = ['image/jpeg','image/png','image/gif','image/webp'];
    $maxSize   = 3 * 1024 * 1024; // 3 MB

    if (!in_array($file['type'], $allowed)) {
        throw new Exception('Only JPG, PNG, GIF, WEBP images allowed.');
    }
    if ($file['size'] > $maxSize) {
        throw new Exception('Image too large. Max size: 3MB.');
    }

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'slider_' . time() . '_' . rand(100,999) . '.' . strtolower($ext);
    $dest     = '../images/sliders/' . $filename;
    
    if (!is_dir('../images/sliders')) {
        mkdir('../images/sliders', 0777, true);
    }

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new Exception('Failed to save the image. Check folder permissions.');
    }

    if ($oldImage && !str_starts_with($oldImage, 'http') && file_exists('../' . $oldImage)) {
        @unlink('../' . $oldImage);
    }

    return 'images/sliders/' . $filename;
}

// Delete Slider
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $row = $db->prepare("SELECT image_path FROM slider_ads WHERE id=?");
    $row->execute([$delId]); $row = $row->fetch();
    if ($row && $row['image_path'] && !str_starts_with($row['image_path'], 'http') && file_exists('../' . $row['image_path'])) {
        @unlink('../' . $row['image_path']);
    }
    $db->prepare("DELETE FROM slider_ads WHERE id=?")->execute([$delId]);
    header('Location: sliders.php?msg=deleted'); exit;
}

// Add / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $heading  = trim($_POST['heading'] ?? '');
    $subheading = trim($_POST['subheading'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $sid   = (int)($_POST['edit_id'] ?? 0);

    if (!$heading) {
        $error = 'Heading is required.';
    } else {
        try {
            $oldImage = null;
            if ($sid) {
                $s = $db->prepare("SELECT image_path FROM slider_ads WHERE id=?");
                $s->execute([$sid]);
                $oldImage = $s->fetchColumn();
            }

            $imagePath = handleImageUpload('slider_image', $oldImage);

            if (!$imagePath && !$sid) {
                throw new Exception('An image is required for new sliders.');
            }

            if ($sid) {
                $db->prepare("UPDATE slider_ads SET heading=?, subheading=?, image_path=?, is_active=?, sort_order=? WHERE id=?")
                   ->execute([$heading, $subheading, $imagePath, $isActive, $sortOrder, $sid]);
                $success = 'Slider updated successfully!';
            } else {
                $db->prepare("INSERT INTO slider_ads (heading, subheading, image_path, is_active, sort_order) VALUES (?, ?, ?, ?, ?)")
                   ->execute([$heading, $subheading, $imagePath, $isActive, $sortOrder]);
                $success = 'Slider added successfully!';
            }
            $action = ''; $editId = 0;
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// Fetch
$sliders = $db->query("SELECT * FROM slider_ads ORDER BY sort_order ASC")->fetchAll();

$editSlider = null;
if ($editId) {
    $s = $db->prepare("SELECT * FROM slider_ads WHERE id=?"); $s->execute([$editId]); $editSlider = $s->fetch();
}

$successMsg = isset($_GET['msg']) && $_GET['msg']==='deleted' ? 'Slider deleted.' : $success;
adminHeader('Manage Sliders', 'sliders');
?>

<div class="page-header-row mb-2">
  <div class="page-header" style="margin-bottom:0">
    <h1>🖼️ Promotional Sliders</h1>
    <p>Manage the large banners displayed on the customer facing pages.</p>
  </div>
  <a href="sliders.php?action=add" class="btn btn-primary">+ Add New Slider</a>
</div>

<?php if($error): ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if($successMsg): ?><div class="alert alert-success">✅ <?= htmlspecialchars($successMsg) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:<?= ($action==='add'||$editSlider) ? '1fr 450px' : '1fr' ?>;gap:24px;align-items:start">

  <!-- Sliders Table -->
  <div class="card">
    <div class="card-body" style="padding:0">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Order</th><th>Image Preview</th><th>Heading</<th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php if(empty($sliders)): ?>
            <tr><td colspan="5" class="text-center text-muted" style="padding:28px">No sliders found.</td></tr>
            <?php else: ?>
            <?php foreach($sliders as $s):
              $imgSrc = str_starts_with($s['image_path'], 'http') ? $s['image_path'] : '../' . $s['image_path'];
            ?>
            <tr>
              <td><span class="badge" style="background:var(--bg-page)"><?= $s['sort_order'] ?></span></td>
              <td>
                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Banner" style="width:140px;height:60px;object-fit:cover;border-radius:6px;border:1px solid var(--border)">
              </td>
              <td>
                <div style="font-weight:700"><?= htmlspecialchars($s['heading']) ?></div>
                <div style="font-size:12px;color:var(--text-lite)"><?= htmlspecialchars($s['subheading']) ?></div>
              </td>
              <td>
                <?php if($s['is_active']): ?>
                  <span class="badge badge-green">Active</span>
                <?php else: ?>
                  <span class="badge badge-red">Disabled</span>
                <?php endif; ?>
              </td>
              <td style="display:flex;gap:6px">
                <a href="sliders.php?edit=<?= $s['id'] ?>" class="btn btn-outline btn-sm">✏️ Edit</a>
                <a href="sliders.php?delete=<?= $s['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this slider entirely?')">🗑️</a>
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
  <?php if($action === 'add' || $editSlider): ?>
  <div class="card" style="position:sticky;top:80px">
    <div class="card-header"><h3><?= $editSlider ? '✏️ Edit Slider' : '+ New Slider' ?></h3></div>
    <div class="card-body">

      <?php if($editSlider && !empty($editSlider['image_path'])): 
          $cImg = str_starts_with($editSlider['image_path'], 'http') ? $editSlider['image_path'] : '../' . $editSlider['image_path'];
      ?>
      <div style="margin-bottom:14px;text-align:center">
        <img src="<?= htmlspecialchars($cImg) ?>" alt="Current" style="width:100%;height:120px;border-radius:10px;border:1px solid var(--border);object-fit:cover">
        <div style="font-size:12px;color:var(--text-lite);margin-top:6px">Current background image</div>
      </div>
      <?php endif; ?>

      <form method="POST" action="sliders.php" enctype="multipart/form-data">
        <?php if($editSlider): ?><input type="hidden" name="edit_id" value="<?= $editSlider['id'] ?>"><?php endif; ?>

        <div class="form-group">
          <label class="form-label">Heading Text *</label>
          <input type="text" name="heading" class="form-control" value="<?= htmlspecialchars($editSlider['heading'] ?? '') ?>" required placeholder="e.g. Free Delivery Today!">
        </div>

        <div class="form-group">
          <label class="form-label">Subheading Text</label>
          <input type="text" name="subheading" class="form-control" value="<?= htmlspecialchars($editSlider['subheading'] ?? '') ?>" placeholder="e.g. On orders above ₹500">
        </div>

        <!-- 📸 Image Upload -->
        <div class="form-group">
          <label class="form-label">📸 Banner Image * <small class="text-muted">(Wide aspect ratio recommended)</small></label>
          <div id="drop-zone" style="border:2px dashed var(--border);border-radius:10px;padding:20px;text-align:center;cursor:pointer;transition:border-color 0.2s;background:var(--bg-page)" onclick="document.getElementById('slider_image').click()">
            <div id="preview-wrap">
              <div style="font-size:36px;margin-bottom:8px">🖼️</div>
              <div style="font-size:13px;color:var(--text-lite)">Click to choose banner image<br><small>Wide format (e.g. 1200x400)</small></div>
            </div>
            <img id="img-preview" src="#" alt="Preview" style="display:none;width:100%;height:120px;border-radius:8px;object-fit:cover">
          </div>
          <input type="file" id="slider_image" name="slider_image" accept="image/*" style="display:none" onchange="previewImage(this)">
          <div id="file-name" style="font-size:12px;color:var(--primary);margin-top:6px;text-align:center"></div>
          <?php if($editSlider && !empty($editSlider['image_path'])): ?>
          <small class="text-muted" style="display:block;text-align:center;margin-top:4px">Leave blank to keep current image</small>
          <?php endif; ?>
        </div>

        <div class="form-row">
          <div class="form-group" style="flex:1">
            <label class="form-label">Sort Order</label>
            <input type="number" name="sort_order" class="form-control" value="<?= $editSlider['sort_order'] ?? 0 ?>">
          </div>
          <div class="form-group" style="flex:1;display:flex;align-items:flex-end;padding-bottom:10px">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;color:var(--text-dark)">
              <input type="checkbox" name="is_active" <?= (!isset($editSlider) || $editSlider['is_active']) ? 'checked' : '' ?> style="width:20px;height:20px;accent-color:var(--primary)">
              Active/Visible
            </label>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block"><?= $editSlider ? 'Update Slider' : 'Add Slider' ?></button>
        <a href="sliders.php" class="btn btn-outline btn-block mt-1">Cancel</a>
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
</script>

<?php adminFooter(); ?>
