<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../config/db.php';
require_once 'header.php';

customerHeader('My Cart', 'cart');
?>
<main style="padding-bottom:32px">
<div class="container" style="padding-top:24px">

  <div class="page-header">
    <h1>🛒 My Cart</h1>
    <p id="cart-item-count"></p>
  </div>

  <!-- Empty cart state (shown by JS when cart is empty) -->
  <div id="cart-empty" style="display:none;text-align:center;padding:60px 0">
    <div class="cart-empty">
      <div class="empty-icon">🛒</div>
      <h3>Your cart is empty!</h3>
      <p class="text-muted mt-1">Add some products to get started.</p>
      <a href="products.php" class="btn btn-primary btn-lg mt-2">🛒 Shop Now →</a>
    </div>
  </div>

  <!-- Cart layout (hidden by JS when cart is empty) -->
  <div class="cart-layout" id="cart-layout" style="display:none">
    <!-- Items -->
    <div class="card">
      <div class="card-header">
        <h3>Cart Items</h3>
        <button onclick="Cart.clear();renderCartPage()" class="btn btn-danger btn-sm">Clear All</button>
      </div>
      <div class="card-body">
        <div id="cart-items-list"></div>
      </div>
    </div>

    <!-- Summary -->
    <div id="cart-summary">
      <div class="card" style="position:sticky;top:80px">
        <div class="card-header"><h3>Order Summary</h3></div>
        <div class="card-body">
          <div class="cart-summary-row">
            <span>Subtotal</span>
            <span id="cart-subtotal">₹0.00</span>
          </div>
          <div class="cart-summary-row">
            <span>Delivery Fee <small class="text-muted">(Free above ₹199)</small></span>
            <span id="cart-delivery">₹25.00</span>
          </div>
          <div class="cart-summary-row total">
            <span>Total</span>
            <span id="cart-total">₹0.00</span>
          </div>
          <a href="checkout.php" class="btn btn-primary btn-block btn-lg mt-2" id="checkout-btn">
            Proceed to Checkout →
          </a>
          <a href="products.php" class="btn btn-outline btn-block mt-1">Continue Shopping</a>
        </div>
      </div>

      <div class="card mt-2" style="padding:16px">
        <p style="font-size:13px;color:var(--primary);font-weight:600">⚡ 10-minute delivery guarantee</p>
        <p style="font-size:12px;color:var(--text-lite);margin-top:4px">Order now and receive your groceries within 10 minutes!</p>
      </div>
    </div>
  </div>

</div>
</main>
<script>
// Override renderCartPage to also toggle the layout visibility
document.addEventListener('DOMContentLoaded', function () {
  const cart = Cart.get();
  const layout = document.getElementById('cart-layout');
  const empty  = document.getElementById('cart-empty');
  if (Object.keys(cart).length === 0) {
    if (layout) layout.style.display = 'none';
    if (empty)  empty.style.display  = 'block';
  } else {
    if (layout) layout.style.display = 'grid';
    if (empty)  empty.style.display  = 'none';
  }
  renderCartPage();
});
</script>
<?php customerFooter(); ?>
