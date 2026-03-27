<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();
$userId = $_SESSION['user_id'];
$productId = (int)($_GET['id'] ?? 0);

if (!$productId) { header('Location: products.php'); exit; }

// Fetch product
$stmt = $db->prepare("SELECT p.*, c.name as cat_name, c.show_veg_tag FROM products p JOIN categories c ON p.category_id=c.id WHERE p.id=?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) { header('Location: products.php'); exit; }

// Handle Review Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rating'])) {
    $rating = (int)$_POST['rating'];
    $review = trim($_POST['review'] ?? '');
    if ($rating >= 1 && $rating <= 5) {
        $db->prepare("INSERT INTO reviews (product_id, user_id, rating, review) VALUES (?, ?, ?, ?)")
           ->execute([$productId, $userId, $rating, $review]);
        header("Location: product_details.php?id=$productId&msg=reviewed");
        exit;
    }
}

// Fetch Reviews
$reviewsStmt = $db->prepare("SELECT r.*, u.name as user_name FROM reviews r JOIN users u ON r.user_id=u.id WHERE r.product_id=? ORDER BY r.created_at DESC");
$reviewsStmt->execute([$productId]);
$reviews = $reviewsStmt->fetchAll();

$avgRating = 0;
if (count($reviews) > 0) {
    $sum = 0;
    foreach ($reviews as $r) { $sum += $r['rating']; }
    $avgRating = round($sum / count($reviews), 1);
}

customerHeader($product['name'], 'products');

$hasImage = !empty($product['image']) && file_exists('../' . $product['image']);
$emoji = '🛒'; // Fallback
if (!isset($product['show_veg_tag']) || $product['show_veg_tag']) {
    $vt = $product['veg_type'] ?? 'veg';
    if ($vt === 'veg') $vegIcon = '<span style="color:green;border:1px solid green;padding:2px 6px;font-size:12px;border-radius:4px;font-weight:bold;background:#e8f5e9">🟢 Veg</span>';
    elseif ($vt === 'non_veg') $vegIcon = '<span style="color:red;border:1px solid red;padding:2px 6px;font-size:12px;border-radius:4px;font-weight:bold;background:#ffebee">🔴 Non-Veg</span>';
    elseif ($vt === 'egg') $vegIcon = '<span style="color:orange;border:1px solid orange;padding:2px 6px;font-size:12px;border-radius:4px;font-weight:bold;background:#fff8e1">🟡 Contains Egg</span>';
    else $vegIcon = '<span style="color:green;border:1px solid green;padding:2px 6px;font-size:12px;border-radius:4px;font-weight:bold;background:#e8f5e9">🟢 Veg</span>';
} else {
    $vegIcon = '';
}

