<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php?role=admin'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();

// Summary stats
$codTotal  = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE method='cod'")->fetchColumn();
$upiTotal  = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE method='upi'")->fetchColumn();
$cardTotal = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE method='card'")->fetchColumn();
$pendingTotal = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='pending'")->fetchColumn();

// All payments with customer/order info
$payments = $db->query("
    SELECT p.*, u.name as customer_name, o.order_code 
    FROM payments p 
    JOIN users u ON p.user_id=u.id 
    JOIN orders o ON p.order_id=o.id 
    ORDER BY p.created_at DESC
")->fetchAll();

adminHeader('Payments', 'payments');
?>

<div class="page-header">
  <h1>💳 Payment Management</h1>
  <p>Track all COD, UPI, and Card transactions</p>
</div>

<!-- Summary Cards -->
<div class="stats-grid mb-3">
  <div class="stat-card">
    <div class="stat-icon green">💵</div>
    <div>
      <div class="stat-value">₹<?= number_format($codTotal,0) ?></div>
      <div class="stat-label">COD Total</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue">📲</div>
    <div>
      <div class="stat-value">₹<?= number_format($upiTotal,0) ?></div>
      <div class="stat-label">UPI Total</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon yellow">💳</div>
    <div>
      <div class="stat-value">₹<?= number_format($cardTotal,0) ?></div>
      <div class="stat-label">Card Total</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon red">⏳</div>
    <div>
      <div class="stat-value">₹<?= number_format($pendingTotal,0) ?></div>
      <div class="stat-label">Pending (COD)</div>
    </div>
  </div>
</div>

<!-- Payments Table -->
<div class="card">
  <div class="card-header"><h3>All Transactions</h3></div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Order ID</th><th>Customer</th><th>Method</th><th>Amount</th><th>Status</th><th>Ref / Transaction</th><th>Date</th></tr>
        </thead>
        <tbody>
          <?php if(empty($payments)): ?>
          <tr><td colspan="8" class="text-center text-muted" style="padding:28px">No payments yet.</td></tr>
          <?php else: ?>
          <?php foreach($payments as $p): ?>
          <tr>
            <td><?= $p['id'] ?></td>
            <td><strong style="color:var(--primary)"><?= htmlspecialchars($p['order_code']) ?></strong></td>
            <td><?= htmlspecialchars($p['customer_name']) ?></td>
            <td>
              <?php
              $icons = ['cod'=>'💵','upi'=>'📲','card'=>'💳'];
              $colors = ['cod'=>'badge-grey','upi'=>'badge-blue','card'=>'badge-yellow'];
              ?>
              <span class="badge <?= $colors[$p['method']]??'badge-grey' ?>">
                <?= $icons[$p['method']]??'' ?> <?= strtoupper($p['method']) ?>
              </span>
            </td>
            <td><strong>₹<?= number_format($p['amount'],2) ?></strong></td>
            <td>
              <?php if($p['status']==='completed'): ?>
                <span class="badge badge-green">✓ Completed</span>
              <?php elseif($p['status']==='pending'): ?>
                <span class="badge badge-yellow">⏳ Pending</span>
              <?php else: ?>
                <span class="badge badge-red">✗ Failed</span>
              <?php endif; ?>
            </td>
            <td style="font-size:13px;color:var(--text-lite)"><?= $p['transaction_ref'] ? htmlspecialchars($p['transaction_ref']) : '—' ?></td>
            <td style="font-size:12px;color:var(--text-lite)"><?= date('d M Y, h:i A', strtotime($p['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php adminFooter(); ?>
