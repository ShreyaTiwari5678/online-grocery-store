<?php
require_once 'config/db.php';
$db = getDB();

try {
    $db->exec("
        CREATE TABLE IF NOT EXISTS settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            store_lat VARCHAR(50) DEFAULT '28.6139',
            store_lng VARCHAR(50) DEFAULT '77.2090'
        );
    ");

    $chk = $db->query("SELECT COUNT(*) FROM settings")->fetchColumn();
    if ($chk == 0) {
        $db->exec("INSERT INTO settings (store_lat, store_lng) VALUES ('28.6139', '77.2090')");
        echo "Inserted default store coordinates.\n";
    }

    $db->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_lat VARCHAR(50) DEFAULT NULL");
    $db->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_lng VARCHAR(50) DEFAULT NULL");
    $db->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS store_lat VARCHAR(50) DEFAULT NULL");
    $db->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS store_lng VARCHAR(50) DEFAULT NULL");
    $db->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS distance_km DECIMAL(6,2) DEFAULT NULL");
    $db->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_fee DECIMAL(10,2) DEFAULT 0.00");

    $db->exec("ALTER TABLE delivery_partners ADD COLUMN IF NOT EXISTS current_lat VARCHAR(50) DEFAULT NULL");
    $db->exec("ALTER TABLE delivery_partners ADD COLUMN IF NOT EXISTS current_lng VARCHAR(50) DEFAULT NULL");
    $db->exec("ALTER TABLE delivery_partners ADD COLUMN IF NOT EXISTS last_location_update TIMESTAMP NULL DEFAULT NULL");

    echo "Migration successful!\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>
