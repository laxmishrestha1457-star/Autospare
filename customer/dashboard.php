<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a customer
if (!isLoggedIn() || !isCustomer()) {
    header('Location: ../login.php');
    exit();
}

$customer_id = $_SESSION['user_id'];

// Get comprehensive customer statistics
$stats = [];

// Order Statistics
$stats['total_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders WHERE customer_id = $customer_id")->fetch_assoc()['count'];
$stats['pending_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders WHERE customer_id = $customer_id AND status = 'pending'")->fetch_assoc()['count'];
$stats['completed_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders WHERE customer_id = $customer_id AND status = 'completed'")->fetch_assoc()['count'];
$stats['cancelled_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders WHERE customer_id = $customer_id AND status = 'cancelled'")->fetch_assoc()['count'];

// Spending Statistics
$spending_result = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE customer_id = $customer_id AND status = 'completed'");
$stats['total_spent'] = $spending_result->fetch_assoc()['total'] ?: 0;

// Review Statistics
$stats['total_reviews'] = $conn->query("SELECT COUNT(*) as count FROM reviews WHERE customer_id = $customer_id")->fetch_assoc()['count'];
$stats['approved_reviews'] = $conn->query("SELECT COUNT(*) as count FROM reviews WHERE customer_id = $customer_id AND is_approved = 1")->fetch_assoc()['count'];
$stats['pending_reviews'] = $conn->query("SELECT COUNT(*) as count FROM reviews WHERE customer_id = $customer_id AND is_approved = 0")->fetch_assoc()['count'];

// Message Statistics
$stats['total_messages'] = $conn->query("SELECT COUNT(*) as count FROM messages WHERE customer_id = $customer_id")->fetch_assoc()['count'];
$stats['unread_messages'] = $conn->query("SELECT COUNT(*) as count FROM messages WHERE customer_id = $customer_id AND is_read = 0")->fetch_assoc()['count'];

// Cart Statistics
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}
$stats['cart_items'] = $cart_count;

// Get recent activities
$recent_orders = $conn->query("SELECT o.*, COUNT(oi.id) as item_count 
                               FROM orders o 
                               LEFT JOIN order_items oi ON o.id = oi.order_id 
                               WHERE o.customer_id = $customer_id 
                               GROUP BY o.id 
                               ORDER BY o.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

$recent_reviews = $conn->query("SELECT r.*, p.name as product_name, p.image as product_image 
                                FROM reviews r 
                                JOIN products p ON r.product_id = p.id 
                                WHERE r.customer_id = $customer_id 
                                ORDER BY r.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

$recent_messages = $conn->query("SELECT m.*, p.name as product_name, u.first_name, u.last_name 
                                 FROM messages m 
                                 JOIN products p ON m.product_id = p.id 
                                 JOIN users u ON m.seller_id = u.id 
                                 WHERE m.customer_id = $customer_id 
                                 ORDER BY m.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// Get favorite categories (based on order history)
$favorite_categories = $conn->query("SELECT c.name, COUNT(oi.id) as order_count 
                                     FROM categories c 
                                     JOIN products p ON c.id = p.category_id 
                                     JOIN order_items oi ON p.id = oi.product_id 
                                     JOIN orders o ON oi.order_id = o.id 
                                     WHERE o.customer_id = $customer_id 
                                     GROUP BY c.id, c.name 
                                     ORDER BY order_count DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// Get monthly spending for chart
$monthly_spending = $conn->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, 
                                  SUM(total_amount) as spending 
                                  FROM orders 
                                  WHERE customer_id = $customer_id AND status = 'completed' 
                                  AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) 
                                  GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
                                  ORDER BY month")->fetch_all(MYSQLI_ASSOC);

// Get recommended products (based on purchase history)
$recommended_products = $conn->query("SELECT DISTINCT p.*, c.name as category_name 
                                      FROM products p 
                                      JOIN categories c ON p.category_id = c.id 
                                      JOIN order_items oi ON p.id = oi.product_id 
                                      JOIN orders o ON oi.order_id = o.id 
                                      WHERE o.customer_id = $customer_id 
                                      AND p.is_approved = 1 AND p.status = 'active' 
                                      AND p.stock_quantity > 0 
                                      ORDER BY p.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - SpareHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stat-card {
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .activity-item {
            border-left: 3px solid #007bff;
            padding-left: 15px;
            margin-bottom: 15px;
        }
        .activity-item.review {
            border-left-color: #28a745;
        }
        .activity-item.order {
            border-left-color: #ffc107;
        }
        .activity-item.message {
            border-left-color: #17a2b8;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0" style="background: linear-gradient(135deg, #007bff, #0056b3); min-height: 100vh;">
                <div class="p-3">
                    <h4 class="text-white mb-4">
                        <i class="fas fa-user me-2"></i>Customer Panel
                    </h4>
                    <nav class="nav flex-column">
                        <a class="nav-link text-white active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a class="nav-link text-white-50" href="../products.php">
                            <i class="fas fa-box me-2"></i>Browse Products
                        </a>
                        <a class="nav-link text-white-50" href="../cart.php">
                            <i class="fas fa-shopping-cart me-2"></i>My Cart
                        </a>
                        <a class="nav-link text-white-50" href="orders.php">
                            <i class="fas fa-shopping-bag me-2"></i>My Orders
                        </a>
                        <a class="nav-link text-white-50" href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a>
                        <a class="nav-link text-white-50" href="reviews.php">
                            <i class="fas fa-star me-2"></i>My Reviews
                        </a>
                        <a class="nav-link text-white-50" href="profile.php">
                            <i class="fas fa-user me-2"></i>Profile
                        </a>
                        <hr class="text-white">
                        <a class="nav-link text-white-50" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="mb-0">
                        <i class="fas fa-tachometer-alt me-2 text-primary"></i>Customer Dashboard
                    </h2>
                    <div class="text-muted">
                        <i class="fas fa-calendar me-1"></i><?php echo date('F j, Y'); ?>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0"><?php echo number_format($stats['total_orders']); ?></h4>
                                        <p class="mb-0">Total Orders</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-shopping-bag fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0">रु <?php echo number_format($stats['total_spent']); ?></h4>
                                        <p class="mb-0">Total Spent</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-rupee-sign fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-warning text-dark">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0"><?php echo number_format($stats['total_reviews']); ?></h4>
                                        <p class="mb-0">My Reviews</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-star fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0"><?php echo number_format($stats['cart_items']); ?></h4>
                                        <p class="mb-0">Cart Items</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-shopping-cart fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Detailed Statistics -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-shopping-bag me-2"></i>Order Statistics</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <p><strong>Total Orders:</strong> <?php echo number_format($stats['total_orders']); ?></p>
                                        <p><strong>Pending:</strong> <?php echo number_format($stats['pending_orders']); ?></p>
                                        <p><strong>Completed:</strong> <?php echo number_format($stats['completed_orders']); ?></p>
                                    </div>
                                    <div class="col-6">
                                        <p><strong>Cancelled:</strong> <?php echo number_format($stats['cancelled_orders']); ?></p>
                                        <p><strong>Total Spent:</strong> रु <?php echo number_format($stats['total_spent']); ?></p>
                                        <p><strong>Average Order:</strong> रु <?php echo $stats['total_orders'] > 0 ? number_format($stats['total_spent'] / $stats['total_orders']) : '0'; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fas fa-star me-2"></i>Review Statistics</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <p><strong>Total Reviews:</strong> <?php echo number_format($stats['total_reviews']); ?></p>
                                        <p><strong>Approved:</strong> <?php echo number_format($stats['approved_reviews']); ?></p>
                                        <p><strong>Pending:</strong> <?php echo number_format($stats['pending_reviews']); ?></p>
                                    </div>
                                    <div class="col-6">
                                        <p><strong>Messages:</strong> <?php echo number_format($stats['total_messages']); ?></p>
                                        <p><strong>Unread:</strong> <?php echo number_format($stats['unread_messages']); ?></p>
                                        <p><strong>Cart Items:</strong> <?php echo number_format($stats['cart_items']); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts and Recent Activities -->
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card mb-4">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Monthly Spending</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="spendingChart" width="400" height="200"></canvas>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Recent Activities</h5>
                            </div>
                            <div class="card-body">
                                <!-- Recent Orders -->
                                <h6 class="text-primary"><i class="fas fa-shopping-bag me-2"></i>Recent Orders</h6>
                                <?php foreach ($recent_orders as $order): ?>
                                <div class="activity-item order">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong>Order #<?php echo $order['id']; ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                Items: <?php echo $order['item_count']; ?> | 
                                                Amount: रु <?php echo number_format($order['total_amount']); ?> |
                                                Status: <span class="badge bg-<?php echo $order['status'] === 'completed' ? 'success' : ($order['status'] === 'pending' ? 'warning' : 'danger'); ?>"><?php echo ucfirst($order['status']); ?></span>
                                            </small>
                                        </div>
                                        <small class="text-muted"><?php echo date('M j, g:i A', strtotime($order['created_at'])); ?></small>
                                    </div>
                                </div>
                                <?php endforeach; ?>

                                <!-- Recent Reviews -->
                                <h6 class="text-success mt-3"><i class="fas fa-star me-2"></i>Recent Reviews</h6>
                                <?php foreach ($recent_reviews as $review): ?>
                                <div class="activity-item review">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong><?php echo htmlspecialchars($review['product_name']); ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                Rating: <?php echo $review['rating']; ?>/5 |
                                                Status: <span class="badge bg-<?php echo $review['is_approved'] ? 'success' : 'warning'; ?>"><?php echo $review['is_approved'] ? 'Approved' : 'Pending'; ?></span>
                                            </small>
                                        </div>
                                        <small class="text-muted"><?php echo date('M j, g:i A', strtotime($review['created_at'])); ?></small>
                                    </div>
                                </div>
                                <?php endforeach; ?>

                                <!-- Recent Messages -->
                                <h6 class="text-info mt-3"><i class="fas fa-envelope me-2"></i>Recent Messages</h6>
                                <?php foreach ($recent_messages as $message): ?>
                                <div class="activity-item message">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong><?php echo htmlspecialchars($message['first_name'] . ' ' . $message['last_name']); ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                Product: <?php echo htmlspecialchars($message['product_name']); ?> |
                                                Status: <span class="badge bg-<?php echo $message['is_read'] ? 'success' : 'warning'; ?>"><?php echo $message['is_read'] ? 'Read' : 'Unread'; ?></span>
                                            </small>
                                        </div>
                                        <small class="text-muted"><?php echo date('M j, g:i A', strtotime($message['created_at'])); ?></small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <!-- Recommended Products -->
                        <div class="card mb-4">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fas fa-thumbs-up me-2"></i>Recommended Products</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($recommended_products as $product): ?>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="flex-shrink-0">
                                        <img src="<?php echo $product['image'] ? htmlspecialchars($product['image']) : '../assets/images/default-product.jpg'; ?>" 
                                             class="rounded" alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                             style="width: 50px; height: 50px; object-fit: cover;">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($product['category_name']); ?>
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <strong>रु <?php echo number_format($product['price']); ?></strong>
                                        <br>
                                        <a href="../product-details.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Favorite Categories -->
                        <div class="card mb-4">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0"><i class="fas fa-heart me-2"></i>Favorite Categories</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($favorite_categories as $category): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span><?php echo htmlspecialchars($category['name']); ?></span>
                                    <span class="badge bg-primary"><?php echo $category['order_count']; ?> orders</span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="../products.php" class="btn btn-primary btn-sm">
                                        <i class="fas fa-search me-2"></i>Browse Products
                                    </a>
                                    <a href="../cart.php" class="btn btn-success btn-sm">
                                        <i class="fas fa-shopping-cart me-2"></i>View Cart
                                    </a>
                                    <a href="orders.php" class="btn btn-warning btn-sm">
                                        <i class="fas fa-shopping-bag me-2"></i>My Orders
                                    </a>
                                    <a href="messages.php" class="btn btn-info btn-sm">
                                        <i class="fas fa-envelope me-2"></i>Messages
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Monthly Spending Chart
        const spendingData = <?php echo json_encode($monthly_spending); ?>;
        const ctx = document.getElementById('spendingChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: spendingData.map(item => {
                    const date = new Date(item.month + '-01');
                    return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
                }),
                datasets: [{
                    label: 'Spending (रु)',
                    data: spendingData.map(item => item.spending),
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'रु ' + value.toLocaleString();
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>
</body>
</html> 