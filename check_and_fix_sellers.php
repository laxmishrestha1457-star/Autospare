<?php
require_once 'config/database.php';

echo "<h2>Checking and Fixing Seller Accounts</h2>";

// Check existing sellers
$sellers_result = $conn->query("SELECT id, username, email, first_name, last_name, role FROM users WHERE role = 'seller'");
$existing_sellers = [];

if ($sellers_result) {
    $existing_sellers = $sellers_result->fetch_all(MYSQLI_ASSOC);
    echo "<h3>Existing Sellers:</h3>";
    echo "<ul>";
    foreach ($existing_sellers as $seller) {
        echo "<li>ID: {$seller['id']} - {$seller['first_name']} {$seller['last_name']} ({$seller['email']})</li>";
    }
    echo "</ul>";
}

// If no sellers exist, create some realistic seller accounts
if (empty($existing_sellers)) {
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
    
    echo "<h3>Seller accounts created successfully!</h3>";
} else {
    echo "<h3>✅ Seller accounts already exist.</h3>";
}

// Check products and their seller assignments
echo "<h3>Checking Product-Seller Assignments:</h3>";
$products_result = $conn->query("
    SELECT p.id, p.name, p.seller_id, u.first_name, u.last_name 
    FROM products p 
    LEFT JOIN users u ON p.seller_id = u.id 
    ORDER BY p.id 
    LIMIT 10
");

if ($products_result) {
    $products = $products_result->fetch_all(MYSQLI_ASSOC);
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Product ID</th><th>Product Name</th><th>Seller ID</th><th>Seller Name</th></tr>";
    
    foreach ($products as $product) {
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

// Fix products with invalid seller IDs
echo "<h3>Fixing Products with Invalid Seller IDs:</h3>";
$valid_sellers_result = $conn->query("SELECT id FROM users WHERE role = 'seller'");
$valid_seller_ids = [];

if ($valid_sellers_result) {
    $valid_sellers = $valid_sellers_result->fetch_all(MYSQLI_ASSOC);
    foreach ($valid_sellers as $seller) {
        $valid_seller_ids[] = $seller['id'];
    }
}

if (!empty($valid_seller_ids)) {
    $valid_seller_ids_str = implode(',', $valid_seller_ids);
    $random_seller_id = $valid_seller_ids[array_rand($valid_seller_ids)];
    
    $fix_result = $conn->query("
        UPDATE products 
        SET seller_id = $random_seller_id 
        WHERE seller_id NOT IN ($valid_seller_ids_str) OR seller_id IS NULL
    ");
    
    if ($fix_result) {
        $affected_rows = $conn->affected_rows;
        if ($affected_rows > 0) {
            echo "<p>✅ Fixed $affected_rows products with invalid seller IDs</p>";
        } else {
            echo "<p>✅ All products have valid seller IDs</p>";
        }
    } else {
        echo "<p>❌ Error fixing products: {$conn->error}</p>";
    }
}

echo "<h3>✅ Seller check and fix completed!</h3>";
echo "<p><a href='index.php'>Go to Homepage</a></p>";
?> 