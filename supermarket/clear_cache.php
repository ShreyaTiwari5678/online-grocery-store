<?php
// Clear PHP opcache to force re-compilation of PHP files
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "✅ Opcache cleared successfully!<br>";
} else {
    echo "ℹ️ Opcache not enabled or not available.<br>";
}
echo "✅ All PHP files will be re-compiled on next request.<br>";
echo '<a href="/supermarket/customer/product_details.php?id=1">🔗 Go to Product Details</a>';
