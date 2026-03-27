<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php?role=admin'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();
$error = $success = '';
$manageId = (int)($_GET['manage'] ?? 0);

// Handle status update / assign delivery partner
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oid    = (int)$_POST['order_id'];
    $status = $_POST['status'] ?? '';
    $dpId   = (int)$_POST['delivery_partner_id'];

    $validStatuses = ['placed','accepted','picked','out_for_delivery','delivered','rejected'];
    if (in_array($status, $validStatuses)) {
        $stmt = $db->prepare("UPDATE orders SET status=?, delivery_partner_id=? WHERE id=?");
        $stmt->execute([$status, $dpId ?: null, $oid]);
        $success = "Order updated successfully!";
        $manageId = $oid;
    }
}

// Filters
$statusFilter = $_GET['status'] ?? '';
$sql = "SELECT o.*, u.name as customer_name, u.phone as customer_phone, dp.name as dp_name, p.status as payment_status 
        FROM orders o 
        JOIN users u ON o.user_id=u.id 
        LEFT JOIN delivery_partners dp ON o.delivery_partner_id=dp.id 
        LEFT JOIN payments p ON o.id = p.order_id 
        WHERE 1=1";
$params = [];
if ($statusFilter) { $sql .= " AND o.status=?"; $params[] = $statusFilter; }
$sql .= " ORDER BY o.created_at DESC";
$stmt = $db->prepare($sql); $stmt->execute($params);
$orders = $stmt->fetchAll();

// Delivery partners for dropdown
$dps = $db->query("SELECT * FROM delivery_partners WHERE is_available=1 ORDER BY name")->fetchAll();

$statusColors = ['placed'=>'badge-blue','accepted'=>'badge-yellow','picked'=>'badge-yellow','out_for_delivery'=>'badge-yellow','delivered'=>'badge-green','rejected'=>'badge-red'];
$allStatuses  = ['placed','accepted','picked','out_for_delivery','delivered','rejected'];

adminHeader('Orders', 'orders');
?>

<div class="page-header-row mb-2">
  <div class="page-header" style="margin-bottom:0">
    <h1>🗒️ Orders</h1>
    <p><?= count($orders) ?> orders</p>
  </div>
</div>

<?php if($error): ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if($success): ?><div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>

<!-- Status filter -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px">
  <a href="orders.php" class="btn <?= !$statusFilter?'btn-primary':'btn-outline' ?> btn-sm">All</a>
  <?php foreach(['placed'=>'🔵 Placed','accepted'=>'🟡 Accepted','picked'=>'🟡 Picked','out_for_delivery'=>'🟠 Out for Delivery','delivered'=>'🟢 Delivered','rejected'=>'🔴 Rejected'] as $s=>$label): ?>
  <a href="orders.php?status=<?= $s ?>" class="btn <?= $statusFilter===$s?'btn-primary':'btn-outline' ?> btn-sm"><?= $label ?></a>
  <?php endforeach; ?>
</div>

