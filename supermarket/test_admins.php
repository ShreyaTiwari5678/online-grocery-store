<?php
require 'config/db.php';
$db = getDB();
$admins = $db->query('SELECT * FROM admins')->fetchAll();
print_r($admins);
