<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php?role=admin'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();

if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $db->prepare("DELETE FROM reviews WHERE id=?")->execute([$delId]);
    header('Location: reviews.php?msg=deleted'); exit;
}

$stmt = $db->query("
    SELECT r.*, p.name as product_name, p.image, u.name as user_name, u.email as user_email 
    FROM reviews r 
    JOIN products p ON r.product_id=p.id 
    JOIN users u ON r.user_id=u.id 
    ORDER BY r.created_at DESC
");
$reviews = $stmt->fetchAll();

$successMsg = isset($_GET['msg']) && $_GET['msg']==='deleted' ? 'Review deleted successfully.' : '';
adminHeader('Reviews', 'reviews');
?>

<div class="page-header-row mb-2">
  <div class="page-header" style="margin-bottom:0">
    <h1>⭐ Product Reviews</h1>
    <p><?= count($reviews) ?> reviews found</p>
  </div>
</div>

<?php if($successMsg): ?><div class="alert alert-success">✅ <?= htmlspecialchars($successMsg) ?></div><?php endif; ?>

<div class="card">
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Product</th>
            <th>Customer</th>
            <th>Rating</th>
            <th>Review</th>
            <th>Date</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($reviews)): ?>
          <tr><td colspan="6" class="text-center text-muted" style="padding:28px">No reviews yet.</td></tr>
          <?php else: ?>
          <?php foreach($reviews as $r):
            $imgSrc = (!empty($r['image']) && file_exists('../' . $r['image'])) ? '../' . $r['image'] : null;
          ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:12px">
                <?php if($imgSrc): ?>
                  <img src="<?= htmlspecialchars($imgSrc) ?>" alt="product" style="width:40px;height:40px;object-fit:cover;border-radius:6px;border:1px solid var(--border)">
                <?php else: ?>
                  <div style="width:40px;height:40px;border-radius:6px;background:var(--bg-page);display:flex;align-items:center;justify-content:center;font-size:18px;border:1px solid var(--border)">🛒</div>
                <?php endif; ?>
                <div>
                  <div style="font-weight:600"><?= htmlspecialchars($r['product_name']) ?></div>
                  <div style="font-size:12px;color:var(--text-lite)">ID: <?= $r['product_id'] ?></div>
                </div>
              </div>
            </td>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($r['user_name']) ?></div>
              <div style="font-size:12px;color:var(--text-lite)"><?= htmlspecialchars($r['user_email']) ?></div>
            </td>
            <td>
              <div style="color:#ffc107;font-size:14px;letter-spacing:1px">
                <?= str_repeat('★', $r['rating']) ?><?= str_repeat('☆', 5 - $r['rating']) ?>
              </div>
            </td>
            <td style="max-width:300px">
              <?php if(!empty($r['review'])): ?>
                <div style="font-size:13px;color:var(--text-dark);line-height:1.4"><?= nl2br(htmlspecialchars($r['review'])) ?></div>
              <?php else: ?>
                <span style="color:var(--text-lite);font-style:italic;font-size:12px">No text review</span>
              <?php endif; ?>
            </td>
            <td>
              <div style="font-size:13px"><?= date('M d, Y', strtotime($r['created_at'])) ?></div>
              <div style="font-size:11px;color:var(--text-lite)"><?= date('h:i A', strtotime($r['created_at'])) ?></div>
            </td>
            <td>
              <a href="reviews.php?delete=<?= $r['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this review permenantly?')">🗑️ Delete</a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php adminFooter(); ?>
