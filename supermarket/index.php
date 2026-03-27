<?php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: customer/index.php'); exit; }
if (isset($_SESSION['admin_id'])) { header('Location: admin/index.php'); exit; }
if (isset($_SESSION['delivery_id'])) { header('Location: delivery/index.php'); exit; }

require_once 'config/db.php';
$db = getDB();
$heroSliders = $db->query("SELECT * FROM slider_ads WHERE is_active=1 ORDER BY sort_order ASC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Supermart – 10-Minute Grocery Delivery</title>
  <meta name="description" content="Get groceries delivered in 10 minutes. Fresh vegetables, dairy, snacks, beverages and more.">
  <!-- Google Fonts: Outfit -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <!-- Swiper CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<!-- NAVBAR -->
<nav class="navbar">
  <div class="container flex-between">
    <div class="navbar-brand">
      <span class="logo-icon">⚡</span>
      <span class="logo-text">Super<span>mart</span></span>
    </div>
    <div class="navbar-nav">
      <a href="login.php" class="nav-link">Login</a>
      <a href="register.php" class="btn btn-primary btn-sm">Sign Up Free</a>
    </div>
  </div>
</nav>

<!-- HERO SLIDER -->
<div class="swiper hero-swiper" style="height:80vh; min-height:600px; width:100%;">
  <div class="swiper-wrapper">
    <?php if(empty($heroSliders)): ?>
    <div class="swiper-slide" style="position:relative;display:flex;align-items:center;justify-content:center;">
      <div style="position:absolute;top:0;left:0;right:0;bottom:0;background:url('https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1920&h=1080') center/cover;z-index:-2"></div>
      <div style="position:absolute;top:0;left:0;right:0;bottom:0;background:linear-gradient(90deg, rgba(15,15,19,0.95) 0%, rgba(15,15,19,0.5) 100%);z-index:-1"></div>
      <div class="container" style="position:relative;z-index:1;width:100%">
        <div style="max-width:600px">
          <div class="hero-badge" style="display:inline-block;padding:8px 16px;background:var(--primary-light);color:var(--primary);border-radius:100px;font-weight:700;margin-bottom:20px;">⚡ Delivered in 10 minutes</div>
          <h1 style="font-size:56px;font-weight:900;line-height:1.1;margin-bottom:24px;color:#fff">Groceries, <span style="color:var(--primary)">Delivered</span> at Lightning Speed!</h1>
          <p style="font-size:20px;color:rgba(255,255,255,0.7);margin-bottom:40px;line-height:1.6">Fresh vegetables, dairy, snacks, ice cream and 5000+ products delivered to your doorstep.</p>
          <div style="display:flex;gap:16px">
            <a href="register.php" class="btn btn-primary btn-lg" style="padding:16px 40px;font-size:18px;border-radius:100px;font-weight:800;box-shadow:0 8px 32px rgba(0,200,83,0.4)">🛒 Order Now</a>
            <a href="login.php" class="btn btn-outline btn-lg" style="padding:16px 40px;font-size:18px;border-radius:100px;border-color:rgba(255,255,255,0.2);color:#fff">Sign In</a>
          </div>
        </div>
      </div>
    </div>
    <?php else: ?>
    <?php foreach($heroSliders as $slide): 
      $bg = str_starts_with($slide['image_path'], 'http') ? $slide['image_path'] : $slide['image_path'];
    ?>
    <div class="swiper-slide" style="position:relative;display:flex;align-items:center;justify-content:center;">
      <div style="position:absolute;top:0;left:0;right:0;bottom:0;background:url('<?= htmlspecialchars($bg) ?>') center/cover;z-index:-2"></div>
      <div style="position:absolute;top:0;left:0;right:0;bottom:0;background:linear-gradient(90deg, rgba(15,23,42,0.95) 0%, rgba(15,23,42,0.5) 100%);z-index:-1"></div>
      <div class="container" style="position:relative;z-index:1;width:100%">
        <div style="max-width:600px">
          <div class="hero-badge" style="display:inline-block;padding:8px 16px;background:var(--primary-light);color:var(--primary);border-radius:100px;font-weight:700;margin-bottom:20px;">⚡ Delivered in 10 minutes</div>
          <h1 style="font-size:56px;font-weight:900;line-height:1.1;margin-bottom:24px;color:#fff"><?= htmlspecialchars($slide['heading']) ?></h1>
          <?php if(!empty($slide['subheading'])): ?>
          <p style="font-size:20px;color:rgba(255,255,255,0.7);margin-bottom:40px;line-height:1.6"><?= htmlspecialchars($slide['subheading']) ?></p>
          <?php endif; ?>
          <div style="display:flex;gap:16px">
            <a href="register.php" class="btn btn-primary btn-lg" style="padding:16px 40px;font-size:18px;border-radius:100px;font-weight:800;box-shadow:0 8px 32px rgba(0,200,83,0.4)">🛒 Order Now</a>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <div class="swiper-pagination"></div>
</div>

<!-- FEATURES -->
<section class="features-section">
  <div class="container">
    <h2 class="text-center" style="font-size:28px;font-weight:800;margin-bottom:40px">Why Choose <span style="color:var(--primary)">Supermart?</span></h2>
    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-icon">⚡</div>
        <h4>10-Minute Delivery</h4>
        <p>Ultra-fast delivery right to your doorstep, every time.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">🥬</div>
        <h4>Fresh Products</h4>
        <p>100% fresh, quality-checked fruits, vegetables, and dairy.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">💳</div>
        <h4>Easy Payments</h4>
        <p>Pay via COD, UPI, or Card – all secure and simple.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">📦</div>
        <h4>Order Tracking</h4>
        <p>Real-time status updates from order placed to delivered.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">🏷️</div>
        <h4>Best Offers</h4>
        <p>Daily deals and discount codes to save more on every order.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">🛒</div>
        <h4>5000+ Products</h4>
        <p>Huge catalogue across categories – all under one roof.</p>
      </div>
    </div>
  </div>
</section>

<!-- CATEGORIES PREVIEW -->
<section style="padding:48px 0;background:var(--bg-page)">
  <div class="container">
    <h2 class="text-center" style="font-size:24px;font-weight:800;margin-bottom:32px">Shop by Category</h2>
    <div class="features-grid">
      <?php
      $cats = [
        ['icon'=>'🥦','name'=>'Fruits & Vegetables'],
        ['icon'=>'🥛','name'=>'Dairy & Eggs'],
        ['icon'=>'🍟','name'=>'Snacks'],
        ['icon'=>'🧃','name'=>'Beverages'],
        ['icon'=>'🍦','name'=>'Ice Cream'],
        ['icon'=>'🍞','name'=>'Bakery'],
        ['icon'=>'🧴','name'=>'Personal Care'],
        ['icon'=>'🧹','name'=>'Cleaning'],
      ];
      foreach($cats as $c): ?>
      <a href="register.php" class="feature-card" style="text-decoration:none;cursor:pointer">
        <div class="feature-icon"><?= $c['icon'] ?></div>
        <h4><?= $c['name'] ?></h4>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA -->
<section style="background:linear-gradient(135deg,#0d2a14,#0f1a2e);color:#fff;padding:60px 0;text-align:center;border-top:1px solid var(--border)">
  <div class="container">
    <h2 style="font-size:32px;font-weight:800;margin-bottom:12px">Ready to order in 10 minutes?</h2>
    <p style="font-size:16px;opacity:0.9;margin-bottom:28px">Join thousands of happy customers getting groceries lightning-fast.</p>
    <div class="flex-center gap-2">
      <a href="register.php" class="btn btn-accent btn-lg">Create Free Account</a>
      <a href="login.php" class="btn btn-lg" style="background:rgba(255,255,255,0.15);color:#fff;border:2px solid rgba(255,255,255,0.4)">Already a member? Login</a>
    </div>
  </div>
</section>

<footer class="footer">
  <p>© 2026 <span>Supermart</span> – Built with PHP & MySQL &nbsp;|&nbsp;
    <a href="login.php?role=admin" style="color:var(--accent)">Admin</a> &nbsp;|&nbsp;
    <a href="login.php?role=delivery" style="color:var(--accent)">Delivery Partner</a>
  </p>
</footer>
<!-- Swiper JS -->
<script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
<script>
  document.addEventListener("DOMContentLoaded", function() {
    if(typeof Swiper !== 'undefined') {
      new Swiper('.hero-swiper', {
        loop: true,
        autoplay: { delay: 4500, disableOnInteraction: false },
        pagination: { el: '.swiper-pagination', clickable: true },
        effect: 'fade',
        fadeEffect: { crossFade: true }
      });
    }
    
    // Glassmorphism on scroll
    window.addEventListener('scroll', () => {
      const nav = document.querySelector('.navbar');
      if(window.scrollY > 50) nav.classList.add('glass');
      else nav.classList.remove('glass');
    });
  });
</script>
</body>
</html>
