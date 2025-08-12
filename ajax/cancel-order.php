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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($input['order_id'])) {
    $order_id = (int)$input['order_id'];
    $user_id = $_SESSION['user_id'];
    
    // Check if order belongs to the customer and is in pending status
    $check_sql = "SELECT id, total_amount FROM orders WHERE id = ? AND customer_id = ? AND order_status = 'pending'";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $order_id, $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Order not found or cannot be cancelled']);
        exit();
    }
    
    $order = $result->fetch_assoc();
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Update order status to cancelled
        $update_sql = "UPDATE orders SET order_status = 'cancelled', updated_at = NOW() WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("i", $order_id);
        $update_stmt->execute();
        
        // Refund to customer wallet if payment was made
        $wallet = getUserWallet($conn, $user_id);
        if ($wallet) {
            updateWalletBalance($conn, $wallet['id'], $order['total_amount'], 'credit');
            addWalletTransaction($conn, $wallet['id'], $order['total_amount'], 'credit', 'Order cancellation refund', $order_id);
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Order cancelled successfully']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Failed to cancel order']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?> 