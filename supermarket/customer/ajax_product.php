<?php
session_start();
if (!isset($_SESSION['user_id'])) exit;
require_once '../config/db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) exit;

$db = getDB();
$stmt = $db->prepare("SELECT p.*, c.name as cat_name FROM products p JOIN categories c ON p.category_id=c.id WHERE p.id=?");
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) exit;

$discount = $p['mrp'] > 0 ? round((1 - $p['price']/$p['mrp'])*100) : 0;
$hasImage = !empty($p['image']) && file_exists('../' . $p['image']);
$emoji = '🛒'; // Fallback
$rating = 4.5;
$reviews = rand(50, 500);
$shelf_life = '7 months';

?>
<div class="modal-overlay" onclick="closeProductModal()" style="position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.6);z-index:9999;display:flex;align-items:flex-end;justify-content:center;backdrop-filter:blur(2px)">
  <div class="modal-content" onclick="event.stopPropagation()" style="background:var(--bg-card);width:100%;max-width:500px;border-radius:24px 24px 0 0;padding:0;overflow:hidden;animation:slideUp 0.3s ease-out;position:relative">
    <button onclick="closeProductModal()" style="position:absolute;top:16px;right:16px;background:rgba(0,0,0,0.5);color:#fff;border:none;width:32px;height:32px;border-radius:50%;font-size:20px;cursor:pointer;z-index:10;display:flex;align-items:center;justify-content:center;line-height:0">&times;</button>
    
    <div class="product-modal-img" style="width:100%;height:320px;background:#fff;display:flex;align-items:center;justify-content:center;border-bottom:1px solid var(--border)">
      <?php if($hasImage): ?>
        <img src="../<?= htmlspecialchars($p['image']) ?>" style="width:100%;height:100%;object-fit:cover">
      <?php else: ?>
        <span style="font-size:80px"><?= $emoji ?></span>
      <?php endif; ?>
    </div>

    <div style="padding:24px;overflow-y:auto;max-height:60vh;text-align:left">
      <!-- Details -->
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px">
        <span style="background:var(--bg-page);padding:4px 8px;border-radius:6px;font-size:12px;font-weight:800;color:var(--primary)">⚡ 10 MINS</span>
        <span style="display:flex;align-items:center;gap:4px;font-size:13px;color:#fbc02d;font-weight:700">★ <?= $rating ?> <span style="color:var(--text-lite);font-weight:normal">(<?= $reviews ?> ratings)</span></span>
      </div>

      <h2 style="font-size:20px;font-weight:700;margin-bottom:8px;color:var(--text-dark)"><?= htmlspecialchars($p['name']) ?></h2>
      <p style="font-size:14px;color:var(--text-lite);margin-bottom:16px"><?= htmlspecialchars($p['unit']) ?></p>

      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px">
        <div>
          <strong style="font-size:22px;font-weight:800;color:var(--text-dark)">₹<?= number_format($p['price'], 2) ?></strong>
          <?php if($discount > 0): ?>
            <span style="font-size:14px;color:var(--text-lite);text-decoration:line-through;margin-left:8px">MRP ₹<?= number_format($p['mrp'],2) ?></span>
            <span style="font-size:12px;background:#e8f5e9;color:#0c831f;padding:2px 6px;border-radius:4px;margin-left:8px;font-weight:700;display:inline-block"><?= $discount ?>% OFF</span>
          <?php endif; ?>
          <div style="font-size:11px;color:var(--text-lite);margin-top:2px">Inclusive of all taxes</div>
        </div>
        
        <div>
           <?php if($p['stock'] > 0): ?>
            <button id="modal-add-<?= $p['id'] ?>" class="btn btn-primary" style="padding:12px 24px;font-size:16px;font-weight:700" onclick="Cart.add(<?= $p['id'] ?>, '<?= addslashes($p['name']) ?>', <?= $p['price'] ?>, '<?= addslashes($p['unit']) ?>', '<?= $hasImage ? '../' . addslashes($p['image']) : $emoji ?>'); Cart.updateProductUI(<?= $p['id'] ?>, Cart.get()[<?= $p['id'] ?>] ? Cart.get()[<?= $p['id'] ?>].qty : 0); closeProductModal();">Add to Cart</button>
           <?php else: ?>
            <button class="btn btn-outline" disabled style="padding:12px 24px;font-size:16px">Out of Stock</button>
           <?php endif; ?>
        </div>
      </div>

      <h4 style="font-size:16px;font-weight:700;margin-bottom:12px;color:var(--text-dark)">Key Features</h4>
      <div style="font-size:14px;color:var(--text-lite);line-height:1.6;margin-bottom:24px">
        <?= nl2br(htmlspecialchars($p['description'])) ?: 'Premium quality product delivered instantly to your door by Supermart.' ?>
      </div>

      <h4 style="font-size:16px;font-weight:700;margin-bottom:12px;color:var(--text-dark)">Product Information</h4>
      <table style="width:100%;font-size:14px;border-collapse:collapse;color:var(--text-dark)">
        <tr><td style="padding:12px 0;border-bottom:1px solid var(--border);color:var(--text-lite);width:40%">Category</td><td style="padding:12px 0;border-bottom:1px solid var(--border);font-weight:600"><?= htmlspecialchars($p['cat_name']) ?></td></tr>
        <tr><td style="padding:12px 0;border-bottom:1px solid var(--border);color:var(--text-lite)">Shelf Life</td><td style="padding:12px 0;border-bottom:1px solid var(--border);font-weight:600"><?= $shelf_life ?></td></tr>
        <tr><td style="padding:12px 0;border-bottom:1px solid var(--border);color:var(--text-lite)">Seller</td><td style="padding:12px 0;border-bottom:1px solid var(--border);font-weight:600">Supermart Pvt Ltd</td></tr>
      </table>
    </div>
  </div>
</div>
<style>
@keyframes slideUp { from { transform: translateY(100%); } to { transform: translateY(0); } }
</style>
