<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a seller
if (!isLoggedIn() || !isSeller()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit();
}

$customer_id = isset($input['customer_id']) ? (int)$input['customer_id'] : 0;
$message = isset($input['message']) ? trim($input['message']) : '';
$product_id = isset($input['product_id']) ? (int)$input['product_id'] : 0;
$seller_id = $_SESSION['user_id'];

// Validate input
if (!$customer_id || !$message || !$product_id) {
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
?> 