<div style="display:grid;grid-template-columns:<?= $manageId ? '1fr 380px' : '1fr' ?>;gap:24px;align-items:start">

  <!-- Orders Table -->
  <div class="card">
    <div class="card-body" style="padding:0">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Order ID</th><th>Customer</th><th>Amount</th><th>Payment Type</th><th>Payment Status</th><th>Delivery Partner</th><th>Delivery Status</th><th>Date</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php if(empty($orders)): ?>
            <tr><td colspan="8" class="text-center text-muted" style="padding:28px">No orders found.</td></tr>
            <?php else: ?>
            <?php foreach($orders as $o): ?>
            <tr <?= $manageId==$o['id']?'style="background:#f0fdf4"':'' ?>>
              <td><strong style="color:var(--primary)"><?= htmlspecialchars($o['order_code']) ?></strong></td>
              <td>
                <div style="font-weight:600"><?= htmlspecialchars($o['customer_name']) ?></div>
                <div style="font-size:12px;color:var(--text-lite)"><?= htmlspecialchars($o['customer_phone']) ?></div>
              </td>
              <td><strong>₹<?= number_format($o['total_amount'],2) ?></strong></td>
              <td><span class="badge badge-grey" style="text-transform:uppercase"><?= $o['payment_method'] ?></span></td>
              <td><span class="badge <?= ($o['payment_status']==='completed')?'badge-green':(($o['payment_status']==='pending')?'badge-yellow':'badge-grey') ?>"><?= ucfirst(htmlspecialchars($o['payment_status'] ?? 'unknown')) ?></span></td>
              <td><?= $o['dp_name'] ? htmlspecialchars($o['dp_name']) : '<span class="text-muted">Not assigned</span>' ?></td>
              <td><span class="badge <?= $statusColors[$o['status']]??'badge-grey' ?>"><?= ucwords(str_replace('_',' ',$o['status'])) ?></span></td>
              <td style="font-size:12px;color:var(--text-lite)"><?= date('d M, h:i A', strtotime($o['created_at'])) ?></td>
              <td><a href="orders.php?manage=<?= $o['id'] ?><?= $statusFilter?"&status=$statusFilter":'' ?>" class="btn btn-outline btn-sm">Manage</a></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Manage Panel -->
  <?php if($manageId):
    $mo = $db->prepare("SELECT o.*, u.name as uname, u.phone as uphone, u.email as uemail, p.status as payment_status FROM orders o JOIN users u ON o.user_id=u.id LEFT JOIN payments p ON o.id=p.order_id WHERE o.id=?");
    $mo->execute([$manageId]); $mo = $mo->fetch();
    $moItems = $db->prepare("SELECT oi.*, p.name, p.unit FROM order_items oi JOIN products p ON oi.product_id=p.id WHERE oi.order_id=?");
    $moItems->execute([$manageId]); $moItems = $moItems->fetchAll();
  ?>
  <?php if($mo): ?>
  <div class="card" style="position:sticky;top:80px">
    <div class="card-header"><h3>⚙️ Manage Order</h3><span class="badge badge-green"><?= htmlspecialchars($mo['order_code']) ?></span></div>
    <div class="card-body">
      <!-- Customer Info -->
      <div style="background:var(--bg-page);border-radius:10px;padding:14px;margin-bottom:16px">
        <div style="font-weight:700;margin-bottom:6px">👤 Customer</div>
        <div><?= htmlspecialchars($mo['uname']) ?></div>
        <div style="font-size:13px;color:var(--text-lite)"><?= htmlspecialchars($mo['uphone']) ?> · <?= htmlspecialchars($mo['uemail']) ?></div>
        <div style="font-size:13px;margin-top:6px">📍 <?= htmlspecialchars($mo['delivery_address']) ?></div>
      </div>
      <!-- Payment Status -->
      <div style="background:var(--bg-page);border-radius:10px;padding:14px;margin-bottom:16px;display:flex;justify-content:space-between;align-items:center">
        <div>
           <div style="font-weight:700;margin-bottom:6px">💳 Payment</div>
           <div style="font-size:13px;text-transform:uppercase;color:var(--text-lite)"><?= htmlspecialchars($mo['payment_method']) ?></div>
        </div>
        <div>
           <span class="badge <?= ($mo['payment_status']==='completed')?'badge-green':'badge-yellow' ?>"><?= ucfirst(htmlspecialchars($mo['payment_status'] ?? 'unknown')) ?></span>
        </div>
      </div>
      <!-- Order Items -->
      <div style="margin-bottom:16px">
        <div style="font-weight:700;margin-bottom:8px">🛒 Items</div>
        <?php foreach($moItems as $it): ?>
        <div style="display:flex;justify-content:space-between;font-size:14px;padding:4px 0;border-bottom:1px solid var(--border)">
          <span><?= htmlspecialchars($it['name']) ?> (<?= htmlspecialchars($it['unit']) ?>) × <?= $it['quantity'] ?></span>
          <span style="font-weight:600">₹<?= number_format($it['price']*$it['quantity'],2) ?></span>
        </div>
        <?php endforeach; ?>
        <div style="display:flex;justify-content:space-between;font-weight:700;padding-top:10px">
          <span>Total</span><span style="color:var(--primary)">₹<?= number_format($mo['total_amount'],2) ?></span>
        </div>
      </div>
      <!-- Update Form -->
      <form method="POST" action="orders.php">
        <input type="hidden" name="order_id" value="<?= $mo['id'] ?>">
        <div class="form-group">
          <label class="form-label">Order Status</label>
          <select name="status" class="form-control" required>
            <?php foreach($allStatuses as $s): ?>
            <option value="<?= $s ?>" <?= $mo['status']===$s?'selected':'' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Assign Delivery Partner</label>
          <select name="delivery_partner_id" class="form-control">
            <option value="">-- Not assigned --</option>
            <?php foreach($dps as $dp): ?>
            <option value="<?= $dp['id'] ?>" <?= $mo['delivery_partner_id']==$dp['id']?'selected':'' ?>>
              <?= htmlspecialchars($dp['name']) ?> (<?= htmlspecialchars($dp['vehicle']??'') ?>)
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Update Order</button>
        <a href="orders.php" class="btn btn-outline btn-block mt-1">Close</a>
      </form>
    </div>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>

<?php adminFooter(); ?>
