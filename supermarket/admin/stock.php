<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php?role=admin'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();

$products = $db->query("
    SELECT p.*, c.name as cat_name,
           COALESCE((SELECT SUM(oi.quantity) FROM order_items oi WHERE oi.product_id=p.id),0) as total_sold
    FROM products p 
    JOIN categories c ON p.category_id=c.id
    ORDER BY p.stock ASC, p.name
")->fetchAll();

$lowStockCount = 0;
foreach ($products as $p) { if ($p['stock'] <= 5) $lowStockCount++; }

adminHeader('Stock', 'stock');
?>

<div class="page-header-row mb-2">
  <div class="page-header" style="margin-bottom:0">
    <h1>📦 Stock Management</h1>
    <p><?= $lowStockCount > 0 ? "⚠️ $lowStockCount low-stock items need restocking!" : 'All stock levels are healthy.' ?></p>
  </div>
  <a href="products.php?action=add" class="btn btn-primary">+ Restock via Products</a>
</div>

<?php if($lowStockCount > 0): ?>
<div class="alert alert-warning">⚠️ <strong><?= $lowStockCount ?> product(s)</strong> are low on stock (5 or less). Please restock via the <a href="products.php" style="font-weight:700">Products page</a>.</div>
<?php endif; ?>

<div class="card">
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>ID</th><th>Product</th><th>Category</th><th>Price</th><th>Available Stock</th><th>Sold</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php foreach($products as $p): ?>
          <tr>
            <td><?= $p['id'] ?></td>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($p['name']) ?></div>
              <div style="font-size:12px;color:var(--text-lite)"><?= htmlspecialchars($p['unit']) ?></div>
            </td>
            <td><?= htmlspecialchars($p['cat_name']) ?></td>
            <td>₹<?= number_format($p['price'],2) ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:8px">
                <div style="flex:1;background:var(--border);border-radius:100px;height:6px;min-width:60px;overflow:hidden">
                  <?php $pct = min(100, ($p['stock'] / max(1, $p['stock'] + $p['total_sold'])) * 100); ?>
                  <div style="width:<?= $pct ?>%;height:100%;background:<?= $p['stock']<=0?'var(--danger)':($p['stock']<=5?'var(--warning)':'var(--primary)') ?>;border-radius:100px"></div>
                </div>
                <span style="font-weight:700;min-width:28px;text-align:right"><?= $p['stock'] ?></span>
              </div>
            </td>
            <td style="font-weight:600;color:var(--primary)"><?= $p['total_sold'] ?></td>
            <td>
              <?php if($p['stock'] <= 0): ?>
                <span class="badge badge-red">Out of Stock</span>
              <?php elseif($p['stock'] <= 5): ?>
                <span class="badge badge-yellow">⚠️ Low Stock</span>
              <?php elseif($p['stock'] <= 20): ?>
                <span class="badge badge-blue">Medium</span>
              <?php else: ?>
                <span class="badge badge-green">Good</span>
              <?php endif; ?>
            </td>
            <td><a href="products.php?edit=<?= $p['id'] ?>" class="btn btn-outline btn-sm">✏️ Restock</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php adminFooter(); ?>
