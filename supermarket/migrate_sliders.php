<?php
require 'config/db.php';
$db = getDB();
try {
  $sql = "CREATE TABLE IF NOT EXISTS slider_ads (
      id INT AUTO_INCREMENT PRIMARY KEY,
      heading VARCHAR(255) NOT NULL,
      subheading VARCHAR(255),
      image_path VARCHAR(255) NOT NULL,
      is_active TINYINT(1) DEFAULT 1,
      sort_order INT DEFAULT 0,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  )";
  $db->exec($sql);

  // Insert default if empty
  $chk = $db->query("SELECT COUNT(*) FROM slider_ads")->fetchColumn();
  if($chk == 0) {
      $db->exec("INSERT INTO slider_ads (heading, subheading, image_path, sort_order) VALUES 
      ('Farm Fresh Veggies 🥦', 'Get 20% OFF on organic vegetables today!', 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1200&h=400', 1),
      ('Dairy Daily 🥛', 'Buy 1 Get 1 Free on all premium milk.', 'https://images.unsplash.com/photo-1550989460-0adf9ea622e2?auto=format&fit=crop&q=80&w=1200&h=400', 2),
      ('Midnight Cravings 🍟', 'Stock up on chips, nachos and cold drinks.', 'https://images.unsplash.com/photo-1604147706283-d7119f5a133f?auto=format&fit=crop&q=80&w=1200&h=400', 3)");
  }
  echo "SUCCESS";
} catch(Exception $e) {
  echo "ERROR: " . $e->getMessage();
}
?>
