<?php
require_once 'config/database.php';

echo "<h2>Fixing Product Names and Seller Names</h2>";

// First, let's check current products
echo "<h3>Current Products in Database:</h3>";
$current_products = $conn->query("SELECT id, name, seller_id FROM products ORDER BY id LIMIT 10");
if ($current_products) {
    $products = $current_products->fetch_all(MYSQLI_ASSOC);
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Current Product Name</th><th>Seller ID</th></tr>";
    foreach ($products as $product) {
        echo "<tr><td>{$product['id']}</td><td>{$product['name']}</td><td>{$product['seller_id']}</td></tr>";
    }
    echo "</table>";
}

// Check current sellers
echo "<h3>Current Sellers in Database:</h3>";
$current_sellers = $conn->query("SELECT id, username, first_name, last_name, email FROM users WHERE role = 'seller'");
if ($current_sellers) {
    $sellers = $current_sellers->fetch_all(MYSQLI_ASSOC);
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Name</th><th>Email</th></tr>";
    foreach ($sellers as $seller) {
        echo "<tr><td>{$seller['id']}</td><td>{$seller['username']}</td><td>{$seller['first_name']} {$seller['last_name']}</td><td>{$seller['email']}</td></tr>";
    }
    echo "</table>";
}

// Create realistic product names if they don't exist
echo "<h3>Updating Product Names with Realistic Auto Parts...</h3>";

$realistic_products = [
    // Engine Parts
    ['id' => 1, 'name' => 'Honda City Engine Oil Filter', 'brand' => 'Honda', 'model' => 'City'],
    ['id' => 2, 'name' => 'Maruti Swift Air Filter Element', 'brand' => 'Maruti', 'model' => 'Swift'],
    ['id' => 3, 'name' => 'Hyundai i20 Fuel Filter', 'brand' => 'Hyundai', 'model' => 'i20'],
    ['id' => 4, 'name' => 'Toyota Innova Brake Pads Front', 'brand' => 'Toyota', 'model' => 'Innova'],
    ['id' => 5, 'name' => 'Mahindra XUV500 Brake Disc Rotors', 'brand' => 'Mahindra', 'model' => 'XUV500'],
    ['id' => 6, 'name' => 'Ford EcoSport Brake Fluid DOT 4', 'brand' => 'Ford', 'model' => 'EcoSport'],
    ['id' => 7, 'name' => 'Nissan Micra Shock Absorbers', 'brand' => 'Nissan', 'model' => 'Micra'],
    ['id' => 8, 'name' => 'Honda Amaze Clutch Disc', 'brand' => 'Honda', 'model' => 'Amaze'],
    ['id' => 9, 'name' => 'Maruti Dzire Timing Belt Kit', 'brand' => 'Maruti', 'model' => 'Dzire'],
    ['id' => 10, 'name' => 'Hyundai Verna Spark Plug Set', 'brand' => 'Hyundai', 'model' => 'Verna'],
    ['id' => 11, 'name' => 'Toyota Fortuner Radiator Fan', 'brand' => 'Toyota', 'model' => 'Fortuner'],
    ['id' => 12, 'name' => 'Mahindra Scorpio Fuel Pump', 'brand' => 'Mahindra', 'model' => 'Scorpio'],
    ['id' => 13, 'name' => 'Ford Figo Exhaust Muffler', 'brand' => 'Ford', 'model' => 'Figo'],
    ['id' => 14, 'name' => 'Nissan Sunny Battery', 'brand' => 'Nissan', 'model' => 'Sunny'],
    ['id' => 15, 'name' => 'Honda Jazz Alternator', 'brand' => 'Honda', 'model' => 'Jazz'],
    ['id' => 16, 'name' => 'Maruti Baleno Starter Motor', 'brand' => 'Maruti', 'model' => 'Baleno'],
    ['id' => 17, 'name' => 'Hyundai Creta Suspension Arms', 'brand' => 'Hyundai', 'model' => 'Creta'],
    ['id' => 18, 'name' => 'Toyota Glanza Wiper Blades', 'brand' => 'Toyota', 'model' => 'Glanza'],
    ['id' => 19, 'name' => 'Mahindra Thar LED Headlights', 'brand' => 'Mahindra', 'model' => 'Thar'],
    ['id' => 20, 'name' => 'Ford Endeavour Horn Assembly', 'brand' => 'Ford', 'model' => 'Endeavour']
];

