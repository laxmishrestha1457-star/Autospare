<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$seller_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$seller_id) {
    echo '<div class="alert alert-danger">No seller specified.</div>';
    exit;
}

$seller = getUserById($conn, $seller_id);
if (!$seller || $seller['role'] !== 'seller') {
    echo '<div class="alert alert-danger">Seller not found.</div>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Details - SpareHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <div class="card">
        <div class="card-header bg-primary text-white">
            Seller Details
        </div>
        <div class="card-body">
            <h4><?php echo htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']); ?></h4>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($seller['email']); ?></p>
            <p><strong>Role:</strong> <?php echo htmlspecialchars($seller['role']); ?></p>
            <!-- Add more seller info here if needed -->
        </div>
    </div>
    <a href="products.php" class="btn btn-secondary mt-3">Back to Products</a>
</div>
</body>
</html>