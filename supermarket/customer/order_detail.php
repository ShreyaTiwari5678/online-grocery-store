<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db     = getDB();
$userId = $_SESSION['user_id'];
$oid    = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT o.*, dp.name as dp_name, dp.phone as dp_phone, dp.vehicle as dp_vehicle, p.status as payment_status FROM orders o LEFT JOIN delivery_partners dp ON o.delivery_partner_id=dp.id LEFT JOIN payments p ON o.id=p.order_id WHERE o.id=? AND o.user_id=?");
$stmt->execute([$oid,$userId]);
$order = $stmt->fetch();

if (!$order) { header('Location: orders.php'); exit; }

$items = $db->prepare("SELECT oi.*, p.name, p.unit, p.image FROM order_items oi JOIN products p ON oi.product_id=p.id WHERE oi.order_id=?");
$items->execute([$oid]);
$items = $items->fetchAll();

$trackerSteps = [
    ['key'=>'placed','label'=>'Order Placed','icon'=>'📋'],
    ['key'=>'accepted','label'=>'Accepted','icon'=>'✅'],
    ['key'=>'picked','label'=>'Picked Up','icon'=>'📦'],
    ['key'=>'out_for_delivery','label'=>'Out for Delivery','icon'=>'🛵'],
    ['key'=>'delivered','label'=>'Delivered','icon'=>'🏠'],
];
$stepOrder = ['placed'=>0,'accepted'=>1,'picked'=>2,'out_for_delivery'=>3,'delivered'=>4];
$currentStep = $stepOrder[$order['status']] ?? 0;

