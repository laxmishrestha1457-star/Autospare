<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
requireAdmin();

$user_id = $_SESSION['user_id'];
$user = getUserById($conn, $user_id);

// Get all conversations
$conversations_sql = "SELECT DISTINCT 
    CASE 
        WHEN u1.role = 'customer' THEN u1.id
        ELSE u2.id
    END as customer_id,
    CASE 
        WHEN u1.role = 'customer' THEN u1.first_name
        ELSE u2.first_name
    END as customer_first_name,
    CASE 
        WHEN u1.role = 'customer' THEN u1.last_name
        ELSE u2.last_name
    END as customer_last_name,
    CASE 
        WHEN u1.role = 'customer' THEN u1.email
        ELSE u2.email
    END as customer_email,
    CASE 
        WHEN u1.role = 'seller' THEN u1.id
        ELSE u2.id
    END as seller_id,
    CASE 
        WHEN u1.role = 'seller' THEN u1.first_name
        ELSE u2.first_name
    END as seller_first_name,
    CASE 
        WHEN u1.role = 'seller' THEN u1.last_name
        ELSE u2.last_name
    END as seller_last_name,
    CASE 
        WHEN u1.role = 'seller' THEN u1.email
        ELSE u2.email
    END as seller_email,
    (SELECT MAX(created_at) FROM messages WHERE 
        (sender_id = u1.id AND receiver_id = u2.id) OR 
        (sender_id = u2.id AND receiver_id = u1.id)) as last_message_time,
    (SELECT COUNT(*) FROM messages WHERE 
        (sender_id = u1.id AND receiver_id = u2.id) OR 
        (sender_id = u2.id AND receiver_id = u1.id)) as message_count
FROM messages m
JOIN users u1 ON m.sender_id = u1.id
JOIN users u2 ON m.receiver_id = u2.id
WHERE (u1.role = 'customer' AND u2.role = 'seller') OR (u1.role = 'seller' AND u2.role = 'customer')
ORDER BY last_message_time DESC";

$conversations = $conn->query($conversations_sql)->fetch_all(MYSQLI_ASSOC);

// Get selected conversation
$selected_customer_id = isset($_GET['customer']) ? (int)$_GET['customer'] : null;
$selected_seller_id = isset($_GET['seller']) ? (int)$_GET['seller'] : null;
$messages = [];

