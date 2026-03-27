<?php
$conn = new mysqli('localhost', 'root', '', 'supermart_db');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Try to create the table
$sql = "CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    store_lat VARCHAR(50) DEFAULT '28.6139',
    store_lng VARCHAR(50) DEFAULT '77.2090'
)";

if ($conn->query($sql) === TRUE) {
    echo "TABLE SETTINGS CREATED SUCCESSFULLY.\n";
} else {
    echo "ERROR CREATING TABLE: " . $conn->error . "\n";
}

$conn->query("ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_lat VARCHAR(50) DEFAULT NULL");
$conn->query("ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_lng VARCHAR(50) DEFAULT NULL");
$conn->query("ALTER TABLE orders ADD COLUMN IF NOT EXISTS store_lat VARCHAR(50) DEFAULT NULL");
$conn->query("ALTER TABLE orders ADD COLUMN IF NOT EXISTS store_lng VARCHAR(50) DEFAULT NULL");
$conn->query("ALTER TABLE orders ADD COLUMN IF NOT EXISTS distance_km DECIMAL(6,2) DEFAULT NULL");
$conn->query("ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_fee DECIMAL(10,2) DEFAULT 0.00");

$conn->query("ALTER TABLE delivery_partners ADD COLUMN IF NOT EXISTS current_lat VARCHAR(50) DEFAULT NULL");
$conn->query("ALTER TABLE delivery_partners ADD COLUMN IF NOT EXISTS current_lng VARCHAR(50) DEFAULT NULL");
$conn->query("ALTER TABLE delivery_partners ADD COLUMN IF NOT EXISTS last_location_update TIMESTAMP NULL DEFAULT NULL");

echo "MIGRATION QUERIES EXECUTED. CHECKING TABLES:\n";
$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_row()) {
    echo "- " . $row[0] . "\n";
}
?>
