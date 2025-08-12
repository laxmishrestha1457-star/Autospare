<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isCustomer()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($input['product_id']) && isset($input['rating']) && isset($input['comment'])) {
    $product_id = (int)$input['product_id'];
    $rating = (int)$input['rating'];
    $comment = sanitizeInput($input['comment']);
    $user_id = $_SESSION['user_id'];
    
    // Validate rating
    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Invalid rating']);
        exit();
    }
    
    // Validate comment
    if (empty($comment) || strlen($comment) < 10) {
        echo json_encode(['success' => false, 'message' => 'Review comment must be at least 10 characters long']);
        exit();
    }
    
    // Check if user has purchased this product
    $order_check = $conn->query("SELECT o.id FROM orders o 
                                 JOIN order_items oi ON o.id = oi.order_id 
                                 WHERE o.customer_id = {$user_id} 
                                 AND oi.product_id = {$product_id} 
                                 AND o.order_status = 'delivered' 
                                 LIMIT 1");
    
    if ($order_check->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'You can only review products you have purchased and received']);
        exit();
    }
    
    // Check if user has already reviewed this product
    $existing_review = $conn->query("SELECT id FROM reviews 
                                    WHERE customer_id = {$user_id} 
                                    AND product_id = {$product_id} 
                                    LIMIT 1");
    
    if ($existing_review->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'You have already reviewed this product']);
        exit();
    }
    
    // Get the order ID for the review
    $order_result = $order_check->fetch_assoc();
    $order_id = $order_result['id'];
    
    // Insert review
    $sql = "INSERT INTO reviews (product_id, customer_id, order_id, rating, comment, is_approved) 
            VALUES (?, ?, ?, ?, ?, FALSE)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiiss", $product_id, $user_id, $order_id, $rating, $comment);
    
    if ($stmt->execute()) {
        // Update user preferences for recommendation system
        $product = getProductById($conn, $product_id);
        if ($product) {
            updateUserPreferences($conn, $user_id, $product['category_id'], 0.3);
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'Review submitted successfully! It will be visible after approval.'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit review']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?> 