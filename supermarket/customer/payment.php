<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db     = getDB();
$userId = $_SESSION['user_id'];

$error = '';
$orderId = null;

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_SESSION['order_placed'])) {
    $orderId = $_SESSION['order_placed'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cartData    = $_POST['cart_data']       ?? '{}';
    $total       = floatval($_POST['total_amount'] ?? 0);
    $address     = trim($_POST['delivery_address'] ?? '');
    $notes       = trim($_POST['notes'] ?? '');
    $payMethod   = in_array($_POST['payment_method'], ['cod','upi','card']) ? $_POST['payment_method'] : 'cod';
    $couponCode  = trim($_POST['coupon_code'] ?? '');
    $discountAmt = floatval($_POST['discount_amount'] ?? 0);
    $dLat        = trim($_POST['delivery_lat'] ?? '');
    $dLng        = trim($_POST['delivery_lng'] ?? '');
    $sLat        = trim($_POST['store_lat'] ?? '');
    $sLng        = trim($_POST['store_lng'] ?? '');
    $dist        = floatval($_POST['distance_km'] ?? 0);
    $dFee        = floatval($_POST['delivery_fee'] ?? 0);

    $cart = json_decode($cartData, true);

    if (empty($cart) || $total <= 0 || !$address) {
        $error = 'Invalid order data. Please go back and try again.';
    } else {
        // Generate unique order code
        do {
            $orderCode = 'BLK-' . strtoupper(substr(md5(uniqid()), 0, 6));
            $exists = $db->prepare("SELECT id FROM orders WHERE order_code=?");
            $exists->execute([$orderCode]);
        } while ($exists->fetch());

        try {
            $db->beginTransaction();

            // Insert order
            $stmt = $db->prepare("INSERT INTO orders (order_code,user_id,total_amount,payment_method,status,delivery_address,notes,coupon_code,discount_amount,delivery_lat,delivery_lng,store_lat,store_lng,distance_km,delivery_fee) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$orderCode, $userId, $total, $payMethod, 'placed', $address, $notes, $couponCode, $discountAmt, $dLat, $dLng, $sLat, $sLng, $dist, $dFee]);
            $orderId = $db->lastInsertId();

            // Insert order items & reduce stock
            foreach ($cart as $item) {
                $rawId = $item['id'];
                $parts = explode('_', $rawId);
                $pid = (int)$parts[0];
                $variantId = isset($parts[1]) ? (int)$parts[1] : null;

                $qty = floatval($item['qty']);
                $price = floatval($item['price']);

                if ($variantId) {
                    $stk = $db->prepare("SELECT stock FROM product_variants WHERE id=? AND product_id=?");
                    $stk->execute([$variantId, $pid]);
                    $stockRow = $stk->fetch();

                    if (!$stockRow || $stockRow['stock'] < $qty) {
                        throw new Exception("Insufficient stock for selected variant.");
                    }

                    $ins = $db->prepare("INSERT INTO order_items (order_id,product_id,variant_id,quantity,price) VALUES (?,?,?,?,?)");
                    $ins->execute([$orderId, $pid, $variantId, $qty, $price]);

                    $upd = $db->prepare("UPDATE product_variants SET stock = stock - ? WHERE id=?");
                    $upd->execute([$qty, $variantId]);
                } else {
                    $stk = $db->prepare("SELECT stock FROM products WHERE id=?");
                    $stk->execute([$pid]);
                    $stockRow = $stk->fetch();

                    if (!$stockRow || $stockRow['stock'] < $qty) {
                        throw new Exception("Insufficient stock for product ID $pid.");
                    }

                    $ins = $db->prepare("INSERT INTO order_items (order_id,product_id,quantity,price) VALUES (?,?,?,?)");
                    $ins->execute([$orderId, $pid, $qty, $price]);

                    $upd = $db->prepare("UPDATE products SET stock = stock - ? WHERE id=?");
                    $upd->execute([$qty, $pid]);
                }
            }

            // Insert payment record
            $txRef = $payMethod !== 'cod' ? 'TXN' . rand(100000,999999) : null;
            $payStatus = $payMethod === 'cod' ? 'pending' : 'completed';
            $pay = $db->prepare("INSERT INTO payments (order_id,user_id,amount,method,status,transaction_ref) VALUES (?,?,?,?,?,?)");
            $pay->execute([$orderId, $userId, $total, $payMethod, $payStatus, $txRef]);

            $db->commit();

            // Redirect if UPI payment selected
            if ($payMethod === 'upi') {
                header("Location: upi_payment.php?order=" . $orderId . "&amount=" . $total);
                exit;
            }

            // Clear cart via JS (flag in session)
            $_SESSION['order_placed'] = $orderId;
            $_SESSION['order_code']   = $orderCode;

        } catch (Exception $e) {
            $db->rollBack();
            $error = 'Order failed: ' . $e->getMessage();
            $orderId = null;
        }
    }
}

customerHeader('Payment & Order', '');
?>
<main style="padding-bottom:32px">
<div class="container" style="max-width:600px;padding-top:40px">

<?php if ($error): ?>
  <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
  <a href="checkout.php" class="btn btn-primary">← Back to Checkout</a>

<?php elseif ($orderId || isset($_SESSION['order_placed'])): ?>
  <!-- SILENT SUCCESS & REDIRECT -->
  <div style="text-align:center;padding:100px 20px;">
    <div style="font-size:48px;margin-bottom:16px;animation:spin 1s linear infinite">⏳</div>
    <h2 style="font-size:24px;font-weight:800;color:var(--text-dark);margin-bottom:8px">Placing your order...</h2>
    <p style="color:var(--text-lite)">Connecting you to the live delivery map!</p>
  </div>
  <script>
    // Clear cart after successful order
    localStorage.removeItem('supermart_cart');
    <?php unset($_SESSION['order_placed'], $_SESSION['order_code']); ?>
    // Auto-redirect to live map!
    window.location.replace('track_order.php?id=<?= $orderId ?>');
  </script>
  <style>
    @keyframes spin { 100% { transform: rotate(360deg); } }
  </style>

<?php else: ?>
  <div class="alert alert-error">Something went wrong. Please try again.</div>
  <a href="cart.php" class="btn btn-primary">← Back to Cart</a>
<?php endif; ?>

</div>
</main>

<style>
@keyframes bounce {
  0%{transform:scale(0.5);opacity:0}
  70%{transform:scale(1.2)}
  100%{transform:scale(1);opacity:1}
}
</style>

<?php customerFooter(); ?>
