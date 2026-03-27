<?php
require_once 'config/db.php';

$db = getDB();

$queries = [
    "ALTER TABLE products ADD COLUMN veg_type ENUM('veg','non_veg','egg') DEFAULT 'veg'",
    "ALTER TABLE products ADD COLUMN mfg_date DATE NULL",
    "ALTER TABLE products ADD COLUMN expiry_date DATE NULL",
    "ALTER TABLE products ADD COLUMN shelf_life VARCHAR(100) NULL",
    
    "CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        user_id INT NOT NULL,
        rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
        review TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",

    "ALTER TABLE orders ADD COLUMN picked_at DATETIME NULL",
    "ALTER TABLE orders ADD COLUMN delivered_at DATETIME NULL"
];

$success = 0;
$errors = 0;

foreach ($queries as $q) {
    try {
        $db->exec($q);
        echo "SUCCESS: " . substr($q, 0, 50) . "...\n";
        $success++;
    } catch (PDOException $e) {
        // Ignore duplicate column errors
        if (strpos($e->getMessage(), 'Duplicate column name') !== false || strpos($e->getMessage(), 'already exists') !== false) {
            echo "SKIPPED (already exists): " . substr($q, 0, 50) . "...\n";
            $success++; // counts as success since it's already there
        } else {
            echo "ERROR: " . $e->getMessage() . "\nQuery: " . $q . "\n";
            $errors++;
        }
    }
}

echo "\nCompleted schema update with $success successes and $errors errors.\n";
?>
