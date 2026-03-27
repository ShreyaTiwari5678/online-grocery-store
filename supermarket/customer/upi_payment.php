<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../config/db.php';

$db = getDB();
$userId = $_SESSION['user_id'];
$orderId = (int)($_GET['order'] ?? 0);
$amount = floatval($_GET['amount'] ?? 0);

if (!$orderId || !$amount) { header('Location: index.php'); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pin = trim($_POST['pin'] ?? '');
    if ($pin === '1234') {
        // Success
        $db->prepare("UPDATE payments SET status='completed' WHERE order_id=?")->execute([$orderId]);
        
        $orderInfo = $db->prepare("SELECT order_code FROM orders WHERE id=?");
        $orderInfo->execute([$orderId]);
        $orderRow = $orderInfo->fetch();
        
        $_SESSION['order_placed'] = $orderId;
        $_SESSION['order_code']   = $orderRow['order_code'];
        header('Location: payment.php'); // Redirect to success block in payment.php
        exit;
    } else {
        $error = 'Incorrect UPI PIN. Please try again. Default PIN is 1234.';
    }
}

$banks = ['HDFC Bank', 'State Bank of India', 'ICICI Bank', 'Axis Bank', 'Kotak Mahindra'];
$randomBank = $banks[array_rand($banks)];
$maskedAcc = 'XXXX XXXX ' . rand(1000, 9999);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>UPI Payment Process</title>
    <style>
        body { font-family:-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background:#f0f2f5; margin:0; padding:0; display:flex; justify-content:center; align-items:center; min-height:100vh; }
        .upi-container { background:#fff; width:100%; max-width:400px; height:100vh; display:flex; flex-direction:column; box-shadow:0 0 20px rgba(0,0,0,0.1); position:relative; overflow:hidden; }
        @media(min-width:400px) { .upi-container { height:auto; min-height:600px; border-radius:12px; } }
        .header { display:flex; align-items:center; padding:20px; border-bottom:1px solid #eee; }
        .back-btn { font-size:24px; cursor:pointer; margin-right:20px; text-decoration:none; color:#333; }
        .merchant-info { display:flex; align-items:center; gap:12px; }
        .merchant-logo { width:48px; height:48px; background:#0c831f; color:#fff; border-radius:50%; display:flex; justify-content:center; align-items:center; font-size:24px; font-weight:bold; }
        .amount-display { text-align:center; padding:40px 20px; }
        .rupee { font-size:24px; color:#555; vertical-align:top; }
        .amt { font-size:48px; font-weight:800; color:#111; }
        .bank-info { padding:20px; display:flex; align-items:center; gap:16px; background:#f9f9f9; margin:0 20px 20px; border-radius:12px; border:1px solid #eaeaea; }
        .bank-icon { width:40px; height:40px; background:#fff; border-radius:50%; box-shadow:0 2px 5px rgba(0,0,0,0.1); display:flex; justify-content:center; align-items:center; font-size:20px; }
        .pin-section { flex:1; padding:20px; display:none; flex-direction:column; align-items:center; }
        .pin-inputs { display:flex; gap:10px; margin-top:30px; }
        .pin-dot { width:16px; height:16px; border:2px solid #ccc; border-radius:50%; }
        .pin-dot.filled { background:#333; border-color:#333; }
        .numpad { display:grid; grid-template-columns:repeat(3, 1fr); gap:1px; background:#eee; padding:1px; margin-top:auto; }
        .num-btn { background:#fff; padding:20px; text-align:center; font-size:24px; font-weight:bold; cursor:pointer; user-select:none; }
        .num-btn:active { background:#f5f5f5; }
        .submit-btn { background:#00c853; color:#fff; font-size:24px; }
        .proceed-btn { background:#00d284; color:#fff; padding:16px; text-align:center; font-size:18px; font-weight:600; border-radius:8px; margin:auto 20px 20px; cursor:pointer; border:none; width:auto; text-decoration:none; display:none; }
        .proceed-btn.visible { display:block; }
        .alert { padding:12px; background:#ffebee; color:#c62828; margin:0 20px 20px; border-radius:6px; font-size:14px; text-align:center; }
        
        .success-overlay { position:absolute; inset:0; background:#00c853; display:flex; flex-direction:column; align-items:center; justify-content:center; color:#fff; opacity:0; pointer-events:none; transition:opacity 0.3s; z-index:10; }
        .success-overlay.show { opacity:1; pointer-events:auto; }
        .success-icon { font-size:80px; margin-bottom:20px; transform:scale(0); transition:transform 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .success-overlay.show .success-icon { transform:scale(1); }
    </style>
</head>
<body>
<div class="upi-container" id="step1">
    <div class="header">
        <a href="checkout.php" class="back-btn">←</a>
        <div class="merchant-info">
            <div class="merchant-logo">⚡</div>
            <div>
                <div style="font-weight:600; font-size:18px">Supermart Store</div>
                <div style="color:#666; font-size:13px">supermart@upi</div>
            </div>
        </div>
    </div>
    
    <div class="amount-display">
        Paying<br>
        <span class="rupee">₹</span><span class="amt"><?= number_format($amount, 2) ?></span>
    </div>

    <?php if($error): ?><div class="alert"><?= $error ?></div><?php endif; ?>

    <div class="bank-info">
        <div class="bank-icon">🏦</div>
        <div>
            <div style="font-weight:600"><?= $randomBank ?></div>
            <div style="color:#666; font-size:13px"><?= $maskedAcc ?></div>
        </div>
        <div style="margin-left:auto; color:#0c831f; font-weight:bold">▼</div>
    </div>

    <button type="button" class="proceed-btn visible" onclick="showPin()">Proceed to Pay</button>
</div>

<!-- STEP 2: PIN ENTRY -->
<div class="upi-container" id="step2" style="display:none; background:#f5f6f7">
    <div style="background:#004b8b; color:#fff; padding:16px; text-align:center; font-weight:600">
        ENTER UPI PIN
    </div>
    <div style="padding:20px; display:flex; justify-content:space-between; align-items:center; background:#fff; border-bottom:1px solid #eee">
        <div>
            <div style="color:#666; font-size:12px">To</div>
            <div style="font-weight:600">Supermart Store</div>
        </div>
        <div style="font-weight:bold; font-size:18px">₹<?= number_format($amount,2) ?></div>
    </div>
    
    <div class="pin-section" style="display:flex">
        <div style="font-size:14px; text-align:center; color:#555">Enter 4-digit UPI PIN (1234)</div>
        <div class="pin-inputs" id="dots">
            <div class="pin-dot"></div><div class="pin-dot"></div><div class="pin-dot"></div><div class="pin-dot"></div>
        </div>
    </div>

    <form method="POST" id="pinForm" style="display:none">
        <input type="hidden" name="pin" id="pinInput">
    </form>

    <div class="numpad">
        <div class="num-btn" onclick="addPin(1)">1</div>
        <div class="num-btn" onclick="addPin(2)">2</div>
        <div class="num-btn" onclick="addPin(3)">3</div>
        <div class="num-btn" onclick="addPin(4)">4</div>
        <div class="num-btn" onclick="addPin(5)">5</div>
        <div class="num-btn" onclick="addPin(6)">6</div>
        <div class="num-btn" onclick="addPin(7)">7</div>
        <div class="num-btn" onclick="addPin(8)">8</div>
        <div class="num-btn" onclick="addPin(9)">9</div>
        <div class="num-btn" onclick="delPin()" style="background:#e0e0e0">⌫</div>
        <div class="num-btn" onclick="addPin(0)">0</div>
        <div class="num-btn submit-btn" onclick="submitPin()">✓</div>
    </div>

    <div class="success-overlay" id="successLayer">
        <div class="success-icon">✓</div>
        <h2>Payment Successful</h2>
        <p>Redirecting to order summary...</p>
    </div>
</div>

<script>
    let currentPin = '';
    const maxPin = 4;
    
    function showPin() {
        document.getElementById('step1').style.display = 'none';
        document.getElementById('step2').style.display = 'flex';
    }

    function addPin(num) {
        if(currentPin.length < maxPin) {
            currentPin += num;
            updateDots();
        }
    }

    function delPin() {
        if(currentPin.length > 0) {
            currentPin = currentPin.slice(0, -1);
            updateDots();
        }
    }

    function updateDots() {
        const dots = document.getElementById('dots').children;
        for(let i=0; i<maxPin; i++) {
            if(i < currentPin.length) {
                dots[i].classList.add('filled');
            } else {
                dots[i].classList.remove('filled');
            }
        }
    }

    function submitPin() {
        if(currentPin.length === maxPin) {
            if (currentPin === '1234') {
                // Show success animation before submitting form
                document.getElementById('successLayer').classList.add('show');
                setTimeout(() => {
                    document.getElementById('pinInput').value = currentPin;
                    document.getElementById('pinForm').submit();
                }, 1500);
            } else {
                // Incorrect PIN -> submit to let PHP show error
                document.getElementById('pinInput').value = currentPin;
                document.getElementById('pinForm').submit();
            }
        } else {
            alert('Please enter 4-digit PIN');
        }
    }

    <?php if($error): ?>
        showPin();
    <?php endif; ?>
</script>
</body>
</html>
