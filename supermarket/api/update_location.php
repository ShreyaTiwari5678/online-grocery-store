<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['delivery_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lat = $_POST['lat'] ?? '';
    $lng = $_POST['lng'] ?? '';
    $deliveryId = $_SESSION['delivery_id'];

    if ($lat && $lng) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE delivery_partners SET current_lat=?, current_lng=?, last_location_update=NOW() WHERE id=?");
        if ($stmt->execute([$lat, $lng, $deliveryId])) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database update failed']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Missing coordinates']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid Request']);
}
?>
