<?php
require_once 'config/database.php';

echo "<h1>Fixing Product Status</h1>";

// Check current product status
$result = $conn->query("SELECT id, name, is_approved, status FROM products LIMIT 10");
if ($result) {
    echo "<h2>Current Product Status:</h2>";
    while ($row = $result->fetch_assoc()) {
        echo "ID: {$row['id']} - {$row['name']} - Approved: {$row['is_approved']} - Status: {$row['status']}<br>";
    }
}

// Update all products to be approved and active
$update_sql = "UPDATE products SET is_approved = 1, status = 'active' WHERE is_approved = 0 OR status != 'active'";
$update_result = $conn->query($update_sql);

if ($update_result) {
    $affected_rows = $conn->affected_rows;
    echo "<h2>Updated $affected_rows products to approved and active status</h2>";
} else {
    echo "<h2>Error updating products: " . $conn->error . "</h2>";
}

// Check updated status
$result = $conn->query("SELECT COUNT(*) as count FROM products WHERE is_approved = 1 AND status = 'active'");
if ($result) {
    $count = $result->fetch_assoc()['count'];
    echo "<h2>Total approved and active products: $count</h2>";
}

echo "<h2>All products should now be visible on the index page!</h2>";
?> 