customerHeader('Order Detail', 'orders');
?>
<main style="padding-bottom:32px">
<div class="container" style="padding-top:24px">

  <div class="page-header-row mb-2">
    <div class="page-header" style="margin-bottom:0">
      <h1>Order <?= htmlspecialchars($order['order_code']) ?></h1>
      <p>Placed on <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></p>
    </div>
    <a href="orders.php" class="btn btn-outline">← All Orders</a>
  </div>

  <div class="cart-layout">
    <div>
      <!-- Status Tracker -->
      <?php if($order['status'] !== 'rejected'): ?>
      <div class="card mb-2">
        <div class="card-header"><h3>📍 Order Tracking</h3></div>
        <div class="card-body">

          <?php if(in_array($order['status'], ['picked', 'out_for_delivery']) && !empty($order['picked_at'])): ?>
          <div style="background:linear-gradient(135deg,#0d2a14,#0f1a2e);color:#fff;padding:24px;border-radius:12px;margin-bottom:24px;text-align:center;box-shadow:0 8px 24px rgba(0,0,0,0.15)">
            <div style="font-size:14px;color:#a0aec0;margin-bottom:8px;text-transform:uppercase;letter-spacing:1px;font-weight:600">Arriving In</div>
            <div id="live-timer" style="font-size:48px;font-weight:800;font-variant-numeric:tabular-nums;letter-spacing:-1px;margin-bottom:8px;color:#00e676;text-shadow:0 2px 10px rgba(0,230,118,0.3)">--:--</div>
            <div style="font-size:14px;color:#e2e8f0;display:flex;align-items:center;justify-content:center;gap:6px">
              <span style="display:inline-block;width:8px;height:8px;background:#00e676;border-radius:50%;box-shadow:0 0 8px #00e676;animation:pulse 1.5s infinite"></span>
              Live Tracking Active
            </div>
            <script>
              const pickedAt = new Date("<?= date('Y-m-d\TH:i:sP', strtotime($order['picked_at'])) ?>").getTime();
              const tenMins = 10 * 60 * 1000;
              const targetTime = pickedAt + tenMins;
              
              function updateTimer() {
                  const now = new Date().getTime();
                  const diff = targetTime - now;
                  const el = document.getElementById('live-timer');
                  if (diff <= 0) {
                      el.textContent = "Almost there!";
                      el.style.color = "#f6e05e";
                      return;
                  }
                  const m = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                  const s = Math.floor((diff % (1000 * 60)) / 1000);
                  el.textContent = m.toString().padStart(2,'0') + ":" + s.toString().padStart(2,'0');
              }
              setInterval(updateTimer, 1000);
              updateTimer();
            </script>
            <style>@keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.4; } 100% { opacity: 1; } }</style>
          </div>
          <?php endif; ?>
          <div class="status-tracker">
            <?php foreach($trackerSteps as $i => $step):
              $done   = $i <= $currentStep;
              $active = $i === $currentStep;
              $cls    = $done ? 'done' : '';
              if ($active) $cls .= ' active';
            ?>
            <div class="tracker-step <?= $cls ?>">
              <div class="step-dot"><?= $done ? $step['icon'] : ($i+1) ?></div>
              <div class="step-label"><?= $step['label'] ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <?php else: ?>
      <div class="alert alert-error mb-2">❌ Order was rejected. Please place a new order.</div>
      <?php endif; ?>

      <!-- Items -->
      <div class="card mb-2">
        <div class="card-header"><h3>🛒 Ordered Items</h3></div>
        <div class="card-body">
          <?php foreach($items as $it): 
            $hasImg = !empty($it['image']) && file_exists('../' . $it['image']);
          ?>
          <div class="cart-item">
            <div class="cart-item-img" style="overflow:hidden;padding:0;background:none;border:1px solid var(--border)">
              <?php if($hasImg): ?>
                <img src="../<?= htmlspecialchars($it['image']) ?>" alt="<?= htmlspecialchars($it['name']) ?>" style="width:100%;height:100%;object-fit:cover">
              <?php else: ?>
                <div style="font-size:24px;padding:8px">🛒</div>
              <?php endif; ?>
            </div>
            <div class="cart-item-info">
              <div class="cart-item-name"><?= htmlspecialchars($it['name']) ?></div>
              <div class="cart-item-unit"><?= htmlspecialchars($it['unit']) ?> × <?= $it['quantity'] ?></div>
            </div>
            <div class="cart-item-price">₹<?= number_format($it['price'] * $it['quantity'],2) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Delivery Address -->
      <div class="card">
        <div class="card-header"><h3>📍 Delivery Address</h3></div>
        <div class="card-body">
          <p style="font-size:15px;line-height:1.7"><?= nl2br(htmlspecialchars($order['delivery_address'])) ?></p>
          <?php if($order['notes']): ?>
          <p class="text-muted mt-1" style="font-size:13px">Note: <?= htmlspecialchars($order['notes']) ?></p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Right: Summary + Delivery Partner -->
    <div>
      <div class="card mb-2">
        <div class="card-header"><h3>💳 Payment Summary</h3></div>
        <div class="card-body">
          <div class="cart-summary-row">
            <span>Method</span>
            <span style="font-weight:700;text-transform:uppercase"><?= htmlspecialchars($order['payment_method']) ?></span>
          </div>
          <div class="cart-summary-row">
            <span>Status</span>
            <span class="badge <?= ($order['payment_status']==='completed')?'badge-green':'badge-yellow' ?>"><?= ucfirst(htmlspecialchars($order['payment_status'] ?? 'pending')) ?></span>
          </div>
          <div class="cart-summary-row total">
            <span>Total Amount</span>
            <span style="color:var(--primary)">₹<?= number_format($order['total_amount'],2) ?></span>
          </div>
        </div>
      </div>

      <?php if($order['dp_name']): ?>
      <div class="card">
        <div class="card-header"><h3>🚴 Delivery Partner</h3></div>
        <div class="card-body">
          <div style="display:flex;align-items:center;gap:14px;margin-bottom:12px">
            <div style="width:52px;height:52px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:700">
              <?= strtoupper(substr($order['dp_name'],0,1)) ?>
            </div>
            <div>
              <div style="font-weight:700;font-size:16px"><?= htmlspecialchars($order['dp_name']) ?></div>
              <?php if($order['dp_vehicle']): ?>
              <div style="font-size:13px;color:var(--text-lite)">🚗 <?= htmlspecialchars($order['dp_vehicle']) ?></div>
              <?php endif; ?>
            </div>
          </div>
          <?php if($order['dp_phone']): ?>
          <a href="tel:<?= htmlspecialchars($order['dp_phone']) ?>" class="btn btn-outline btn-block">
            📞 Call <?= htmlspecialchars($order['dp_phone']) ?>
          </a>
          <?php endif; ?>
        </div>
      </div>
      <?php else: ?>
      <div class="card">
        <div class="card-body text-center" style="color:var(--text-lite);font-size:14px;padding:24px">
          <div style="font-size:36px;margin-bottom:8px">🔍</div>
          Delivery partner not assigned yet. Admin will assign one shortly.
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>

</div>
</main>
<?php customerFooter(); ?>