if ($selected_customer_id && $selected_seller_id) {
    // Get messages between selected customer and seller
    $messages_sql = "SELECT m.*, 
        s.first_name as sender_first_name, s.last_name as sender_last_name, s.role as sender_role,
        r.first_name as receiver_first_name, r.last_name as receiver_last_name, r.role as receiver_role
        FROM messages m
        JOIN users s ON m.sender_id = s.id
        JOIN users r ON m.receiver_id = r.id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC";
    $stmt = $conn->prepare($messages_sql);
    $stmt->bind_param("iiii", $selected_customer_id, $selected_seller_id, $selected_seller_id, $selected_customer_id);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .chat-container {
            height: 70vh;
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
        }
        .conversation-list {
            height: 100%;
            overflow-y: auto;
        }
        .conversation-item {
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .conversation-item:hover {
            background-color: #f8f9fa;
        }
        .conversation-item.active {
            background-color: #e3f2fd;
        }
        .chat-messages {
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .messages-container {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
        }
        .message {
            margin-bottom: 1rem;
            max-width: 70%;
        }
        .message.sent {
            margin-left: auto;
        }
        .message.received {
            margin-right: auto;
        }
        .message-content {
            padding: 0.75rem;
            border-radius: 1rem;
            word-wrap: break-word;
        }
        .message.customer .message-content {
            background-color: #007bff;
            color: white;
        }
        .message.seller .message-content {
            background-color: #28a745;
            color: white;
        }
        .message-time {
            font-size: 0.75rem;
            color: #6c757d;
            margin-top: 0.25rem;
        }
        .no-conversations {
            text-align: center;
            padding: 2rem;
            color: #6c757d;
        }
        .no-messages {
            text-align: center;
            padding: 2rem;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-cog"></i> Auto Spare Parts
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../categories.php">Categories</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($user['first_name']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                            <li><a class="dropdown-item" href="users.php">Users</a></li>
                            <li><a class="dropdown-item" href="products.php">Products</a></li>
                            <li><a class="dropdown-item" href="orders.php">Orders</a></li>
                            <li><a class="dropdown-item" href="reviews.php">Reviews</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h2><i class="fas fa-envelope"></i> Messages</h2>
                <p class="text-muted">Monitor conversations between customers and sellers.</p>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-users"></i> Conversations</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="conversation-list">
                            <?php if (empty($conversations)): ?>
                                <div class="no-conversations">
                                    <i class="fas fa-comments fa-3x mb-3 text-muted"></i>
                                    <p>No conversations yet</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($conversations as $conv): ?>
                                    <div class="conversation-item p-3 <?php echo ($selected_customer_id == $conv['customer_id'] && $selected_seller_id == $conv['seller_id']) ? 'active' : ''; ?>"
                                         onclick="window.location.href='messages.php?customer=<?php echo $conv['customer_id']; ?>&seller=<?php echo $conv['seller_id']; ?>'">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1">
                                                    <i class="fas fa-user text-primary"></i> 
                                                    <?php echo htmlspecialchars($conv['customer_first_name'] . ' ' . $conv['customer_last_name']); ?>
                                                </h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($conv['customer_email']); ?></small>
                                                <br>
                                                <h6 class="mb-1 mt-2">
                                                    <i class="fas fa-store text-success"></i> 
                                                    <?php echo htmlspecialchars($conv['seller_first_name'] . ' ' . $conv['seller_last_name']); ?>
                                                </h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($conv['seller_email']); ?></small>
                                                <br>
                                                <small class="text-muted">
                                                    Messages: <?php echo $conv['message_count']; ?> | 
                                                    Last: <?php echo formatDateTime($conv['last_message_time']); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <?php if ($selected_customer_id && $selected_seller_id): ?>
                            <h5 class="mb-0">
                                <i class="fas fa-comments"></i> Conversation Details
                            </h5>
                            <small class="text-muted">
                                Customer: <?php echo htmlspecialchars($conv['customer_first_name'] . ' ' . $conv['customer_last_name']); ?> | 
                                Seller: <?php echo htmlspecialchars($conv['seller_first_name'] . ' ' . $conv['seller_last_name']); ?>
                            </small>
                        <?php else: ?>
                            <h5 class="mb-0">Select a conversation to view messages</h5>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-0">
                        <?php if ($selected_customer_id && $selected_seller_id): ?>
                            <div class="chat-container">
                                <div class="chat-messages">
                                    <div class="messages-container" id="messagesContainer">
                                        <?php if (empty($messages)): ?>
                                            <div class="no-messages">
                                                <i class="fas fa-comment fa-3x mb-3 text-muted"></i>
                                                <p>No messages in this conversation</p>
                                            </div>
                                        <?php else: ?>
                                            <?php foreach ($messages as $message): ?>
                                                <div class="message <?php echo $message['sender_role']; ?>" data-message-id="<?php echo $message['id']; ?>">
                                                    <div class="message-content">
                                                        <small class="d-block mb-1">
                                                            <strong><?php echo htmlspecialchars($message['sender_first_name'] . ' ' . $message['sender_last_name']); ?></strong>
                                                            (<?php echo ucfirst($message['sender_role']); ?>)
                                                        </small>
                                                        <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                                                    </div>
                                                    <div class="message-time">
                                                        <?php echo formatDateTime($message['created_at']); ?>
                                                        <i class="fas fa-check <?php echo $message['is_read'] ? 'text-primary' : 'text-muted'; ?>"></i>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-center p-5">
                                <i class="fas fa-comments fa-3x mb-3 text-muted"></i>
                                <h5>No conversation selected</h5>
                                <p class="text-muted">Choose a conversation from the list to view messages.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-scroll to bottom of messages
        function scrollToBottom() {
            const container = document.getElementById('messagesContainer');
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        }

        // Scroll to bottom when page loads
        document.addEventListener('DOMContentLoaded', function() {
            scrollToBottom();
        });
    </script>
</body>
</html> 