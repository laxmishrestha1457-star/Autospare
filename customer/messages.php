<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a customer
if (!isLoggedIn() || !isCustomer()) {
    header('Location: ../login.php');
    exit();
}

$customer_id = $_SESSION['user_id'];

// Get all conversations for this customer
$conversations_sql = "SELECT DISTINCT 
                        m.seller_id,
                        s.first_name as seller_first_name,
                        s.last_name as seller_last_name,
                        s.email as seller_email,
                        p.name as product_name,
                        p.id as product_id,
                        MAX(m.created_at) as last_message_time,
                        COUNT(CASE WHEN m.is_read = 0 AND m.sender_type = 'seller' THEN 1 END) as unread_count
                     FROM messages m
                     JOIN users s ON m.seller_id = s.id
                     JOIN products p ON m.product_id = p.id
                     WHERE m.customer_id = $customer_id
                     GROUP BY m.seller_id, m.product_id
                     ORDER BY last_message_time DESC";

$conversations_result = $conn->query($conversations_sql);
$conversations = $conversations_result ? $conversations_result->fetch_all(MYSQLI_ASSOC) : [];

// Get selected seller for chat
$selected_seller_id = isset($_GET['seller_id']) ? (int)$_GET['seller_id'] : 0;
$selected_product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

$selected_seller = null;
if ($selected_seller_id && $selected_product_id) {
    $seller_sql = "SELECT DISTINCT 
                        s.id as seller_id,
                        s.first_name as seller_first_name,
                        s.last_name as seller_last_name,
                        s.email as seller_email,
                        p.name as product_name,
                        p.id as product_id
                     FROM messages m
                     JOIN users s ON m.seller_id = s.id
                     JOIN products p ON m.product_id = p.id
                     WHERE m.customer_id = $customer_id 
                     AND m.seller_id = $selected_seller_id 
                     AND m.product_id = $selected_product_id
                     LIMIT 1";
    
    $seller_result = $conn->query($seller_sql);
    $selected_seller = $seller_result ? $seller_result->fetch_assoc() : null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Customer Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .chat-container {
            height: 400px;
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
        .unread-badge {
            background-color: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.75rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0" style="background: linear-gradient(135deg, #2563eb, #1e40af); min-height: 100vh;">
                <div class="p-3">
                    <h4 class="text-white mb-4">
                        <i class="fas fa-user me-2"></i>Customer Panel
                    </h4>
                    <nav class="nav flex-column">
                        <a class="nav-link text-white-50" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a class="nav-link text-white-50" href="../products.php">
                            <i class="fas fa-box me-2"></i>Browse Products
                        </a>
                        <a class="nav-link text-white-50" href="../cart.php">
                            <i class="fas fa-shopping-cart me-2"></i>My Cart
                        </a>
                        <a class="nav-link text-white-50" href="orders.php">
                            <i class="fas fa-shopping-bag me-2"></i>My Orders
                        </a>
                        <a class="nav-link text-white active" href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a>
                        <a class="nav-link text-white-50" href="profile.php">
                            <i class="fas fa-user me-2"></i>Profile
                        </a>
                        <hr class="text-white">
                        <a class="nav-link text-white-50" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="mb-0">
                        <i class="fas fa-envelope me-2 text-primary"></i>Seller Messages
                    </h2>
                    <div class="text-muted">
                        <i class="fas fa-calendar me-1"></i><?php echo date('F j, Y'); ?>
                    </div>
                </div>

                <div class="row">
                    <!-- Conversations List -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-comments me-2"></i>Conversations
                                    <?php 
                                    $total_unread = array_sum(array_column($conversations, 'unread_count'));
                                    if ($total_unread > 0): 
                                    ?>
                                        <span class="badge bg-danger ms-2"><?php echo $total_unread; ?></span>
                                    <?php endif; ?>
                                </h5>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($conversations)): ?>
                                    <div class="p-3 text-center text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2"></i>
                                        <p>No conversations yet</p>
                                        <small>Start chatting with sellers from product pages</small>
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($conversations as $conv): ?>
                                            <a href="?seller_id=<?php echo $conv['seller_id']; ?>&product_id=<?php echo $conv['product_id']; ?>" 
                                               class="list-group-item list-group-item-action conversation-item <?php echo ($selected_seller_id == $conv['seller_id'] && $selected_product_id == $conv['product_id']) ? 'active' : ''; ?>">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($conv['seller_first_name'] . ' ' . $conv['seller_last_name']); ?></h6>
                                                        <small class="text-muted"><?php echo htmlspecialchars($conv['product_name']); ?></small>
                                                        <br>
                                                        <small class="text-muted"><?php echo date('M j, g:i A', strtotime($conv['last_message_time'])); ?></small>
                                                    </div>
                                                    <?php if ($conv['unread_count'] > 0): ?>
                                                        <span class="unread-badge"><?php echo $conv['unread_count']; ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Chat Area -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-comments me-2"></i>
                                    <?php if ($selected_seller): ?>
                                        Chat with <?php echo htmlspecialchars($selected_seller['seller_first_name'] . ' ' . $selected_seller['seller_last_name']); ?>
                                        <small class="d-block">Product: <?php echo htmlspecialchars($selected_seller['product_name']); ?></small>
                                    <?php else: ?>
                                        Select a conversation to start chatting
                                    <?php endif; ?>
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if ($selected_seller): ?>
                                    <div class="chat-container" id="chatContainer">
                                        <div class="text-center text-muted">
                                            <i class="fas fa-comments fa-2x mb-2"></i>
                                            <p>Loading messages...</p>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="messageInput" placeholder="Type your message..." maxlength="500">
                                            <button class="btn btn-primary" type="button" id="sendMessage">
                                                <i class="fas fa-paper-plane"></i>
                                            </button>
                                        </div>
                                        <small class="text-muted">Press Enter to send</small>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted py-5">
                                        <i class="fas fa-comments fa-3x mb-3"></i>
                                        <h5>No conversation selected</h5>
                                        <p>Choose a conversation from the list to start chatting</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let chatMessages = [];
        const customerId = <?php echo $customer_id; ?>;
        const sellerId = <?php echo $selected_seller_id ?: 'null'; ?>;

        // Load chat messages
        function loadChatMessages() {
            if (!sellerId) return;
            
            fetch(`../ajax/get_messages.php?seller_id=${sellerId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        chatMessages = data.messages.filter(msg => 
                            (msg.sender_id == customerId && msg.sender_type === 'customer') ||
                            (msg.sender_id == sellerId && msg.sender_type === 'seller')
                        );
                        displayChatMessages();
                    }
                })
                .catch(error => console.error('Error loading messages:', error));
        }

        // Display chat messages
        function displayChatMessages() {
            const chatContainer = document.getElementById('chatContainer');
            if (!chatContainer) return;

            chatContainer.innerHTML = '';

            if (chatMessages.length === 0) {
                chatContainer.innerHTML = `
                    <div class="text-center text-muted">
                        <i class="fas fa-comments fa-2x mb-2"></i>
                        <p>No messages yet. Start the conversation!</p>
                    </div>
                `;
                return;
            }

            chatMessages.forEach(message => {
                const messageDiv = document.createElement('div');
                messageDiv.className = `message ${message.sender_type === 'customer' ? 'sent' : 'received'}`;
                messageDiv.innerHTML = `
                    <div>${message.message}</div>
                    <div class="message-time">${formatTime(message.created_at)}</div>
                `;
                chatContainer.appendChild(messageDiv);
            });

            chatContainer.scrollTop = chatContainer.scrollHeight;
        }

        // Send message
        function sendMessage() {
            const messageInput = document.getElementById('messageInput');
            const message = messageInput.value.trim();

            if (!message || !sellerId) return;

            fetch('../ajax/send_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    seller_id: sellerId,
                    message: message,
                    product_id: <?php echo $selected_product_id ?: 'null'; ?>
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageInput.value = '';
                    loadChatMessages();
                } else {
                    alert('Failed to send message: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error sending message:', error);
                alert('Failed to send message. Please try again.');
            });
        }

        // Format time
        function formatTime(timestamp) {
            const date = new Date(timestamp);
            return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

        // Event listeners
        if (document.getElementById('sendMessage')) {
            document.getElementById('sendMessage').addEventListener('click', sendMessage);
        }
        if (document.getElementById('messageInput')) {
            document.getElementById('messageInput').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    sendMessage();
                }
            });
        }

        // Load messages if seller is selected
        if (sellerId) {
            loadChatMessages();
            // Auto-refresh messages every 5 seconds
            setInterval(loadChatMessages, 5000);
        }
    </script>
</body>
</html> 