<?php
session_start();
if (!isset($_SESSION['delivery_id'])) { header('Location: ../login.php?role=delivery'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db   = getDB();
$dpId = $_SESSION['delivery_id'];
$oid  = (int)($_GET['id'] ?? 0);

// Handle quick accept/reject from dashboard
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    if ($action === 'accept') {
        $db->prepare("UPDATE orders SET status='accepted', delivery_partner_id=? WHERE id=? AND delivery_partner_id IS NULL")
           ->execute([$dpId, $oid]);
    } elseif ($action === 'reject') {
        $db->prepare("UPDATE orders SET status='rejected' WHERE id=? AND delivery_partner_id IS NULL")
           ->execute([$oid]);
        header('Location: index.php'); exit;
    }
}

// Handle status update
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newStatus = $_POST['status'] ?? '';
    $validNext = ['accepted','picked','out_for_delivery','delivered'];
    if (in_array($newStatus, $validNext)) {
        if ($newStatus === 'picked') {
            $db->prepare("UPDATE orders SET status=?, picked_at=NOW() WHERE id=? AND delivery_partner_id=?")
               ->execute([$newStatus, $oid, $dpId]);
        } elseif ($newStatus === 'delivered') {
            $db->prepare("UPDATE orders SET status=?, delivered_at=NOW() WHERE id=? AND delivery_partner_id=?")
               ->execute([$newStatus, $oid, $dpId]);
            // Also mark payment as completed if COD cash slider or UPI received was used
            if (isset($_POST['cash_confirmed']) && $_POST['cash_confirmed'] == '1') {
                $db->prepare("UPDATE payments SET status='completed' WHERE order_id=?")->execute([$oid]);
            }
        } else {
            $db->prepare("UPDATE orders SET status=? WHERE id=? AND delivery_partner_id=?")
               ->execute([$newStatus, $oid, $dpId]);
        }
        $success = 'Order status updated to: ' . ucwords(str_replace('_',' ',$newStatus));
        $order['status'] = $newStatus; // Refresh local state
        $nextStatus = $statusFlow[$newStatus] ?? null;
    }
}

