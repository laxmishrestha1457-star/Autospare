<?php
require_once 'config/database.php';

// Fetch all approved and active products
$sql = "SELECT * FROM products WHERE is_approved = 1 AND status = 'active'";
$result = $conn->query($sql);

if (!$result) {
    die("Query failed: " . $conn->error);
}

$products = $result->fetch_all(MYSQLI_ASSOC);

echo "<h2>Product Debug Test</h2>";
if (empty($products)) {
    echo "<div style='color:red;'>No products found in DB!</div>";
} else {
    echo "<ul>";
    foreach ($products as $product) {
        echo "<li>";
        echo "<strong>" . htmlspecialchars($product['name']) . "</strong> - ";
        echo "Price: " . htmlspecialchars($product['price']) . " - ";
        echo "Image: " . htmlspecialchars($product['image']);
        echo "</li>";
    }
    echo "</ul>";
}
?>