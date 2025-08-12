<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($input['product_id']) && isset($input['action'])) {
    $product_id = (int)$input['product_id'];
    $action = $input['action'];
    
    if ($action === 'approve') {
        $sql = "UPDATE products SET is_approved = 1 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $product_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Product approved successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to approve product']);
        }
    } elseif ($action === 'reject') {
        $sql = "UPDATE products SET status = 'deleted' WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $product_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Product rejected successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to reject product']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?> 