// Fetch order – delivery partner can view orders assigned to them OR newly placed ones
$stmt = $db->prepare("
    SELECT o.*, u.name as customer_name, u.phone as customer_phone, u.email as customer_email, u.address as customer_address
    FROM orders o JOIN users u ON o.user_id=u.id
    WHERE o.id=? AND (o.delivery_partner_id=? OR (o.status='placed' AND o.delivery_partner_id IS NULL))
");
$stmt->execute([$oid, $dpId]);
$order = $stmt->fetch();

if (!$order) { header('Location: index.php'); exit; }

$items = $db->prepare("SELECT oi.*, p.name, p.unit FROM order_items oi JOIN products p ON oi.product_id=p.id WHERE oi.order_id=?");
$items->execute([$oid]);
$items = $items->fetchAll();

// Determine next status
$statusFlow = ['placed'=>'accepted','accepted'=>'picked','picked'=>'out_for_delivery','out_for_delivery'=>'delivered'];
$nextStatus = $statusFlow[$order['status']] ?? null;
$nextLabels = ['accepted'=>'Mark as Accepted','picked'=>'Mark as Picked Up','out_for_delivery'=>'Mark as Out for Delivery','delivered'=>'Mark as Delivered ✓'];

$trackerSteps = [
    ['key'=>'placed','label'=>'Placed','icon'=>'📋'],
    ['key'=>'accepted','label'=>'Accepted','icon'=>'✅'],
    ['key'=>'picked','label'=>'Picked Up','icon'=>'📦'],
    ['key'=>'out_for_delivery','label'=>'Out for Delivery','icon'=>'🛵'],
    ['key'=>'delivered','label'=>'Delivered','icon'=>'🏠'],
];
$stepOrder = ['placed'=>0,'accepted'=>1,'picked'=>2,'out_for_delivery'=>3,'delivered'=>4];
$currentStep = $stepOrder[$order['status']] ?? 0;

deliveryHeader('Order Detail', 'dashboard');
?>
<main style="padding-bottom:40px">
<div class="container" style="padding-top:24px">

  <div class="page-header-row mb-2">
    <div class="page-header" style="margin-bottom:0">
      <h1>Order <?= htmlspecialchars($order['order_code']) ?></h1>
      <p>Manage delivery status for this order</p>
    </div>
    <a href="index.php" class="btn btn-outline">← Dashboard</a>
  </div>

  <?php if($success): ?>
  <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start">
    <div>
      <!-- Status Tracker -->
      <?php if($order['status'] !== 'rejected'): ?>
      <div class="card mb-2">
        <div class="card-header"><h3>📍 Delivery Progress</h3></div>
        <div class="card-body">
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

          <!-- Payment Collection & Mark Delivered (COD only) -->
          <?php if ($nextStatus === 'delivered' && $order['payment_method'] === 'cod'): ?>
            <div style="margin-top:24px;border-top:1px solid var(--border);padding-top:16px">
              <h4 style="margin-bottom:12px;font-size:16px">Payment Collection</h4>
              
              <!-- QR Code (UPI) section -->
              <div style="margin-bottom:16px;background:var(--bg-page);padding:16px;border-radius:8px;text-align:center;border:1px solid var(--border)">
                <p style="font-size:13px;color:var(--text-lite);margin-bottom:12px">Customer paying via UPI? Show this QR code.</p>
                <div id="qrcode" style="display:inline-flex;padding:10px;background:#fff;border-radius:8px;margin-bottom:8px"></div>
                <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
                <script>
                  new QRCode(document.getElementById("qrcode"), {
                    text: "upi://pay?pa=supermart@upi&pn=Supermart&am=<?= $order['total_amount'] ?>&cu=INR",
                    width: 128,
                    height: 128
                  });
                </script>
                <form method="POST" action="order_detail.php?id=<?= $oid ?>" style="margin-top:0">
                  <input type="hidden" name="status" value="<?= $nextStatus ?>">
                  <input type="hidden" name="cash_confirmed" value="1">
                  <button type="submit" class="btn btn-primary" style="background:#2e7d32;border-color:#2e7d32;width:100%">✅ Payment Received (UPI)</button>
                </form>
              </div>

              <!-- Cash slider section -->
              <div style="background:var(--bg-page);padding:16px;border-radius:8px;text-align:center;border:1px solid var(--border)">
                <p style="font-size:13px;color:var(--text-lite);margin-bottom:12px">Customer paying Cash (₹<?= number_format($order['total_amount'],2) ?>)</p>
                <form method="POST" action="order_detail.php?id=<?= $oid ?>" id="cash-form">
                  <input type="hidden" name="status" value="<?= $nextStatus ?>">
                  <input type="hidden" name="cash_confirmed" value="1">
                  <div style="position:relative;background:#eee;border-radius:30px;height:50px;display:flex;align-items:center;padding:5px;overflow:hidden;user-select:none" id="slider-track">
                     <span style="width:100%;text-align:center;color:#88;font-size:14px;font-weight:600;pointer-events:none">Slide to Collect Cash</span>
                     <div id="slider-thumb" style="position:absolute;left:5px;height:40px;width:60px;background:var(--primary);border-radius:20px;color:#fff;display:flex;align-items:center;justify-content:center;font-size:20px;cursor:grab;box-shadow:0 2px 5px rgba(0,0,0,0.2)">➡️</div>
                  </div>
                </form>
                <script>
                  const track = document.getElementById('slider-track');
                  const thumb = document.getElementById('slider-thumb');
                  const form = document.getElementById('cash-form');
                  let isDragging = false;
                  let startX = 0;
                  
                  const startDrag = (e) => { isDragging = true; startX = (e.clientX || e.touches[0].clientX) - thumb.offsetLeft; thumb.style.cursor = 'grabbing'; };
                  const moveDrag = (e) => {
                    if (!isDragging) return;
                    let newLeft = (e.clientX || e.touches[0].clientX) - startX;
                    if (newLeft < 5) newLeft = 5;
                    if (newLeft > track.offsetWidth - thumb.offsetWidth - 5) newLeft = track.offsetWidth - thumb.offsetWidth - 5;
                    thumb.style.left = newLeft + 'px';
                  };
                  const endDrag = () => {
                    if (!isDragging) return;
                    isDragging = false; 
                    thumb.style.cursor = 'grab';
                    if (thumb.offsetLeft > track.offsetWidth - thumb.offsetWidth - 10) {
                      form.submit();
                    } else {
                      thumb.style.transition = 'left 0.3s';
                      thumb.style.left = '5px';
                      setTimeout(() => thumb.style.transition='', 300);
                    }
                  };

                  thumb.addEventListener('mousedown', startDrag);
                  document.addEventListener('mousemove', moveDrag);
                  document.addEventListener('mouseup', endDrag);

                  thumb.addEventListener('touchstart', startDrag, {passive: true});
                  document.addEventListener('touchmove', moveDrag, {passive: true});
                  document.addEventListener('touchend', endDrag);
                </script>
              </div>
            </div>

          <!-- Update Status Button (Other scenarios) -->
          <?php elseif ($nextStatus && $order['status'] !== 'delivered'): ?>
          <form method="POST" action="order_detail.php?id=<?= $oid ?>" style="margin-top:20px">
            <input type="hidden" name="status" value="<?= $nextStatus ?>">
            <button type="submit" class="btn btn-primary btn-lg btn-block">
              ⚡ <?= ($nextStatus==='picked'?'Pick Order':($nextLabels[$nextStatus] ?? 'Update Status')) ?>
            </button>
          </form>
          <?php elseif($order['status'] === 'delivered'): ?>
          <div class="alert alert-success mt-2" style="text-align:center;margin-top:20px">
            🎉 <strong>Order Delivered Successfully!</strong>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php else: ?>
      <div class="alert alert-error mb-2">❌ This order was rejected.</div>
      <?php endif; ?>

      <!-- Order Items -->
      <div class="card">
        <div class="card-header"><h3>🛒 Order Items</h3></div>
        <div class="card-body">
          <?php foreach($items as $it): ?>
          <div class="cart-item">
            <div class="cart-item-img">🛒</div>
            <div class="cart-item-info">
              <div class="cart-item-name"><?= htmlspecialchars($it['name']) ?></div>
              <div class="cart-item-unit"><?= htmlspecialchars($it['unit']) ?> × <?= $it['quantity'] ?></div>
            </div>
            <div class="cart-item-price">₹<?= number_format($it['price']*$it['quantity'],2) ?></div>
          </div>
          <?php endforeach; ?>
          <div style="display:flex;justify-content:space-between;font-weight:800;font-size:16px;padding-top:12px;border-top:2px solid var(--border)">
            <span>Total</span>
            <span style="color:var(--primary)">₹<?= number_format($order['total_amount'],2) ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Right: Customer Info -->
    <div>
      <div class="card mb-2">
        <div class="card-header"><h3>👤 Customer Details</h3></div>
        <div class="card-body">
          <div style="display:flex;align-items:center;gap:14px;margin-bottom:16px">
            <div style="width:52px;height:52px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:700">
              <?= strtoupper(substr($order['customer_name'],0,1)) ?>
            </div>
            <div>
              <div style="font-weight:700;font-size:16px"><?= htmlspecialchars($order['customer_name']) ?></div>
              <div style="font-size:13px;color:var(--text-lite)"><?= htmlspecialchars($order['customer_email']) ?></div>
            </div>
          </div>
          <div style="background:var(--bg-page);border-radius:10px;padding:14px;margin-bottom:14px">
            <div style="font-size:12px;color:var(--text-lite);font-weight:600;margin-bottom:4px">📍 DELIVERY ADDRESS</div>
            <div style="font-size:14px;line-height:1.7"><?= nl2br(htmlspecialchars($order['delivery_address'])) ?></div>
          </div>
          <a href="tel:<?= htmlspecialchars($order['customer_phone']) ?>" class="btn btn-primary btn-block">
            📞 Call Customer (<?= htmlspecialchars($order['customer_phone']) ?>)
          </a>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3>💳 Payment</h3></div>
        <div class="card-body">
          <div class="cart-summary-row">
            <span>Method</span>
            <span style="font-weight:700;text-transform:uppercase"><?= htmlspecialchars($order['payment_method']) ?></span>
          </div>
          <div class="cart-summary-row">
            <span><?= $order['payment_method']==='cod' ? '💵 Collect Cash' : '✅ Already Paid' ?></span>
            <span style="font-weight:800;color:var(--primary)">₹<?= number_format($order['total_amount'],2) ?></span>
          </div>
          <?php if($order['payment_method']==='cod'): ?>
          <div class="alert alert-warning mt-1" style="font-size:13px">
            💵 Please collect <strong>₹<?= number_format($order['total_amount'],2) ?></strong> from the customer on delivery.
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

</div>
</main>
<?php deliveryFooter(); ?>
