<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db     = getDB();
$userId = $_SESSION['user_id'];

$stmt = $db->prepare("
    SELECT o.*, COUNT(oi.id) as item_count, p.status as payment_status 
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

$statusSteps = [
    'placed'          => 0,
    'accepted'        => 1,
    'picked'          => 2,
    'out_for_delivery'=> 3,
    'delivered'       => 4,
    'rejected'        => -1,
];
$statusLabels = ['placed'=>'Placed','accepted'=>'Accepted','picked'=>'Picked Up','out_for_delivery'=>'Out for Delivery','delivered'=>'Delivered','rejected'=>'Rejected'];
$statusColors = ['placed'=>'badge-blue','accepted'=>'badge-yellow','picked'=>'badge-yellow','out_for_delivery'=>'badge-yellow','delivered'=>'badge-green','rejected'=>'badge-red'];

customerHeader('My Orders', 'orders');
?>
<main style="padding-bottom:32px">
<div class="container" style="padding-top:24px">

  <div class="page-header">
    <h1>📦 My Orders</h1>
    <p>Track all your past and current orders</p>
  </div>

  <?php if (empty($orders)): ?>
    <div class="card text-center" style="padding:60px 20px">
      <div style="font-size:72px;margin-bottom:16px">📦</div>
      <h3>No orders yet!</h3>
      <p class="text-muted mt-1">You haven't placed any orders yet.</p>
      <a href="products.php" class="btn btn-primary btn-lg mt-2">🛒 Start Shopping</a>
    </div>
  <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:16px">
      <?php foreach($orders as $o): 
        $step = $statusSteps[$o['status']] ?? 0;
        $isRejected = $o['status'] === 'rejected';
        $trackerSteps = ['Placed','Accepted','Picked','Delivering','Delivered'];
      ?>
      <div class="card">
        <div class="card-header">
          <div>
            <div style="font-size:16px;font-weight:700;color:var(--primary)"><?= htmlspecialchars($o['order_code']) ?></div>
            <div style="font-size:12px;color:var(--text-lite);margin-top:2px"><?= date('d M Y, h:i A', strtotime($o['created_at'])) ?></div>
          </div>
          <div style="display:flex;align-items:center;gap:10px">
            <span class="badge <?= $statusColors[$o['status']] ?? 'badge-grey' ?>"><?= $statusLabels[$o['status']] ?? $o['status'] ?></span>
            <?php if (in_array($o['status'], ['accepted','picked','out_for_delivery'])): ?>
            <a href="track_order.php?id=<?= $o['id'] ?>" class="btn btn-primary btn-sm" style="background:#0ea5e9;border-color:#0ea5e9;color:#fff">📍 Track Map</a>
            <?php endif; ?>
            <a href="order_detail.php?id=<?= $o['id'] ?>" class="btn btn-outline btn-sm">View Details</a>
          </div>
        </div>
        <div class="card-body">
          <div style="display:flex;gap:24px;flex-wrap:wrap;margin-bottom:16px">
            <div>
              <div class="text-muted" style="font-size:12px">Items</div>
              <div style="font-weight:600"><?= $o['item_count'] ?> item<?= $o['item_count']!=1?'s':'' ?></div>
            </div>
            <div>
              <div class="text-muted" style="font-size:12px">Total</div>
              <div style="font-weight:700;color:var(--primary)">₹<?= number_format($o['total_amount'],2) ?></div>
            </div>
            <div>
              <div class="text-muted" style="font-size:12px">Payment</div>
              <div style="font-weight:600;text-transform:uppercase"><?= htmlspecialchars($o['payment_method']) ?></div>
              <div style="font-size:11px;color:<?= ($o['payment_status']==='completed')?'#059669':'#d97706' ?>;font-weight:600"><?= ucfirst(htmlspecialchars($o['payment_status'] ?? 'unknown')) ?></div>
            </div>
          </div>

          <?php if (!$isRejected): ?>
          <!-- Status Tracker -->
          <div class="status-tracker">
            <?php foreach($trackerSteps as $i => $label): 
              $cls = '';
              if ($i < $step) $cls = 'done';
              elseif ($i === $step) $cls = 'done active';
            ?>
            <div class="tracker-step <?= $cls ?>">
              <div class="step-dot"><?= $i < $step ? '✓' : ($i==$step?'●':($i+1)) ?></div>
              <div class="step-label"><?= $label ?></div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <div class="alert alert-error">❌ This order was rejected by the delivery partner.</div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>
</main>
<?php customerFooter(); ?>
