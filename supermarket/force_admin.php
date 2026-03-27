<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require 'config/db.php';
try {
    $db = getDB();
    // check if admin table exists
    $tables = $db->query("SHOW TABLES LIKE 'admins'")->fetchAll();
    if (empty($tables)) {
        echo "Table admins does not exist!\n";
        exit;
    }
    
    $hash = password_hash('admin123', PASSWORD_BCRYPT);
    $check = $db->query("SELECT * FROM admins WHERE email = 'admin@supermart.com'")->fetch();
    
    if (!$check) {
        $db->prepare("INSERT INTO admins (name, email, password) VALUES (?, ?, ?)")
           ->execute(['Super Admin', 'admin@supermart.com', $hash]);
        echo "Admin created successfully.\n";
    } else {
        $db->prepare("UPDATE admins SET password = ? WHERE email = 'admin@supermart.com'")
           ->execute([$hash]);
        echo "Admin password updated successfully.\n";
    }
    
    $admins = $db->query("SELECT * FROM admins")->fetchAll();
    print_r($admins);
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
