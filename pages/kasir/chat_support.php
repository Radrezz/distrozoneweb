<?php
// pages/kasir/chat_support.php
require_once '../../config/database.php';
require_once '../../libs/auth.php';

// Check kasir role
checkRole('kasir');

$auth = new Auth();
$userData = $auth->getCurrentUser();
$kasirId = $userData['id_user'];

// Get chat conversations
$query = "
    SELECT DISTINCT cs.id_customer, u.nama_lengkap, u.username,
           (SELECT COUNT(*) FROM chat_support WHERE id_customer = cs.id_customer AND is_read = 0 AND is_from_customer = 1) as unread_count,
           MAX(cs.created_at) as last_message_time
    FROM chat_support cs
    JOIN users u ON cs.id_customer = u.id_user
    WHERE u.role = 'customer' AND u.status = 'active'
    GROUP BY cs.id_customer, u.nama_lengkap, u.username
    ORDER BY last_message_time DESC
";
$result = $conn->query($query);
$conversations = $result->fetch_all(MYSQLI_ASSOC);

// Get specific conversation if customer_id is provided
$customerId = $_GET['customer_id'] ?? null;
$chatMessages = [];
$currentCustomer = null;

if ($customerId && is_numeric($customerId)) {
    // Get customer info
    $stmt = $conn->prepare("SELECT id_user, nama_lengkap, username FROM users WHERE id_user = ? AND role = 'customer'");
    $stmt->bind_param("i", $customerId);
    $stmt->execute();
    $currentCustomer = $stmt->get_result()->fetch_assoc();

    // Get messages
    $stmt = $conn->prepare("
        SELECT cs.*, u.nama_lengkap as sender_name, u.role as sender_role
        FROM chat_support cs
        LEFT JOIN users u ON cs.id_customer = u.id_user
        WHERE cs.id_customer = ?
        ORDER BY cs.created_at ASC
    ");
    $stmt->bind_param("i", $customerId);
    $stmt->execute();
    $chatMessages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Mark messages as read
    $updateStmt = $conn->prepare("
        UPDATE chat_support 
        SET is_read = 1, read_at = NOW() 
        WHERE id_customer = ? 
        AND is_from_customer = 1 
        AND is_read = 0
    ");
    $updateStmt->bind_param("i", $customerId);
    $updateStmt->execute();
}

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'send') {
    $message = $_POST['pesan'] ?? '';
    $isUrgent = isset($_POST['is_urgent']) ? 1 : 0;

    if (!empty($message) && $currentCustomer) {
        $stmt = $conn->prepare("
            INSERT INTO chat_support (id_customer, id_kasir, pesan, is_from_customer, is_urgent, created_at)
            VALUES (?, ?, ?, 0, ?, NOW())
        ");
        $stmt->bind_param("iisi", $customerId, $kasirId, $message, $isUrgent);

        if ($stmt->execute()) {
            // Refresh page to show new message
            header("Location: chat_support.php?customer_id=$customerId&sent=1");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Support Kasir - DistroZone</title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom CSS -->
    <link href="../../assets/css/kasir.css" rel="stylesheet">

    <style>
        /* Additional chat styles */
        .chat-container {
            height: calc(100vh - 150px);
            display: flex;
            gap: 1.5rem;
        }

        .conversations-sidebar {
            width: 300px;
            background: var(--color-white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .chat-main {
            flex: 1;
            background: var(--color-white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .conversations-header {
            background: linear-gradient(135deg, var(--color-dark), var(--color-gray));
            color: var(--color-light);
            padding: 1.5rem;
            border-bottom: 1px solid rgba(232, 209, 197, 0.2);
        }

        .conversations-list {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
        }

        .conversation-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all var(--transition-normal);
            text-decoration: none;
            color: inherit;
            margin-bottom: 0.5rem;
        }

        .conversation-item:hover {
            background: var(--color-light);
            transform: translateX(5px);
        }

        .conversation-item.active {
            background: linear-gradient(135deg, var(--color-dark), var(--color-accent));
            color: white;
        }

        .conversation-item.active .conversation-unread {
            background: white;
            color: var(--color-dark);
        }

        .conversation-avatar {
            width: 45px;
            height: 45px;
            border-radius: var(--radius-full);
            background: linear-gradient(135deg, var(--color-dark), var(--color-accent));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.2rem;
        }

        .conversation-info {
            flex: 1;
            min-width: 0;
        }

        .conversation-name {
            font-weight: 600;
            margin-bottom: 0.25rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .conversation-username {
            font-size: 0.85rem;
            color: var(--color-gray);
            margin-bottom: 0.25rem;
        }

        .conversation-time {
            font-size: 0.75rem;
            color: var(--color-gray);
        }

        .conversation-unread {
            background: var(--color-danger);
            color: white;
            font-size: 0.7rem;
            font-weight: 700;
            min-width: 20px;
            height: 20px;
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 5px;
        }

        .chat-header {
            background: linear-gradient(135deg, var(--color-dark), var(--color-gray));
            color: var(--color-light);
            padding: 1.5rem;
            border-bottom: 1px solid rgba(232, 209, 197, 0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chat-messages {
            flex: 1;
            padding: 1.5rem;
            overflow-y: auto;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .message-bubble {
            max-width: 70%;
            padding: 1rem;
            border-radius: var(--radius-lg);
            position: relative;
            animation: messageSlide 0.3s ease;
        }

        .message-customer {
            align-self: flex-start;
            background: var(--color-white);
            border: 1px solid var(--color-cream);
            border-top-left-radius: 4px;
        }

        .message-kasir {
            align-self: flex-end;
            background: linear-gradient(135deg, var(--color-dark), var(--color-accent));
            color: white;
            border-top-right-radius: 4px;
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .message-sender {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .message-time {
            font-size: 0.75rem;
            opacity: 0.8;
        }

        .message-content {
            line-height: 1.5;
            word-wrap: break-word;
        }

        .chat-input {
            padding: 1.5rem;
            background: var(--color-white);
            border-top: 1px solid var(--color-cream);
        }

        .empty-chat {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            text-align: center;
        }

        .empty-chat-icon {
            font-size: 4rem;
            color: var(--color-cream);
            margin-bottom: 1.5rem;
        }

        @keyframes messageSlide {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse-glow {
            0% {
                box-shadow: 0 0 0 0 rgba(220, 152, 97, 0.7);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(220, 152, 97, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(220, 152, 97, 0);
            }
        }

        .pulse-glow {
            animation: pulse-glow 2s infinite;
        }

        @media (max-width: 992px) {
            .chat-container {
                flex-direction: column;
                height: auto;
            }

            .conversations-sidebar {
                width: 100%;
                max-height: 300px;
            }
        }
    </style>
</head>

<body>
    <!-- Page Transition Loading -->
    <div class="page-transition" id="pageTransition">
        <div class="loader">
            <div class="loader-dot"></div>
            <div class="loader-dot"></div>
            <div class="loader-dot"></div>
        </div>
    </div>

    <?php include '../../includes/nav-kasir.php'; ?>

    <div class="container-fluid py-4">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-up">
            <div>
                <h1 class="display-4 mb-2">
                    <i class="fas fa-comments text-gradient"></i> Chat Support
                </h1>
                <p class="lead text-muted">
                    <i class="fas fa-user-tie me-2"></i>Kasir:
                    <?php echo htmlspecialchars($userData['nama_lengkap']); ?>
                </p>
            </div>
            <div class="badge bg-primary pulse-glow">
                <i class="fas fa-headset me-2"></i> Online Support
            </div>
        </div>

        <div class="chat-container">
            <!-- Conversations Sidebar -->
            <div class="conversations-sidebar animate-slide-left">
                <div class="conversations-header">
                    <h4 class="mb-0">
                        <i class="fas fa-users me-2"></i> Percakapan
                        <span class="badge bg-light text-dark ms-2"><?php echo count($conversations); ?></span>
                    </h4>
                </div>
                <div class="conversations-list">
                    <?php if (empty($conversations)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-comment-slash fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Belum ada percakapan</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($conversations as $index => $conversation): ?>
                            <a href="?customer_id=<?php echo $conversation['id_customer']; ?>"
                                class="conversation-item <?php echo ($customerId == $conversation['id_customer']) ? 'active' : ''; ?>"
                                style="animation-delay: <?php echo $index * 0.05; ?>s">
                                <div class="conversation-avatar">
                                    <?php echo strtoupper(substr($conversation['nama_lengkap'], 0, 1)); ?>
                                </div>
                                <div class="conversation-info">
                                    <div class="conversation-name">
                                        <?php echo htmlspecialchars($conversation['nama_lengkap']); ?>
                                    </div>
                                    <div class="conversation-username">
                                        @<?php echo htmlspecialchars($conversation['username']); ?></div>
                                    <div class="conversation-time">
                                        <?php echo date('H:i', strtotime($conversation['last_message_time'])); ?>
                                    </div>
                                </div>
                                <?php if ($conversation['unread_count'] > 0): ?>
                                    <div class="conversation-unread">
                                        <?php echo $conversation['unread_count']; ?>
                                    </div>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Chat Main Area -->
            <div class="chat-main animate-slide-right">
                <?php if (!$currentCustomer): ?>
                    <!-- Empty Chat State -->
                    <div class="empty-chat">
                        <div class="empty-chat-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h3 class="mb-3">Pilih Percakapan</h3>
                        <p class="text-muted mb-4">
                            Pilih customer dari daftar di samping untuk melihat dan membalas percakapan
                        </p>
                        <div class="tips-carousel" style="max-width: 400px;">
                            <div class="tip-item hover-lift p-3 rounded">
                                <p class="mb-2">
                                    <i class="fas fa-lightbulb text-warning me-2"></i>
                                    Pastikan untuk menandai chat urgent dengan tanda seru (!)
                                </p>
                            </div>
                            <div class="tip-item hover-lift p-3 rounded">
                                <p class="mb-2">
                                    <i class="fas fa-lightbulb text-warning me-2"></i>
                                    Chat yang belum dibaca akan ditandai dengan angka merah
                                </p>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Chat Header -->
                    <div class="chat-header">
                        <div>
                            <h4 class="mb-1">
                                <i class="fas fa-user me-2"></i>
                                <?php echo htmlspecialchars($currentCustomer['nama_lengkap']); ?>
                            </h4>
                            <small class="opacity-75">
                                @<?php echo htmlspecialchars($currentCustomer['username']); ?>
                                • Customer
                            </small>
                        </div>
                        <div class="d-flex gap-2">
                            <?php
                            $unreadCount = 0;
                            foreach ($conversations as $conv) {
                                if ($conv['id_customer'] == $customerId) {
                                    $unreadCount = $conv['unread_count'];
                                    break;
                                }
                            }
                            ?>
                            <?php if ($unreadCount > 0): ?>
                                <span class="badge bg-warning pulse-glow">
                                    <i class="fas fa-envelope me-1"></i> <?php echo $unreadCount; ?> baru
                                </span>
                            <?php endif; ?>
                            <button type="button" class="btn btn-sm btn-light" onclick="refreshChat()" title="Refresh">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Chat Messages -->
                    <div class="chat-messages" id="chatMessages">
                        <?php if (empty($chatMessages)): ?>
                            <div class="empty-chat" style="background: transparent;">
                                <div class="empty-chat-icon">
                                    <i class="fas fa-comment-dots"></i>
                                </div>
                                <h4 class="mb-3">Belum ada pesan</h4>
                                <p class="text-muted">Mulai percakapan dengan mengirim pesan pertama</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($chatMessages as $index => $message): ?>
                                <div class="message-bubble <?php echo $message['is_from_customer'] ? 'message-customer' : 'message-kasir'; ?>"
                                    style="animation-delay: <?php echo $index * 0.05; ?>s">
                                    <div class="message-header">
                                        <div class="message-sender">
                                            <?php echo htmlspecialchars($message['sender_name']); ?>
                                            <span
                                                class="badge bg-<?php echo $message['is_from_customer'] ? 'secondary' : 'primary'; ?> ms-2"
                                                style="font-size: 0.6rem;">
                                                <?php echo $message['is_from_customer'] ? 'Customer' : 'Kasir'; ?>
                                            </span>
                                            <?php if ($message['is_urgent']): ?>
                                                <span class="badge bg-danger ms-2" style="font-size: 0.6rem;">
                                                    <i class="fas fa-exclamation-triangle"></i> Urgent
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="message-time">
                                            <?php echo date('H:i', strtotime($message['created_at'])); ?>
                                            <?php if (!$message['is_from_customer'] && $message['is_read']): ?>
                                                <i class="fas fa-check-double text-success ms-2" title="Dibaca"></i>
                                            <?php elseif (!$message['is_from_customer']): ?>
                                                <i class="fas fa-check text-muted ms-2" title="Terkirim"></i>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="message-content">
                                        <?php echo nl2br(htmlspecialchars($message['pesan'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Chat Input Form -->
                    <form method="POST" action="" class="chat-input" id="chatForm">
                        <input type="hidden" name="action" value="send">
                        <input type="hidden" name="customer_id" value="<?php echo $customerId; ?>">

                        <div class="row g-2">
                            <div class="col-10">
                                <div class="input-group">
                                    <textarea name="pesan" class="form-control" rows="2"
                                        placeholder="Ketik pesan untuk <?php echo htmlspecialchars($currentCustomer['nama_lengkap']); ?>..."
                                        required id="messageInput"></textarea>
                                </div>
                                <div class="mt-2">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="checkbox" name="is_urgent" id="isUrgent">
                                        <label class="form-check-label" for="isUrgent">
                                            <span class="badge bg-danger">
                                                <i class="fas fa-exclamation-triangle"></i> Tandai sebagai Urgent
                                            </span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-2">
                                <button type="submit" class="btn btn-primary h-100 w-100 hover-lift">
                                    <i class="fas fa-paper-plane"></i> Kirim
                                </button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Page transition
        document.addEventListener('DOMContentLoaded', function () {
            const pageTransition = document.getElementById('pageTransition');

            setTimeout(() => {
                pageTransition.classList.add('fade-out');
                setTimeout(() => {
                    pageTransition.style.display = 'none';
                }, 500);
            }, 800);

            // Initialize Intersection Observer for animations
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-on-scroll');
                    }
                });
            }, { threshold: 0.1 });

            // Observe all animated elements
            document.querySelectorAll('.animate-fade-up, .animate-slide-left, .animate-slide-right, .conversation-item, .message-bubble').forEach(el => {
                observer.observe(el);
            });

            // Auto scroll to bottom of chat
            const chatMessages = document.getElementById('chatMessages');
            if (chatMessages) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }

            // Auto refresh chat every 10 seconds
            let refreshInterval;
            if (<?php echo $currentCustomer ? 'true' : 'false'; ?>) {
                refreshInterval = setInterval(refreshChat, 10000);
            }

            // Chat form submission
            const chatForm = document.getElementById('chatForm');
            const messageInput = document.getElementById('messageInput');

            if (chatForm) {
                chatForm.addEventListener('submit', function (e) {
                    e.preventDefault();

                    const formData = new FormData(this);
                    const submitBtn = this.querySelector('button[type="submit"]');
                    const originalHTML = submitBtn.innerHTML;

                    // Show loading state
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                    submitBtn.disabled = true;

                    // Simulate sending message
                    setTimeout(() => {
                        // For demo purposes, we'll just reload the page
                        // In production, you would use AJAX here
                        this.submit();
                    }, 1000);
                });

                // Auto-resize textarea
                messageInput.addEventListener('input', function () {
                    this.style.height = 'auto';
                    this.style.height = (this.scrollHeight) + 'px';
                });

                // Focus on message input
                messageInput.focus();
            }

            // Keyboard shortcuts
            document.addEventListener('keydown', function (e) {
                // Ctrl + Enter to send message
                if (e.ctrlKey && e.key === 'Enter' && messageInput && messageInput.value.trim()) {
                    chatForm?.requestSubmit();
                }

                // Escape to clear input
                if (e.key === 'Escape' && messageInput) {
                    messageInput.value = '';
                    messageInput.style.height = 'auto';
                }

                // Arrow up for last message (if implemented)
                if (e.key === 'ArrowUp' && messageInput && !messageInput.value) {
                    e.preventDefault();
                    // Could implement fetching last message here
                }
            });
        });

        function refreshChat() {
            if (<?php echo $currentCustomer ? 'true' : 'false'; ?>) {
                // Show refreshing animation
                const refreshBtn = document.querySelector('[onclick="refreshChat()"]');
                if (refreshBtn) {
                    refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                    setTimeout(() => {
                        refreshBtn.innerHTML = '<i class="fas fa-sync-alt"></i>';
                    }, 1000);
                }

                // In production, use AJAX to fetch new messages
                // For now, just reload after a short delay
                setTimeout(() => {
                    window.location.reload();
                }, 500);
            }
        }

        // Mark message as read when scrolling
        const chatMessages = document.getElementById('chatMessages');
        if (chatMessages) {
            let lastScrollTop = 0;

            chatMessages.addEventListener('scroll', function () {
                const currentScroll = this.scrollTop;

                // If scrolled to bottom (or near bottom), mark as read
                const isAtBottom = this.scrollHeight - this.scrollTop - this.clientHeight < 50;

                if (isAtBottom && currentScroll > lastScrollTop) {
                    // Could implement marking messages as read via AJAX here
                    console.log('Scrolled to bottom - marking messages as read');
                }

                lastScrollTop = currentScroll;
            });
        }

        // Auto-focus and scroll to new messages
        function scrollToNewMessages() {
            const newMessages = document.querySelectorAll('.message-bubble:not(.seen)');
            if (newMessages.length > 0) {
                const lastNewMessage = newMessages[newMessages.length - 1];
                lastNewMessage.scrollIntoView({ behavior: 'smooth', block: 'end' });
                lastNewMessage.classList.add('seen');

                // Add subtle highlight animation
                lastNewMessage.style.animation = 'pulse-glow 1s';
                setTimeout(() => {
                    lastNewMessage.style.animation = '';
                }, 1000);
            }
        }

        // Call this when new messages are loaded
        if (<?php echo isset($_GET['sent']) ? 'true' : 'false'; ?>) {
            scrollToNewMessages();
        }
    </script>
</body>

</html>