// Update product names
foreach ($realistic_products as $product_data) {
    $update_sql = "UPDATE products SET name = ?, brand = ?, model = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("sssi", $product_data['name'], $product_data['brand'], $product_data['model'], $product_data['id']);
    
    if ($update_stmt->execute()) {
        echo "<p>✅ Updated Product ID {$product_data['id']}: {$product_data['name']}</p>";
    } else {
        echo "<p>❌ Failed to update Product ID {$product_data['id']}: {$conn->error}</p>";
    }
}

// Create realistic sellers if they don't exist
echo "<h3>Creating Realistic Seller Accounts...</h3>";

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

// Check if sellers exist, if not create them
$existing_sellers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'seller'")->fetch_assoc();
if ($existing_sellers['count'] == 0) {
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
} else {
    echo "<p>✅ Seller accounts already exist.</p>";
}

// Get all seller IDs
$seller_ids_result = $conn->query("SELECT id FROM users WHERE role = 'seller'");
$seller_ids = [];
if ($seller_ids_result) {
    $sellers = $seller_ids_result->fetch_all(MYSQLI_ASSOC);
    foreach ($sellers as $seller) {
        $seller_ids[] = $seller['id'];
    }
}

// Assign products to different sellers
echo "<h3>Assigning Products to Different Sellers...</h3>";
$products_result = $conn->query("SELECT id, name FROM products ORDER BY id");
if ($products_result && !empty($seller_ids)) {
    $products = $products_result->fetch_all(MYSQLI_ASSOC);
    $seller_count = count($seller_ids);
    
    foreach ($products as $index => $product) {
        $new_seller_id = $seller_ids[$index % $seller_count];
        
        $update_sql = "UPDATE products SET seller_id = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ii", $new_seller_id, $product['id']);
        
        if ($update_stmt->execute()) {
            echo "<p>✅ Product '{$product['name']}' assigned to seller ID: {$new_seller_id}</p>";
        } else {
            echo "<p>❌ Failed to update product '{$product['name']}': {$conn->error}</p>";
        }
    }
}

// Verify the final results
echo "<h3>Final Verification - Products with Real Names and Sellers:</h3>";
$final_result = $conn->query("
    SELECT p.id, p.name, p.brand, p.model, p.seller_id, 
           u.first_name, u.last_name, u.email
    FROM products p 
    LEFT JOIN users u ON p.seller_id = u.id 
    ORDER BY p.id 
    LIMIT 15
");

if ($final_result) {
    $final_products = $final_result->fetch_all(MYSQLI_ASSOC);
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Product ID</th><th>Product Name</th><th>Brand</th><th>Model</th><th>Seller Name</th><th>Seller Email</th></tr>";
    
    foreach ($final_products as $product) {
        $seller_name = $product['first_name'] && $product['last_name'] 
            ? $product['first_name'] . ' ' . $product['last_name'] 
            : 'Unknown Seller';
        
        echo "<tr>";
        echo "<td>{$product['id']}</td>";
        echo "<td>{$product['name']}</td>";
        echo "<td>{$product['brand']}</td>";
        echo "<td>{$product['model']}</td>";
        echo "<td>{$seller_name}</td>";
        echo "<td>{$product['email']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h3>✅ Product and Seller Names Fixed Successfully!</h3>";
echo "<p>Now all products will show realistic names and different seller names from the database.</p>";
echo "<p><a href='index.php'>Go to Homepage</a> | <a href='products.php'>View Products</a> | <a href='product-details.php?id=1'>View Product Details</a></p>";
?> 