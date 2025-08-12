<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];

// Get comprehensive statistics
$stats = [];

// User Statistics
$stats['total_users'] = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$stats['total_customers'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'customer'")->fetch_assoc()['count'];
$stats['total_sellers'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'seller'")->fetch_assoc()['count'];
$stats['active_users'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1")->fetch_assoc()['count'];
$stats['verified_users'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE email_verified = 1")->fetch_assoc()['count'];

// Product Statistics
$stats['total_products'] = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$stats['approved_products'] = $conn->query("SELECT COUNT(*) as count FROM products WHERE is_approved = 1")->fetch_assoc()['count'];
$stats['pending_products'] = $conn->query("SELECT COUNT(*) as count FROM products WHERE is_approved = 0")->fetch_assoc()['count'];
$stats['active_products'] = $conn->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'")->fetch_assoc()['count'];
$stats['out_of_stock'] = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock_quantity = 0")->fetch_assoc()['count'];

// Order Statistics
$stats['total_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$stats['pending_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'];
$stats['completed_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'completed'")->fetch_assoc()['count'];
$stats['cancelled_orders'] = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'cancelled'")->fetch_assoc()['count'];

// Revenue Statistics
$revenue_result = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status = 'completed'");
$stats['total_revenue'] = $revenue_result->fetch_assoc()['total'] ?: 0;

// Review Statistics
$stats['total_reviews'] = $conn->query("SELECT COUNT(*) as count FROM reviews")->fetch_assoc()['count'];
$stats['approved_reviews'] = $conn->query("SELECT COUNT(*) as count FROM reviews WHERE is_approved = 1")->fetch_assoc()['count'];
$stats['pending_reviews'] = $conn->query("SELECT COUNT(*) as count FROM reviews WHERE is_approved = 0")->fetch_assoc()['count'];

// Category Statistics
$stats['total_categories'] = $conn->query("SELECT COUNT(*) as count FROM categories")->fetch_assoc()['count'];
$stats['active_categories'] = $conn->query("SELECT COUNT(*) as count FROM categories WHERE is_active = 1")->fetch_assoc()['count'];

// Message Statistics
$stats['total_messages'] = $conn->query("SELECT COUNT(*) as count FROM messages")->fetch_assoc()['count'];
$stats['unread_messages'] = $conn->query("SELECT COUNT(*) as count FROM messages WHERE is_read = 0")->fetch_assoc()['count'];

// Get recent activities
$recent_products = $conn->query("SELECT p.*, c.name as category_name, u.first_name, u.last_name 
                                 FROM products p 
                                 JOIN categories c ON p.category_id = c.id 
                                 JOIN users u ON p.seller_id = u.id 
                                 ORDER BY p.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

$recent_orders = $conn->query("SELECT o.*, u.first_name, u.last_name 
                               FROM orders o 
                               JOIN users u ON o.customer_id = u.id 
                               ORDER BY o.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

$recent_reviews = $conn->query("SELECT r.*, p.name as product_name, u.first_name, u.last_name 
                                FROM reviews r 
                                JOIN products p ON r.product_id = p.id 
                                JOIN users u ON r.customer_id = u.id 
                                ORDER BY r.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

$recent_users = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// Get top selling products
$top_products = $conn->query("SELECT p.*, c.name as category_name, 
                              (SELECT COUNT(*) FROM order_items oi WHERE oi.product_id = p.id) as sales_count
                              FROM products p 
                              JOIN categories c ON p.category_id = c.id 
                              ORDER BY sales_count DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// Get category-wise product distribution
$category_stats = $conn->query("SELECT c.name, COUNT(p.id) as product_count 
                                FROM categories c 
                                LEFT JOIN products p ON c.id = p.category_id 
                                GROUP BY c.id, c.name 
                                ORDER BY product_count DESC")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SpareHub</title>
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
        .activity-item.user {
            border-left-color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0" style="background: linear-gradient(135deg, #dc3545, #c82333); min-height: 100vh;">
                <div class="p-3">
                    <h4 class="text-white mb-4">
                        <i class="fas fa-shield-alt me-2"></i>Admin Panel
                    </h4>
                    <nav class="nav flex-column">
                        <a class="nav-link text-white active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a class="nav-link text-white-50" href="users.php">
                            <i class="fas fa-users me-2"></i>Manage Users
                        </a>
                        <a class="nav-link text-white-50" href="products.php">
                            <i class="fas fa-box me-2"></i>Manage Products
                        </a>
                        <a class="nav-link text-white-50" href="orders.php">
                            <i class="fas fa-shopping-cart me-2"></i>Manage Orders
                        </a>
                        <a class="nav-link text-white-50" href="categories.php">
                            <i class="fas fa-tags me-2"></i>Manage Categories
                        </a>
                        <a class="nav-link text-white-50" href="reviews.php">
                            <i class="fas fa-star me-2"></i>Manage Reviews
                        </a>
                        <a class="nav-link text-white-50" href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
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
                        <i class="fas fa-tachometer-alt me-2 text-danger"></i>Admin Dashboard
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
                                        <h4 class="mb-0"><?php echo number_format($stats['total_users']); ?></h4>
                                        <p class="mb-0">Total Users</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-users fa-2x"></i>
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
                                        <h4 class="mb-0"><?php echo number_format($stats['total_products']); ?></h4>
                                        <p class="mb-0">Total Products</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-box fa-2x"></i>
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
                        <div class="card stat-card bg-info text-white">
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
                </div>

                <!-- Detailed Statistics -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-users me-2"></i>User Statistics</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <p><strong>Customers:</strong> <?php echo number_format($stats['total_customers']); ?></p>
                                        <p><strong>Sellers:</strong> <?php echo number_format($stats['total_sellers']); ?></p>
                                        <p><strong>Active Users:</strong> <?php echo number_format($stats['active_users']); ?></p>
                                    </div>
                                    <div class="col-6">
                                        <p><strong>Verified Users:</strong> <?php echo number_format($stats['verified_users']); ?></p>
                                        <p><strong>Pending Verification:</strong> <?php echo number_format($stats['total_users'] - $stats['verified_users']); ?></p>
                                        <p><strong>Inactive Users:</strong> <?php echo number_format($stats['total_users'] - $stats['active_users']); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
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
                                        <p><strong>Categories:</strong> <?php echo number_format($stats['total_categories']); ?></p>
                                        <p><strong>Reviews:</strong> <?php echo number_format($stats['total_reviews']); ?></p>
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
                                <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Category Distribution</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="categoryChart" width="400" height="200"></canvas>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Recent Activities</h5>
                            </div>
                            <div class="card-body">
                                <!-- Recent Products -->
                                <h6 class="text-primary"><i class="fas fa-box me-2"></i>Recent Products</h6>
                                <?php foreach ($recent_products as $product): ?>
                                <div class="activity-item">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                Category: <?php echo htmlspecialchars($product['category_name']); ?> | 
                                                Seller: <?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?> |
                                                Price: रु <?php echo number_format($product['price']); ?>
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
                                <h6 class="text-success mt-3"><i class="fas fa-star me-2"></i>Recent Reviews</h6>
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
                                    <a href="products.php?filter=pending" class="btn btn-warning btn-sm">
                                        <i class="fas fa-clock me-2"></i>Review Pending Products
                                    </a>
                                    <a href="orders.php?filter=pending" class="btn btn-info btn-sm">
                                        <i class="fas fa-shopping-cart me-2"></i>Process Pending Orders
                                    </a>
                                    <a href="reviews.php?filter=pending" class="btn btn-success btn-sm">
                                        <i class="fas fa-star me-2"></i>Approve Reviews
                                    </a>
                                    <a href="users.php?filter=unverified" class="btn btn-secondary btn-sm">
                                        <i class="fas fa-user-check me-2"></i>Verify Users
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
        // Category Distribution Chart
        const categoryData = <?php echo json_encode($category_stats); ?>;
        const ctx = document.getElementById('categoryChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: categoryData.map(item => item.name),
                datasets: [{
                    label: 'Number of Products',
                    data: categoryData.map(item => item.product_count),
                    backgroundColor: [
                        '#FF6384',
                        '#36A2EB',
                        '#FFCE56',
                        '#4BC0C0',
                        '#9966FF',
                        '#FF9F40',
                        '#FF6384',
                        '#C9CBCF'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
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