<?php
// Shared Delivery Partner Header
function deliveryHeader($title, $activePage = '') {
    $name    = $_SESSION['delivery_name'] ?? 'Partner';
    $initial = strtoupper(substr($name, 0, 1));

    // Pre-compute active classes
    $aDashboard = $activePage === 'dashboard' ? 'active' : '';

    $titleEsc = htmlspecialchars($title);
    $nameEsc  = htmlspecialchars($name);

    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{$titleEsc} – Delivery | Supermart</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="navbar">
  <div class="container flex-between">
    <div class="navbar-brand">
      <span class="logo-icon">⚡</span>
      <span class="logo-text">Super<span>mart</span></span>
      <span style="font-size:12px;color:var(--text-lite);margin-left:8px;font-weight:500">Delivery</span>
    </div>
    <div class="navbar-nav">
      <a href="index.php" class="nav-link {$aDashboard}">🏠 Dashboard</a>
      <div class="nav-user">
        <div class="nav-avatar">{$initial}</div>
        <span style="font-size:14px;font-weight:600">{$nameEsc}</span>
      </div>
      <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
    </div>
  </div>
</nav>
<script src="../js/main.js"></script>
HTML;
}

function deliveryFooter() {
    echo '<footer class="footer"><p>© 2026 <span>Supermart</span> – Delivery Partner Portal</p></footer></body></html>';
}
?>
