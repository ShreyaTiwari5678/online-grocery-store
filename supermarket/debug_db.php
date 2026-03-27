<?php
require_once 'config/db.php';
$db = getDB();
echo "DRIVER: " . get_class($db) . "\n";
echo "DB: " . $db->query("SELECT DATABASE()")->fetchColumn() . "\n";
$tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "TABLES: " . implode(", ", $tables) . "\n";
?>
