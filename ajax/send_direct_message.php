<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Get form data
$message = isset($_POST['message']) ? trim($_POST['message']) : '';
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

if ($user_role === 'customer') {
    $seller_id = isset($_POST['seller_id']) ? (int)$_POST['seller_id'] : 0;
    $customer_id = $user_id;
    
    // Validate input
    if (!$message || !$seller_id || !$product_id) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit();
    }
    
    // Check if seller exists and is a seller
    $seller_check = $conn->query("SELECT id FROM users WHERE id = $seller_id AND role = 'seller'");
    if ($seller_check->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid seller']);
        exit();
    }
    
    // Check if product exists
    $product_check = $conn->query("SELECT id FROM products WHERE id = $product_id");
    if ($product_check->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product']);
        exit();
    }
    
    // Sanitize message
    $message = $conn->real_escape_string($message);
    
    // Insert message into database
    $sql = "INSERT INTO messages (customer_id, seller_id, product_id, message, sender_type, is_read) 
            VALUES ($customer_id, $seller_id, $product_id, '$message', 'customer', 0)";
    
    if ($conn->query($sql)) {
        echo json_encode(['success' => true, 'message' => 'Message sent successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send message: ' . $conn->error]);
    }
    
} elseif ($user_role === 'seller') {
    $customer_id = isset($_POST['customer_id']) ? (int)$_POST['customer_id'] : 0;
    $seller_id = $user_id;
    
    // Validate input
    if (!$message || !$customer_id || !$product_id) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit();
    }
    
    // Check if customer exists and is a customer
    $customer_check = $conn->query("SELECT id FROM users WHERE id = $customer_id AND role = 'customer'");
    if ($customer_check->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid customer']);
        exit();
    }
    
    // Check if product exists and belongs to this seller
    $product_check = $conn->query("SELECT id FROM products WHERE id = $product_id AND seller_id = $seller_id");
    if ($product_check->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product or unauthorized access']);
        exit();
    }
    
    // Sanitize message
    $message = $conn->real_escape_string($message);
    
    // Insert message into database
    $sql = "INSERT INTO messages (customer_id, seller_id, product_id, message, sender_type, is_read) 
            VALUES ($customer_id, $seller_id, $product_id, '$message', 'seller', 0)";
    
    if ($conn->query($sql)) {
        echo json_encode(['success' => true, 'message' => 'Message sent successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send message: ' . $conn->error]);
    }
    
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid user role']);
}
?> 