<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "Updating sellers and products...\n";

// Update seller names to Nepali names
$nepali_sellers = [
    ['id' => 2, 'first_name' => 'राम', 'last_name' => 'श्रेष्ठ'],
    ['id' => 3, 'first_name' => 'सीता', 'last_name' => 'गुरुङ'],
    ['id' => 4, 'first_name' => 'हरि', 'last_name' => 'राई'],
    ['id' => 5, 'first_name' => 'गीता', 'last_name' => 'तामाङ'],
    ['id' => 6, 'first_name' => 'कृष्ण', 'last_name' => 'मगर']
];

foreach ($nepali_sellers as $seller) {
    $sql = "UPDATE users SET first_name = ?, last_name = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $seller['first_name'], $seller['last_name'], $seller['id']);
    
    if ($stmt->execute()) {
        echo "Updated seller ID {$seller['id']}: {$seller['first_name']} {$seller['last_name']}\n";
    } else {
        echo "Error updating seller ID {$seller['id']}: " . $stmt->error . "\n";
    }
}

echo "\n";

// Add dummy images to products
$dummy_images = [
    'https://images.unsplash.com/photo-1581094794329-c8112a89af12?w=400&h=300&fit=crop',
    'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=400&h=300&fit=crop',
    'https://images.unsplash.com/photo-1560472354-b33ff0c44a43?w=400&h=300&fit=crop',
    'https://images.unsplash.com/photo-1582639510494-c80b5de9f148?w=400&h=300&fit=crop',
    'https://images.unsplash.com/photo-1581094794329-c8112a89af12?w=400&h=300&fit=crop'
];

// Get all products
$products_query = "SELECT id FROM products";
$products_result = $conn->query($products_query);

if ($products_result && $products_result->num_rows > 0) {
    $product_count = 0;
    while ($row = $products_result->fetch_assoc()) {
        $image_url = $dummy_images[$product_count % count($dummy_images)];
        
        $sql = "UPDATE products SET image = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $image_url, $row['id']);
        
        if ($stmt->execute()) {
            $product_count++;
            echo "Added image to product ID {$row['id']}\n";
        } else {
            echo "Error adding image to product ID {$row['id']}: " . $stmt->error . "\n";
        }
    }
    echo "\nTotal products updated with images: $product_count\n";
} else {
    echo "No products found to update.\n";
}

echo "\nUpdate completed successfully!\n";
?> 