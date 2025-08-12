<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a customer
if (!isLoggedIn() || !isCustomer()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit();
}

$seller_id = isset($input['seller_id']) ? (int)$input['seller_id'] : 0;
$message = isset($input['message']) ? trim($input['message']) : '';
$product_id = isset($input['product_id']) ? (int)$input['product_id'] : 0;
$customer_id = $_SESSION['user_id'];

// Validate input
if (!$seller_id || !$message || !$product_id) {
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
?> 