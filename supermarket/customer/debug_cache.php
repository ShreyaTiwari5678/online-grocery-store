<?php
// Clear PHP opcache and show debug info
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "✅ Opcache cleared!<br>";
}
$uType = 'per_gram';
echo "Test strpos gram: " . (strpos($uType, 'gram') !== false ? 'YES' : 'NO') . "<br>";
$uType2 = 'gram';
echo "Test 'gram' value: " . (strpos($uType2, 'gram') !== false ? 'YES' : 'NO') . "<br>";
?>
<br><a href="product_details.php?id=1" style="color:green">→ Go to product 1</a><br>
<a href="product_details.php?id=4" style="color:green">→ Go to product 4</a>
