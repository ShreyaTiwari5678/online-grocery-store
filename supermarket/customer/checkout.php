<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db     = getDB();
$userId = $_SESSION['user_id'];

// Fetch user info for address pre-fill
$user = $db->prepare("SELECT * FROM users WHERE id=?");
$user->execute([$userId]);
$user = $user->fetch();

$offers = $db->query("SELECT * FROM offers WHERE is_active=1 ORDER BY RAND()")->fetchAll();

// Fetch store location
$settings = $db->query("SELECT * FROM settings LIMIT 1")->fetch();
$storeLat = $settings['store_lat'] ?? '28.6139';
$storeLng = $settings['store_lng'] ?? '77.2090';

customerHeader('Checkout', '');
?>
<main style="padding-bottom:32px">
<div class="container" style="padding-top:24px">

  <div class="page-header">
    <h1>🧾 Checkout</h1>
    <p>Complete your order details below</p>
  </div>

  <div class="cart-layout">
    <!-- Left: Delivery + Payment -->
    <div>
      <!-- Delivery Address -->
      <div class="card mb-2">
        <div class="card-header"><h3>📍 Delivery Address</h3></div>
        <div class="card-body">
          <div class="form-group">
            <label class="form-label">Full Address *</label>
            <textarea class="form-control" id="delivery-address" rows="3" placeholder="Enter your full delivery address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Order Notes (optional)</label>
            <input type="text" class="form-control" id="order-notes" placeholder="e.g. Leave at door, ring bell twice">
          </div>
        </div>
      </div>

      <!-- Payment Method -->
      <div class="card">
        <div class="card-header"><h3>💳 Payment Method</h3></div>
        <div class="card-body">
          <div class="payment-options">
            <label class="pay-option selected" id="pay-cod" onclick="selectPayment('cod')">
              <div class="pay-icon">💵</div>
              <div class="pay-label">Cash on Delivery</div>
            </label>
            <label class="pay-option" id="pay-upi" onclick="selectPayment('upi')">
              <div class="pay-icon">📲</div>
              <div class="pay-label">UPI</div>
            </label>
            <label class="pay-option" id="pay-card" onclick="selectPayment('card')">
              <div class="pay-icon">💳</div>
              <div class="pay-label">Card</div>
            </label>
          </div>

          <!-- COD section -->
          <div id="payment-form-cod" class="payment-form-section">
            <div class="alert alert-info">💵 You will pay cash when your order is delivered.</div>
          </div>
          <!-- UPI section -->
          <div id="payment-form-upi" class="payment-form-section" style="display:none">
            <div class="form-group">
              <label class="form-label">UPI ID *</label>
              <input type="text" class="form-control" id="upi-id" placeholder="yourname@upi">
            </div>
          </div>
          <!-- Card section -->
          <div id="payment-form-card" class="payment-form-section" style="display:none">
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Card Number *</label>
                <input type="text" class="form-control" id="card-number" placeholder="1234 5678 9012 3456" maxlength="19">
              </div>
              <div class="form-group">
                <label class="form-label">Name on Card *</label>
                <input type="text" class="form-control" id="card-name" placeholder="Full name">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Expiry *</label>
                <input type="text" class="form-control" id="card-expiry" placeholder="MM/YY">
              </div>
              <div class="form-group">
                <label class="form-label">CVV *</label>
                <input type="password" class="form-control" id="card-cvv" placeholder="•••" maxlength="4">
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right: Summary -->
    <div>
      <?php if (!empty($offers)): ?>
      <div class="card mb-2" style="background:var(--bg-page);border:1px solid #4ade80">
        <div class="card-header" style="border-bottom:1px solid #4ade80;background:#f0fdf4">
          <h3 style="color:#166534">🎁 Available Coupons</h3>
        </div>
        <div class="card-body" style="background:#f0fdf4;display:flex;flex-direction:column;gap:12px;max-height:300px;overflow-y:auto">
          <?php foreach($offers as $o): ?>
          <div style="background:#fff;border:1px dashed #4ade80;padding:12px;border-radius:8px">
            <div style="font-weight:700;color:#166534;margin-bottom:4px"><?= htmlspecialchars($o['title']) ?></div>
            <div style="font-size:12px;color:#14532d;margin-bottom:8px"><?= htmlspecialchars($o['description']) ?></div>
            <div style="display:flex;justify-content:space-between;align-items:center">
              <span style="font-family:monospace;background:#dcfce7;padding:4px 8px;border-radius:4px;font-weight:700;color:#166534;border:1px solid #bbf7d0"><?= htmlspecialchars($o['code']) ?></span>
              <button class="btn btn-sm btn-outline" style="border-color:#4ade80;color:#166534" onclick="applyCouponCode('<?= addslashes($o['code']) ?>')">Apply</button>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="card" style="position:sticky;top:80px">
        <div class="card-header"><h3>Order Summary</h3></div>
        <div class="card-body" id="checkout-summary">
          <div id="checkout-items-list"></div>

          <!-- Coupon Input -->
          <div style="display:flex;gap:8px;margin-top:16px;margin-bottom:8px" id="coupon-box">
             <input type="text" id="coupon-input" class="form-control" placeholder="Enter Coupon Code" style="text-transform:uppercase">
             <button class="btn btn-outline" onclick="applyCouponCode()">Apply</button>
          </div>
          <div id="applied-coupon-msg" style="display:none;color:#00e676;font-size:13px;font-weight:600;margin-bottom:12px">
            Coupon <span id="applied-code-label"></span> applied!
            <button class="btn-link text-danger" style="margin-left:8px;font-size:12px" onclick="removeCoupon()">Remove</button>
          </div>

          <hr style="border:none;border-top:1px solid var(--border);margin:12px 0">
          <div class="cart-summary-row">
            <span>Subtotal</span><span id="co-subtotal">₹0.00</span>
          </div>
          <div class="cart-summary-row" id="discount-row" style="display:none;color:#00e676;font-weight:600">
            <span>Discount</span><span id="co-discount">-₹0.00</span>
          </div>
          <div class="cart-summary-row" id="distance-row" style="display:none;color:#3b82f6;font-size:13px">
            <span>Distance</span><span id="co-distance">0.00 km</span>
          </div>
          <div class="cart-summary-row">
            <span>Delivery</span><span id="co-delivery">Calculating...</span>
          </div>
          <div class="cart-summary-row total">
            <span>Total</span><span id="co-total">₹0.00</span>
          </div>
        </div>
        <div class="card-footer">
          <button class="btn btn-primary btn-block btn-lg" onclick="placeOrder()">
            ⚡ Place Order
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Hidden form for submission -->
  <form id="order-form" method="POST" action="payment.php" style="display:none">
    <input type="hidden" name="cart_data" id="cart-data-input">
    <input type="hidden" name="total_amount" id="total-amount-input">
    <input type="hidden" name="delivery_address" id="addr-input">
    <input type="hidden" name="notes" id="notes-input">
    <input type="hidden" name="payment_method" id="payment-method-input" value="cod">
    <input type="hidden" name="coupon_code" id="coupon-code-input" value="">
    <input type="hidden" name="discount_amount" id="discount-amount-input" value="0">
    <input type="hidden" name="delivery_lat" id="delivery-lat-input" value="">
    <input type="hidden" name="delivery_lng" id="delivery-lng-input" value="">
    <input type="hidden" name="store_lat" id="store-lat-input" value="<?= htmlspecialchars($storeLat) ?>">
    <input type="hidden" name="store_lng" id="store-lng-input" value="<?= htmlspecialchars($storeLng) ?>">
    <input type="hidden" name="distance_km" id="distance-km-input" value="0">
    <input type="hidden" name="delivery_fee" id="delivery-fee-input" value="0">
  </form>

