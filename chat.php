<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Get user's conversations
$conversations = [];
if ($user_role === 'customer') {
    $sql = "SELECT DISTINCT 
            m.seller_id,
            CONCAT(s.first_name, ' ', s.last_name) as seller_name,
            s.email as seller_email,
            p.name as product_name,
            p.id as product_id,
            p.image as product_image,
            MAX(m.created_at) as last_message_time,
            COUNT(CASE WHEN m.is_read = 0 AND m.sender_type = 'seller' THEN 1 END) as unread_count
            FROM messages m 
            JOIN users s ON m.seller_id = s.id 
            JOIN products p ON m.product_id = p.id 
            WHERE m.customer_id = ? 
            GROUP BY m.seller_id, m.product_id 
            ORDER BY last_message_time DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $conversations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} elseif ($user_role === 'seller') {
    $sql = "SELECT DISTINCT 
            m.customer_id,
            CONCAT(c.first_name, ' ', c.last_name) as customer_name,
            c.email as customer_email,
            p.name as product_name,
            p.id as product_id,
            p.image as product_image,
            MAX(m.created_at) as last_message_time,
            COUNT(CASE WHEN m.is_read = 0 AND m.sender_type = 'customer' THEN 1 END) as unread_count
            FROM messages m 
            JOIN users c ON m.customer_id = c.id 
            JOIN products p ON m.product_id = p.id 
            WHERE m.seller_id = ? 
            GROUP BY m.customer_id, m.product_id 
            ORDER BY last_message_time DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $conversations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get selected conversation
$selected_seller_id = isset($_GET['seller_id']) ? (int)$_GET['seller_id'] : null;
$selected_customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : null;
$selected_product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : null;

$messages = [];
if ($selected_seller_id && $selected_product_id && $user_role === 'customer') {
    $sql = "SELECT m.*, 
            CONCAT(s.first_name, ' ', s.last_name) as sender_name,
            s.id as sender_id
            FROM messages m 
            JOIN users s ON m.seller_id = s.id 
            WHERE m.customer_id = ? AND m.seller_id = ? AND m.product_id = ? 
            ORDER BY m.created_at ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $user_id, $selected_seller_id, $selected_product_id);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Mark messages as read
    $conn->query("UPDATE messages SET is_read = 1 WHERE customer_id = $user_id AND seller_id = $selected_seller_id AND product_id = $selected_product_id AND sender_type = 'seller'");
} elseif ($selected_customer_id && $selected_product_id && $user_role === 'seller') {
    $sql = "SELECT m.*, 
            CONCAT(c.first_name, ' ', c.last_name) as sender_name,
            c.id as sender_id
            FROM messages m 
            JOIN users c ON m.customer_id = c.id 
            WHERE m.seller_id = ? AND m.customer_id = ? AND m.product_id = ? 
            ORDER BY m.created_at ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $user_id, $selected_customer_id, $selected_product_id);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Mark messages as read
    $conn->query("UPDATE messages SET is_read = 1 WHERE seller_id = $user_id AND customer_id = $selected_customer_id AND product_id = $selected_product_id AND sender_type = 'customer'");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Direct Chat - SpareHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .chat-container {
            height: calc(100vh - 100px);
            border: 1px solid #dee2e6;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .conversations-list {
            height: 100%;
            overflow-y: auto;
            border-right: 1px solid #dee2e6;
        }
        
        .conversation-item {
            padding: 15px;
            border-bottom: 1px solid #f8f9fa;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .conversation-item:hover {
            background-color: #f8f9fa;
        }
        
        .conversation-item.active {
            background-color: #e3f2fd;
            border-left: 4px solid #2196f3;
        }
        
        .chat-messages {
            height: calc(100% - 120px);
            overflow-y: auto;
            padding: 20px;
            background-color: #f8f9fa;
        }
        
        .message {
            margin-bottom: 15px;
            display: flex;
        }
        
        .message.sent {
            justify-content: flex-end;
        }
        
        .message.received {
            justify-content: flex-start;
        }
        
        .message-content {
            max-width: 70%;
            padding: 10px 15px;
            border-radius: 15px;
            word-wrap: break-word;
        }
        
        .message.sent .message-content {
            background-color: #2196f3;
            color: white;
        }
        
        .message.received .message-content {
            background-color: white;
            border: 1px solid #dee2e6;
        }
        
        .message-time {
            font-size: 0.75rem;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .chat-input {
            padding: 20px;
            border-top: 1px solid #dee2e6;
            background-color: white;
        }
        
        .unread-badge {
            background-color: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.75rem;
            margin-left: 5px;
        }
        
        .product-info {
            background-color: #f8f9fa;
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .no-conversation {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #6c757d;
            text-align: center;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-car me-2"></i>SpareHub
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="fas fa-home me-1"></i>Home
                </a>
                <?php if ($user_role === 'customer'): ?>
                    <a class="nav-link" href="customer/dashboard.php">
                        <i class="fas fa-user me-1"></i>Dashboard
                    </a>
                <?php elseif ($user_role === 'seller'): ?>
                    <a class="nav-link" href="seller/dashboard.php">
                        <i class="fas fa-store me-1"></i>Dashboard
                    </a>
                <?php endif; ?>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <h2 class="mb-4">
                    <i class="fas fa-comments me-2"></i>Direct Chat
                </h2>
                
                <div class="chat-container">
                    <div class="row h-100">
                        <!-- Conversations List -->
                        <div class="col-md-4 conversations-list">
                            <div class="p-3 border-bottom">
                                <h5 class="mb-0">
                                    <i class="fas fa-list me-2"></i>
                                    <?php echo $user_role === 'customer' ? 'Sellers' : 'Customers'; ?>
                                </h5>
                            </div>
                            
                            <?php if (empty($conversations)): ?>
                                <div class="no-conversation">
                                    <div>
                                        <i class="fas fa-comments fa-3x mb-3 text-muted"></i>
                                        <h5>No conversations yet</h5>
                                        <p class="text-muted">Start chatting with <?php echo $user_role === 'customer' ? 'sellers' : 'customers'; ?> about products!</p>
                                    </div>
                                </div>
                            <?php else: ?>
                                <?php foreach ($conversations as $conv): ?>
                                    <?php 
                                    $is_active = false;
                                    if ($user_role === 'customer' && $selected_seller_id == $conv['seller_id'] && $selected_product_id == $conv['product_id']) {
                                        $is_active = true;
                                    } elseif ($user_role === 'seller' && $selected_customer_id == $conv['customer_id'] && $selected_product_id == $conv['product_id']) {
                                        $is_active = true;
                                    }
                                    ?>
                                    <div class="conversation-item <?php echo $is_active ? 'active' : ''; ?>" 
                                         onclick="loadConversation(<?php echo $user_role === 'customer' ? $conv['seller_id'] : $conv['customer_id']; ?>, <?php echo $conv['product_id']; ?>)">
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo $conv['product_image'] ? htmlspecialchars($conv['product_image']) : 'assets/images/default-product.jpg'; ?>" 
                                                 class="rounded me-3" alt="Product" style="width: 50px; height: 50px; object-fit: cover;">
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($conv['product_name']); ?></h6>
                                                <p class="mb-1 text-muted small">
                                                    <?php echo $user_role === 'customer' ? htmlspecialchars($conv['seller_name']) : htmlspecialchars($conv['customer_name']); ?>
                                                </p>
                                                <small class="text-muted">
                                                    <?php echo date('M j, g:i A', strtotime($conv['last_message_time'])); ?>
                                                    <?php if ($conv['unread_count'] > 0): ?>
                                                        <span class="unread-badge"><?php echo $conv['unread_count']; ?></span>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Chat Area -->
                        <div class="col-md-8">
                            <?php if ($selected_seller_id || $selected_customer_id): ?>
                                <!-- Product Info -->
                                <div class="product-info">
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo $messages[0]['product_image'] ?? 'assets/images/default-product.jpg'; ?>" 
                                             class="rounded me-3" alt="Product" style="width: 60px; height: 60px; object-fit: cover;">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($messages[0]['product_name'] ?? 'Product'); ?></h6>
                                            <p class="mb-0 text-muted small">
                                                Chatting with: <?php echo htmlspecialchars($messages[0]['sender_name'] ?? 'User'); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Messages -->
                                <div class="chat-messages" id="chatMessages">
                                    <?php foreach ($messages as $message): ?>
                                        <div class="message <?php echo $message['sender_type'] === $user_role ? 'sent' : 'received'; ?>">
                                            <div class="message-content">
                                                <div><?php echo nl2br(htmlspecialchars($message['message'])); ?></div>
                                                <div class="message-time">
                                                    <?php echo date('g:i A', strtotime($message['created_at'])); ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <!-- Input Area -->
                                <div class="chat-input">
                                    <form id="messageForm" class="d-flex gap-2">
                                        <input type="text" class="form-control" id="messageInput" placeholder="Type your message..." maxlength="500" required>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-paper-plane"></i>
                                        </button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div class="no-conversation">
                                    <div>
                                        <i class="fas fa-comments fa-3x mb-3 text-muted"></i>
                                        <h5>Select a conversation</h5>
                                        <p class="text-muted">Choose a conversation from the list to start chatting</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-scroll to bottom of messages
        function scrollToBottom() {
            const chatMessages = document.getElementById('chatMessages');
            if (chatMessages) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
        }
        
        // Load conversation
        function loadConversation(userId, productId) {
            const currentUrl = new URL(window.location);
            currentUrl.searchParams.set('<?php echo $user_role === 'customer' ? 'seller_id' : 'customer_id'; ?>', userId);
            currentUrl.searchParams.set('product_id', productId);
            window.location.href = currentUrl.toString();
        }
        
        // Send message
        document.getElementById('messageForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const messageInput = document.getElementById('messageInput');
            const message = messageInput.value.trim();
            
            if (!message) return;
            
            const formData = new FormData();
            formData.append('message', message);
            formData.append('<?php echo $user_role === 'customer' ? 'seller_id' : 'customer_id'; ?>', <?php echo $user_role === 'customer' ? $selected_seller_id : $selected_customer_id; ?>);
            formData.append('product_id', <?php echo $selected_product_id; ?>);
            
            fetch('ajax/send_direct_message.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageInput.value = '';
                    location.reload(); // Refresh to show new message
                } else {
                    alert('Failed to send message: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to send message. Please try again.');
            });
        });
        
        // Auto-scroll on page load
        window.addEventListener('load', scrollToBottom);
        
        // Auto-refresh messages every 5 seconds
        setInterval(function() {
            if (<?php echo $selected_seller_id || $selected_customer_id ? 'true' : 'false'; ?>) {
                location.reload();
            }
        }, 5000);
    </script>
</body>
</html> 