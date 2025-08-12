<?php
// Authentication functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isSeller() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'seller';
}

function isCustomer() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'customer';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../login.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ../index.php');
        exit();
    }
}

function requireSeller() {
    requireLogin();
    if (!isSeller()) {
        header('Location: ../index.php');
        exit();
    }
}

function requireCustomer() {
    requireLogin();
    if (!isCustomer()) {
        header('Location: ../index.php');
        exit();
    }
}

// Database helper functions
function getFeaturedCategories($conn) {
    $sql = "SELECT * FROM categories WHERE is_featured = 1 ORDER BY name LIMIT 6";
    $result = $conn->query($sql);
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

function getFeaturedProducts($conn) {
    $sql = "SELECT p.*, c.name as category_name, 
            CONCAT(u.first_name, ' ', u.last_name) as seller_name,
            u.id as seller_id,
            (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) as review_count,
            (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) as avg_rating
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            JOIN users u ON p.seller_id = u.id 
            WHERE p.is_approved = 1 AND p.status = 'active' AND p.stock_quantity > 0
            ORDER BY avg_rating DESC, review_count DESC, p.created_at DESC 
            LIMIT 8";
    $result = $conn->query($sql);
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

function getAllCategories($conn) {
    $sql = "SELECT * FROM categories ORDER BY name";
    $result = $conn->query($sql);
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

function getProductsByCategory($conn, $category_id, $limit = 12, $offset = 0) {
    $sql = "SELECT p.*, c.name as category_name, u.first_name, u.last_name 
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            JOIN users u ON p.seller_id = u.id 
            WHERE p.category_id = ? AND p.is_approved = 1 AND p.status = 'active' 
            ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $category_id, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

function searchProducts($conn, $search_term, $category_id = null, $limit = 12, $offset = 0) {
    $sql = "SELECT p.*, c.name as category_name, u.first_name, u.last_name 
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            JOIN users u ON p.seller_id = u.id 
            WHERE p.is_approved = 1 AND p.status = 'active' 
            AND (p.name LIKE ? OR p.description LIKE ? OR p.brand LIKE ? OR p.model LIKE ?)";
    
    if ($category_id) {
        $sql .= " AND p.category_id = ?";
    }
    
    $sql .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
    
    $search_pattern = "%$search_term%";
    $stmt = $conn->prepare($sql);
    
    if ($category_id) {
        $stmt->bind_param("ssssiii", $search_pattern, $search_pattern, $search_pattern, $search_pattern, $category_id, $limit, $offset);
    } else {
        $stmt->bind_param("ssssii", $search_pattern, $search_pattern, $search_pattern, $search_pattern, $limit, $offset);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

function getProductById($conn, $product_id) {
    $sql = "SELECT p.*, c.name as category_name, 
            u.first_name, u.last_name, u.email as seller_email,
            CONCAT(u.first_name, ' ', u.last_name) as seller_name
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            JOIN users u ON p.seller_id = u.id 
            WHERE p.id = ? AND p.status = 'active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function getUserById($conn, $user_id) {
    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function getUserWallet($conn, $user_id) {
    $sql = "SELECT * FROM wallets WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function createWallet($conn, $user_id) {
    $sql = "INSERT INTO wallets (user_id) VALUES (?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    return $stmt->execute();
}

function updateWalletBalance($conn, $wallet_id, $amount, $type) {
    $sql = "UPDATE wallets SET balance = balance " . ($type === 'credit' ? '+' : '-') . " ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("di", $amount, $wallet_id);
    return $stmt->execute();
}

function addWalletTransaction($conn, $wallet_id, $amount, $type, $description, $reference_id = null) {
    $sql = "INSERT INTO wallet_transactions (wallet_id, type, amount, description, reference_id) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("idsss", $wallet_id, $type, $amount, $description, $reference_id);
    return $stmt->execute();
}

// Order functions
function createOrder($conn, $customer_id, $seller_id, $total_amount, $shipping_address, $shipping_city, $shipping_state, $shipping_zip, $shipping_country, $shipping_method, $shipping_cost, $payment_method) {
    $order_number = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
    
    $sql = "INSERT INTO orders (customer_id, seller_id, order_number, total_amount, shipping_address, shipping_city, shipping_state, shipping_zip, shipping_country, shipping_method, shipping_cost, payment_method) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iisssssssds", $customer_id, $seller_id, $order_number, $total_amount, $shipping_address, $shipping_city, $shipping_state, $shipping_zip, $shipping_country, $shipping_method, $shipping_cost, $payment_method);
    
    if ($stmt->execute()) {
        return $conn->insert_id;
    }
    return false;
}

function addOrderItem($conn, $order_id, $product_id, $quantity, $unit_price, $total_price) {
    $sql = "INSERT INTO order_items (order_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiidd", $order_id, $product_id, $quantity, $unit_price, $total_price);
    return $stmt->execute();
}

function getOrdersByCustomer($conn, $customer_id) {
    $sql = "SELECT o.*, u.first_name, u.last_name as seller_name 
            FROM orders o 
            JOIN users u ON o.seller_id = u.id 
            WHERE o.customer_id = ? 
            ORDER BY o.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

function getOrdersBySeller($conn, $seller_id) {
    $sql = "SELECT o.*, u.first_name, u.last_name as customer_name 
            FROM orders o 
            JOIN users u ON o.customer_id = u.id 
            WHERE o.seller_id = ? 
            ORDER BY o.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $seller_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

function getAllOrders($conn) {
    $sql = "SELECT o.*, 
            c.first_name as customer_first_name, c.last_name as customer_last_name,
            s.first_name as seller_first_name, s.last_name as seller_last_name
            FROM orders o 
            JOIN users c ON o.customer_id = c.id 
            JOIN users s ON o.seller_id = s.id 
            ORDER BY o.created_at DESC";
    $result = $conn->query($sql);
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

function getOrderById($conn, $order_id) {
    $sql = "SELECT o.*, 
            c.first_name as customer_first_name, c.last_name as customer_last_name, c.email as customer_email,
            s.first_name as seller_first_name, s.last_name as seller_last_name, s.email as seller_email
            FROM orders o 
            JOIN users c ON o.customer_id = c.id 
            JOIN users s ON o.seller_id = s.id 
            WHERE o.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function getOrderItems($conn, $order_id) {
    $sql = "SELECT oi.*, p.name as product_name, p.image as product_image 
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

// Recommendation functions
function saveSearchHistory($conn, $user_id, $search_term, $category_id = null) {
    $sql = "INSERT INTO search_history (user_id, search_term, category_id) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isi", $user_id, $search_term, $category_id);
    return $stmt->execute();
}

function updateUserPreferences($conn, $user_id, $category_id, $score) {
    $sql = "INSERT INTO user_preferences (user_id, category_id, preference_score) 
            VALUES (?, ?, ?) 
            ON DUPLICATE KEY UPDATE preference_score = preference_score + ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iddd", $user_id, $category_id, $score, $score);
    return $stmt->execute();
}

function getRecommendedProducts($conn, $user_id, $limit = 8) {
    // Content-based filtering with seller information
    $sql = "SELECT p.*, c.name as category_name, 
            CONCAT(u.first_name, ' ', u.last_name) as seller_name,
            u.id as seller_id,
            COALESCE(up.preference_score, 0.5) as preference_score,
            (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) as review_count,
            (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) as avg_rating
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            JOIN users u ON p.seller_id = u.id 
            LEFT JOIN user_preferences up ON up.user_id = ? AND up.category_id = c.id
            WHERE p.is_approved = 1 AND p.status = 'active' AND p.stock_quantity > 0
            ORDER BY up.preference_score DESC, avg_rating DESC, review_count DESC, p.created_at DESC 
            LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

// --- Recommendation Algorithms ---
/**
 * Collaborative Filtering: Recommend products bought by users who bought similar products
 */
function getCollaborativeRecommendations($conn, $user_id, $limit = 4) {
    // Find products bought by this user
    $user_products = $conn->query("SELECT DISTINCT product_id FROM orders o JOIN order_items oi ON o.id = oi.order_id WHERE o.customer_id = $user_id");
    $product_ids = [];
    if ($user_products) {
        while ($row = $user_products->fetch_assoc()) {
            $product_ids[] = $row['product_id'];
        }
    }
    if (empty($product_ids)) return [];
    $ids_str = implode(',', $product_ids);
    
    // Find other users who bought these products
    $other_users = $conn->query("SELECT DISTINCT o.customer_id FROM orders o JOIN order_items oi ON o.id = oi.order_id WHERE oi.product_id IN ($ids_str) AND o.customer_id != $user_id");
    $user_ids = [];
    if ($other_users) {
        while ($row = $other_users->fetch_assoc()) {
            $user_ids[] = $row['customer_id'];
        }
    }
    if (empty($user_ids)) return [];
    $user_ids_str = implode(',', $user_ids);
    
    // Find products bought by these other users, excluding products already bought by this user
    $sql = "SELECT p.*, c.name as category_name, 
            CONCAT(u.first_name, ' ', u.last_name) as seller_name,
            u.id as seller_id,
            (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) as review_count,
            (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) as avg_rating
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            JOIN users u ON p.seller_id = u.id 
            JOIN order_items oi ON p.id = oi.product_id 
            JOIN orders o ON o.id = oi.order_id 
            WHERE o.customer_id IN ($user_ids_str) 
            AND p.id NOT IN ($ids_str) 
            AND p.is_approved = 1 
            AND p.status = 'active' 
            AND p.stock_quantity > 0
            GROUP BY p.id 
            ORDER BY COUNT(*) DESC, avg_rating DESC 
            LIMIT $limit";
    $result = $conn->query($sql);
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

/**
 * Popularity-Based: Recommend most purchased or most reviewed products
 */
function getPopularProducts($conn, $limit = 4) {
    // Most purchased products with seller information
    $sql = "SELECT p.*, c.name as category_name, 
            CONCAT(u.first_name, ' ', u.last_name) as seller_name,
            u.id as seller_id,
            COUNT(oi.product_id) as purchase_count,
            (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) as review_count,
            (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) as avg_rating
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            JOIN users u ON p.seller_id = u.id 
            LEFT JOIN order_items oi ON p.id = oi.product_id 
            WHERE p.is_approved = 1 AND p.status = 'active' AND p.stock_quantity > 0
            GROUP BY p.id 
            ORDER BY purchase_count DESC, avg_rating DESC, review_count DESC 
            LIMIT $limit";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Fallback: most reviewed products
    $sql = "SELECT p.*, c.name as category_name, 
            CONCAT(u.first_name, ' ', u.last_name) as seller_name,
            u.id as seller_id,
            COUNT(r.id) as review_count,
            AVG(r.rating) as avg_rating
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            JOIN users u ON p.seller_id = u.id 
            JOIN reviews r ON p.id = r.product_id 
            WHERE p.is_approved = 1 AND p.status = 'active' AND p.stock_quantity > 0 AND r.is_approved = 1
            GROUP BY p.id 
            ORDER BY review_count DESC, avg_rating DESC 
            LIMIT $limit";
    $result = $conn->query($sql);
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

/**
 * Trending Products: Recently popular products with high engagement
 */
function getTrendingProducts($conn, $limit = 4) {
    $sql = "SELECT p.*, c.name as category_name, 
            CONCAT(u.first_name, ' ', u.last_name) as seller_name,
            u.id as seller_id,
            (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1 AND r.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as recent_reviews,
            (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) as avg_rating,
            (SELECT COUNT(*) FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE oi.product_id = p.id AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as recent_orders
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            JOIN users u ON p.seller_id = u.id 
            WHERE p.is_approved = 1 AND p.status = 'active' AND p.stock_quantity > 0
            AND p.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
            ORDER BY recent_orders DESC, recent_reviews DESC, avg_rating DESC 
            LIMIT $limit";
    $result = $conn->query($sql);
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

/**
 * New Arrivals: Recently added products with seller information
 */
function getNewArrivals($conn, $limit = 4) {
    $sql = "SELECT p.*, c.name as category_name, 
            CONCAT(u.first_name, ' ', u.last_name) as seller_name,
            u.id as seller_id,
            (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) as review_count,
            (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) as avg_rating
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            JOIN users u ON p.seller_id = u.id 
            WHERE p.is_approved = 1 AND p.status = 'active' AND p.stock_quantity > 0
            ORDER BY p.created_at DESC 
            LIMIT $limit";
    $result = $conn->query($sql);
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

// Utility functions
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $randomString;
}

function sendEmail($to, $subject, $message) {
    $headers = "From: noreply@autospareparts.com\r\n";
    $headers .= "Reply-To: noreply@autospareparts.com\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
}

function formatPrice($price) {
    return '$' . number_format($price, 2);
}

function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

function formatDateTime($datetime) {
    return date('M d, Y H:i', strtotime($datetime));
}

// Validation functions
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validateGmail($email) {
    // Check if it's a valid email first
    if (!validateEmail($email)) {
        return false;
    }
    
    // Check if it's a Gmail address
    $email_parts = explode('@', $email);
    if (count($email_parts) !== 2) {
        return false;
    }
    
    $domain = strtolower($email_parts[1]);
    return $domain === 'gmail.com';
}

function validatePhone($phone) {
    // Remove all non-digit characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Check if it's exactly 10 digits and starts with 98
    return strlen($phone) === 10 && substr($phone, 0, 2) === '98';
}

function validatePassword($password) {
    // Strong password requirements:
    // - At least 8 characters long
    // - Contains at least one uppercase letter
    // - Contains at least one lowercase letter
    // - Contains at least one digit
    // - Contains at least one special character
    
    if (strlen($password) < 8) {
        return false;
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        return false;
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        return false;
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        return false;
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return false;
    }
    
    return true;
}

function validateSellerLicense($license_file) {
    // Check if file was uploaded
    if (!isset($license_file) || $license_file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    // Check file size (max 5MB)
    if ($license_file['size'] > 5 * 1024 * 1024) {
        return false;
    }
    
    // Check file type
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'application/pdf'];
    if (!in_array($license_file['type'], $allowed_types)) {
        return false;
    }
    
    return true;
}

function getPasswordStrength($password) {
    $strength = 0;
    
    if (strlen($password) >= 8) $strength++;
    if (preg_match('/[A-Z]/', $password)) $strength++;
    if (preg_match('/[a-z]/', $password)) $strength++;
    if (preg_match('/[0-9]/', $password)) $strength++;
    if (preg_match('/[^A-Za-z0-9]/', $password)) $strength++;
    
    return $strength;
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Dashboard statistics
function getDashboardStats($conn, $user_id, $role) {
    $stats = [];
    
    if ($role === 'admin') {
        // Admin stats
        $stats['total_users'] = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
        $stats['total_sellers'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'seller'")->fetch_assoc()['count'];
        $stats['total_customers'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'customer'")->fetch_assoc()['count'];
        $stats['total_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
        $stats['total_products'] = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
        $stats['pending_approvals'] = $conn->query("SELECT COUNT(*) as count FROM products WHERE is_approved = 0")->fetch_assoc()['count'];
        $stats['total_revenue'] = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'paid'")->fetch_assoc()['total'] ?? 0;
    } elseif ($role === 'seller') {
        // Seller stats
        $stats['total_products'] = $conn->query("SELECT COUNT(*) as count FROM products WHERE seller_id = $user_id")->fetch_assoc()['count'];
        $stats['total_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders WHERE seller_id = $user_id")->fetch_assoc()['count'];
        $stats['total_revenue'] = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE seller_id = $user_id AND payment_status = 'paid'")->fetch_assoc()['total'] ?? 0;
        $stats['pending_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders WHERE seller_id = $user_id AND order_status = 'pending'")->fetch_assoc()['count'];
    } elseif ($role === 'customer') {
        // Customer stats
        $stats['total_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders WHERE customer_id = $user_id")->fetch_assoc()['count'];
        $stats['total_spent'] = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE customer_id = $user_id AND payment_status = 'paid'")->fetch_assoc()['total'] ?? 0;
        $wallet = getUserWallet($conn, $user_id);
        $stats['wallet_balance'] = $wallet ? $wallet['balance'] : 0;
    }
    
    return $stats;
}

// Message notification functions
function getUnreadMessageCount($conn, $user_id) {
    $sql = "SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc()['count'];
}

function getUnreadConversationCount($conn, $user_id) {
    $sql = "SELECT COUNT(DISTINCT sender_id) as count FROM messages WHERE receiver_id = ? AND is_read = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc()['count'];
}
?> 