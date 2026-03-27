<?php
session_start();
require_once 'config/db.php';

// Already logged in?
if (isset($_SESSION['user_id'])) { header('Location: customer/index.php'); exit; }
if (isset($_SESSION['admin_id'])) { header('Location: admin/index.php'); exit; }
if (isset($_SESSION['delivery_id'])) { header('Location: delivery/index.php'); exit; }

$error = '';
$role = $_GET['role'] ?? 'customer'; // customer | admin | delivery

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role    = trim($_POST['role'] ?? 'customer');
    $login   = trim($_POST['login'] ?? '');   // email or phone
    $pass    = trim($_POST['password'] ?? '');

    if (!$login || !$pass) {
        $error = 'Please enter all fields.';
    } else {
        $db = getDB();

        if ($role === 'admin') {
            $stmt = $db->prepare("SELECT * FROM admins WHERE email = ?");
            $stmt->execute([$login]);
            $user = $stmt->fetch();
            if ($user && password_verify($pass, $user['password'])) {
                $_SESSION['admin_id']   = $user['id'];
                $_SESSION['admin_name'] = $user['name'];
                header('Location: admin/index.php'); exit;
            } else {
                $error = 'Invalid admin credentials.';
            }
        } elseif ($role === 'delivery') {
            $stmt = $db->prepare("SELECT * FROM delivery_partners WHERE email = ? OR phone = ?");
            $stmt->execute([$login, $login]);
            $user = $stmt->fetch();
            if ($user && password_verify($pass, $user['password'])) {
                $_SESSION['delivery_id']   = $user['id'];
                $_SESSION['delivery_name'] = $user['name'];
                header('Location: delivery/index.php'); exit;
            } else {
                $error = 'Invalid delivery partner credentials.';
            }
        } else {
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ? OR phone = ?");
            $stmt->execute([$login, $login]);
            $user = $stmt->fetch();
            if ($user && password_verify($pass, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                header('Location: customer/index.php'); exit;
            } else {
                $error = 'Invalid email/phone or password.';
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
  <title>Login – Supermart</title>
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
      <h2>Welcome Back!</h2>
      <p>Login to continue to Supermart</p>
    </div>

    <!-- Role Tabs -->
    <div class="auth-tabs">
      <div class="auth-tab <?= $role==='customer'?'active':'' ?>" onclick="switchRole('customer')">🛒 Customer</div>
      <div class="auth-tab <?= $role==='admin'?'active':'' ?>" onclick="switchRole('admin')">🔑 Admin</div>
      <div class="auth-tab <?= $role==='delivery'?'active':'' ?>" onclick="switchRole('delivery')">🚴 Delivery</div>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" id="login-form">
      <input type="hidden" name="role" id="role-input" value="<?= htmlspecialchars($role) ?>">

      <div class="form-group">
        <label class="form-label" id="login-label">Email or Phone</label>
        <input type="text" name="login" class="form-control" placeholder="Enter email or phone" required autocomplete="username">
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="Enter password" required autocomplete="current-password">
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg">Login →</button>
    </form>

    <div class="auth-divider">or</div>

    <div id="register-link" style="<?= $role==='admin'?'display:none':'' ?>">
      <p class="text-center" style="font-size:14px;color:var(--text-lite)">
        Don't have an account?
        <a href="register.php?role=<?= $role ?>" style="color:var(--primary);font-weight:600">Create one</a>
      </p>
    </div>

    <div style="margin-top:16px;text-align:center">
      <a href="index.php" style="font-size:13px;color:var(--text-lite)">← Back to Home</a>
    </div>

    <!-- Demo creds hint -->
    <div id="admin-hint" style="margin-top:16px;padding:12px;background:var(--primary-light);border-radius:8px;font-size:13px;" <?= $role!=='admin' ? 'hidden' : '' ?>>
      <strong>Demo Admin:</strong> admin@supermart.com / admin123
    </div>
  </div>
</div>

<script>
function switchRole(role) {
  document.getElementById('role-input').value = role;
  document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
  event.target.classList.add('active');
  document.getElementById('login-label').textContent = role === 'admin' ? 'Admin Email' : 'Email or Phone Number';
  document.getElementById('register-link').style.display = (role === 'admin' || role === 'delivery') ? 'none' : 'block';
  document.getElementById('admin-hint').style.display = role === 'admin' ? 'block' : 'none';
}
</script>
</body>
</html>
