<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect to dashboard if user is already logged in
if (isset($_SESSION['user_id'])) {
    $user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';
    switch ($user_role) {
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        case 'seller':
            header('Location: seller/dashboard.php');
            break;
        case 'customer':
            header('Location: customer/dashboard.php');
            break;
    }
    exit();
}

// Get statistics for the homepage
$total_products = 0;
$total_categories = 0;
$total_sellers = 0;
$total_orders = 0;

// Get total products
$products_result = $conn->query("SELECT COUNT(*) as count FROM products WHERE is_approved = 1 AND status = 'active'");
if ($products_result) {
    $total_products = $products_result->fetch_assoc()['count'];
}

// Get total categories
$categories_result = $conn->query("SELECT COUNT(*) as count FROM categories");
if ($categories_result) {
    $total_categories = $categories_result->fetch_assoc()['count'];
}

// Get total sellers
$sellers_result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'seller'");
if ($sellers_result) {
    $total_sellers = $sellers_result->fetch_assoc()['count'];
}

// Get total orders (check if orders table exists first)
$orders_result = $conn->query("SELECT COUNT(*) as count FROM orders WHERE order_status = 'delivered'");
if ($orders_result) {
    $total_orders = $orders_result->fetch_assoc()['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SpareHub - Premium Auto Parts Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        /* Ensure styles are applied */
        .hero-section {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            color: white;
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }
        
        .hero-subtitle {
            font-size: 1.25rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 2rem;
            font-weight: 400;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
        }
        
        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
        }
        
        .product-image {
            height: 200px;
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2563eb;
            font-size: 3rem;
        }
        
        .price {
            font-size: 1.25rem;
            font-weight: 700;
            color: #10b981;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: #2563eb;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #1f2937;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .btn-primary {
            background: #2563eb;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: #1e40af;
            transform: translateY(-2px);
        }
        
        .btn-outline-light {
            border: 2px solid white;
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-outline-light:hover {
            background: white;
            color: #2563eb;
            transform: translateY(-2px);
        }
        
        .navbar {
            background: linear-gradient(135deg, #2563eb, #1e40af) !important;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #2563eb, #1e40af) !important;">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-car me-2"></i>SpareHub
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="categories.php">Categories</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="cart.php">
                            <i class="fas fa-shopping-cart"></i> Cart
                            <?php 
                            $cart_count = 0;
                            if (isset($_SESSION['cart'])) {
                                foreach ($_SESSION['cart'] as $item) {
                                    $cart_count += $item['quantity'];
                                }
                            }
                            if ($cart_count > 0):
                            ?>
                                <span class="badge bg-danger"><?php echo $cart_count; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="chat.php">
                                <i class="fas fa-comments"></i> Chat
                                <?php 
                                $unread_count = getUnreadMessageCount($conn, $_SESSION['user_id']);
                                if ($unread_count > 0):
                                ?>
                                    <span class="badge bg-danger"><?php echo $unread_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i><?php echo isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Account'; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <?php if ($_SESSION['user_role'] === 'customer'): ?>
                                    <li><a class="dropdown-item" href="customer/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                                    <li><a class="dropdown-item" href="customer/orders.php"><i class="fas fa-shopping-bag me-2"></i>My Orders</a></li>
                                    <li><a class="dropdown-item" href="customer/messages.php"><i class="fas fa-envelope me-2"></i>Messages</a></li>
                                <?php elseif ($_SESSION['user_role'] === 'seller'): ?>
                                    <li><a class="dropdown-item" href="seller/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                                    <li><a class="dropdown-item" href="seller/products.php"><i class="fas fa-box me-2"></i>My Products</a></li>
                                    <li><a class="dropdown-item" href="seller/messages.php"><i class="fas fa-envelope me-2"></i>Messages</a></li>
                                <?php elseif ($_SESSION['user_role'] === 'admin'): ?>
                                    <li><a class="dropdown-item" href="admin/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Admin Panel</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link btn btn-primary btn-sm px-3" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link btn btn-outline-light btn-sm px-3" href="register.php">Join Now</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%); min-height: 80vh;">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold text-white mb-4">
                        Premium Auto Parts<br>
                        <span class="text-warning">Marketplace</span>
                    </h1>
                    <p class="lead text-white-50 mb-4">
                        Discover high-quality auto spare parts from trusted sellers.<br>
                        Wide selection, competitive prices, and reliable service for all your automotive needs.
                    </p>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="products.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-search me-2"></i>Shop Now
                        </a>
                        <a href="register.php" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-user-plus me-2"></i>Join Now
                            
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 text-center">
                    <img src="img/bg.jpg" alt="Auto Parts Nepal" class="img-fluid rounded shadow-lg" style="max-height: 400px; object-fit: cover;">
                </div>
            </div>
        </div>
    </div>

    <!-- Search Section -->
    <div class="py-5 bg-white">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <form action="products.php" method="GET" class="d-flex gap-3">
                        <input type="text" name="search" class="form-control form-control-lg" placeholder="Search for auto parts, brands, or models..." required>
                        <button type="submit" class="btn btn-primary btn-lg px-4">
                            <i class="fas fa-search me-2"></i>Search
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Section -->
    <div class="py-5 bg-light">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-12">
                    <h2 class="fw-bold mb-3">Platform Statistics</h2>
                    <p class="text-muted">Trusted by thousands of customers and sellers</p>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3 mb-4">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <h3 class="text-primary fw-bold"><?php echo number_format($total_products); ?>+</h3>
                            <p class="card-text">Products Available</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <h3 class="text-primary fw-bold"><?php echo $total_categories; ?></h3>
                            <p class="card-text">Categories</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <h3 class="text-primary fw-bold"><?php echo $total_sellers; ?>+</h3>
                            <p class="card-text">Verified Sellers</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <h3 class="text-primary fw-bold"><?php echo number_format($total_orders); ?>+</h3>
                            <p class="card-text">Orders Delivered</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Featured Categories -->
    <section class="py-5">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-12">
                    <h2 class="fw-bold mb-3">Popular Categories</h2>
                    <p class="text-muted">Explore our comprehensive range of auto parts</p>
                </div>
            </div>
            <div class="row">
                <?php
                $categories = getAllCategories($conn);
                $category_icons = [
                    'Engine Parts' => 'fas fa-cog',
                    'Transmission' => 'fas fa-gears',
                    'Brake System' => 'fas fa-car-side',
                    'Suspension' => 'fas fa-car-side',
                    'Electrical' => 'fas fa-bolt',
                    'Cooling System' => 'fas fa-thermometer-half',
                    'Fuel System' => 'fas fa-gas-pump',
                    'Exhaust System' => 'fas fa-smog',
                    'Body Parts' => 'fas fa-car',
                    'Interior Parts' => 'fas fa-chair',
                    'Tires & Wheels' => 'fas fa-circle',
                    'Accessories' => 'fas fa-tools'
                ];
                foreach (array_slice($categories, 0, 6) as $category) {
                    $icon = $category_icons[$category['name']] ?? 'fas fa-cog';
                    echo '<div class="col-md-4 mb-4">
                        <div class="category-card h-100">
                            <div class="category-icon mb-3"><i class="' . $icon . ' fa-2x"></i></div>
                            <h5 class="card-title">' . htmlspecialchars($category['name']) . '</h5>
                            <p class="card-text text-muted">' . htmlspecialchars($category['description']) . '</p>
                            <a href="products.php?category=' . $category['id'] . '" class="btn btn-primary mt-2">
                                <i class="fas fa-arrow-right me-1"></i>View
                            </a>
                        </div>
                    </div>';
                }
                ?>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-12">
                    <h2 class="fw-bold mb-3">Featured Products</h2>
                    <p class="text-muted">Handpicked quality products from top sellers</p>
                </div>
            </div>
            <div class="row">
                <?php
                $products = getFeaturedProducts($conn);
                if (empty($products)) {
                    echo '<div class="col-12 text-center"><div class="alert alert-info">No featured products available at the moment. Please check back later!</div></div>';
                } else {
                    foreach (array_slice($products, 0, 8) as $product) {
                        $img = $product['image'] ? htmlspecialchars($product['image']) : 'assets/images/default-product.jpg';
                        $avg_rating = $product['avg_rating'] ? number_format($product['avg_rating'], 1) : '0.0';
                        $review_count = $product['review_count'] ?: 0;
                        
                        echo '<div class="col-md-3 mb-4">
                            <div class="card h-100">
                                <div class="position-absolute top-0 start-0 m-2">
                                    <span class="badge bg-primary">⭐ Featured</span>
                                </div>
                                <img src="' . $img . '" class="card-img-top" alt="' . htmlspecialchars($product['name']) . '" style="height: 200px; object-fit: cover;">
                                <div class="card-body">
                                    <h6 class="card-title fw-bold">' . htmlspecialchars($product['name']) . '</h6>
                                    <p class="card-text text-muted small mb-2">
                                        <i class="fas fa-tag me-1"></i>' . htmlspecialchars($product['brand']) . ' ' . htmlspecialchars($product['model']) . '
                                    </p>
                                    <p class="card-text text-muted small mb-2">
                                        <i class="fas fa-user me-1"></i>Seller: <strong>' . htmlspecialchars($product['seller_name']) . '</strong>
                                    </p>
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="text-warning me-2">
                                            <i class="fas fa-star"></i> ' . $avg_rating . ' (' . $review_count . ' reviews)
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-success">रु ' . number_format($product['price'], 0) . '</span>
                                        <div class="d-flex gap-2">
                                            <a href="product-details.php?id=' . $product['id'] . '" class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye me-1"></i>View
                                            </a>';
                    if (isLoggedIn() && isCustomer()) {
                        echo '<button class="btn btn-sm btn-outline-primary add-to-cart-btn" data-product-id="' . $product['id'] . '" title="Add to Cart"><i class="fas fa-cart-plus"></i></button>';
                    } else {
                        echo '<button class="btn btn-sm btn-outline-secondary" onclick="showLoginMessage()" title="Login to Add to Cart"><i class="fas fa-cart-plus"></i></button>';
                    }
                    echo '                </div>
                                    </div>
                                </div>
                            </div>
                        </div>';
                    }
                }
                ?>
            </div>
        </div>
    </section>

        
    </section>
    <!-- Features Section -->
    <div class="py-5">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-12">
                    <h2 class="fw-bold mb-3">Why Choose Us?</h2>
                    <p class="text-muted">We provide the best auto parts shopping experience</p>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="text-center">
                        <div class="mb-3">
                            <i class="fas fa-shield-alt fa-3x text-warning"></i>
                        </div>
                        <h5 class="fw-bold mb-3">Quality Assured</h5>
                        <p class="text-muted">All products are verified and quality-tested before listing</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="text-center">
                        <div class="mb-3">
                            <i class="fas fa-truck fa-3x text-warning"></i>
                        </div>
                        <h5 class="fw-bold mb-3">Fast Delivery</h5>
                        <p class="text-muted">Quick and reliable shipping to your doorstep</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="text-center">
                        <div class="mb-3">
                            <i class="fas fa-headset fa-3x text-warning"></i>
                        </div>
                        <h5 class="fw-bold mb-3">24/7 Support</h5>
                        <p class="text-muted">Round-the-clock customer support for all your needs</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Call to Action -->
    <div class="py-5 bg-dark text-white">
        <div class="container text-center">
            <h2 class="fw-bold mb-4">Ready to Find Your Perfect Auto Parts?</h2>
            <p class="lead mb-4">Join thousands of satisfied customers who trust us for their automotive needs</p>
            <div class="d-flex gap-3 justify-content-center flex-wrap">
                <a href="register.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-user-plus me-2"></i>Create Account
                </a>
                <a href="products.php" class="btn btn-outline-light btn-lg">
                    <i class="fas fa-shopping-cart me-2"></i>Start Shopping
                </a>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-3">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h6 class="mb-0 fw-bold">SpareHub</h6>
                    <small class="text-white-50">Your trusted source for quality auto spare parts in Nepal.</small>
                </div>
                <div class="col-md-6 text-md-end">
                    <small class="text-white-50">
                        <i class="fas fa-mobile-alt me-1"></i> +977 9804225687 |
                        <i class="fas fa-phone me-1"></i> +977 1-4-123456 |
                        <i class="fas fa-envelope me-1"></i> info@sparehub.com
                    </small>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // Enhanced functionality for hero section buttons
        document.addEventListener('DOMContentLoaded', function() {
            // Ensure all buttons are clickable
            const shopNowBtn = document.querySelector('a[href="products.php"]');
            const joinNowBtn = document.querySelector('a[href="register.php"]');
            
            if (shopNowBtn) {
                shopNowBtn.addEventListener('click', function(e) {
                    console.log('Shop Now button clicked');
                    // Button should work normally, just adding logging
                });
            }
            
            if (joinNowBtn) {
                joinNowBtn.addEventListener('click', function(e) {
                    console.log('Join Now button clicked');
                    // Button should work normally, just adding logging
                });
            }
            
            // Add smooth scrolling for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
            
            // Add hover effects for product cards
            document.querySelectorAll('.card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                    this.style.boxShadow = '0 15px 40px rgba(0, 0, 0, 0.1)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = '0 5px 20px rgba(0, 0, 0, 0.05)';
                });
            });
            
            // Add loading animation for buttons
            document.querySelectorAll('.btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    if (!this.classList.contains('btn-outline-secondary')) {
                        const originalText = this.innerHTML;
                        this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Loading...';
                        this.disabled = true;
                        
                        // Reset button after 2 seconds if no navigation occurs
                        setTimeout(() => {
                            this.innerHTML = originalText;
                            this.disabled = false;
                        }, 2000);
                    }
                });
            });
        });
        
        function showLoginMessage() {
            alert('Please login to add items to cart');
            window.location.href = 'login.php';
        }
        
        // Add to cart functionality
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('add-to-cart-btn')) {
                const productId = e.target.getAttribute('data-product-id');
                addToCart(productId);
            }
        });
        
        function addToCart(productId) {
            fetch('ajax/add-to-cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: 1
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update cart count
                    updateCartCount();
                    showNotification('Product added to cart successfully!', 'success');
                } else {
                    showNotification(data.message || 'Failed to add product to cart', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred. Please try again.', 'error');
            });
        }
        
        function updateCartCount() {
            // This would typically update the cart count in the navbar
            // For now, we'll just reload the page to show updated count
            setTimeout(() => {
                location.reload();
            }, 1000);
        }
        
        function showNotification(message, type) {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `alert alert-${type === 'success' ? 'success' : 'danger'} position-fixed`;
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close ms-2" onclick="this.parentElement.remove()"></button>
            `;
            
            document.body.appendChild(notification);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 5000);
        }
        
        // Add search functionality
        const searchForm = document.querySelector('form[action="products.php"]');
        if (searchForm) {
            searchForm.addEventListener('submit', function(e) {
                const searchInput = this.querySelector('input[name="search"]');
                if (!searchInput.value.trim()) {
                    e.preventDefault();
                    searchInput.focus();
                    showNotification('Please enter a search term', 'error');
                }
            });
        }
    </script>
</body>
</html> 