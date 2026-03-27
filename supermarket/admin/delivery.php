<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php?role=admin'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();
$error   = '';
$success = '';

// ── DELETE ─────────────────────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    // Unlink from orders first
    $db->prepare("UPDATE orders SET delivery_partner_id=NULL WHERE delivery_partner_id=?")->execute([$did]);
    $db->prepare("DELETE FROM delivery_partners WHERE id=?")->execute([$did]);
    header('Location: delivery.php?msg=deleted'); exit;
}

// ── ADD ────────────────────────────────────────────────────────────────────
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
            $success = "Delivery partner \"$name\" added successfully! They can now login at the login page.";
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $error = 'A delivery partner with this email or phone already exists.';
            } else {
                $error = 'Could not add delivery partner. Please try again.';
            }
        }
    }
}

// ── FETCH ALL ──────────────────────────────────────────────────────────────
$partners = $db->query("
    SELECT dp.*,
           COUNT(o.id)                                          AS total_orders,
           SUM(o.status='delivered')                            AS delivered,
           SUM(o.status IN ('accepted','picked','out_for_delivery')) AS active_orders
    FROM delivery_partners dp
    LEFT JOIN orders o ON o.delivery_partner_id = dp.id
    GROUP BY dp.id
    ORDER BY dp.created_at DESC
")->fetchAll();

$msgDeleted = isset($_GET['msg']) && $_GET['msg'] === 'deleted';

adminHeader('Delivery Partners', 'delivery');
?>

<div class="page-header">
  <h1>🚴 Delivery Partners</h1>
  <p>Add and manage delivery partners. Only admin can create accounts; partners log in via the login page.</p>
</div>

<?php if ($msgDeleted): ?>
<div class="alert alert-success">✅ Delivery partner removed successfully.</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 380px;gap:24px;align-items:start">

  <!-- ── LIST ──────────────────────────────────────────────────────────── -->
  <div>
    <div class="card">
      <div class="card-header">
        <h3>👥 All Delivery Partners (<?= count($partners) ?>)</h3>
      </div>
      <div class="card-body" style="padding:0">
        <?php if (empty($partners)): ?>
        <div style="padding:40px;text-align:center;color:var(--text-lite)">
          <div style="font-size:48px;margin-bottom:12px">🚴</div>
          <p>No delivery partners added yet. Use the form to add one.</p>
        </div>
        <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Partner</th>
                <th>Contact</th>
                <th>Vehicle</th>
                <th>Orders</th>
                <th>Delivered</th>
                <th>Active</th>
                <th>Joined</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($partners as $p): ?>
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:10px">
                    <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:15px;flex-shrink:0">
                      <?= strtoupper(substr($p['name'], 0, 1)) ?>
                    </div>
                    <div>
                      <div style="font-weight:600"><?= htmlspecialchars($p['name']) ?></div>
                      <div style="font-size:11px;color:var(--text-lite)">ID #<?= $p['id'] ?></div>
                    </div>
                  </div>
                </td>
                <td>
                  <div style="font-size:13px"><?= htmlspecialchars($p['email']) ?></div>
                  <div style="font-size:12px;color:var(--text-lite)"><?= htmlspecialchars($p['phone']) ?></div>
                </td>
                <td><?= htmlspecialchars($p['vehicle'] ?: '—') ?></td>
                <td><strong><?= $p['total_orders'] ?></strong></td>
                <td><span class="badge badge-green"><?= $p['delivered'] ?></span></td>
                <td>
                  <?php if ($p['active_orders'] > 0): ?>
                  <span class="badge badge-yellow"><?= $p['active_orders'] ?></span>
                  <?php else: ?>
                  <span style="color:var(--text-lite);font-size:12px">—</span>
                  <?php endif; ?>
                </td>
                <td style="font-size:12px;color:var(--text-lite)"><?= date('d M Y', strtotime($p['created_at'])) ?></td>
                <td>
                  <a href="delivery.php?delete=<?= $p['id'] ?>"
                     class="btn btn-danger btn-sm"
                     onclick="return confirm('Remove <?= htmlspecialchars(addslashes($p['name'])) ?>? Their order history will be preserved.')">
                    🗑 Remove
                  </a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ── ADD FORM ──────────────────────────────────────────────────────── -->
  <div>
    <div class="card">
      <div class="card-header">
        <h3>➕ Add Delivery Partner</h3>
      </div>
      <div class="card-body">
        <form method="POST" action="delivery.php">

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

          <div class="form-group">
            <label class="form-label">Login Password *</label>
            <input type="password" name="password" class="form-control" placeholder="Min. 6 characters" required>
            <small style="color:var(--text-lite);font-size:12px;margin-top:4px;display:block">
              Share this password with the partner. They will use their email/phone + this password to log in.
            </small>
          </div>

          <button type="submit" class="btn btn-primary btn-block">🚴 Add Delivery Partner</button>
        </form>

        <div style="margin-top:16px;padding:12px;background:var(--bg-page);border-radius:8px;font-size:13px;color:var(--text-lite)">
          <strong style="color:var(--text-mid)">ℹ️ Login Instructions:</strong><br>
          Partners log in at <code style="color:var(--primary)">/supermarket/delivery/login.php</code> using their email or phone + the password you set above.
        </div>
      </div>
    </div>
  </div>

</div>

<?php adminFooter(); ?>