</div>
</main>

<script>
// Render checkout summary
document.addEventListener('DOMContentLoaded', function () {
  const activeOffers = <?php echo json_encode($offers); ?>;
  let appliedCoupon = null;
  let subtotalAmt = 0;
  let deliveryAmt = 0;
  let discountAmount = 0;

  const cart = Cart.get();
  const items = Object.values(cart);
  const list = document.getElementById('checkout-items-list');

  if (items.length === 0) {
    list.innerHTML = '<p class="text-muted">Your cart is empty!</p>';
    return;
  }

  list.innerHTML = items.map(i =>
    `<div class="cart-summary-row">
      <span>${escHtml(i.name)} × ${i.qty}</span>
      <span>₹${(i.price * i.qty).toFixed(2)}</span>
    </div>`
  ).join('');

  subtotalAmt = items.reduce((s,i) => s + i.price*i.qty, 0);

  document.getElementById('cart-data-input').value   = JSON.stringify(cart);
  
  const storeLat = parseFloat("<?= htmlspecialchars($storeLat) ?>");
  const storeLng = parseFloat("<?= htmlspecialchars($storeLng) ?>");
  let customerLat = null;
  let customerLng = null;
  let distanceKm = 0;

  // Request Location
  if (navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(function(pos) {
          customerLat = pos.coords.latitude;
          customerLng = pos.coords.longitude;
          
          document.getElementById('delivery-lat-input').value = customerLat;
          document.getElementById('delivery-lng-input').value = customerLng;

          // Calculate distance (Haversine)
          distanceKm = calcDistance(storeLat, storeLng, customerLat, customerLng);
          document.getElementById('distance-km-input').value = distanceKm.toFixed(2);
          
          // Fee is 4 per km. Fixed rate.
          deliveryAmt = parseFloat((distanceKm * 4).toFixed(2));
          document.getElementById('delivery-fee-input').value = deliveryAmt.toFixed(2);
          
          document.getElementById('distance-row').style.display = 'flex';
          document.getElementById('co-distance').textContent = distanceKm.toFixed(2) + ' km';

          updateTotals();
          showToast('Location fetched! Delivery fee updated.', 'success');
      }, function(err) {
          console.error("Location error:", err);
          deliveryAmt = 30; // fallback flat fee
          document.getElementById('delivery-fee-input').value = deliveryAmt;
          updateTotals();
          showToast('Please enable location for tracking and accurate delivery fee.', 'error');
      });
  } else {
      deliveryAmt = 30;
      document.getElementById('delivery-fee-input').value = deliveryAmt;
      updateTotals();
  }

  function calcDistance(lat1, lon1, lat2, lon2) {
      if ((lat1 == lat2) && (lon1 == lon2)) return 0;
      var radlat1 = Math.PI * lat1/180;
      var radlat2 = Math.PI * lat2/180;
      var theta = lon1-lon2;
      var radtheta = Math.PI * theta/180;
      var dist = Math.sin(radlat1) * Math.sin(radlat2) + Math.cos(radlat1) * Math.cos(radlat2) * Math.cos(radtheta);
      if (dist > 1) dist = 1;
      dist = Math.acos(dist);
      dist = dist * 180/Math.PI;
      dist = dist * 60 * 1.1515; // Miles
      dist = dist * 1.609344; // To KM
      return dist;
  }
  
  window.updateTotals = function() {
    if (appliedCoupon) {
      discountAmount = subtotalAmt * (parseFloat(appliedCoupon.discount_percent)/100);
    } else {
      discountAmount = 0;
    }
    
    const total = subtotalAmt - discountAmount + deliveryAmt;
    
    document.getElementById('co-subtotal').textContent = '₹' + subtotalAmt.toFixed(2);
    document.getElementById('co-delivery').textContent = deliveryAmt === 0 ? 'FREE' : '₹' + deliveryAmt.toFixed(2);
    
    if (discountAmount > 0) {
        document.getElementById('discount-row').style.display = 'flex';
        document.getElementById('co-discount').textContent = '-₹' + discountAmount.toFixed(2);
    } else {
        document.getElementById('discount-row').style.display = 'none';
    }
    
    document.getElementById('co-total').textContent = '₹' + total.toFixed(2);
    
    document.getElementById('total-amount-input').value = total.toFixed(2);
    document.getElementById('coupon-code-input').value = appliedCoupon ? appliedCoupon.code : '';
    document.getElementById('discount-amount-input').value = discountAmount.toFixed(2);
  };

  window.applyCouponCode = function(code = null) {
    const codeToApply = (code || document.getElementById('coupon-input').value).trim().toUpperCase();
    if(!codeToApply) return;
    
    const offer = activeOffers.find(o => o.code.toUpperCase() === codeToApply);
    if (!offer) {
       alert('Invalid coupon code!');
       return;
    }
    
    appliedCoupon = offer;
    document.getElementById('coupon-box').style.display = 'none';
    document.getElementById('applied-coupon-msg').style.display = 'block';
    document.getElementById('applied-code-label').textContent = appliedCoupon.code;
    updateTotals();
  };

  window.removeCoupon = function() {
    appliedCoupon = null;
    document.getElementById('coupon-input').value = '';
    document.getElementById('coupon-box').style.display = 'flex';
    document.getElementById('applied-coupon-msg').style.display = 'none';
    updateTotals();
  };

  updateTotals();
});

