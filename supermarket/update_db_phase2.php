<?php
require_once 'config/db.php';
$db = getDB();

echo "<h2>Applying Phase 2 Database Updates</h2>";
$queries = [
    "ALTER TABLE categories ADD show_veg_tag TINYINT(1) DEFAULT 1",
    "ALTER TABLE orders ADD coupon_code VARCHAR(50) NULL",
    "ALTER TABLE orders ADD discount_amount DECIMAL(10,2) DEFAULT 0"
];

foreach ($queries as $q) {
    try {
        $db->exec($q);
        echo "<p>✅ SUCCESS: $q</p>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') !== false || strpos($e->getMessage(), 'already exists') !== false) {
            echo "<p>🆗 SKIPPED (Already exists): $q</p>";
        } else {
            echo "<p style='color:red'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
}
echo "<h3>Phase 2 DB Update Complete</h3>";
?>
