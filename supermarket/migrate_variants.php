<?php
$conn = new mysqli('localhost', 'root', '', 'supermart_db');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 1. Create product_variants table
$sqlVariants = "CREATE TABLE IF NOT EXISTS product_variants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    size_name VARCHAR(50) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    mrp DECIMAL(10,2) DEFAULT NULL,
    stock INT DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)";
if ($conn->query($sqlVariants) === TRUE) {
    echo "TABLE product_variants CREATED SUCCESSFULLY.\n";
} else {
    echo "ERROR CREATING product_variants: " . $conn->error . "\n";
}

// 2. Alter order_items table to add variant_id
$sqlOrderItems = "ALTER TABLE order_items ADD COLUMN IF NOT EXISTS variant_id INT DEFAULT NULL";
if ($conn->query($sqlOrderItems) === TRUE) {
    echo "COLUMN variant_id ADDED TO order_items.\n";
} else {
    echo "ERROR ADDING variant_id TO order_items: " . $conn->error . "\n";
}

// Ensure the foreign key is added if it hasn't been already
$conn->query("ALTER TABLE order_items ADD CONSTRAINT fk_oi_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL");

echo "MIGRATION COMPLETE.\n";
$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_row()) {
    echo "- " . $row[0] . "\n";
}
?>
