<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is customer
if (!isLoggedIn() || !isCustomer()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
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
        echo json_encode(['success' => false, 'message' => 'Insufficient stock. Available: ' . $product['stock_quantity']]);
        exit();
    }
    
    // Update cart
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Find and update the cart item
    $item_updated = false;
    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['product_id'] == $product_id) {
            $_SESSION['cart'][$key]['quantity'] = $quantity;
            $item_updated = true;
            break;
        }
    }
    
    if (!$item_updated) {
        echo json_encode(['success' => false, 'message' => 'Product not found in cart']);
        exit();
    }
    
    // Calculate cart count
    $cart_count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Cart updated successfully',
        'cartCount' => $cart_count
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?> 