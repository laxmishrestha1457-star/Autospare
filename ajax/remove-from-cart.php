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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($input['product_id'])) {
    $product_id = (int)$input['product_id'];
    $user_id = $_SESSION['user_id'];
    
    // Remove from cart
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Find and remove the cart item
    $item_removed = false;
    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['product_id'] == $product_id) {
            unset($_SESSION['cart'][$key]);
            $item_removed = true;
            break;
        }
    }
    
    // Reindex array
    $_SESSION['cart'] = array_values($_SESSION['cart']);
    
    if (!$item_removed) {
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
        'message' => 'Product removed from cart successfully',
        'cartCount' => $cart_count
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?> 