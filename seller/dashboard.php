<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a seller
if (!isLoggedIn() || !isSeller()) {
    header('Location: ../login.php');
    exit();
}

$seller_id = $_SESSION['user_id'];

// Get comprehensive seller statistics
$stats = [];

// Product Statistics
$stats['total_products'] = $conn->query("SELECT COUNT(*) as count FROM products WHERE seller_id = $seller_id")->fetch_assoc()['count'];
$stats['approved_products'] = $conn->query("SELECT COUNT(*) as count FROM products WHERE seller_id = $seller_id AND is_approved = 1")->fetch_assoc()['count'];
$stats['pending_products'] = $conn->query("SELECT COUNT(*) as count FROM products WHERE seller_id = $seller_id AND is_approved = 0")->fetch_assoc()['count'];
$stats['active_products'] = $conn->query("SELECT COUNT(*) as count FROM products WHERE seller_id = $seller_id AND status = 'active'")->fetch_assoc()['count'];
$stats['out_of_stock'] = $conn->query("SELECT COUNT(*) as count FROM products WHERE seller_id = $seller_id AND stock_quantity = 0")->fetch_assoc()['count'];

// Order Statistics
$stats['total_orders'] = $conn->query("SELECT COUNT(DISTINCT o.id) as count FROM orders o 
                                      JOIN order_items oi ON o.id = oi.order_id 
                                      JOIN products p ON oi.product_id = p.id 
                                      WHERE p.seller_id = $seller_id")->fetch_assoc()['count'];
$stats['pending_orders'] = $conn->query("SELECT COUNT(DISTINCT o.id) as count FROM orders o 
                                        JOIN order_items oi ON o.id = oi.order_id 
                                        JOIN products p ON oi.product_id = p.id 
                                        WHERE p.seller_id = $seller_id AND o.status = 'pending'")->fetch_assoc()['count'];
$stats['completed_orders'] = $conn->query("SELECT COUNT(DISTINCT o.id) as count FROM orders o 
                                          JOIN order_items oi ON o.id = oi.order_id 
                                          JOIN products p ON oi.product_id = p.id 
                                          WHERE p.seller_id = $seller_id AND o.status = 'completed'")->fetch_assoc()['count'];

// Revenue Statistics
$revenue_result = $conn->query("SELECT SUM(oi.quantity * oi.price) as total FROM orders o 
                                JOIN order_items oi ON o.id = oi.order_id 
                                JOIN products p ON oi.product_id = p.id 
                                WHERE p.seller_id = $seller_id AND o.status = 'completed'");
$stats['total_revenue'] = $revenue_result->fetch_assoc()['total'] ?: 0;

// Review Statistics
$stats['total_reviews'] = $conn->query("SELECT COUNT(*) as count FROM reviews r 
                                       JOIN products p ON r.product_id = p.id 
                                       WHERE p.seller_id = $seller_id")->fetch_assoc()['count'];
$stats['approved_reviews'] = $conn->query("SELECT COUNT(*) as count FROM reviews r 
                                          JOIN products p ON r.product_id = p.id 
                                          WHERE p.seller_id = $seller_id AND r.is_approved = 1")->fetch_assoc()['count'];
$stats['pending_reviews'] = $conn->query("SELECT COUNT(*) as count FROM reviews r 
                                         JOIN products p ON r.product_id = p.id 
                                         WHERE p.seller_id = $seller_id AND r.is_approved = 0")->fetch_assoc()['count'];

// Message Statistics
$stats['total_messages'] = $conn->query("SELECT COUNT(*) as count FROM messages WHERE seller_id = $seller_id")->fetch_assoc()['count'];
$stats['unread_messages'] = $conn->query("SELECT COUNT(*) as count FROM messages WHERE seller_id = $seller_id AND is_read = 0")->fetch_assoc()['count'];

// Get recent activities
$recent_products = $conn->query("SELECT p.*, c.name as category_name 
                                 FROM products p 
                                 JOIN categories c ON p.category_id = c.id 
                                 WHERE p.seller_id = $seller_id 
                                 ORDER BY p.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

$recent_orders = $conn->query("SELECT o.*, u.first_name, u.last_name, p.name as product_name 
                               FROM orders o 
                               JOIN order_items oi ON o.id = oi.order_id 
                               JOIN products p ON oi.product_id = p.id 
                               JOIN users u ON o.customer_id = u.id 
                               WHERE p.seller_id = $seller_id 
                               ORDER BY o.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

$recent_reviews = $conn->query("SELECT r.*, p.name as product_name, u.first_name, u.last_name 
                                FROM reviews r 
                                JOIN products p ON r.product_id = p.id 
                                JOIN users u ON r.customer_id = u.id 
                                WHERE p.seller_id = $seller_id 
                                ORDER BY r.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// Get top selling products
$top_products = $conn->query("SELECT p.*, c.name as category_name, 
                              (SELECT COUNT(*) FROM order_items oi WHERE oi.product_id = p.id) as sales_count
                              FROM products p 
                              JOIN categories c ON p.category_id = c.id 
                              WHERE p.seller_id = $seller_id 
                              ORDER BY sales_count DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// Get category-wise product distribution
$category_stats = $conn->query("SELECT c.name, COUNT(p.id) as product_count 
                                FROM categories c 
                                LEFT JOIN products p ON c.id = p.category_id AND p.seller_id = $seller_id 
                                WHERE p.id IS NOT NULL 
                                GROUP BY c.id, c.name 
                                ORDER BY product_count DESC")->fetch_all(MYSQLI_ASSOC);

// Get monthly revenue for chart
$monthly_revenue = $conn->query("SELECT DATE_FORMAT(o.created_at, '%Y-%m') as month, 
                                 SUM(oi.quantity * oi.price) as revenue 
                                 FROM orders o 
                                 JOIN order_items oi ON o.id = oi.order_id 
                                 JOIN products p ON oi.product_id = p.id 
                                 WHERE p.seller_id = $seller_id AND o.status = 'completed' 
                                 AND o.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) 
                                 GROUP BY DATE_FORMAT(o.created_at, '%Y-%m') 
                                 ORDER BY month")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Dashboard - SpareHub</title>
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
        .activity-item.product {
            border-left-color: #17a2b8;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0" style="background: linear-gradient(135deg, #28a745, #20c997); min-height: 100vh;">
                <div class="p-3">
                    <h4 class="text-white mb-4">
                        <i class="fas fa-store me-2"></i>Seller Panel
                    </h4>
                    <nav class="nav flex-column">
                        <a class="nav-link text-white active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a class="nav-link text-white-50" href="products.php">
                            <i class="fas fa-box me-2"></i>My Products
                        </a>
                        <a class="nav-link text-white-50" href="orders.php">
                            <i class="fas fa-shopping-cart me-2"></i>Orders
                        </a>
                        <a class="nav-link text-white-50" href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a>
                        <a class="nav-link text-white-50" href="reviews.php">
                            <i class="fas fa-star me-2"></i>Reviews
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
                        <i class="fas fa-tachometer-alt me-2 text-success"></i>Seller Dashboard
                    </h2>
                    <div class="text-muted">
                        <i class="fas fa-calendar me-1"></i><?php echo date('F j, Y'); ?>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                        <h4 class="mb-0"><?php echo number_format($stats['total_products']); ?></h4>
                                        <p class="mb-0">My Products</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-box fa-2x"></i>
                                </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                        <h4 class="mb-0"><?php echo number_format($stats['total_orders']); ?></h4>
                                        <p class="mb-0">Total Orders</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-shopping-cart fa-2x"></i>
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
                                        <h4 class="mb-0">रु <?php echo number_format($stats['total_revenue']); ?></h4>
                                        <p class="mb-0">Total Revenue</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-rupee-sign fa-2x"></i>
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
                                        <h4 class="mb-0"><?php echo number_format($stats['total_reviews']); ?></h4>
                                        <p class="mb-0">Total Reviews</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-star fa-2x"></i>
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
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fas fa-box me-2"></i>Product Statistics</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <p><strong>Approved:</strong> <?php echo number_format($stats['approved_products']); ?></p>
                                        <p><strong>Pending Approval:</strong> <?php echo number_format($stats['pending_products']); ?></p>
                                        <p><strong>Active:</strong> <?php echo number_format($stats['active_products']); ?></p>
                                    </div>
                                    <div class="col-6">
                                        <p><strong>Out of Stock:</strong> <?php echo number_format($stats['out_of_stock']); ?></p>
                                        <p><strong>Categories:</strong> <?php echo count($category_stats); ?></p>
                                        <p><strong>Reviews:</strong> <?php echo number_format($stats['total_reviews']); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-shopping-cart me-2"></i>Order Statistics</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <p><strong>Total Orders:</strong> <?php echo number_format($stats['total_orders']); ?></p>
                                        <p><strong>Pending:</strong> <?php echo number_format($stats['pending_orders']); ?></p>
                                        <p><strong>Completed:</strong> <?php echo number_format($stats['completed_orders']); ?></p>
                                    </div>
                                    <div class="col-6">
                                        <p><strong>Total Revenue:</strong> रु <?php echo number_format($stats['total_revenue']); ?></p>
                                        <p><strong>Messages:</strong> <?php echo number_format($stats['total_messages']); ?></p>
                                        <p><strong>Unread:</strong> <?php echo number_format($stats['unread_messages']); ?></p>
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
                                <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Monthly Revenue</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="revenueChart" width="400" height="200"></canvas>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Recent Activities</h5>
                            </div>
                            <div class="card-body">
                                <!-- Recent Products -->
                                <h6 class="text-success"><i class="fas fa-box me-2"></i>Recent Products</h6>
                                <?php foreach ($recent_products as $product): ?>
                                <div class="activity-item product">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                Category: <?php echo htmlspecialchars($product['category_name']); ?> | 
                                                Price: रु <?php echo number_format($product['price']); ?> |
                                                Stock: <?php echo $product['stock_quantity']; ?> |
                                                Status: <span class="badge bg-<?php echo $product['is_approved'] ? 'success' : 'warning'; ?>"><?php echo $product['is_approved'] ? 'Approved' : 'Pending'; ?></span>
                                            </small>
                                        </div>
                                        <small class="text-muted"><?php echo date('M j, g:i A', strtotime($product['created_at'])); ?></small>
                                    </div>
                                </div>
                                <?php endforeach; ?>

                                <!-- Recent Orders -->
                                <h6 class="text-warning mt-3"><i class="fas fa-shopping-cart me-2"></i>Recent Orders</h6>
                                            <?php foreach ($recent_orders as $order): ?>
                                <div class="activity-item order">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong>Order #<?php echo $order['id']; ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                Product: <?php echo htmlspecialchars($order['product_name']); ?> |
                                                Customer: <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?> |
                                                Amount: रु <?php echo number_format($order['total_amount']); ?> |
                                                Status: <span class="badge bg-<?php echo $order['status'] === 'completed' ? 'success' : ($order['status'] === 'pending' ? 'warning' : 'danger'); ?>"><?php echo ucfirst($order['status']); ?></span>
                                            </small>
                                        </div>
                                        <small class="text-muted"><?php echo date('M j, g:i A', strtotime($order['created_at'])); ?></small>
                                    </div>
                                </div>
                                            <?php endforeach; ?>

                                <!-- Recent Reviews -->
                                <h6 class="text-info mt-3"><i class="fas fa-star me-2"></i>Recent Reviews</h6>
                                <?php foreach ($recent_reviews as $review): ?>
                                <div class="activity-item review">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong><?php echo htmlspecialchars($review['product_name']); ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                By: <?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?> |
                                                Rating: <?php echo $review['rating']; ?>/5 |
                                                Status: <span class="badge bg-<?php echo $review['is_approved'] ? 'success' : 'warning'; ?>"><?php echo $review['is_approved'] ? 'Approved' : 'Pending'; ?></span>
                                            </small>
                                        </div>
                                        <small class="text-muted"><?php echo date('M j, g:i A', strtotime($review['created_at'])); ?></small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <!-- Top Selling Products -->
                        <div class="card mb-4">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fas fa-trophy me-2"></i>Top Selling Products</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($top_products as $product): ?>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="flex-shrink-0">
                                        <img src="<?php echo $product['image'] ? htmlspecialchars($product['image']) : '../assets/images/default-product.jpg'; ?>" 
                                             class="rounded" alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                             style="width: 50px; height: 50px; object-fit: cover;">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($product['category_name']); ?> | 
                                            Sales: <?php echo $product['sales_count']; ?>
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <strong>रु <?php echo number_format($product['price']); ?></strong>
                                    </div>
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
                                    <a href="products.php" class="btn btn-success btn-sm">
                                        <i class="fas fa-plus me-2"></i>Add New Product
                                    </a>
                                    <a href="orders.php?filter=pending" class="btn btn-warning btn-sm">
                                        <i class="fas fa-clock me-2"></i>Process Orders
                                    </a>
                                    <a href="messages.php" class="btn btn-info btn-sm">
                                        <i class="fas fa-envelope me-2"></i>View Messages
                                    </a>
                                    <a href="reviews.php" class="btn btn-secondary btn-sm">
                                        <i class="fas fa-star me-2"></i>Manage Reviews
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
        // Monthly Revenue Chart
        const revenueData = <?php echo json_encode($monthly_revenue); ?>;
        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: revenueData.map(item => {
                    const date = new Date(item.month + '-01');
                    return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
                }),
                datasets: [{
                    label: 'Revenue (रु)',
                    data: revenueData.map(item => item.revenue),
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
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