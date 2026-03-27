<?php
require_once 'config/db.php';
$db = getDB();

echo "<h2>Applying Phase 3 Database Updates</h2>";
$queries = [
    "ALTER TABLE products ADD pricing_unit_type ENUM('per_kg', 'per_gram', 'per_piece', 'per_dozen', 'per_liter') DEFAULT 'per_piece'",
    "ALTER TABLE products MODIFY stock DECIMAL(10,3) DEFAULT 0",
    "ALTER TABLE order_items MODIFY quantity DECIMAL(10,3) NOT NULL"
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

// Convert existing unit descriptions if they somewhat match to establish a baseline
try {
    $db->exec("UPDATE products SET pricing_unit_type = 'per_kg' WHERE unit LIKE '%kg%'");
    $db->exec("UPDATE products SET pricing_unit_type = 'per_liter' WHERE unit LIKE '%L%' OR unit LIKE '%litre%' OR unit LIKE '%ml%'");
    $db->exec("UPDATE products SET pricing_unit_type = 'per_gram' WHERE unit LIKE '%g' AND unit NOT LIKE '%kg%'");
    echo "<p>✅ SUCCESS: Auto-assigned unit types to existing products</p>";
} catch (PDOException $e) {}

echo "<h3>Phase 3 DB Update Complete</h3>";
?>
