<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Only allow logged-in customers
define('CUSTOMER_ROLE', 'customer');
if (!isLoggedIn() || !isCustomer()) {
    header('Location: ../login.php');
    exit();
}

// Fetch categories for dropdown
$categories = [];
$cat_result = $conn->query("SELECT * FROM categories");
if ($cat_result) {
    $categories = $cat_result->fetch_all(MYSQLI_ASSOC);
}

$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $conn->real_escape_string($_POST['name']);
    $description = $conn->real_escape_string($_POST['description']);
    $price = floatval($_POST['price']);
    $brand = $conn->real_escape_string($_POST['brand']);
    $model = $conn->real_escape_string($_POST['model']);
    $category_id = intval($_POST['category_id']);
    $image = $conn->real_escape_string($_POST['image']);
    $seller_id = $_SESSION['user_id'];
    $year_from = 2020;
    $year_to = 2025;
    $sql = "INSERT INTO products (seller_id, category_id, name, description, price, stock_quantity, brand, model, year_from, year_to, is_approved, status, image) VALUES ($seller_id, $category_id, '$name', '$description', $price, 10, '$brand', '$model', $year_from, $year_to, 0, 'pending', '$image')";
    if ($conn->query($sql)) {
        $success = true;
    } else {
        $error = $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Customer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h2>Add a New Product</h2>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success">Product submitted for approval!</div>
    <?php elseif (!empty($error)): ?>
        <div class="alert alert-danger">Error: <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="mb-3">
            <label for="name" class="form-label">Product Name</label>
            <input type="text" class="form-control" id="name" name="name" required>
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea class="form-control" id="description" name="description" required></textarea>
        </div>
        <div class="mb-3">
            <label for="price" class="form-label">Price</label>
            <input type="number" class="form-control" id="price" name="price" step="0.01" required>
        </div>
        <div class="mb-3">
            <label for="brand" class="form-label">Brand</label>
            <input type="text" class="form-control" id="brand" name="brand" required>
        </div>
        <div class="mb-3">
            <label for="model" class="form-label">Model</label>
            <input type="text" class="form-control" id="model" name="model" required>
        </div>
        <div class="mb-3">
            <label for="category_id" class="form-label">Category</label>
            <select class="form-select" id="category_id" name="category_id" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="image" class="form-label">Image URL</label>
            <input type="text" class="form-control" id="image" name="image" placeholder="assets/images/default-product.jpg" required>
        </div>
        <button type="submit" class="btn btn-primary">Submit Product</button>
    </form>
</div>
</body>
</html>