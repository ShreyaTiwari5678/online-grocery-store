<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db     = getDB();
$userId = $_SESSION['user_id'];
$error  = $success = '';

// Fetch user — redirect if not found (stale session after DB reset)
$stmt = $db->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    // Session user doesn't exist in DB — clear session and redirect to login
    session_destroy();
    header('Location: ../login.php?msg=session_expired');
    exit;
}

// Handle profile update (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name']  ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $addr  = trim($_POST['address'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = trim($_POST['new_password'] ?? '');
    $cpass = trim($_POST['confirm_password'] ?? '');

    if (!$name || !$email || !$phone) {
        $error = 'Name, email, and phone are required.';
    } elseif ($pass && strlen($pass) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($pass && $pass !== $cpass) {
        $error = 'Passwords do not match.';
    } else {
        try {
            if ($pass) {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $db->prepare("UPDATE users SET name=?,email=?,phone=?,address=?,password=? WHERE id=?")
                   ->execute([$name,$email,$phone,$addr,$hash,$userId]);
            } else {
                $db->prepare("UPDATE users SET name=?,email=?,phone=?,address=? WHERE id=?")
                   ->execute([$name,$email,$phone,$addr,$userId]);
            }
            $_SESSION['user_name'] = $name;
            $success = 'Profile updated successfully!';
            // Refresh user data
            $stmt2 = $db->prepare("SELECT * FROM users WHERE id=?");
            $stmt2->execute([$userId]);
            $user = $stmt2->fetch() ?: $user; // fallback to old data if fetch fails
        } catch(PDOException $e) {
            $error = 'Update failed: ' . ($e->errorInfo[1]==1062 ? 'Email or phone already in use.' : 'Database error.');
        }
    }
}

// Stats
$orderCount = $db->prepare("SELECT COUNT(*) FROM orders WHERE user_id=?");
$orderCount->execute([$userId]);
$orderCount = (int)$orderCount->fetchColumn();

$totalSpent = $db->prepare("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE user_id=? AND status='delivered'");
$totalSpent->execute([$userId]);
$totalSpent = (float)$totalSpent->fetchColumn();

// Safe user values with fallbacks
$userName    = htmlspecialchars($user['name']    ?? '');
$userEmail   = htmlspecialchars($user['email']   ?? '');
$userPhone   = htmlspecialchars($user['phone']   ?? '');
$userAddress = htmlspecialchars($user['address'] ?? '');
$userInitial = strtoupper(substr($userName, 0, 1)) ?: '?';

customerHeader('My Profile', 'profile');
?>
<main style="padding-bottom:32px">
<div class="container" style="max-width:760px;padding-top:32px">

  <!-- Profile Hero -->
  <div class="card mb-3" style="background:linear-gradient(135deg,var(--primary),#1565c0);color:#fff;padding:28px">
    <div style="display:flex;align-items:center;gap:20px">
      <div style="width:72px;height:72px;border-radius:50%;background:rgba(255,255,255,0.25);display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:800;color:#fff">
        <?= $userInitial ?>
      </div>
      <div>
        <h2 style="font-size:22px;font-weight:800;margin-bottom:4px"><?= $userName ?></h2>
        <p style="opacity:0.85;font-size:14px">📧 <?= $userEmail ?></p>
        <p style="opacity:0.85;font-size:14px">📱 <?= $userPhone ?></p>
      </div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:20px">
      <div style="background:rgba(255,255,255,0.15);border-radius:10px;padding:14px;text-align:center">
        <div style="font-size:26px;font-weight:800"><?= $orderCount ?></div>
        <div style="font-size:12px;opacity:0.85">Total Orders</div>
      </div>
      <div style="background:rgba(255,255,255,0.15);border-radius:10px;padding:14px;text-align:center">
        <div style="font-size:26px;font-weight:800">₹<?= number_format($totalSpent, 0) ?></div>
        <div style="font-size:12px;opacity:0.85">Spent (Delivered)</div>
      </div>
    </div>
  </div>

  <?php if($error): ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if($success): ?><div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>

  <!-- Edit Form -->
  <div class="card">
    <div class="card-header"><h3>✏️ Edit Profile</h3></div>
    <div class="card-body">
      <form method="POST" action="profile.php">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="name" class="form-control" value="<?= $userName ?>" required placeholder="Your full name">
          </div>
          <div class="form-group">
            <label class="form-label">Phone *</label>
            <input type="tel" name="phone" class="form-control" value="<?= $userPhone ?>" required placeholder="10-digit phone">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address *</label>
          <input type="email" name="email" class="form-control" value="<?= $userEmail ?>" required placeholder="your@email.com">
        </div>
        <div class="form-group">
          <label class="form-label">Default Delivery Address</label>
          <textarea name="address" class="form-control" rows="3" placeholder="Your full address"><?= $userAddress ?></textarea>
        </div>
        <hr style="border:none;border-top:1px solid var(--border);margin:16px 0">
        <p style="font-size:13px;color:var(--text-lite);margin-bottom:12px">🔒 Leave password fields blank to keep the current password.</p>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">New Password</label>
            <input type="password" name="new_password" class="form-control" placeholder="New password (min. 6 chars)">
          </div>
          <div class="form-group">
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password">
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg">💾 Save Changes</button>
      </form>
    </div>
  </div>

  <div class="text-center mt-2">
    <a href="../logout.php" class="btn btn-danger">🚪 Logout</a>
  </div>

</div>
</main>
<?php customerFooter(); ?>
