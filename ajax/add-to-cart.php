<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in (for now, allow all users to add to cart)
if (!isLoggedIn()) {
    // For demo purposes, allow cart functionality for all users
    // In production, you might want to redirect to login
    $_SESSION['user_id'] = 0; // Temporary guest user ID
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($input['product_id']) && isset($input['quantity'])) {
    $product_id = (int)$input['product_id'];
    $quantity = (int)$input['quantity'];
    $user_id = $_SESSION['user_id'];
    
    // Validate quantity
    if ($quantity <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid quantity']);
        exit();
    }
    
    // Check if product exists and is available
    $product_sql = "SELECT id, name, price, stock_quantity FROM products WHERE id = ? AND is_approved = 1 AND status = 'active'";
    $product_stmt = $conn->prepare($product_sql);
    $product_stmt->bind_param("i", $product_id);
    $product_stmt->execute();
    $product_result = $product_stmt->get_result();
    
    if ($product_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Product not found or not available']);
        exit();
    }
    
    $product = $product_result->fetch_assoc();
    
    // Check stock availability
    if ($product['stock_quantity'] < $quantity) {
        echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
        exit();
    }
    
    // For now, we'll use session-based cart
    // In a production environment, you might want to use a database table for cart
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Check if product already in cart
    $cart_item_key = null;
    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['product_id'] == $product_id) {
            $cart_item_key = $key;
            break;
        }
    }
    
    if ($cart_item_key !== null) {
        // Update quantity
        $_SESSION['cart'][$cart_item_key]['quantity'] += $quantity;
    } else {
        // Add new item
        $_SESSION['cart'][] = [
            'product_id' => $product_id,
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => $quantity
        ];
    }
    
    // Calculate cart count
    $cart_count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Product added to cart successfully',
        'cartCount' => $cart_count
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?> 