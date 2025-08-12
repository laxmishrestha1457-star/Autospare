<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $f_name = sanitizeInput($_POST['f_name']);
    $l_name = sanitizeInput($_POST['l_name']);
    $email = strtolower(trim(sanitizeInput($_POST['email'])));
    $password = $_POST['password'];
    $repassword = $_POST['repassword'];
    $mobile = sanitizeInput($_POST['mobile']);
    $role = sanitizeInput($_POST['user_type']); // customer or seller

    // Validation
    if (empty($f_name) || empty($l_name) || empty($email) || empty($password) || empty($repassword) || empty($mobile) || empty($role)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (!preg_match('/^(98\d{8})$/', $mobile)) {
        $error = 'Phone must start with 98 and be 10 digits.';
    } elseif ($password !== $repassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif (!in_array($role, ['customer', 'seller'])) {
        $error = 'Invalid role selection.';
    }

    // Check for existing email
    if (empty($error)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = 'Email already registered.';
        }
        $stmt->close();
    }

    // Insert new user
    if (empty($error)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (first_name, last_name, email, password, role, phone, is_active, email_verified) 
                VALUES (?, ?, ?, ?, ?, ?, 1, 1)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssss", $f_name, $l_name, $email, $hashed_password, $role, $mobile);

        if ($stmt->execute()) {
            $success = 'Registration successful! You can now <a href="login.php">log in</a>.';
        } else {
            $error = 'Registration failed. Please try again.';
        }
        $stmt->close();
    }
}
?>
