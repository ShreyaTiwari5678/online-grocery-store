<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php?role=admin'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();
$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name']    ?? '');
    $email   = trim($_POST['email']   ?? '');
    $phone   = trim($_POST['phone']   ?? '');
    $vehicle = trim($_POST['vehicle'] ?? '');
    $pass    = trim($_POST['password'] ?? '');

    if (!$name || !$email || !$phone || !$pass) {
        $error = 'Please fill in all required fields (Name, Email, Phone, Password).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        try {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $db->prepare("INSERT INTO delivery_partners (name,email,phone,password,vehicle) VALUES (?,?,?,?,?)")
               ->execute([$name, $email, $phone, $hash, $vehicle]);
            $success = "Delivery partner \"$name\" added successfully! They can now login.";
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $error = 'A delivery partner with this email or phone already exists.';
            } else {
                $error = 'Could not add delivery partner. Please try again.';
            }
        }
    }
}

adminHeader('Add Delivery Partner', 'delivery');
?>

<div class="page-header" style="display:flex; justify-content:space-between; align-items:center">
  <div>
    <h1>➕ Add Delivery Partner</h1>
    <p>Create a new account for a delivery rider.</p>
  </div>
  <a href="delivery.php" class="btn btn-outline">← Back to List</a>
</div>

<?php if ($error): ?>
<div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="card" style="max-width:600px">
  <div class="card-header">
    <h3>Enter Partner Details</h3>
  </div>
  <div class="card-body">
    <form method="POST" action="add_delivery.php">

      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input type="text" name="name" class="form-control" placeholder="Partner's full name" required>
      </div>

      <div class="form-group">
        <label class="form-label">Email Address *</label>
        <input type="email" name="email" class="form-control" placeholder="partner@example.com" required>
      </div>

      <div class="form-group">
        <label class="form-label">Phone Number *</label>
        <input type="tel" name="phone" class="form-control" placeholder="10-digit mobile number" required>
      </div>

      <div class="form-group">
        <label class="form-label">Vehicle Type</label>
        <input type="text" name="vehicle" class="form-control" placeholder="e.g. Motorcycle, Bicycle">
      </div>

      <div class="form-group" style="margin-bottom:24px">
        <label class="form-label">Login Password *</label>
        <input type="password" name="password" class="form-control" placeholder="Min. 6 characters" required>
        <small style="color:var(--text-lite);font-size:12px;margin-top:4px;display:block">
          Share this password with the partner. They will use their email/phone + this password to log in.
        </small>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg" style="background:#2e7d32;border-color:#2e7d32">🚴 Add Delivery Partner</button>
    </form>
  </div>
</div>

<?php adminFooter(); ?>
