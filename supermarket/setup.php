<?php
/**
 * Supermart – One-Time Setup & Password Reset
 * Visit: http://localhost/supermarket/setup.php
 */
require_once 'config/db.php';

$messages = [];
$errors   = [];

try {
    $db = getDB();

    // Generate correct hash for admin123
    $hash = password_hash('admin123', PASSWORD_DEFAULT);

    // Check if admin exists
    $check = $db->prepare("SELECT id FROM admins WHERE email = ?");
    $check->execute(['admin@supermart.com']);
    $exists = $check->fetch();

    if ($exists) {
        // Force-update password (handles SETUP_REQUIRED placeholder)
        $db->prepare("UPDATE admins SET password = ? WHERE email = ?")
           ->execute([$hash, 'admin@supermart.com']);
        $messages[] = '✅ Admin password updated to <strong>admin123</strong>.';
    } else {
        // Insert admin if not present at all
        $db->prepare("INSERT INTO admins (name, email, password) VALUES (?, ?, ?)")
           ->execute(['Super Admin', 'admin@supermart.com', $hash]);
        $messages[] = '✅ Admin account created: <strong>admin@supermart.com</strong> / <strong>admin123</strong>';
    }

    // Verify password works
    $verify = $db->prepare("SELECT * FROM admins WHERE email = ?");
    $verify->execute(['admin@supermart.com']);
    $admin = $verify->fetch();

    if ($admin && password_verify('admin123', $admin['password'])) {
        $messages[] = '✅ Verification: <strong style="color:#0c831f">PASSED ✓ — Admin login will work now!</strong>';
    } else {
        $errors[] = '❌ Verification FAILED. Try refreshing this page.';
    }

    // Table counts
    $tables = ['users','admins','delivery_partners','categories','products','orders','order_items','payments','offers'];
    foreach ($tables as $t) {
        try {
            $cnt = $db->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
            $messages[] = "📊 Table <code>$t</code>: <strong>$cnt rows</strong>";
        } catch (Exception $ex) {
            $errors[] = "❌ Table <code>$t</code> not found! Import <code>config/schema.sql</code> first.";
        }
    }

} catch (Exception $e) {
    $errors[] = '❌ Database error: ' . htmlspecialchars($e->getMessage());
    $errors[] = '➡️ Make sure MySQL is running and you imported <code>config/schema.sql</code> in phpMyAdmin.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Supermart Setup</title>
  <style>
    * { box-sizing:border-box; margin:0; padding:0; }
    body { font-family:'Segoe UI',sans-serif; display:flex; align-items:center; justify-content:center; min-height:100vh; background:linear-gradient(135deg,#0c831f,#1565c0); padding:20px; }
    .card { background:#fff; border-radius:20px; padding:36px; max-width:580px; width:100%; box-shadow:0 20px 60px rgba(0,0,0,0.3); }
    h1 { font-size:26px; font-weight:800; color:#0c831f; margin-bottom:4px; }
    .sub { color:#888; font-size:14px; margin-bottom:24px; }
    .msg { padding:10px 14px; border-radius:8px; margin-bottom:8px; font-size:14px; line-height:1.5; }
    .ok  { background:#e8f5e9; color:#1b5e20; border:1px solid #a5d6a7; }
    .err { background:#ffebee; color:#b71c1c; border:1px solid #ffcdd2; }
    code { background:#f0f0f0; padding:2px 6px; border-radius:4px; font-size:12px; font-family:monospace; }
    .creds { background:#f1f8e9; border-radius:12px; padding:18px; margin-top:20px; }
    .creds h3 { color:#0c831f; margin-bottom:12px; }
    table { width:100%; border-collapse:collapse; font-size:14px; }
    td { padding:8px 6px; border-bottom:1px solid #e0e0e0; }
    .actions { display:flex; gap:10px; margin-top:20px; flex-wrap:wrap; }
    .btn { padding:10px 20px; border-radius:8px; font-weight:700; text-decoration:none; font-size:14px; }
    .btn-g { background:#0c831f; color:#fff; }
    .btn-o { background:#f5f5f5; color:#333; border:1px solid #ddd; }
    .warn { background:#fff3e0; border-radius:8px; padding:10px 14px; font-size:13px; color:#e65100; margin-top:16px; }
  </style>
</head>
<body>
<div class="card">
  <h1>⚡ Supermart Setup</h1>
  <p class="sub">Admin password fix & database check</p>

  <?php foreach($messages as $m): ?>
    <div class="msg ok"><?= $m ?></div>
  <?php endforeach; ?>
  <?php foreach($errors as $e): ?>
    <div class="msg err"><?= $e ?></div>
  <?php endforeach; ?>

  <?php if(empty($errors)): ?>
  <div class="creds">
    <h3>🔑 Login Credentials</h3>
    <table>
      <tr><td><strong>Admin</strong></td><td><code>admin@supermart.com</code></td><td><code>admin123</code></td></tr>
      <tr><td><strong>Customer</strong></td><td colspan="2">Register at <code>/supermarket/register.php</code></td></tr>
      <tr><td><strong>Delivery</strong></td><td colspan="2">Register (Delivery Partner tab)</td></tr>
    </table>
  </div>
  <div class="actions">
    <a href="login.php?role=admin" class="btn btn-g">🔑 Admin Login →</a>
    <a href="index.php" class="btn btn-o">🏠 Home</a>
  </div>
  <div class="warn">⚠️ Delete or rename this file after setup for security.</div>
  <?php endif; ?>
</div>
</body>
</html>
