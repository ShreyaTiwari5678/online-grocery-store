<?php
require_once 'config/db.php';
$db = getDB();

echo "<h2>Fixing Database and Admin Account...</h2>";

try {
    // 1. Ensure Admins table exists (just in case they wiped it entirely)
    $db->exec("CREATE TABLE IF NOT EXISTS admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // 2. Fix the Admin Account
    $pass = password_hash('admin123', PASSWORD_DEFAULT);
    
    $stmt = $db->prepare("SELECT * FROM admins WHERE email='admin@supermart.com'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $db->exec("INSERT INTO admins (name, email, password) VALUES ('Admin', 'admin@supermart.com', '$pass')");
        echo "<p>✅ Admin account created!</p>";
    } else {
        $db->exec("UPDATE admins SET password='$pass' WHERE email='admin@supermart.com'");
        echo "<p>✅ Admin password reset!</p>";
    }
    echo "<p><strong>Your Admin Login:</strong> admin@supermart.com / admin123</p>";

    // 3. Ensure all new columns exist (from update_db.php)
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

    echo "<h3>Applying Feature Updates...</h3><ul>";
    foreach ($queries as $q) {
        try {
            $db->exec($q);
            echo "<li>✅ SUCCESS: " . htmlspecialchars(substr($q, 0, 60)) . "...</li>";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column name') !== false || strpos($e->getMessage(), 'already exists') !== false) {
                echo "<li>🆗 SKIPPED (Already exists): " . htmlspecialchars(substr($q, 0, 60)) . "...</li>";
            } else {
                // Table might not exist if they didn't import the base SQL
                echo "<li style='color:red'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</li>";
            }
        }
    }
    echo "</ul>";

    echo "<h2 style='color:green'>🎉 All Done! You can now log into the Admin Panel.</h2>";
    echo "<a href='login.php?role=admin' style='padding:10px 20px;background:green;color:white;text-decoration:none;border-radius:5px;'>Go to Login</a>";

} catch (PDOException $e) {
    echo "<h2 style='color:red'>Critical Error: " . $e->getMessage() . "</h2>";
    echo "<p>Did you import the base tables (like products, users, orders)? Please run setup.php first if you have no tables.</p>";
}
?>
