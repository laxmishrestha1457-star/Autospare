<?php
require_once 'config/database.php';

echo "<h2>Fixing Seller Assignments for Products</h2>";

// First, let's check what sellers we have
$sellers_result = $conn->query("SELECT id, username, first_name, last_name FROM users WHERE role = 'seller'");
$sellers = [];

if ($sellers_result) {
    $sellers = $sellers_result->fetch_all(MYSQLI_ASSOC);
    echo "<h3>Available Sellers:</h3>";
    echo "<ul>";
    foreach ($sellers as $seller) {
        echo "<li>ID: {$seller['id']} - {$seller['first_name']} {$seller['last_name']} ({$seller['username']})</li>";
    }
    echo "</ul>";
}

if (empty($sellers)) {
    echo "<h3>No sellers found. Creating realistic seller accounts...</h3>";
    
    $realistic_sellers = [
        [
            'username' => 'autoparts_nepal',
            'email' => 'info@autopartsnepal.com',
            'password' => password_hash('seller123', PASSWORD_DEFAULT),
            'first_name' => 'Rajesh',
            'last_name' => 'Shrestha',
            'role' => 'seller',
            'is_active' => 1,
            'email_verified' => 1
        ],
        [
            'username' => 'spare_king',
            'email' => 'sales@spareking.com',
            'password' => password_hash('seller123', PASSWORD_DEFAULT),
            'first_name' => 'Sita',
            'last_name' => 'Tamang',
            'role' => 'seller',
            'is_active' => 1,
            'email_verified' => 1
        ],
        [
            'username' => 'auto_zone',
            'email' => 'contact@autozone.com',
            'password' => password_hash('seller123', PASSWORD_DEFAULT),
            'first_name' => 'Bikash',
            'last_name' => 'Gurung',
            'role' => 'seller',
            'is_active' => 1,
            'email_verified' => 1
        ],
        [
            'username' => 'parts_plus',
            'email' => 'info@partsplus.com',
            'password' => password_hash('seller123', PASSWORD_DEFAULT),
            'first_name' => 'Anita',
            'last_name' => 'Thapa',
            'role' => 'seller',
            'is_active' => 1,
            'email_verified' => 1
        ],
        [
            'username' => 'moto_spares',
            'email' => 'sales@motospares.com',
            'password' => password_hash('seller123', PASSWORD_DEFAULT),
            'first_name' => 'Dinesh',
            'last_name' => 'Karki',
            'role' => 'seller',
            'is_active' => 1,
            'email_verified' => 1
        ]
    ];
    
    foreach ($realistic_sellers as $seller_data) {
        $sql = "INSERT INTO users (username, email, password, first_name, last_name, role, is_active, email_verified, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssii", 
            $seller_data['username'],
            $seller_data['email'],
            $seller_data['password'],
            $seller_data['first_name'],
            $seller_data['last_name'],
            $seller_data['role'],
            $seller_data['is_active'],
            $seller_data['email_verified']
        );
        
        if ($stmt->execute()) {
            echo "<p>✅ Created seller: {$seller_data['first_name']} {$seller_data['last_name']} (ID: {$conn->insert_id})</p>";
        } else {
            echo "<p>❌ Failed to create seller: {$seller_data['first_name']} {$seller_data['last_name']} - {$conn->error}</p>";
        }
    }
    
    // Refresh sellers list
    $sellers_result = $conn->query("SELECT id, username, first_name, last_name FROM users WHERE role = 'seller'");
    if ($sellers_result) {
        $sellers = $sellers_result->fetch_all(MYSQLI_ASSOC);
    }
}

// Now let's get all products and assign them to different sellers
$products_result = $conn->query("SELECT id, name, seller_id FROM products ORDER BY id");
$products = [];

if ($products_result) {
    $products = $products_result->fetch_all(MYSQLI_ASSOC);
    echo "<h3>Current Product-Seller Assignments:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Product ID</th><th>Product Name</th><th>Current Seller ID</th></tr>";
    
    foreach ($products as $product) {
        echo "<tr>";
        echo "<td>{$product['id']}</td>";
        echo "<td>{$product['name']}</td>";
        echo "<td>{$product['seller_id']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Assign different sellers to different products
if (!empty($sellers) && !empty($products)) {
    echo "<h3>Reassigning Products to Different Sellers...</h3>";
    
    $seller_ids = array_column($sellers, 'id');
    $seller_count = count($seller_ids);
    
    foreach ($products as $index => $product) {
        // Distribute products evenly among sellers
        $new_seller_id = $seller_ids[$index % $seller_count];
        
        $update_sql = "UPDATE products SET seller_id = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ii", $new_seller_id, $product['id']);
        
        if ($update_stmt->execute()) {
            $seller_name = '';
            foreach ($sellers as $seller) {
                if ($seller['id'] == $new_seller_id) {
                    $seller_name = $seller['first_name'] . ' ' . $seller['last_name'];
                    break;
                }
            }
            echo "<p>✅ Product '{$product['name']}' assigned to {$seller_name}</p>";
        } else {
            echo "<p>❌ Failed to update product '{$product['name']}': {$conn->error}</p>";
        }
    }
}

// Verify the changes
echo "<h3>Verification - Updated Product-Seller Assignments:</h3>";
$verify_result = $conn->query("
    SELECT p.id, p.name, p.seller_id, u.first_name, u.last_name 
    FROM products p 
    LEFT JOIN users u ON p.seller_id = u.id 
    ORDER BY p.id 
    LIMIT 15
");

if ($verify_result) {
    $verify_products = $verify_result->fetch_all(MYSQLI_ASSOC);
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Product ID</th><th>Product Name</th><th>Seller ID</th><th>Seller Name</th></tr>";
    
    foreach ($verify_products as $product) {
        $seller_name = $product['first_name'] && $product['last_name'] 
            ? $product['first_name'] . ' ' . $product['last_name'] 
            : 'Unknown Seller';
        
        echo "<tr>";
        echo "<td>{$product['id']}</td>";
        echo "<td>{$product['name']}</td>";
        echo "<td>{$product['seller_id']}</td>";
        echo "<td>{$seller_name}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h3>✅ Seller assignments fixed successfully!</h3>";
echo "<p>Now each product will show different seller names from the database.</p>";
echo "<p><a href='index.php'>Go to Homepage</a> | <a href='products.php'>View Products</a></p>";
?> 