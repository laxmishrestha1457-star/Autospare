<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Get featured products
$featured_products = getFeaturedProducts($conn);

// Get recommended products for logged-in users
$recommended_products = [];
if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'customer') {
    $recommended_products = getRecommendedProducts($conn, $_SESSION['user_id'], 6);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Featured Products - Auto Spare Parts</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-cog"></i> Auto Spare Parts
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="categories.php">Categories</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="featured-products.php">Featured</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> <?php echo isset($_SESSION['username']) ? $_SESSION['username'] : 'User'; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                                    <li><a class="dropdown-item" href="admin/dashboard.php">Admin Dashboard</a></li>
                                <?php elseif ($_SESSION['user_role'] === 'seller'): ?>
                                    <li><a class="dropdown-item" href="seller/dashboard.php">Seller Dashboard</a></li>
                                <?php else: ?>
                                    <li><a class="dropdown-item" href="customer/dashboard.php">My Account</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section bg-gradient-primary text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-4 fw-bold">Featured Products</h1>
                    <p class="lead">Discover our handpicked selection of premium auto spare parts. Quality, reliability, and performance guaranteed.</p>
                </div>
                <div class="col-lg-4 text-center">
                    <i class="fas fa-star fa-5x opacity-75"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Featured Products Section -->
    <section class="py-5">
        <div class="container">
            <div class="row mb-4">
                <div class="col-12">
                    <h2 class="text-center mb-4">Featured Products</h2>
                    <p class="text-center text-muted">Our most popular and highly-rated auto spare parts</p>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($featured_products as $product): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card product-card h-100 shadow-sm">
                        <div class="card-img-top bg-light text-center py-4">
                            <i class="fas fa-cog fa-4x text-primary"></i>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <span class="badge bg-success">Featured</span>
                            </div>
                            <p class="card-text text-muted"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?></p>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="h5 text-primary mb-0">रु <?php echo number_format($product['price']); ?></span>
                                <small class="text-muted">Stock: <?php echo $product['stock_quantity']; ?></small>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-eye me-1"></i> <?php echo $product['views_count']; ?> views
                                </small>
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($product['seller_name']); ?>
                                </small>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent">
                            <div class="d-grid gap-2">
                                <a href="product-details.php?id=<?php echo $product['id']; ?>" class="btn btn-primary">
                                    View Details <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'customer'): ?>
                                <button class="btn btn-outline-secondary btn-sm" onclick="addToCart(<?php echo $product['id']; ?>, 1)">
                                    <i class="fas fa-cart-plus me-1"></i> Add to Cart
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Recommended Products Section (for logged-in customers) -->
    <?php if (!empty($recommended_products)): ?>
    <section class="bg-light py-5">
        <div class="container">
            <div class="row mb-4">
                <div class="col-12">
                    <h3 class="text-center mb-4">Recommended for You</h3>
                    <p class="text-center text-muted">Based on your preferences and browsing history</p>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($recommended_products as $product): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card product-card h-100 shadow-sm">
                        <div class="card-img-top bg-light text-center py-4">
                            <i class="fas fa-cog fa-4x text-primary"></i>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <span class="badge bg-info">Recommended</span>
                            </div>
                            <p class="card-text text-muted"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?></p>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="h5 text-primary mb-0">रु <?php echo number_format($product['price']); ?></span>
                                <small class="text-muted">Stock: <?php echo $product['stock_quantity']; ?></small>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-eye me-1"></i> <?php echo $product['views_count']; ?> views
                                </small>
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($product['seller_name']); ?>
                                </small>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent">
                            <div class="d-grid gap-2">
                                <a href="product-details.php?id=<?php echo $product['id']; ?>" class="btn btn-primary">
                                    View Details <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                                <button class="btn btn-outline-secondary btn-sm" onclick="addToCart(<?php echo $product['id']; ?>, 1)">
                                    <i class="fas fa-cart-plus me-1"></i> Add to Cart
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Call to Action -->
    <section class="bg-primary text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h3>Need Help Finding the Right Part?</h3>
                    <p class="mb-0">Our expert team is here to help you find the perfect auto spare part for your vehicle.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="contact.php" class="btn btn-light btn-lg">
                        <i class="fas fa-headset me-2"></i> Contact Us
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Auto Spare Parts</h5>
                    <p class="mb-0">Your trusted partner for quality auto spare parts in Nepal.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">
                        <i class="fas fa-phone me-2"></i> +977-1-4XXXXXX<br>
                        <i class="fas fa-envelope me-2"></i> info@autospareparts.com
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html> 