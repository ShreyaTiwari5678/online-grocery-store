<?php
session_start();
if (!isset($_SESSION['delivery_id'])) { header('Location: ../login.php?role=delivery'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();
$dpId = $_SESSION['delivery_id'];

// Stats
$assigned  = $db->prepare("SELECT COUNT(*) FROM orders WHERE delivery_partner_id=?"); $assigned->execute([$dpId]); $assigned = $assigned->fetchColumn();
$delivered = $db->prepare("SELECT COUNT(*) FROM orders WHERE delivery_partner_id=? AND status='delivered'"); $delivered->execute([$dpId]); $delivered = $delivered->fetchColumn();
$active    = $db->prepare("SELECT COUNT(*) FROM orders WHERE delivery_partner_id=? AND status IN ('accepted','picked','out_for_delivery')"); $active->execute([$dpId]); $active = $active->fetchColumn();
$earned    = $db->prepare("SELECT COALESCE(SUM(delivery_fee),0) FROM orders WHERE delivery_partner_id=? AND status='delivered'"); $earned->execute([$dpId]); $earned = $earned->fetchColumn();
$distCovered = $db->prepare("SELECT COALESCE(SUM(distance_km),0) FROM orders WHERE delivery_partner_id=? AND status='delivered'"); $distCovered->execute([$dpId]); $distCovered = $distCovered->fetchColumn();

// New orders (placed, not assigned to anyone)
$newOrders = $db->query("
    SELECT o.*, u.name as customer_name, u.phone as customer_phone, u.address as customer_address
    FROM orders o JOIN users u ON o.user_id=u.id
    WHERE o.status='placed' AND o.delivery_partner_id IS NULL
    ORDER BY o.created_at ASC
")->fetchAll();

// My active orders
$myOrders = $db->prepare("
    SELECT o.*, u.name as customer_name, u.phone as customer_phone
    FROM orders o JOIN users u ON o.user_id=u.id
    WHERE o.delivery_partner_id=? AND o.status IN ('accepted','picked','out_for_delivery')
    ORDER BY o.updated_at DESC
");
$myOrders->execute([$dpId]);
$myOrders = $myOrders->fetchAll();

// Recent completed
$completed = $db->prepare("
    SELECT o.*, u.name as customer_name
    FROM orders o JOIN users u ON o.user_id=u.id
    WHERE o.delivery_partner_id=? AND o.status='delivered'
    ORDER BY o.updated_at DESC LIMIT 5
");
$completed->execute([$dpId]);
$completed = $completed->fetchAll();

$statusColors = ['placed'=>'badge-blue','accepted'=>'badge-yellow','picked'=>'badge-yellow','out_for_delivery'=>'badge-yellow','delivered'=>'badge-green','rejected'=>'badge-red'];

deliveryHeader('Dashboard', 'dashboard');
?>
<main style="padding-bottom:40px">
<div class="container" style="padding-top:24px">

  <div class="page-header">
    <h1>🚴 Delivery Dashboard</h1>
    <p>Welcome back, <strong><?= htmlspecialchars($_SESSION['delivery_name']) ?></strong>! Here's your overview.</p>
  </div>

  <!-- Stats -->
  <div class="stats-grid mb-3">
    <div class="stat-card">
      <div class="stat-icon blue">📋</div>
      <div><div class="stat-value"><?= $assigned ?></div><div class="stat-label">Total Assigned</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon yellow">⚡</div>
      <div><div class="stat-value"><?= $active ?></div><div class="stat-label">Active Orders</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green">✅</div>
      <div><div class="stat-value"><?= $delivered ?></div><div class="stat-label">Delivered</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green">💰</div>
      <div><div class="stat-value">₹<?= number_format($earned,2) ?></div><div class="stat-label">Delivery Earnings</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon blue">📍</div>
      <div><div class="stat-value"><?= number_format($distCovered,1) ?> km</div><div class="stat-label">Distance Covered</div></div>
    </div>
  </div>

  <!-- NEW ORDERS -->
  <h2 class="section-title">🔔 New Orders Available</h2>
  <?php if(empty($newOrders)): ?>
  <div class="card mb-3" style="padding:40px;text-align:center;color:var(--text-lite)">
    <div style="font-size:56px;margin-bottom:12px">📭</div>
    <p style="font-size:16px">No new orders available right now. Check back soon!</p>
  </div>
  <?php else: ?>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;margin-bottom:28px">
    <?php foreach($newOrders as $o): ?>
    <div class="card" style="border-left:4px solid var(--primary)">
      <div class="card-header">
        <div>
          <div style="font-weight:700;color:var(--primary)"><?= htmlspecialchars($o['order_code']) ?></div>
          <div style="font-size:12px;color:var(--text-lite)"><?= date('d M, h:i A', strtotime($o['created_at'])) ?></div>
        </div>
        <span style="font-size:20px;font-weight:800;color:var(--primary)">₹<?= number_format($o['total_amount'],2) ?></span>
      </div>
      <div class="card-body" style="padding:14px">
        <div style="margin-bottom:10px">
          <div style="font-weight:600">👤 <?= htmlspecialchars($o['customer_name']) ?></div>
          <div style="font-size:13px;color:var(--text-lite)">📱 <?= htmlspecialchars($o['customer_phone']) ?></div>
          <div style="font-size:13px;color:var(--text-mid);margin-top:4px">📍 <?= htmlspecialchars(substr($o['delivery_address'],0,60)) ?>...</div>
        </div>
        <div style="display:flex;gap:8px">
          <a href="order_detail.php?id=<?= $o['id'] ?>&action=accept" class="btn btn-primary btn-sm" style="flex:1;justify-content:center">✓ Accept</a>
          <a href="order_detail.php?id=<?= $o['id'] ?>&action=reject" class="btn btn-danger btn-sm"
             onclick="return confirm('Reject this order?')">✗ Reject</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- MY ACTIVE ORDERS -->
  <?php if(!empty($myOrders)): ?>
  <h2 class="section-title">⚡ My Active Orders</h2>
  <div style="display:flex;flex-direction:column;gap:12px;margin-bottom:28px">
    <?php foreach($myOrders as $o): ?>
    <div class="card" style="border-left:4px solid var(--accent)">
      <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 16px">
        <div>
          <div style="font-weight:700;color:var(--primary)"><?= htmlspecialchars($o['order_code']) ?></div>
          <div style="font-size:13px;color:var(--text-lite)">👤 <?= htmlspecialchars($o['customer_name']) ?> · 📱 <?= htmlspecialchars($o['customer_phone']) ?></div>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
          <span class="badge <?= $statusColors[$o['status']]??'badge-grey' ?>"><?= ucwords(str_replace('_',' ',$o['status'])) ?></span>
          <a href="order_detail.php?id=<?= $o['id'] ?>" class="btn btn-primary btn-sm">Update Status →</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- RECENTLY DELIVERED -->
  <?php if(!empty($completed)): ?>
  <h2 class="section-title">✅ Recently Delivered</h2>
  <div class="card">
    <div class="card-body" style="padding:0">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Order ID</th><th>Customer</th><th>Amount</th><th>Delivered</th></tr></thead>
          <tbody>
            <?php foreach($completed as $o): ?>
            <tr>
              <td><strong style="color:var(--primary)"><?= htmlspecialchars($o['order_code']) ?></strong></td>
              <td><?= htmlspecialchars($o['customer_name']) ?></td>
              <td>₹<?= number_format($o['total_amount'],2) ?></td>
              <td style="font-size:13px;color:var(--text-lite)"><?= date('d M, h:i A', strtotime($o['updated_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>

</div>
</main>
<script>
<?php if ($active > 0): ?>
// Active order exists, start tracking delivery partner location
if (navigator.geolocation) {
    navigator.geolocation.watchPosition(function(pos) {
        const lat = pos.coords.latitude;
        const lng = pos.coords.longitude;
        
        fetch('../api/update_location.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'lat=' + lat + '&lng=' + lng
        })
        .then(res => res.json())
        .then(data => console.log('Location Ping:', data))
        .catch(err => console.error(err));
    }, function(err) {
        console.error("Tracking Error:", err);
    }, { enableHighAccuracy: true });
}
<?php endif; ?>
</script>
<?php deliveryFooter(); ?>
