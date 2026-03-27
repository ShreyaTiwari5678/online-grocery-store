<?php
// Shared header for customer pages
function customerHeader($title, $activePage = '')
{
  $name = $_SESSION['user_name'] ?? 'Guest';
  $initial = strtoupper(substr($name, 0, 1));

  // Pre-compute active classes (function calls can't be inside heredoc)
  $aProducts = $activePage === 'products' ? 'active' : '';
  $aOrders = $activePage === 'orders' ? 'active' : '';
  $aProfile = $activePage === 'profile' ? 'active' : '';
  $aHome = $activePage === 'home' ? 'active' : '';

  $titleEsc = htmlspecialchars($title);
  $nameEsc = htmlspecialchars($name);

  echo <<<HTML










<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{$titleEsc} – Supermart</title>
  <!-- Google Fonts: Outfit -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- Swiper CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="navbar glass">
  <div class="container flex-between">
    <a href="index.php" class="navbar-brand" style="text-decoration:none">
      <span class="logo-icon">⚡</span>
      <span class="logo-text">Super<span>mart</span></span>
    </a>
    <div class="navbar-nav">
      <a href="products.php" class="nav-link {$aProducts}">🛒 Shop</a>
      <a href="orders.php" class="nav-link {$aOrders}">📦 Orders</a>
      <a href="cart.php" class="nav-cart-btn" style="position:relative;display:flex;align-items:center;gap:6px">
        🛒 Cart <span class="cart-count" style="display:none">0</span>
      </a>
      <a href="profile.php" class="nav-link {$aProfile}">
        <span class="nav-avatar">{$initial}</span>
      </a>
      <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
    </div>
  </div>
</nav>
<!-- Mobile Nav -->
<nav class="mobile-nav">
  <a href="index.php" class="{$aHome}"><span class="mn-icon">🏠</span>Home</a>
  <a href="products.php" class="{$aProducts}"><span class="mn-icon">🛒</span>Shop</a>
  <a href="cart.php"><span class="mn-icon">🛍️</span>Cart</a>
  <a href="orders.php" class="{$aOrders}"><span class="mn-icon">📦</span>Orders</a>
  <a href="profile.php" class="{$aProfile}"><span class="mn-icon">👤</span>Profile</a>
</nav>
<script src="../js/main.js"></script>
HTML;
}

function customerFooter()
{
  echo <<<HTML
<footer class="footer"><p>© 2026 <span>Supermart</span> – Get groceries in 10 minutes ⚡</p></footer>
<!-- Swiper JS -->
<script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
</body></html>
HTML;
}
?>
