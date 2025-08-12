<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "Testing database connection...\n";

// Check if connection is successful
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "Database connection successful!\n\n";

// Check users table
$users_query = "SELECT id, username, email, role FROM users";
$users_result = $conn->query($users_query);

echo "Users in database:\n";
if ($users_result && $users_result->num_rows > 0) {
    while ($row = $users_result->fetch_assoc()) {
        echo "ID: {$row['id']}, Username: {$row['username']}, Email: {$row['email']}, Role: {$row['role']}\n";
    }
} else {
    echo "No users found in database.\n";
}

echo "\n";

// Check categories table
$categories_query = "SELECT id, name FROM categories";
$categories_result = $conn->query($categories_query);

echo "Categories in database:\n";
if ($categories_result && $categories_result->num_rows > 0) {
    while ($row = $categories_result->fetch_assoc()) {
        echo "ID: {$row['id']}, Name: {$row['name']}\n";
    }
} else {
    echo "No categories found in database.\n";
}

echo "\n";

// Check products table with more details
$products_query = "SELECT id, name, price, seller_id, category_id, is_approved, status FROM products LIMIT 10";
$products_result = $conn->query($products_query);

echo "Products in database (first 10):\n";
if ($products_result && $products_result->num_rows > 0) {
    while ($row = $products_result->fetch_assoc()) {
        echo "ID: {$row['id']}, Name: {$row['name']}, Price: {$row['price']}, Seller ID: {$row['seller_id']}, Category ID: {$row['category_id']}, Approved: {$row['is_approved']}, Status: {$row['status']}\n";
    }
} else {
    echo "No products found in database.\n";
}

echo "\nTotal products: " . $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'] . "\n";
echo "Approved products: " . $conn->query("SELECT COUNT(*) as count FROM products WHERE is_approved = 1")->fetch_assoc()['count'] . "\n";
echo "Active products: " . $conn->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'")->fetch_assoc()['count'] . "\n";
echo "Approved and active products: " . $conn->query("SELECT COUNT(*) as count FROM products WHERE is_approved = 1 AND status = 'active'")->fetch_assoc()['count'] . "\n";

// Test the getProductById function
echo "\nTesting getProductById function:\n";
$test_product = getProductById($conn, 1);
if ($test_product) {
    echo "Product 1 found: " . $test_product['name'] . "\n";
} else {
    echo "Product 1 not found\n";
}

// Test the getFeaturedProducts function
echo "\nTesting getFeaturedProducts function:\n";
$featured_products = getFeaturedProducts($conn);
echo "Featured products count: " . count($featured_products) . "\n";
?> 