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

// Get seller_id from query parameter
$seller_id = isset($_GET['seller_id']) ? (int)$_GET['seller_id'] : 0;

if (!$seller_id) {
    echo json_encode(['success' => false, 'message' => 'Seller ID required']);
    exit();
}

// Check if seller exists
$seller_check = $conn->query("SELECT id FROM users WHERE id = $seller_id AND role = 'seller'");
if ($seller_check->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid seller']);
    exit();
}

// Get messages based on user role
if ($user_role === 'customer') {
    // Customer can see messages with this seller
    $sql = "SELECT m.*, 
            c.first_name as customer_first_name, c.last_name as customer_last_name,
            s.first_name as seller_first_name, s.last_name as seller_last_name
            FROM messages m
            JOIN users c ON m.customer_id = c.id
            JOIN users s ON m.seller_id = s.id
            WHERE m.customer_id = $user_id AND m.seller_id = $seller_id
            ORDER BY m.created_at ASC";
} elseif ($user_role === 'seller') {
    // Seller can see messages with this customer (if seller_id matches current user)
    if ($user_id != $seller_id) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit();
    }
    
    $sql = "SELECT m.*, 
            c.first_name as customer_first_name, c.last_name as customer_last_name,
            s.first_name as seller_first_name, s.last_name as seller_last_name
            FROM messages m
            JOIN users c ON m.customer_id = c.id
            JOIN users s ON m.seller_id = s.id
            WHERE m.seller_id = $user_id
            ORDER BY m.created_at ASC";
} else {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$result = $conn->query($sql);

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit();
}

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = [
        'id' => $row['id'],
        'message' => htmlspecialchars($row['message']),
        'sender_id' => $row['sender_type'] === 'customer' ? $row['customer_id'] : $row['seller_id'],
        'sender_type' => $row['sender_type'],
        'is_read' => $row['is_read'],
        'created_at' => $row['created_at'],
        'customer_name' => $row['customer_first_name'] . ' ' . $row['customer_last_name'],
        'seller_name' => $row['seller_first_name'] . ' ' . $row['seller_last_name']
    ];
}

// Mark messages as read if user is the receiver
if ($user_role === 'seller') {
    $conn->query("UPDATE messages SET is_read = 1 WHERE seller_id = $user_id AND sender_type = 'customer' AND is_read = 0");
} elseif ($user_role === 'customer') {
    $conn->query("UPDATE messages SET is_read = 1 WHERE customer_id = $user_id AND sender_type = 'seller' AND is_read = 0");
}

echo json_encode(['success' => true, 'messages' => $messages]);
?> 