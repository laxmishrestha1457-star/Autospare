<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>Testing Index Page Data</h1>";

// Test database connection
if ($conn) {
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Database connection failed</p>";
    exit;
}

// Test categories
echo "<h2>Categories Test</h2>";
$categories = getAllCategories($conn);
echo "<p>Categories found: " . count($categories) . "</p>";
foreach ($categories as $cat) {
    echo "- " . $cat['name'] . "<br>";
}

// Test featured products
echo "<h2>Featured Products Test</h2>";
$products = getFeaturedProducts($conn);
echo "<p>Featured products found: " . count($products) . "</p>";
foreach ($products as $prod) {
    echo "- " . $prod['name'] . " (रु " . number_format($prod['price'], 0) . ")<br>";
}

// Test statistics
echo "<h2>Statistics Test</h2>";
$total_products = 0;
$products_result = $conn->query("SELECT COUNT(*) as count FROM products WHERE is_approved = 1 AND status = 'active'");
if ($products_result) {
    $total_products = $products_result->fetch_assoc()['count'];
}
echo "<p>Total products: " . $total_products . "</p>";

$total_categories = 0;
$categories_result = $conn->query("SELECT COUNT(*) as count FROM categories");
if ($categories_result) {
    $total_categories = $categories_result->fetch_assoc()['count'];
}
echo "<p>Total categories: " . $total_categories . "</p>";

$total_sellers = 0;
$sellers_result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'seller'");
if ($sellers_result) {
    $total_sellers = $sellers_result->fetch_assoc()['count'];
}
echo "<p>Total sellers: " . $total_sellers . "</p>";

// Check if products table has data
echo "<h2>Database Tables Check</h2>";
$tables = ['categories', 'products', 'users'];
foreach ($tables as $table) {
    $result = $conn->query("SELECT COUNT(*) as count FROM $table");
    if ($result) {
        $count = $result->fetch_assoc()['count'];
        echo "<p>Table '$table': $count records</p>";
    } else {
        echo "<p style='color: red;'>Table '$table': Error</p>";
    }
}

// Check if products are approved
echo "<h2>Product Status Check</h2>";
$approved_products = $conn->query("SELECT COUNT(*) as count FROM products WHERE is_approved = 1");
if ($approved_products) {
    $approved_count = $approved_products->fetch_assoc()['count'];
    echo "<p>Approved products: $approved_count</p>";
}

$active_products = $conn->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
if ($active_products) {
    $active_count = $active_products->fetch_assoc()['count'];
    echo "<p>Active products: $active_count</p>";
}

$both_conditions = $conn->query("SELECT COUNT(*) as count FROM products WHERE is_approved = 1 AND status = 'active'");
if ($both_conditions) {
    $both_count = $both_conditions->fetch_assoc()['count'];
    echo "<p>Products with both conditions: $both_count</p>";
}
?> 