function placeOrder() {
  const addr = document.getElementById('delivery-address').value.trim();
  if (!addr) { showToast('Please enter a delivery address.', 'error'); return; }

  const cart = Cart.get();
  if (Object.keys(cart).length === 0) { showToast('Your cart is empty!', 'error'); return; }
  
  if (!document.getElementById('delivery-lat-input').value) {
    showToast('Waiting for location coordinates. Please allow location access.', 'error');
    return;
  }

  // Payment-specific validation
  const method = document.getElementById('payment-method-input').value;
  if (method === 'upi') {
    const upi = document.getElementById('upi-id').value.trim();
    if (!upi) { showToast('Please enter your UPI ID.', 'error'); return; }
  }
  if (method === 'card') {
    const cn = document.getElementById('card-number').value.trim();
    const nm = document.getElementById('card-name').value.trim();
    const ex = document.getElementById('card-expiry').value.trim();
    const cv = document.getElementById('card-cvv').value.trim();
    if (!cn || !nm || !ex || !cv) { showToast('Please fill all card details.', 'error'); return; }
  }

  document.getElementById('addr-input').value  = addr;
  document.getElementById('notes-input').value = document.getElementById('order-notes').value;
  document.getElementById('order-form').submit();
}

// Card number formatting
document.addEventListener('DOMContentLoaded', function() {
  const cardInput = document.getElementById('card-number');
  if (cardInput) {
    cardInput.addEventListener('input', function() {
      let val = this.value.replace(/\D/g,'').substring(0,16);
      this.value = val.replace(/(.{4})/g,'$1 ').trim();
    });
  }
});
</script>
<?php customerFooter(); ?>
