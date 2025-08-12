<?php
require_once 'config/database.php';

// Reset all user passwords to 'password' (plain text)
$roles = ['admin', 'seller', 'customer'];
foreach ($roles as $role) {
    $sql = "UPDATE users SET password = 'password' WHERE role = '$role'";
    if ($conn->query($sql)) {
        echo "Password reset to 'password' for all $role users.<br>";
    } else {
        echo "Error resetting password for $role: " . $conn->error . "<br>";
    }
}
echo "<br>Done. You can now login as any user with password: <b>password</b> (plain text).";
?>