$discount = ($product['mrp'] > 0 && $product['mrp'] > $product['price']) ? round((1 - $product['price']/$product['mrp'])*100) : 0;
?>
<main style="padding-bottom:40px">
<div class="container" style="padding-top:24px">
  
  <?php if(isset($_GET['msg']) && $_GET['msg']==='reviewed'): ?>
  <div class="alert alert-success mt-2 mb-2">✅ Thank you for your review!</div>
  <?php endif; ?>

  <div style="background:var(--bg-card);border-radius:16px;box-shadow:0 4px 15px rgba(0,0,0,0.05);padding:24px;margin-bottom:24px;display:flex;gap:32px;flex-wrap:wrap;border:1px solid var(--border)">
    
    <!-- Image -->
    <div style="flex:1;min-width:300px;background:var(--bg-page);border-radius:12px;display:flex;align-items:center;justify-content:center;overflow:hidden;border:1px solid var(--border)">
      <?php if($hasImage): ?>
        <img src="../<?= htmlspecialchars($product['image']) ?>" style="width:100%;max-height:450px;object-fit:contain" alt="Product">
      <?php else: ?>
        <div style="font-size:100px;padding:60px"><?= $emoji ?></div>
      <?php endif; ?>
    </div>

    <!-- Product Details -->
    <div style="flex:2;min-width:300px">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px">
        <span class="badge" style="background:var(--primary-light);color:var(--primary);font-size:13px;padding:4px 8px"><?= htmlspecialchars($product['cat_name']) ?></span>
        <?= $vegIcon ?>
      </div>
      <h1 style="font-size:32px;font-weight:800;margin-bottom:12px;color:var(--text-dark)"><?= htmlspecialchars($product['name']) ?></h1>
      
      <!-- Rating Summary -->
      <a href="#reviews" style="text-decoration:none">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:20px;background:var(--bg-page);display:inline-flex;padding:6px 14px;border-radius:30px;border:1px solid var(--border)">
        <div style="color:#ffc107;font-size:18px">
          <?= str_repeat('★', round($avgRating)) ?><?= str_repeat('☆', 5 - round($avgRating)) ?>
        </div>
        <span style="font-weight:bold;color:var(--text-dark)"><?= $avgRating ?></span>
        <span style="color:var(--text-lite);font-size:14px">(<?= count($reviews) ?> reviews)</span>
      </div>
      </a>

      <p style="color:var(--text-lite);line-height:1.6;margin-bottom:24px;font-size:16px"><?= nl2br(htmlspecialchars($product['description'])) ?></p>

      <div style="display:flex;align-items:flex-end;gap:16px;margin-bottom:30px">
        <div>
          <span style="font-size:36px;font-weight:800;color:var(--text-dark)">₹<?= number_format($product['price'], 2) ?></span>
          <?php
            $unitTypeRaw = $product['pricing_unit_type'] ?? '';
            if (strpos($unitTypeRaw, 'gram') !== false)       $unitDisplay = '/ gram';
            elseif (strpos($unitTypeRaw, 'kg') !== false)     $unitDisplay = '/ kg';
            elseif (strpos($unitTypeRaw, 'liter') !== false)  $unitDisplay = '/ liter';
            else                                              $unitDisplay = '/ piece';
          ?>
          <span style="font-size:18px;color:var(--text-lite)"><?= $unitDisplay ?></span>
        </div>
        <?php if($discount > 0): ?>
          <div style="text-decoration:line-through;color:var(--text-lite);font-size:20px;margin-bottom:6px">₹<?= number_format($product['mrp'], 2) ?></div>
          <div style="background:#e8f5e9;color:#2e7d32;padding:6px 10px;border-radius:6px;font-weight:bold;margin-bottom:4px;font-size:14px"><?= $discount ?>% OFF</div>
        <?php endif; ?>
      </div>

      <!-- Add to Cart -->
      <!-- Add to Cart -->
      <?php
      $variants = $db->query("SELECT * FROM product_variants WHERE product_id=" . (int)$product['id'] . " ORDER BY price ASC")->fetchAll();
      $hasVariants = count($variants) > 0;
      
      // Calculate total stock if variants exist, else use base stock
      $totalStock = $hasVariants ? array_sum(array_column($variants, 'stock')) : $product['stock'];
      
      if($totalStock > 0):
        if($hasVariants):
      ?>
      <!-- VARIANT SELECTOR -->
      <div style="margin-bottom:36px" id="variant-section">
        <div style="margin-bottom:12px"><strong style="font-size:16px;color:var(--text-dark)">Select Size / Variant:</strong></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px">
          <?php foreach($variants as $index => $v): 
            $vJson = htmlspecialchars(json_encode($v), ENT_QUOTES, 'UTF-8');
            $isDisabled = $v['stock'] <= 0;
            $btnStyle = $index === 0 && !$isDisabled ? 'background:var(--primary);color:#000;border-color:var(--primary)' : ($isDisabled ? 'background:#f5f5f5;color:#aaa;border-color:#eee;cursor:not-allowed' : 'background:var(--bg-page);color:var(--text-dark);border-color:var(--border)');
            $activeClass = $index === 0 && !$isDisabled ? 'active-var' : '';
          ?>
          <button class="variant-btn <?= $activeClass ?>" <?= $isDisabled ? 'disabled' : '' ?> data-variant='<?= $vJson ?>' onclick="selectVariant(this)" style="padding:10px 20px;border-radius:12px;border:2px solid transparent;cursor:pointer;text-align:left;transition:all 0.2s;<?= $btnStyle ?>">
            <div style="font-size:14px;font-weight:600;margin-bottom:4px"><?= htmlspecialchars($v['size_name']) ?></div>
            <div style="font-size:18px;font-weight:800">₹<?= number_format($v['price'], 2) ?></div>
            <?php if($v['stock'] <= 5 && $v['stock'] > 0): ?>
            <div style="font-size:10px;color:#d32f2f;margin-top:4px">Only <?= $v['stock'] ?> left</div>
            <?php elseif($isDisabled): ?>
            <div style="font-size:10px;color:#aaa;margin-top:4px">Out of stock</div>
            <?php endif; ?>
          </button>
          <?php endforeach; ?>
        </div>
        
        <!-- Find first in-stock variant for default -->
        <?php 
          $firstInStock = null;
          foreach($variants as $v) { if($v['stock']>0) { $firstInStock = $v; break; } }
          if(!$firstInStock) $firstInStock = $variants[0];
        ?>
        
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
          <div style="display:flex;align-items:center;gap:10px;background:var(--bg-page);padding:10px 18px;border-radius:14px;border:1.5px solid var(--border)">
            <button type="button" onclick="stepQtyVar(-1)" style="width:34px;height:34px;border-radius:8px;border:none;background:var(--primary-light);color:var(--primary);font-size:22px;cursor:pointer;font-weight:700;display:flex;align-items:center;justify-content:center">−</button>
            <input type="number" id="custom-qty" value="1" step="1" min="1" style="width:50px;text-align:center;padding:8px;font-size:18px;font-weight:800;background:transparent;border:none;outline:none;color:var(--text-dark)">
            <span style="font-size:15px;font-weight:600;color:var(--text-mid)">Pkts</span>
            <button type="button" onclick="stepQtyVar(1)" style="width:34px;height:34px;border-radius:8px;border:none;background:var(--primary);color:#000;font-size:22px;cursor:pointer;font-weight:700;display:flex;align-items:center;justify-content:center">+</button>
          </div>
          <button class="btn btn-primary btn-lg" onclick="addVariantToCart()" style="padding:16px 44px;font-size:18px;border-radius:14px;box-shadow:0 8px 20px rgba(0,200,83,0.25);font-weight:800;letter-spacing:0.5px">⚡ Add to Cart</button>
        </div>
        <script>
          let currentVariant = <?= json_encode($firstInStock) ?>;
          function selectVariant(btn) {
              if (btn.hasAttribute('disabled')) return;
              document.querySelectorAll('.variant-btn').forEach(b => {
                b.classList.remove('active-var');
                b.style.background = 'var(--bg-page)'; b.style.color = 'var(--text-dark)'; b.style.borderColor = 'var(--border)';
              });
              btn.classList.add('active-var');
              btn.style.background = 'var(--primary)'; btn.style.color = '#000'; btn.style.borderColor = 'var(--primary)';
              currentVariant = JSON.parse(btn.getAttribute('data-variant'));
          }
          function stepQtyVar(dir) {
              var el = document.getElementById('custom-qty');
              var v = parseInt(el.value) || 1;
              v = Math.max(1, v + dir);
              el.value = v;
          }
          function addVariantToCart() {
              let qty = parseInt(document.getElementById('custom-qty').value) || 1;
              let title = `<?= addslashes($product['name']) ?> (${currentVariant.size_name})`;
              let cartId = `<?= $product['id'] ?>_${currentVariant.id}`;
              Cart.add(cartId, title, currentVariant.price, currentVariant.size_name, '<?= $hasImage ? '../' . addslashes($product['image']) : $emoji ?>', qty, 'per_piece');
          }
        </script>
      </div>
      <?php else: 
        // NON-VARIANT (Base Product logic)
        $uType = $product['pricing_unit_type'] ?? '';
        $isGram  = (strpos($uType, 'gram') !== false && strpos($uType, 'kg') === false);
        $isKg    = (strpos($uType, 'kg') !== false);
        $isLiter = (strpos($uType, 'liter') !== false);
        if ($isGram) { $step = 50; $minVal = 50; $defaultVal = 100; $unitLabel = 'g'; $presets = [100, 250, 500, 1000]; $normType = 'per_gram'; }
        elseif ($isKg) { $step = '0.25'; $minVal = '0.25'; $defaultVal = '0.25'; $unitLabel = 'kg'; $presets = [0.25, 0.5, 1, 2]; $normType = 'per_kg'; }
        elseif ($isLiter) { $step = '0.25'; $minVal = '0.25'; $defaultVal = '0.25'; $unitLabel = 'L'; $presets = [0.25, 0.5, 1, 2]; $normType = 'per_liter'; }
        else { $step = 1; $minVal = 1; $defaultVal = 1; $unitLabel = 'pc'; $presets = [1, 2, 3, 5]; $normType = 'per_piece'; }
      ?>
      <div style="margin-bottom:36px">
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
          <?php foreach($presets as $preset):
            if ($isGram && $preset >= 1000) { $presetLabel = ($preset/1000).'kg'; }
            elseif ($isLiter && $preset < 1) { $presetLabel = ($preset*1000).'ml'; }
            else { $presetLabel = $preset.$unitLabel; }
          ?>
          <button class="preset-btn" onclick="document.getElementById('custom-qty').value='<?= $preset ?>';document.querySelectorAll('.preset-btn').forEach(b=>b.classList.remove('active'));this.classList.add('active')"><?= $presetLabel ?></button>
          <?php endforeach; ?>
        </div>
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
          <div style="display:flex;align-items:center;gap:10px;background:var(--bg-page);padding:10px 18px;border-radius:14px;border:1.5px solid var(--border)">
            <button type="button" onclick="stepQty(-1)" style="width:34px;height:34px;border-radius:8px;border:none;background:var(--primary-light);color:var(--primary);font-size:22px;cursor:pointer;font-weight:700;display:flex;align-items:center;justify-content:center">−</button>
            <input type="number" id="custom-qty" value="<?= $defaultVal ?>" step="<?= $step ?>" min="<?= $minVal ?>" style="width:80px;text-align:center;padding:8px;font-size:18px;font-weight:800;background:transparent;border:none;outline:none;color:var(--text-dark)" oninput="syncPresets()">
            <span style="font-size:15px;font-weight:600;color:var(--text-mid)"><?= $unitLabel ?></span>
            <button type="button" onclick="stepQty(1)" style="width:34px;height:34px;border-radius:8px;border:none;background:var(--primary);color:#000;font-size:22px;cursor:pointer;font-weight:700;display:flex;align-items:center;justify-content:center">+</button>
          </div>
          <button class="btn btn-primary btn-lg" style="padding:16px 44px;font-size:18px;border-radius:14px;box-shadow:0 8px 20px rgba(0,200,83,0.25);font-weight:800;letter-spacing:0.5px;transition:all 0.2s" onclick="Cart.add(<?= $product['id'] ?>, '<?= addslashes($product['name']) ?>', <?= $product['price'] ?>, '<?= addslashes($product['unit']) ?>', '<?= $hasImage ? '../' . addslashes($product['image']) : $emoji ?>', document.getElementById('custom-qty').value, '<?= $normType ?>');">⚡ Add to Cart</button>
        </div>
      </div>
      <script>
        var _qStep = <?= $step ?>, _qMin = <?= $minVal ?>;
        function stepQty(dir) {
          var el = document.getElementById('custom-qty');
          var v = parseFloat(el.value) || _qMin;
          v = Math.max(_qMin, parseFloat((v + dir * _qStep).toFixed(6)));
          el.value = v;
          syncPresets();
        }
        function syncPresets() {
          var v = parseFloat(document.getElementById('custom-qty').value);
          document.querySelectorAll('.preset-btn').forEach(b => {
            b.classList.toggle('active', parseFloat(b.onclick.toString().match(/'([\.\d]+)'/)?.[1]) === v);
          });
        }
      </script>
      <?php endif; /* end hasVariants */ ?>
      <?php else: ?>
        <div style="margin-bottom:36px">
          <button class="btn btn-outline btn-lg" disabled style="background:rgba(255,82,82,0.1);color:var(--danger);border-color:var(--danger);padding:16px 48px;border-radius:14px">😔 Out of Stock</button>
        </div>
      <?php endif; ?>

      <!-- Extra Details -->
      <div style="background:var(--bg-page);padding:24px;border-radius:12px;border:1px solid var(--border)">
        <h3 style="font-size:18px;margin-bottom:16px;border-bottom:1px solid var(--border);padding-bottom:12px;color:var(--text-dark)">Product Information</h3>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;font-size:15px">
          <div><div style="color:var(--text-lite);margin-bottom:4px">MFG Date:</div> <strong style="color:var(--text-dark)"><?= !empty($product['mfg_date']) ? htmlspecialchars($product['mfg_date']) : 'N/A' ?></strong></div>
          <div><div style="color:var(--text-lite);margin-bottom:4px">Expiry Date:</div> <strong style="color:var(--text-dark)"><?= !empty($product['expiry_date']) ? htmlspecialchars($product['expiry_date']) : 'N/A' ?></strong></div>
          <div><div style="color:var(--text-lite);margin-bottom:4px">Shelf Life:</div> <strong style="color:var(--text-dark)"><?= !empty($product['shelf_life']) ? htmlspecialchars($product['shelf_life']) : 'N/A' ?></strong></div>
        </div>
        </div>
      </div>
    </div> <!-- Close Product Details Column -->
  </div> <!-- Close Main Flex Container -->
  
  <!-- Recommended Products -->
      <?php
      $relStmt = $db->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? LIMIT 10");
      $relStmt->execute([$product['category_id'], $product['id']]);
      $related = $relStmt->fetchAll();
      if(count($related) > 0):
      ?>
      <div style="margin-top:48px;">
        <h3 style="font-size:24px;margin-bottom:20px;font-weight:800;color:var(--text-dark)">You may also like</h3>
        <div class="swiper related-swiper" style="padding:10px 0;">
          <div class="swiper-wrapper">
            <?php foreach($related as $rp): ?>
            <div class="swiper-slide related-product-slide" style="height:auto">
              <a href="product_details.php?id=<?= $rp['id'] ?>" style="text-decoration:none; color:inherit; display:block; height:100%;">
                <div class="product-card" style="margin:0; height:100%; display:flex; flex-direction:column; background:var(--bg-page); border:1px solid var(--border); border-radius:16px; padding:16px;">
                  <?php $ri = !empty($rp['image']) ? '../'.htmlspecialchars($rp['image']) : ''; ?>
                  <div class="product-img-wrap" style="height:140px; background:#fff; border-radius:12px; padding:10px; flex-shrink:0;">
                    <?php if($ri): ?><img src="<?= $ri ?>" style="width:100%;height:100%;object-fit:contain;"><?php else: ?><div style="font-size:40px;text-align:center;padding-top:40px">📦</div><?php endif; ?>
                  </div>
                  <h4 style="margin:16px 0 8px; font-size:16px; font-weight:700; color:var(--text-dark); flex-grow:1;"><?= htmlspecialchars($rp['name']) ?></h4>
                  <div style="font-weight:800; color:var(--primary); font-size:18px;">₹<?= number_format($rp['price'], 2) ?></div>
                </div>
              </a>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <script>
          document.addEventListener("DOMContentLoaded", function() {
            if(typeof Swiper !== 'undefined') {
              new Swiper('.related-swiper', {
                slidesPerView: 2, spaceBetween: 15,
                breakpoints: { 640: { slidesPerView: 3, spaceBetween: 20 }, 1024: { slidesPerView: 4, spaceBetween: 20 } }
              });
            }
          });
        </script>
      </div>
      <?php endif; ?>

  <!-- Reviews Section -->
  <div id="reviews" style="background:var(--bg-card);border-radius:16px;box-shadow:0 4px 15px rgba(0,0,0,0.05);padding:32px;border:1px solid var(--border)">
    <h2 style="font-size:26px;font-weight:800;margin-bottom:32px;color:var(--text-dark);display:flex;align-items:center;gap:12px">⭐ Customer Reviews</h2>
    
    <div style="display:flex;gap:48px;flex-wrap:wrap">
      <!-- Write Review Form -->
      <div style="flex:1;min-width:320px">
        <div style="background:var(--bg-page);padding:28px;border-radius:16px;border:1px solid var(--border)">
          <h3 style="font-size:20px;margin-bottom:20px;color:var(--text-dark)">Write a Review</h3>
          <form method="POST">
            <div class="form-group mb-3">
              <label class="form-label" style="font-size:15px;margin-bottom:8px">Rating *</label>
              <select name="rating" class="form-control" style="font-size:16px;padding:12px" required>
                <option value="5">⭐⭐⭐⭐⭐ (5) Excellent</option>
                <option value="4">⭐⭐⭐⭐ (4) Good</option>
                <option value="3">⭐⭐⭐ (3) Average</option>
                <option value="2">⭐⭐ (2) Poor</option>
                <option value="1">⭐ (1) Terrible</option>
              </select>
            </div>
            <div class="form-group mb-3">
              <label class="form-label" style="font-size:15px;margin-bottom:8px">Your Review (optional)</label>
              <textarea name="review" class="form-control" rows="4" style="font-size:15px;padding:12px" placeholder="Share your experience with this product..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block" style="border-radius:8px">Submit Review</button>
          </form>
        </div>
      </div>

      <!-- Review List -->
      <div style="flex:2;min-width:340px">
        <?php if(count($reviews) === 0): ?>
          <div style="text-align:center;padding:40px;background:var(--bg-page);border-radius:16px;border:1px dashed var(--border)">
            <div style="font-size:48px;margin-bottom:16px">✍️</div>
            <h3 style="color:var(--text-dark);margin-bottom:8px">No reviews yet</h3>
            <p class="text-muted">Be the first to review this product!</p>
          </div>
        <?php else: ?>
          <div style="display:flex;flex-direction:column;gap:24px">
            <?php foreach($reviews as $r): ?>
            <div style="background:var(--bg-page);padding:20px;border-radius:12px;border:1px solid var(--border)">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                <strong style="font-size:16px;color:var(--text-dark)"><?= htmlspecialchars($r['user_name']) ?></strong>
                <span style="color:var(--text-lite);font-size:13px;background:rgba(0,0,0,0.05);padding:4px 8px;border-radius:4px"><?= date('M d, Y', strtotime($r['created_at'])) ?></span>
              </div>
              <div style="color:#ffc107;font-size:16px;margin-bottom:12px;letter-spacing:2px">
                <?= str_repeat('★', $r['rating']) ?><?= str_repeat('☆', 5 - $r['rating']) ?>
              </div>
              <?php if(!empty($r['review'])): ?>
              <p style="font-size:15px;color:var(--text-dark);line-height:1.6;margin:0"><?= nl2br(htmlspecialchars($r['review'])) ?></p>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>
</main>
<?php customerFooter(); ?>
