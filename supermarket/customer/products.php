<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();
$catFilter = (int)($_GET['cat'] ?? 0);
$search    = trim($_GET['q'] ?? '');

// Categories
$cats = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Products
$sql = "SELECT p.*, c.name as cat_name, c.show_veg_tag, (SELECT COUNT(*) FROM product_variants v WHERE v.product_id=p.id) as variant_count FROM products p JOIN categories c ON p.category_id=c.id WHERE 1=1";
$params = [];
if ($catFilter) { $sql .= " AND p.category_id=?"; $params[] = $catFilter; }
if ($search)    { $sql .= " AND p.name LIKE ?"; $params[] = "%$search%"; }
$sql .= " ORDER BY p.name";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Promo Sliders
$promoSliders = $db->query("SELECT * FROM slider_ads WHERE is_active=1 ORDER BY sort_order ASC LIMIT 10")->fetchAll();

$catIcons = ['🥦','🥛','🍟','🧃','🍦','🍞','🧴','🧹'];

customerHeader('Shop', 'products');
?>
<main style="padding-bottom:32px">
<div class="container" style="padding-top:24px">

  <div class="page-header-row">
    <div class="page-header">
      <h1>🛒 Shop Groceries</h1>
      <p><?= count($products) ?> products found</p>
    </div>
  </div>

  <!-- Special Offers Slider -->
  <div class="swiper promo-swiper slider-container">
    <div class="swiper-wrapper">
      <?php if(empty($promoSliders)): ?>
      <div class="swiper-slide promo-slide">
        <img src="https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1200&h=400" alt="Fresh Veg" class="promo-img">
        <div class="promo-content">
          <h2 style="color:#fff;font-size:32px;font-weight:800;margin-bottom:8px">Farm Fresh Veggies 🥦</h2>
          <p style="color:rgba(255,255,255,0.8);font-weight:500;font-size:18px">Get 20% OFF on organic vegetables today!</p>
        </div>
      </div>
      <?php else: ?>
      <?php foreach($promoSliders as $slide):
        $bg = str_starts_with($slide['image_path'], 'http') ? $slide['image_path'] : '../' . $slide['image_path'];
      ?>
      <div class="swiper-slide promo-slide">
        <img src="<?= htmlspecialchars($bg) ?>" alt="Promo" class="promo-img">
        <div class="promo-content">
          <h2 style="color:#fff;font-size:32px;font-weight:800;margin-bottom:8px"><?= htmlspecialchars($slide['heading']) ?></h2>
          <?php if(!empty($slide['subheading'])): ?>
          <p style="color:rgba(255,255,255,0.8);font-weight:500;font-size:18px"><?= htmlspecialchars($slide['subheading']) ?></p>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <div class="swiper-pagination"></div>
  </div>
  <script>
    document.addEventListener("DOMContentLoaded", function() {
      if(typeof Swiper !== 'undefined') {
        new Swiper('.promo-swiper', {
          loop: true, autoplay: { delay: 4000, disableOnInteraction: false },
          pagination: { el: '.swiper-pagination', clickable: true },
          spaceBetween: 20
        });
      }
    });
  </script>

  <!-- Search -->
  <form method="GET" action="products.php" class="search-bar">
    <?php if($catFilter): ?><input type="hidden" name="cat" value="<?= $catFilter ?>"><?php endif; ?>
    <input type="text" name="q" id="search-input" value="<?= htmlspecialchars($search) ?>" placeholder="Search for vegetables, snacks, dairy...">
    <button type="submit">🔍 Search</button>
    <?php if($search || $catFilter): ?>
      <a href="products.php" class="btn btn-outline">Clear</a>
    <?php endif; ?>
  </form>

  <!-- Category Pills -->
  <div class="category-pills">
    <a href="products.php" class="cat-pill <?= !$catFilter ? 'active' : '' ?>">
      <span class="icon">🏪</span> All
    </a>
    <?php foreach($cats as $c): ?>
    <a href="products.php?cat=<?= $c['id'] ?>" class="cat-pill <?= $catFilter==$c['id'] ? 'active' : '' ?>">
      <span class="icon"><?= $c['icon'] ?></span> <?= htmlspecialchars($c['name']) ?>
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Products Grid -->
  <?php if (empty($products)): ?>
    <div class="card-body text-center" style="padding:60px">
      <div style="font-size:64px;margin-bottom:12px">🔍</div>
      <h3>No products found</h3>
      <p class="text-muted mt-1">Try a different search or category.</p>
      <a href="products.php" class="btn btn-primary mt-2">Browse All</a>
    </div>
  <?php else: ?>
  <div class="product-grid" id="product-grid">
    <?php foreach($products as $p):
      $discount  = ($p['mrp'] > 0 && $p['mrp'] > $p['price']) ? round((1 - $p['price']/$p['mrp'])*100) : 0;
      $emoji     = $catIcons[($p['id'] % count($catIcons))];
      $hasImage  = !empty($p['image']) && file_exists('../' . $p['image']);
    ?>
    <div class="product-card" data-name="<?= htmlspecialchars(strtolower($p['name'])) ?>" onclick="window.location.href='product_details.php?id=<?= $p['id'] ?>'" style="cursor:pointer">
      <?php if($p['stock'] <= 0): ?>
        <span class="out-of-stock-badge">Out of Stock</span>
      <?php elseif($p['stock'] <= 5): ?>
        <span class="out-of-stock-badge" style="background:rgba(255,152,0,0.9)">Only <?= $p['stock'] ?> left!</span>
      <?php endif; ?>
      <div style="display:block;text-decoration:none;color:inherit">
      <?php if($hasImage): ?>
      <div class="product-img" style="padding:0;overflow:hidden">
        <img src="../<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" style="width:100%;height:100%;object-fit:cover">
      </div>
      <?php else: ?>
      <div class="product-img"><?= $emoji ?></div>
      <?php endif; ?>
      </div>
      <div class="product-info">
        <div style="display:block;text-decoration:none;color:inherit">
          <div class="product-name" style="margin-bottom:4px"><?= htmlspecialchars($p['name']) ?></div>
        </div>
        <div style="margin-bottom:6px">
        <?php
          if (!isset($p['show_veg_tag']) || $p['show_veg_tag']) {
              $vtype = $p['veg_type'] ?? 'veg';
              if ($vtype == 'veg') echo '<span class="badge" style="color:#2e7d32;background:#e8f5e9;border:1px solid #14591D;padding:0 4px;font-size:9px">🟢 Veg</span>';
              elseif ($vtype == 'non_veg') echo '<span class="badge" style="color:#c62828;background:#ffebee;border:1px solid #941B1B;padding:0 4px;font-size:9px">🔴 Non-Veg</span>';
              elseif ($vtype == 'egg') echo '<span class="badge" style="color:#f57f17;background:#fff8e1;border:1px solid #B55F13;padding:0 4px;font-size:9px">🟡 Egg</span>';
          }
        ?>
        </div>
        <div class="product-unit"><?= htmlspecialchars($p['unit']) ?></div>
        <div class="price-row">
          <span class="price">₹<?= number_format($p['price'],2) ?></span>
          <?php if($discount > 0): ?>
            <span class="mrp">₹<?= number_format($p['mrp'],2) ?></span>
            <span class="discount"><?= $discount ?>% OFF</span>
          <?php endif; ?>
        </div>
        
        <?php if($p['variant_count'] > 0): ?>
          <button class="add-btn" onclick="event.stopPropagation(); window.location.href='product_details.php?id=<?= $p['id'] ?>'" style="background:var(--primary-light);color:var(--primary);border:1px solid var(--primary)">Options</button>
        <?php elseif($p['stock'] > 0): ?>
        <?php 
          $uType = $p['pricing_unit_type'] ?? 'per_piece'; 
          $isDcm = in_array($uType, ['per_kg', 'per_gram', 'per_liter']);
          $step = $isDcm ? '0.25' : '1';
        ?>
        <button class="add-btn" id="add-<?= $p['id'] ?>"
          onclick="event.stopPropagation(); Cart.add(<?= $p['id'] ?>, '<?= addslashes($p['name']) ?>', <?= $p['price'] ?>, '<?= addslashes($p['unit']) ?>', '<?= $hasImage ? '../' . addslashes($p['image']) : $emoji ?>', null, '<?= $uType ?>')">
          + Add
        </button>
        <div class="qty-control" id="qty-ctrl-<?= $p['id'] ?>" style="display:none" onclick="event.stopPropagation();">
          <button class="qty-btn minus" onclick="event.stopPropagation(); Cart.remove(<?= $p['id'] ?>)">−</button>
          <input type="number" id="qty-<?= $p['id'] ?>" class="qty-display" style="width:36px;text-align:center;border:none;background:transparent;outline:none;font-weight:700;padding:0" step="<?= $step ?>" min="<?= $step ?>" onchange="Cart.setQty(<?= $p['id'] ?>, this.value)">
          <button class="qty-btn plus" onclick="event.stopPropagation(); Cart.add(<?= $p['id'] ?>, '<?= addslashes($p['name']) ?>', <?= $p['price'] ?>, '<?= addslashes($p['unit']) ?>', '<?= $hasImage ? '../' . addslashes($p['image']) : $emoji ?>', null, '<?= $uType ?>')">+</button>
        </div>
        <?php else: ?>
        <button class="add-btn" disabled style="background:#ccc;cursor:not-allowed">Out of Stock</button>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

</div>
</main>
<?php customerFooter(); ?>
