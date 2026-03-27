<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php?role=admin'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();

// Stats
$totalProducts  = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalOrders    = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalRevenue   = $db->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='delivered'")->fetchColumn();
$totalCustomers = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$pendingOrders  = $db->query("SELECT COUNT(*) FROM orders WHERE status='placed'")->fetchColumn();
$lowStock       = $db->query("SELECT COUNT(*) FROM products WHERE stock <= 5")->fetchColumn();
$deliveryCount  = $db->query("SELECT COUNT(*) FROM delivery_partners")->fetchColumn();

// Recent Orders
$recentOrders = $db->query("
    SELECT o.*, u.name as customer_name, u.phone as customer_phone 
    FROM orders o JOIN users u ON o.user_id=u.id 
    ORDER BY o.created_at DESC LIMIT 6
")->fetchAll();

$statusColors = ['placed'=>'badge-blue','accepted'=>'badge-yellow','picked'=>'badge-yellow','out_for_delivery'=>'badge-yellow','delivered'=>'badge-green','rejected'=>'badge-red'];

adminHeader('Dashboard', 'dashboard');
?>

<div class="page-header">
  <h1>📊 Admin Dashboard</h1>
  <p>Welcome back, <?= htmlspecialchars($_SESSION['admin_name']) ?>! Here's your store overview.</p>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon green">🛒</div>
    <div>
      <div class="stat-value"><?= number_format($totalProducts) ?></div>
      <div class="stat-label">Total Products</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue">🗒️</div>
    <div>
      <div class="stat-value"><?= number_format($totalOrders) ?></div>
      <div class="stat-label">Total Orders</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green">💰</div>
    <div>
      <div class="stat-value">₹<?= number_format($totalRevenue,0) ?></div>
      <div class="stat-label">Revenue (Delivered)</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue">👥</div>
    <div>
      <div class="stat-value"><?= number_format($totalCustomers) ?></div>
      <div class="stat-label">Customers</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon yellow">⏳</div>
    <div>
      <div class="stat-value"><?= number_format($pendingOrders) ?></div>
      <div class="stat-label">Pending Orders</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon red">⚠️</div>
    <div>
      <div class="stat-value"><?= number_format($lowStock) ?></div>
      <div class="stat-label">Low Stock Items</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green">🚴</div>
    <div>
      <div class="stat-value"><?= number_format($deliveryCount) ?></div>
      <div class="stat-label">Delivery Partners</div>
    </div>
  </div>
</div>

<!-- Quick Actions -->
<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:28px">
  <a href="products.php?action=add" class="btn btn-primary">+ Add Product</a>
  <a href="categories.php?action=add" class="btn btn-outline">+ Add Category</a>
  <a href="add_delivery.php" class="btn btn-primary" style="background:#2e7d32;border-color:#2e7d32">🚴 + Add Delivery Partner</a>
  <a href="orders.php" class="btn btn-outline">View All Orders</a>
  <a href="stock.php" class="btn <?= $lowStock > 0 ? 'btn-danger' : 'btn-outline' ?>">
    <?= $lowStock > 0 ? "⚠️ $lowStock Low Stock Items" : '📦 View Stock' ?>
  </a>
</div>

<!-- Recent Orders Table -->
<div class="card">
  <div class="card-header">
    <h3>🕐 Recent Orders</h3>
    <a href="orders.php" class="btn btn-outline btn-sm">View All</a>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Order ID</th>
            <th>Customer</th>
            <th>Amount</th>
            <th>Payment</th>
            <th>Status</th>
            <th>Date</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($recentOrders)): ?>
          <tr><td colspan="7" class="text-center text-muted" style="padding:28px">No orders yet.</td></tr>
          <?php else: ?>
          <?php foreach($recentOrders as $o): ?>
          <tr>
            <td><strong style="color:var(--primary)"><?= htmlspecialchars($o['order_code']) ?></strong></td>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($o['customer_name']) ?></div>
              <div style="font-size:12px;color:var(--text-lite)"><?= htmlspecialchars($o['customer_phone']) ?></div>
            </td>
            <td><strong>₹<?= number_format($o['total_amount'],2) ?></strong></td>
            <td><span class="badge badge-grey" style="text-transform:uppercase"><?= $o['payment_method'] ?></span></td>
            <td><span class="badge <?= $statusColors[$o['status']] ?? 'badge-grey' ?>"><?= ucwords(str_replace('_',' ',$o['status'])) ?></span></td>
            <td style="font-size:13px;color:var(--text-lite)"><?= date('d M, h:i A', strtotime($o['created_at'])) ?></td>
            <td><a href="orders.php?manage=<?= $o['id'] ?>" class="btn btn-outline btn-sm">Manage</a></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php adminFooter(); ?>
