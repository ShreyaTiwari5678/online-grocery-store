<?php
session_start();
require 'config/db.php';
$db = getDB();
$pass = password_hash('admin123', PASSWORD_DEFAULT);
$db->exec("UPDATE admins SET password='$pass' WHERE email='admin@supermart.com'");

// Create if not exists just in case
$stmt = $db->prepare("SELECT * FROM admins WHERE email='admin@supermart.com'");
$stmt->execute();
if (!$stmt->fetch()) {
    $db->exec("INSERT INTO admins (name, email, password) VALUES ('Admin', 'admin@supermart.com', '$pass')");
}

echo "Admin password reset successfully to: admin123\n";
