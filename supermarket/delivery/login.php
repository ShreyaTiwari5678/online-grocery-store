<?php
session_start();
require_once '../config/db.php';

// Already logged in as delivery?
if (isset($_SESSION['delivery_id'])) { header('Location: index.php'); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $pass  = trim($_POST['password'] ?? '');

    if (!$login || !$pass) {
        $error = 'Please enter your email/phone and password.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM delivery_partners WHERE email = ? OR phone = ?");
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password'])) {
            $_SESSION['delivery_id']   = $user['id'];
            $_SESSION['delivery_name'] = $user['name'];
            header('Location: index.php'); exit;
        } else {
            $error = 'Invalid email/phone or password. Please contact admin.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Delivery Login – Supermart</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="auth-logo-icon">🚴</div>
      <h2>Delivery Partner Login</h2>
      <p>Login with credentials provided by admin</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <div class="form-group">
        <label class="form-label">Email or Phone</label>
        <input type="text" name="login" class="form-control"
               placeholder="Enter your email or phone" required autocomplete="username">
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control"
               placeholder="Enter your password" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Login →</button>
    </form>

    <div style="margin-top:20px;padding:14px;background:var(--bg-page);border-radius:10px;text-align:center;font-size:13px;color:var(--text-lite)">
      🔒 Don't have an account?<br>
      <strong style="color:var(--text-mid)">Contact your admin to get your login credentials.</strong>
    </div>

    <div style="margin-top:16px;text-align:center">
      <a href="../index.php" style="font-size:13px;color:var(--text-lite)">← Back to Home</a>
    </div>
  </div>
</div>
</body>
</html>
