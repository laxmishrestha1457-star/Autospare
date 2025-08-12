<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect if not logged in or not a customer
if (!isLoggedIn() || !isCustomer()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$cart = $_SESSION['cart'] ?? [];
$cart_items = [];
$total = 0;

// Get detailed cart items
if (!empty($cart)) {
    foreach ($cart as $item) {
        $product_sql = "SELECT p.*, c.name as category_name, u.first_name, u.last_name 
                       FROM products p 
                       JOIN categories c ON p.category_id = c.id 
                       JOIN users u ON p.seller_id = u.id 
                       WHERE p.id = ? AND p.is_approved = 1 AND p.status = 'active'";
        $product_stmt = $conn->prepare($product_sql);
        $product_stmt->bind_param("i", $item['product_id']);
        $product_stmt->execute();
        $product_result = $product_stmt->get_result();
        
        if ($product_result->num_rows > 0) {
            $product = $product_result->fetch_assoc();
            $item['product'] = $product;
            $item['subtotal'] = $item['price'] * $item['quantity'];
            $total += $item['subtotal'];
            $cart_items[] = $item;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - SpareHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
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
                        <a class="nav-link" href="categories.php">Categories</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                                            <i class="fas fa-user"></i> <?php echo isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User'; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="customer/dashboard.php">Customer Dashboard</a></li>
                            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Shopping Cart</li>
            </ol>
        </nav>

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="fas fa-shopping-cart"></i> Shopping Cart
                            <span class="badge bg-primary ms-2"><?php echo count($cart_items); ?> items</span>
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if (empty($cart_items)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Your cart is empty</h5>
                                <p class="text-muted">Add some products to your cart to get started!</p>
                                <a href="products.php" class="btn btn-primary">
                                    <i class="fas fa-shopping-bag"></i> Continue Shopping
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($cart_items as $index => $item): ?>
                                <div class="card mb-3 cart-item" data-product-id="<?php echo $item['product_id']; ?>">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-2">
                                                <img src="<?php echo htmlspecialchars($item['product']['image'] ?: 'assets/images/default-product.jpg'); ?>" 
                                                     class="img-fluid rounded" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                            </div>
                                            <div class="col-md-4">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                                <p class="text-muted mb-1">
                                                    <small>
                                                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($item['product']['category_name']); ?><br>
                                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($item['product']['first_name'] . ' ' . $item['product']['last_name']); ?>
                                                    </small>
                                                </p>
                                                <p class="text-success fw-bold mb-0">रु <?php echo number_format($item['price'], 0); ?></p>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="input-group" style="max-width: 150px;">
                                                    <button class="btn btn-outline-secondary btn-sm quantity-minus" type="button">-</button>
                                                    <input type="number" class="form-control form-control-sm quantity-input" 
                                                           value="<?php echo $item['quantity']; ?>" min="1" 
                                                           max="<?php echo $item['product']['stock_quantity']; ?>" 
                                                           data-max-stock="<?php echo $item['product']['stock_quantity']; ?>">
                                                    <button class="btn btn-outline-secondary btn-sm quantity-plus" type="button">+</button>
                                                </div>
                                                <small class="text-muted">Stock: <?php echo $item['product']['stock_quantity']; ?></small>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="text-end">
                                                    <h6 class="mb-1">रु <?php echo number_format($item['subtotal'], 0); ?></h6>
                                                    <button class="btn btn-sm btn-outline-danger remove-item" data-product-id="<?php echo $item['product_id']; ?>">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span>रु <?php echo number_format($total, 0); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping:</span>
                            <span>रु 0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tax:</span>
                            <span>रु 0</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <strong>Total:</strong>
                            <strong class="text-primary">रु <?php echo number_format($total, 0); ?></strong>
                        </div>
                        
                        <?php if (!empty($cart_items)): ?>
                            <div class="d-grid gap-2">
                                <!-- eSewa Payment Button -->
                                <form action="https://esewa.com.np/epay/main" method="POST">
                                    <input type="hidden" name="tAmt" value="<?php echo $total; ?>">
                                    <input type="hidden" name="amt" value="<?php echo $total; ?>">
                                    <input type="hidden" name="txAmt" value="0">
                                    <input type="hidden" name="psc" value="0">
                                    <input type="hidden" name="pdc" value="0">
                                    <input type="hidden" name="scd" value="YOUR_MERCHANT_CODE">
                                    <input type="hidden" name="pid" value="<?php echo uniqid('cart_'); ?>">
                                    <input type="hidden" name="su" value="http://yourdomain.com/esewa_success.php">
                                    <input type="hidden" name="fu" value="http://yourdomain.com/esewa_failure.php">
                                    <button type="submit" class="btn btn-success btn-lg w-100 mb-2">
                                        <img src="https://esewa.com.np/common/images/esewa_logo.png" alt="eSewa" style="height: 24px; margin-right: 8px;"> Pay with eSewa
                                    </button>
                                </form>
                                <a href="products.php" class="btn btn-outline-primary">
                                    <i class="fas fa-shopping-bag"></i> Continue Shopping
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Quantity controls
        document.querySelectorAll('.quantity-minus').forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentNode.querySelector('.quantity-input');
                const currentValue = parseInt(input.value);
                if (currentValue > 1) {
                    input.value = currentValue - 1;
                    updateCartItem(input);
                }
            });
        });

        document.querySelectorAll('.quantity-plus').forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentNode.querySelector('.quantity-input');
                const currentValue = parseInt(input.value);
                const maxStock = parseInt(input.dataset.maxStock);
                if (currentValue < maxStock) {
                    input.value = currentValue + 1;
                    updateCartItem(input);
                }
            });
        });

        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('change', function() {
                updateCartItem(this);
            });
        });

        // Remove item
        document.querySelectorAll('.remove-item').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.dataset.productId;
                removeCartItem(productId);
            });
        });

        // Update cart item
        function updateCartItem(input) {
            const cartItem = input.closest('.cart-item');
            const productId = cartItem.dataset.productId;
            const quantity = parseInt(input.value);
            
            fetch('ajax/update-cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: quantity
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating the cart.');
            });
        }

        // Remove cart item
        function removeCartItem(productId) {
            if (confirm('Are you sure you want to remove this item from your cart?')) {
                fetch('ajax/remove-from-cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: productId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while removing the item.');
                });
            }
        }

        // Checkout button
        document.getElementById('checkoutBtn')?.addEventListener('click', function() {
            // Redirect to checkout page
            window.location.href = 'checkout.php';
        });
    </script>
</body>
</html> 