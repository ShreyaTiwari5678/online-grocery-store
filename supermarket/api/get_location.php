<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$orderId = $_GET['order_id'] ?? 0;
$userId = $_SESSION['user_id'];

$db = getDB();

$stmt = $db->prepare("
    SELECT o.id as order_id, o.store_lat, o.store_lng, o.delivery_lat, o.delivery_lng, o.status, dp.name as dp_name, dp.phone as dp_phone, dp.current_lat, dp.current_lng 
    FROM orders o 
    LEFT JOIN delivery_partners dp ON o.delivery_partner_id = dp.id 
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$orderId, $userId]);
$data = $stmt->fetch();

if ($data) {
    // Fetch items
    $itemsStmt = $db->prepare("SELECT oi.quantity, p.name, p.unit, p.image, oi.price FROM order_items oi JOIN products p ON oi.product_id=p.id WHERE oi.order_id=?");
    $itemsStmt->execute([$orderId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'status' => $data['status'],
        'store' => ['lat' => $data['store_lat'], 'lng' => $data['store_lng']],
        'customer' => ['lat' => $data['delivery_lat'], 'lng' => $data['delivery_lng']],
        'partner' => [
            'lat'   => $data['current_lat'], 
            'lng'   => $data['current_lng'],
            'name'  => $data['dp_name'],
            'phone' => $data['dp_phone']
        ],
        'items' => $items
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
}
?>
