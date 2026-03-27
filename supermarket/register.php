<?php
session_start();
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) { header('Location: customer/index.php'); exit; }
if (isset($_SESSION['delivery_id'])) { header('Location: delivery/index.php'); exit; }

$error   = '';
$success = '';
$role    = $_GET['role'] ?? 'customer';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role  = trim($_POST['role'] ?? 'customer');
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pass  = trim($_POST['password'] ?? '');
    $cpass = trim($_POST['confirm_password'] ?? '');
    $addr  = trim($_POST['address'] ?? '');

    if (!$name || !$email || !$phone || !$pass) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($pass !== $cpass) {
        $error = 'Passwords do not match.';
    } else {
        $db   = getDB();
        $hash = password_hash($pass, PASSWORD_DEFAULT);

        try {
            $stmt = $db->prepare("INSERT INTO users (name,email,phone,password,address) VALUES (?,?,?,?,?)");
            $stmt->execute([$name, $email, $phone, $hash, $addr]);
            $success = 'Account created successfully! Please login.';
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $error = 'Email or phone number already registered.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Register – Supermart</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .auth-page {
      background: linear-gradient(rgba(15, 23, 42, 0.75), rgba(15, 23, 42, 0.9)), url('https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1920&h=1080') center/cover no-repeat;
    }
    .auth-card {
      background: rgba(30, 41, 59, 0.65);
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      border: 1px solid rgba(255,255,255,0.1);
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    }
  </style>
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="auth-logo-icon">⚡</div>
      <h2>Create Account</h2>
      <p>Join Supermart today</p>
    </div>



    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?> <a href="login.php" style="font-weight:700">Login here →</a></div>
    <?php endif; ?>

    <form method="POST" action="register.php">
      <input type="hidden" name="role" id="role-input" value="<?= htmlspecialchars($role) ?>">

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" class="form-control" placeholder="Your name" required>
        </div>
        <div class="form-group">
          <label class="form-label">Phone *</label>
          <input type="tel" name="phone" class="form-control" placeholder="10-digit mobile" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Email Address *</label>
        <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
      </div>

      <div class="form-group">
        <label class="form-label">Delivery Address</label>
        <textarea name="address" class="form-control" rows="2" placeholder="Your full address"></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Password *</label>
          <input type="password" name="password" class="form-control" placeholder="Min. 6 characters" required>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password *</label>
          <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg">Create Account →</button>
    </form>

    <div class="auth-divider">or</div>
    <p class="text-center" style="font-size:14px;color:var(--text-lite)">
      Already have an account? <a href="login.php" style="color:var(--primary);font-weight:600">Login here</a>
    </p>
    <div style="margin-top:12px;text-align:center">
      <a href="index.php" style="font-size:13px;color:var(--text-lite)">← Back to Home</a>
    </div>
  </div>
</div>

</body>
</html>
