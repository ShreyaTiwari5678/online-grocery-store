<?php
// Shared Admin Header/Sidebar
function adminHeader($title, $activePage = '') {
    $name    = $_SESSION['admin_name'] ?? 'Admin';
    $initial = strtoupper(substr($name, 0, 1));

    // Pre-compute active classes (function calls can't be inside heredoc)
    $aDashboard  = $activePage === 'dashboard'  ? 'active' : '';
    $aCategories = $activePage === 'categories' ? 'active' : '';
    $aProducts   = $activePage === 'products'   ? 'active' : '';
    $aSliders    = $activePage === 'sliders'    ? 'active' : '';
    $aStock      = $activePage === 'stock'      ? 'active' : '';
    $aReviews    = $activePage === 'reviews'    ? 'active' : '';
    $aOrders     = $activePage === 'orders'     ? 'active' : '';
    $aPayments   = $activePage === 'payments'   ? 'active' : '';
    $aDelivery   = $activePage === 'delivery'   ? 'active' : '';
    $aSettings   = $activePage === 'settings'   ? 'active' : '';

    $titleEsc = htmlspecialchars($title);
    $nameEsc  = htmlspecialchars($name);

    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{$titleEsc} – Admin | Supermart</title>
  <link rel="stylesheet" href="../css/style.css">
  <style>
    .sidebar { background: #0d0d14 !important; border-right: 1px solid #1e1e2a !important; }
    .sidebar-link { color: #6a6a80; }
    .sidebar-link:hover, .sidebar-link.active { background: rgba(0,200,83,0.12); color: #00c853; }
    .sidebar-label { color: #333; }
    .admin-nav-brand .logo-text span { color: #f7c948; }
  </style>
</head>
<body>
<div class="dashboard-layout">
<!-- SIDEBAR -->
<aside class="sidebar">
  <div style="padding:20px 16px;border-bottom:1px solid rgba(255,255,255,0.08);margin-bottom:12px">
    <div class="navbar-brand admin-nav-brand" style="justify-content:center">
      <span class="logo-icon">⚡</span>
      <span class="logo-text" style="color:#fff">Super<span>mart</span></span>
    </div>
    <div style="text-align:center;margin-top:8px;font-size:12px;color:#666">Admin Panel</div>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-label">Dashboard</div>
    <a href="index.php" class="sidebar-link {$aDashboard}">
      <span class="icon">📊</span> Overview
    </a>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-label">Catalogue</div>
    <a href="categories.php" class="sidebar-link {$aCategories}">
      <span class="icon">📂</span> Categories
    </a>
    <a href="products.php" class="sidebar-link {$aProducts}">
      <span class="icon">🛒</span> Products
    </a>
    <a href="sliders.php" class="sidebar-link {$aSliders}">
      <span class="icon">🖼️</span> Sliders
    </a>
    <a href="stock.php" class="sidebar-link {$aStock}">
      <span class="icon">📦</span> Stock
    </a>
    <a href="reviews.php" class="sidebar-link {$aReviews}">
      <span class="icon">⭐</span> Reviews
    </a>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-label">Operations</div>
    <a href="orders.php" class="sidebar-link {$aOrders}">
      <span class="icon">🗒️</span> Orders
    </a>
    <a href="payments.php" class="sidebar-link {$aPayments}">
      <span class="icon">💳</span> Payments
    </a>
    <a href="delivery.php" class="sidebar-link {$aDelivery}">
      <span class="icon">🚴</span> Manage Delivery
    </a>
    <a href="delivery.php" class="sidebar-link">
      <span class="icon">➕</span> Add Delivery Partner
    </a>
    <a href="settings.php" class="sidebar-link {$aSettings}">
      <span class="icon">⚙️</span> Settings
    </a>
  </div>

  <div class="sidebar-section" style="margin-top:auto;padding-top:20px">
    <div style="display:flex;align-items:center;gap:10px;padding:12px;background:rgba(255,255,255,0.05);border-radius:10px;margin-bottom:10px">
      <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff">{$initial}</div>
      <div>
        <div style="color:#fff;font-size:13px;font-weight:600">{$nameEsc}</div>
        <div style="color:#666;font-size:11px">Administrator</div>
      </div>
    </div>
    <a href="../logout.php" class="sidebar-link" style="color:#e57373">
      <span class="icon">🚪</span> Logout
    </a>
  </div>
</aside>

<!-- MAIN -->
<main class="main-content">
HTML;
}

function adminFooter() {
    echo '</main></div><footer class="footer"><p>© 2026 <span>Supermart</span> Admin Panel</p></footer></body></html>';
}
?>
