<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$product_id) {
    header('Location: products.php');
    exit();
}

$product = getProductById($conn, $product_id);

if (!$product) {
    header('Location: products.php');
    exit();
}

// Update user preferences for recommendations
if (isLoggedIn()) {
    updateUserPreferences($conn, $_SESSION['user_id'], $product['category_id'], 0.2);
}

// Get related products
$related_products = $conn->query("SELECT p.*, c.name as category_name, u.first_name, u.last_name 
                                  FROM products p 
                                  JOIN categories c ON p.category_id = c.id 
                                  JOIN users u ON p.seller_id = u.id 
                                  WHERE p.category_id = {$product['category_id']} 
                                  AND p.id != {$product_id} 
                                  AND p.is_approved = 1 AND p.status = 'active' 
                                  ORDER BY p.created_at DESC LIMIT 4")->fetch_all(MYSQLI_ASSOC);

// Get product reviews
$reviews_result = $conn->query("SELECT r.*, u.first_name, u.last_name, CONCAT(u.first_name, ' ', u.last_name) as customer_name
                         FROM reviews r 
                         JOIN users u ON r.customer_id = u.id 
                         WHERE r.product_id = {$product_id} AND r.is_approved = 1 
                         ORDER BY r.created_at DESC");
$reviews = $reviews_result ? $reviews_result->fetch_all(MYSQLI_ASSOC) : [];

// Calculate average rating
$avg_rating = 0;
if (!empty($reviews)) {
    $total_rating = array_sum(array_column($reviews, 'rating'));
    $avg_rating = $total_rating / count($reviews);
}

// Get seller information
$seller = getUserById($conn, $product['seller_id']);

// If seller info is not available, create a fallback
if (!$seller) {
    $seller = [
        'first_name' => 'Unknown',
        'last_name' => 'Seller',
        'email' => 'contact@sparehub.com'
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - SpareHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .chat-modal {
            max-height: 80vh;
        }
        .chat-messages {
            height: 300px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            padding: 15px;
            background-color: #f8f9fa;
        }
        .message {
            margin-bottom: 10px;
            padding: 8px 12px;
            border-radius: 15px;
            max-width: 70%;
            word-wrap: break-word;
        }
        .message.sent {
            background-color: #007bff;
            color: white;
            margin-left: auto;
        }
        .message.received {
            background-color: #e9ecef;
            color: #212529;
        }
        .message-time {
            font-size: 0.75rem;
            opacity: 0.7;
            margin-top: 2px;
        }
        .chat-input {
            border-top: 1px solid #dee2e6;
            padding-top: 15px;
        }
        .typing-indicator {
            font-style: italic;
            color: #6c757d;
            font-size: 0.875rem;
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
                        <a class="nav-link active" href="products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="categories.php">Categories</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isLoggedIn() && isCustomer()): ?>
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
                                    <span class="badge bg-danger cart-badge"><?php echo $cart_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> <?php echo isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User'; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <?php if (isAdmin()): ?>
                                    <li><a class="dropdown-item" href="admin/dashboard.php">Admin Dashboard</a></li>
                                <?php elseif (isSeller()): ?>
                                    <li><a class="dropdown-item" href="seller/dashboard.php">Seller Dashboard</a></li>
                                <?php elseif (isCustomer()): ?>
                                    <li><a class="dropdown-item" href="customer/dashboard.php">Customer Dashboard</a></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Sign In</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Sign Up</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="products.php">Products</a></li>
                <li class="breadcrumb-item"><a href="products.php?category=<?php echo $product['category_id']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
            </ol>
        </nav>

        <!-- Product Details -->
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <img src="<?php echo $product['image'] ? htmlspecialchars($product['image']) : 'assets/images/default-product.jpg'; ?>" 
                                     class="img-fluid rounded" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            </div>
                            <div class="col-md-6">
                                <h2 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h2>
                                <p class="text-muted"><?php echo htmlspecialchars($product['brand']); ?> - <?php echo htmlspecialchars($product['model']); ?></p>
                                
                                <div class="mb-3">
                                    <span class="h3 text-success">रु <?php echo number_format($product['price'], 0); ?></span>
                                </div>

                                <div class="mb-3">
                                    <span class="badge bg-<?php echo $product['stock_quantity'] > 0 ? 'success' : 'danger'; ?>">
                                        <?php echo $product['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                                    </span>
                                    <span class="text-muted ms-2"><?php echo $product['stock_quantity']; ?> available</span>
                                </div>

                                <div class="mb-3">
                                    <h6>Product Description:</h6>
                                    <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                                </div>

                                <div class="mb-3">
                                    <h6>Specifications:</h6>
                                    <ul class="list-unstyled">
                                        <li><strong>Brand:</strong> <?php echo htmlspecialchars($product['brand']); ?></li>
                                        <li><strong>Model:</strong> <?php echo htmlspecialchars($product['model']); ?></li>
                                        <li><strong>Category:</strong> <?php echo htmlspecialchars($product['category_name']); ?></li>
                                        <li><strong>Compatible Years:</strong> <?php echo $product['year_from']; ?> - <?php echo $product['year_to']; ?></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-shopping-cart me-2"></i>Purchase Options</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isLoggedIn() && isCustomer()): ?>
                            <div class="mb-3">
                                <label for="quantity" class="form-label">Quantity:</label>
                                <div class="input-group">
                                    <button class="btn btn-outline-secondary quantity-minus" type="button">-</button>
                                    <input type="number" class="form-control quantity-input" id="quantity" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>" data-max-stock="<?php echo $product['stock_quantity']; ?>">
                                    <button class="btn btn-outline-secondary quantity-plus" type="button">+</button>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button class="btn btn-primary btn-lg add-to-cart-btn" data-product-id="<?php echo $product['id']; ?>">
                                    <i class="fas fa-cart-plus"></i> Add to Cart
                                </button>
                                <button class="btn btn-success btn-lg" onclick="buyNow(<?php echo $product['id']; ?>)">
                                    <i class="fas fa-shopping-cart"></i> Buy Now
                                </button>
                            </div>

                            <!-- Chat to Seller Button -->
                            <div class="mt-3">
                                <?php if (isLoggedIn() && isCustomer()): ?>
                                    <a href="chat.php?seller_id=<?php echo $product['seller_id']; ?>&product_id=<?php echo $product['id']; ?>" class="btn btn-outline-primary w-100">
                                        <i class="fas fa-comments"></i> Chat with Seller
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-outline-secondary w-100" onclick="showLoginMessage()">
                                        <i class="fas fa-comments"></i> Login to Chat
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php elseif (!isLoggedIn()): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> Please <a href="login.php">login</a> to purchase this product.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Seller Information Card -->
                <div class="card mt-3">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0"><i class="fas fa-user me-2"></i>Seller Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-2">
                            <div class="flex-shrink-0">
                                <i class="fas fa-user-circle fa-2x text-muted"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-0"><?php echo htmlspecialchars($product['seller_name'] ?? $seller['first_name'] . ' ' . $seller['last_name']); ?></h6>
                                <small class="text-muted">Verified Seller</small>
                            </div>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted">
                                <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($seller['email']); ?>
                            </small>
                        </div>
                        <?php if (isLoggedIn() && isCustomer()): ?>
                            <a href="chat.php?seller_id=<?php echo $product['seller_id']; ?>&product_id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-primary w-100">
                                <i class="fas fa-comments me-1"></i>Start Chat
                            </a>
                        <?php elseif (!isLoggedIn()): ?>
                            <button class="btn btn-sm btn-outline-secondary w-100" onclick="showLoginMessage()">
                                <i class="fas fa-comments me-1"></i>Login to Chat
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product Reviews & Comments Section -->
        <div class="row mt-5">
            <div class="col-lg-8">
                <!-- Review Statistics -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-star me-2"></i>Product Reviews & Ratings</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <div class="h2 text-warning mb-0"><?php echo number_format($avg_rating, 1); ?></div>
                                <div class="rating-display mb-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= round($avg_rating) ? 'text-warning' : 'text-muted'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <small class="text-muted"><?php echo count($reviews); ?> reviews</small>
                            </div>
                            <div class="col-md-8">
                                <!-- Rating Breakdown -->
                                <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                                <div class="d-flex align-items-center mb-2">
                                    <small class="me-2"><?php echo $rating; ?> <i class="fas fa-star text-warning"></i></small>
                                    <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                        <?php 
                                        $rating_count = array_filter($reviews, function($r) use ($rating) { return $r['rating'] == $rating; });
                                        $percentage = count($reviews) > 0 ? (count($rating_count) / count($reviews)) * 100 : 0;
                                        ?>
                                        <div class="progress-bar bg-warning" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <small class="text-muted"><?php echo count($rating_count); ?></small>
                                </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'customer'): ?>
                <!-- Review Form -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Write Your Review</h5>
                    </div>
                    <div class="card-body">
                        <form id="reviewForm">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Rate this product:</label>
                                <div class="rating-input">
                                    <input type="radio" name="rating" value="5" id="star5">
                                    <label for="star5"><i class="fas fa-star"></i></label>
                                    <input type="radio" name="rating" value="4" id="star4">
                                    <label for="star4"><i class="fas fa-star"></i></label>
                                    <input type="radio" name="rating" value="3" id="star3">
                                    <label for="star3"><i class="fas fa-star"></i></label>
                                    <input type="radio" name="rating" value="2" id="star2">
                                    <label for="star2"><i class="fas fa-star"></i></label>
                                    <input type="radio" name="rating" value="1" id="star1">
                                    <label for="star1"><i class="fas fa-star"></i></label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="reviewComment" class="form-label fw-bold">Your Review:</label>
                                <textarea class="form-control" id="reviewComment" name="comment" rows="4" 
                                          placeholder="Share your experience with this product. What did you like or dislike? How was the quality? Would you recommend it to others?"></textarea>
                                <div class="form-text">Your review helps other customers make informed decisions.</div>
                            </div>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-paper-plane me-2"></i>Submit Review
                            </button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Reviews List -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-comments me-2"></i>Customer Reviews
                            <span class="badge bg-light text-dark ms-2"><?php echo count($reviews); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($reviews)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-comments fa-3x mb-3"></i>
                                <h5>No reviews yet</h5>
                                <p>Be the first to review this product!</p>
                            </div>
                        <?php else: ?>
                            <div id="reviewsList">
                                <?php foreach ($reviews as $review): ?>
                                <div class="border-bottom pb-3 mb-3">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($review['customer_name']); ?></h6>
                                            <div class="rating-display">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                <?php endfor; ?>
                                                <span class="ms-2 text-muted"><?php echo $review['rating']; ?>/5</span>
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i><?php echo formatDate($review['created_at']); ?>
                                        </small>
                                    </div>
                                    <p class="card-text"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Product Details & Related Products -->
            <div class="col-lg-4">
                <!-- Product Specifications -->
                <div class="card mb-4">
                    <div class="card-header bg-dark text-white">
                        <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Product Specifications</h6>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <td><strong>Brand:</strong></td>
                                <td><?php echo htmlspecialchars($product['brand']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Model:</strong></td>
                                <td><?php echo htmlspecialchars($product['model']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Category:</strong></td>
                                <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Compatible Years:</strong></td>
                                <td><?php echo $product['year_from']; ?> - <?php echo $product['year_to']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Stock:</strong></td>
                                <td>
                                    <span class="badge bg-<?php echo $product['stock_quantity'] > 0 ? 'success' : 'danger'; ?>">
                                        <?php echo $product['stock_quantity']; ?> units
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Seller:</strong></td>
                                <td><?php echo htmlspecialchars($product['seller_name'] ?? $seller['first_name'] . ' ' . $seller['last_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Added:</strong></td>
                                <td><?php echo date('M j, Y', strtotime($product['created_at'])); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Related Products -->
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h6 class="mb-0"><i class="fas fa-thumbs-up me-2"></i>Related Products</h6>
                    </div>
                    <div class="card-body">
                        <?php if (empty($related_products)): ?>
                            <p class="text-muted text-center">No related products found</p>
                        <?php else: ?>
                            <?php foreach ($related_products as $related): ?>
                            <div class="card mb-2">
                                <div class="row g-0">
                                    <div class="col-4">
                                        <img src="<?php echo $related['image'] ? htmlspecialchars($related['image']) : 'assets/images/default-product.jpg'; ?>" 
                                             class="img-fluid rounded-start" alt="<?php echo htmlspecialchars($related['name']); ?>" 
                                             style="height: 80px; object-fit: cover;">
                                    </div>
                                    <div class="col-8">
                                        <div class="card-body p-2">
                                            <h6 class="card-title small"><?php echo htmlspecialchars($related['name']); ?></h6>
                                            <p class="card-text text-success fw-bold small mb-1">रु <?php echo number_format($related['price'], 0); ?></p>
                                            <a href="product-details.php?id=<?php echo $related['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye me-1"></i>View
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // Quantity controls
        document.querySelector('.quantity-minus').addEventListener('click', function() {
            const input = document.getElementById('quantity');
            const currentValue = parseInt(input.value);
            if (currentValue > 1) {
                input.value = currentValue - 1;
            }
        });

        document.querySelector('.quantity-plus').addEventListener('click', function() {
            const input = document.getElementById('quantity');
            const currentValue = parseInt(input.value);
            const maxStock = parseInt(input.dataset.maxStock);
            if (currentValue < maxStock) {
                input.value = currentValue + 1;
            }
        });

        // Buy now function
        function buyNow(productId) {
            const quantity = document.getElementById('quantity').value;
            window.location.href = `cart.php?buy_now=${productId}&quantity=${quantity}`;
        }

        // Function to show login message
        function showLoginMessage() {
            alert('Please login to chat with the seller.');
            window.location.href = 'login.php';
        }
    </script>
</body>
</html> 