<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Get all categories
$categories = getAllCategories($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - SpareHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .category-hover {
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .category-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1) !important;
        }
        
        .category-hover:hover .fa-2x {
            transform: scale(1.1);
            transition: transform 0.3s ease;
        }
        
        .card {
            border-radius: 12px;
        }
        
        .btn-outline-primary:hover {
            transform: translateY(-1px);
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
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="categories.php">Categories</a>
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
    <div class="bg-light py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="fw-bold text-primary mb-3">Auto Parts Categories</h1>
                    <p class="lead text-muted mb-3">Find the right parts for your vehicle from our comprehensive collection</p>
                    <div class="d-flex align-items-center gap-3">
                        <span class="badge bg-primary fs-6 px-3 py-2"><?php echo count($categories); ?> Categories</span>
                        <span class="text-muted">•</span>
                        <span class="text-muted">Quality Assured</span>
                    </div>
                </div>
                <div class="col-lg-4 text-center">
                    <i class="fas fa-cogs fa-4x text-primary opacity-75"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Categories Section -->
    <section class="py-5">
        <div class="container">
            <div class="row mb-4">
                <div class="col-12">
                    <h2 class="text-center mb-4">All Categories</h2>
                    <p class="text-center text-muted">Browse through our extensive collection of auto spare parts</p>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($categories as $category): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card category-card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <div class="category-icon mb-3">
                                <?php
                                $icons = [
                                    'Engine Parts' => 'fas fa-cog',
                                    'Transmission' => 'fas fa-gears',
                                    'Brake System' => 'fas fa-brake-system',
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
                                $icon = $icons[$category['name']] ?? 'fas fa-cog';
                                ?>
                                <i class="<?php echo $icon; ?> fa-3x text-primary"></i>
                            </div>
                            <h5 class="card-title"><?php echo htmlspecialchars($category['name']); ?></h5>
                            <p class="card-text text-muted"><?php echo htmlspecialchars($category['description']); ?></p>
                            <a href="products.php?category=<?php echo $category['id']; ?>" class="btn btn-primary">
                                View Products <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="bg-light py-5">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-5">
                    <h2 class="fw-bold text-primary mb-3">Why Choose Our Auto Parts?</h2>
                    <p class="text-muted lead">We provide the best auto parts shopping experience</p>
                </div>
            </div>
            <div class="row g-5">
                <div class="col-md-4">
                    <div class="text-center">
                        <div class="mb-4">
                            <i class="fas fa-shield-alt fa-4x text-primary"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Quality Guaranteed</h4>
                        <p class="text-muted">All our parts meet or exceed OEM specifications and are thoroughly tested for reliability and performance.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center">
                        <div class="mb-4">
                            <i class="fas fa-shipping-fast fa-4x text-primary"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Fast Delivery</h4>
                        <p class="text-muted">Quick shipping across Nepal with secure packaging and real-time tracking for your peace of mind.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center">
                        <div class="mb-4">
                            <i class="fas fa-headset fa-4x text-primary"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Expert Support</h4>
                        <p class="text-muted">Technical support and guidance for all your needs with our team of automotive experts.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>SpareHub</h5>
                    <p class="mb-0">Your trusted partner for quality auto spare parts in Nepal.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">
                        <i class="fas fa-phone me-2"></i> +977 9804225687<br>
                        <i class="fas fa-envelope me-2"></i> info@sparehub.com
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html> 