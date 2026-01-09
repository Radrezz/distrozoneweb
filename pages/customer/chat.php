<?php
// pages/customer/chat.php
require_once '../../config/database.php';

// Check if user is logged in as customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../../index.php');
    exit();
}

// Get customer data
$customerData = [];
$stmt = $conn->prepare("SELECT * FROM users WHERE id_user = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$customerData = $stmt->get_result()->fetch_assoc();

// Get chat history
$chatHistory = [];
$query = "
    SELECT cs.*, 
           u_customer.nama_lengkap as customer_name,
           u_kasir.nama_lengkap as kasir_name,
           u_customer.foto_profil as customer_foto,
           u_kasir.foto_profil as kasir_foto
    FROM chat_support cs
    LEFT JOIN users u_customer ON cs.id_customer = u_customer.id_user
    LEFT JOIN users u_kasir ON cs.id_kasir = u_kasir.id_user
    WHERE cs.id_customer = ? 
    ORDER BY cs.created_at ASC
    LIMIT 100
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$chatHistory = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Check operational hours for online support
$today = date('N'); // 1=Monday, 7=Sunday
$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$todayIndo = $days[$today - 1];

$stmt = $conn->prepare("SELECT * FROM jam_operasional WHERE hari = ?");
$stmt->bind_param("s", $todayIndo);
$stmt->execute();
$todayOperational = $stmt->get_result()->fetch_assoc();

$isSupportOnline = $todayOperational &&
    $todayOperational['is_libur_online'] == 0 &&
    date('H:i') >= date('H:i', strtotime($todayOperational['buka_online'])) &&
    date('H:i') <= date('H:i', strtotime($todayOperational['tutup_online']));

// Get available kasir for chat
$availableKasir = [];
$query = "
    SELECT u.*, 
           (SELECT COUNT(*) FROM chat_support cs 
            WHERE cs.id_kasir = u.id_user 
            AND cs.status = 'open' 
            AND DATE(cs.created_at) = CURDATE()) as active_chats
    FROM users u
    WHERE u.role = 'kasir' 
    AND u.status = 'active'
    AND u.id_user IN (
        SELECT id_kasir FROM chat_support 
        WHERE status = 'open' 
        GROUP BY id_kasir 
        HAVING COUNT(*) < 5
    )
    LIMIT 3
";
$result = $conn->query($query);
if ($result) {
    $availableKasir = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
}

// Mark messages as read
if (!empty($chatHistory)) {
    $unreadMessages = array_filter($chatHistory, function ($msg) {
        return $msg['is_read'] == 0 && $msg['is_from_customer'] == 0;
    });

    if (!empty($unreadMessages)) {
        $unreadIds = array_column($unreadMessages, 'id_chat');
        $placeholders = str_repeat('?,', count($unreadIds) - 1) . '?';
        $stmt = $conn->prepare("UPDATE chat_support SET is_read = 1, read_at = NOW() WHERE id_chat IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($unreadIds)), ...$unreadIds);
        $stmt->execute();
    }
}
?>
<?php
$pageTitle = 'Chat Support';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Chat Support</h1>
        <div>
            <span class="badge bg-<?php echo $isSupportOnline ? 'success' : 'danger'; ?>">
                <i class="fas fa-circle"></i> Support <?php echo $isSupportOnline ? 'Online' : 'Offline'; ?>
            </span>
        </div>
    </div>

    <div class="row">
        <!-- Chat Container -->
        <div class="col-lg-8">
            <div class="card shadow h-100">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-comments"></i> Percakapan dengan Support
                    </h6>
                    <button class="btn btn-sm btn-outline-primary" onclick="refreshChat()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>

                <div class="card-body" style="height: 500px; overflow-y: auto;" id="chatContainer">
                    <!-- Welcome Message -->
                    <?php if (empty($chatHistory)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                            <h4>Selamat datang di Chat Support</h4>
                            <p class="text-muted">Mulai percakapan dengan tim support kami</p>

                            <?php if (!$isSupportOnline): ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-clock"></i> Chat support hanya tersedia pada jam operasional:
                                    <br><strong>Setiap hari 10:00 - 17:00</strong>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <!-- Chat Messages -->
                        <?php foreach ($chatHistory as $message): ?>
                            <?php if ($message['is_from_customer']): ?>
                                <!-- Customer Message -->
                                <div class="message-wrapper mb-3">
                                    <div class="d-flex justify-content-end">
                                        <div class="message-bubble customer-message">
                                            <div class="message-content">
                                                <?php echo nl2br(htmlspecialchars($message['pesan'])); ?>
                                            </div>
                                            <div class="message-time text-end">
                                                <small class="text-muted">
                                                    <?php echo date('H:i', strtotime($message['created_at'])); ?>
                                                    <?php if ($message['is_read']): ?>
                                                        <i class="fas fa-check-double text-success ms-1" title="Dibaca"></i>
                                                    <?php else: ?>
                                                        <i class="fas fa-check text-muted ms-1" title="Terkirim"></i>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                            <?php if ($message['is_urgent']): ?>
                                                <div class="message-urgent">
                                                    <span class="badge bg-danger"><i class="fas fa-exclamation-circle"></i>
                                                        Urgent</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <!-- Support Message -->
                                <div class="message-wrapper mb-3">
                                    <div class="d-flex align-items-start">
                                        <div class="me-2">
                                            <?php if ($message['kasir_foto']): ?>
                                                <img src="../../assets/images/profiles/<?php echo htmlspecialchars($message['kasir_foto']); ?>"
                                                    class="rounded-circle" style="width: 35px; height: 35px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                                                    style="width: 35px; height: 35px;">
                                                    <i class="fas fa-user-tie"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="message-bubble support-message">
                                            <div class="message-header">
                                                <strong><?php echo htmlspecialchars($message['kasir_name']); ?></strong>
                                                <small class="text-muted ms-2">Support</small>
                                            </div>
                                            <div class="message-content">
                                                <?php echo nl2br(htmlspecialchars($message['pesan'])); ?>
                                            </div>
                                            <div class="message-time">
                                                <small class="text-muted">
                                                    <?php echo date('H:i', strtotime($message['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Chat Input -->
                <div class="card-footer">
                    <?php if ($isSupportOnline): ?>
                        <form id="chatForm" onsubmit="sendMessage(event)">
                            <div class="input-group">
                                <textarea class="form-control" id="messageInput" placeholder="Ketik pesan Anda..." rows="1"
                                    style="resize: none;"></textarea>
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                            <div class="mt-2 d-flex justify-content-between">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="urgentCheck">
                                    <label class="form-check-label text-danger" for="urgentCheck">
                                        <i class="fas fa-exclamation-circle"></i> Tandai sebagai urgent
                                    </label>
                                </div>
                                <small class="text-muted">
                                    Support online: <?php echo date('H:i', strtotime($todayOperational['buka_online'])); ?>
                                    - <?php echo date('H:i', strtotime($todayOperational['tutup_online'])); ?>
                                </small>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0">
                            <i class="fas fa-clock"></i> Chat support tutup.
                            Buka setiap hari <?php echo date('H:i', strtotime($todayOperational['buka_online'])); ?> -
                            <?php echo date('H:i', strtotime($todayOperational['tutup_online'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Customer Info -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-user"></i> Info Anda
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <?php if ($customerData['foto_profil']): ?>
                            <img src="../../assets/images/profiles/<?php echo htmlspecialchars($customerData['foto_profil']); ?>"
                                class="rounded-circle me-3" style="width: 50px; height: 50px; object-fit: cover;">
                        <?php else: ?>
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3"
                                style="width: 50px; height: 50px;">
                                <i class="fas fa-user fa-2x"></i>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h6 class="mb-0"><?php echo htmlspecialchars($customerData['nama_lengkap']); ?></h6>
                            <small class="text-muted">Customer</small>
                        </div>
                    </div>
                    <div class="small">
                        <p class="mb-1"><i class="fas fa-envelope"></i>
                            <?php echo htmlspecialchars($customerData['email']); ?></p>
                        <p class="mb-1"><i class="fas fa-phone"></i>
                            <?php echo htmlspecialchars($customerData['no_telepon']); ?></p>
                    </div>
                </div>
            </div>

            <!-- Support Team -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-user-tie"></i> Tim Support Online
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (!empty($availableKasir)): ?>
                        <?php foreach ($availableKasir as $kasir): ?>
                            <div class="d-flex align-items-center mb-3">
                                <div class="position-relative">
                                    <?php if ($kasir['foto_profil']): ?>
                                        <img src="../../assets/images/profiles/<?php echo htmlspecialchars($kasir['foto_profil']); ?>"
                                            class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-info text-white rounded-circle d-flex align-items-center justify-content-center"
                                            style="width: 40px; height: 40px;">
                                            <i class="fas fa-user-tie"></i>
                                        </div>
                                    <?php endif; ?>
                                    <span
                                        class="position-absolute bottom-0 end-0 p-1 bg-success border border-white rounded-circle"></span>
                                </div>
                                <div class="ms-3 flex-grow-1">
                                    <h6 class="mb-0"><?php echo htmlspecialchars($kasir['nama_lengkap']); ?></h6>
                                    <small class="text-muted">Support Agent</small>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted"><?php echo $kasir['active_chats']; ?> chat</small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-3">
                            <i class="fas fa-user-slash fa-2x text-muted mb-2"></i>
                            <p class="text-muted mb-0">Tidak ada support online saat ini</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-bolt"></i> Aksi Cepat
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-primary text-start"
                            onclick="insertPredefinedMessage('order_status')">
                            <i class="fas fa-box"></i> Cek status pesanan
                        </button>
                        <button class="btn btn-outline-primary text-start"
                            onclick="insertPredefinedMessage('shipping_info')">
                            <i class="fas fa-truck"></i> Info pengiriman
                        </button>
                        <button class="btn btn-outline-primary text-start"
                            onclick="insertPredefinedMessage('return_policy')">
                            <i class="fas fa-exchange-alt"></i> Kebijakan retur
                        </button>
                        <button class="btn btn-outline-primary text-start"
                            onclick="insertPredefinedMessage('payment_issue')">
                            <i class="fas fa-credit-card"></i> Masalah pembayaran
                        </button>
                    </div>
                </div>
            </div>

            <!-- Chat History -->
            <div class="card shadow mt-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-history"></i> Riwayat Chat
                    </h6>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <?php
                        // Group chat by date
                        $groupedChats = [];
                        foreach ($chatHistory as $message) {
                            $date = date('Y-m-d', strtotime($message['created_at']));
                            if (!isset($groupedChats[$date])) {
                                $groupedChats[$date] = [];
                            }
                            $groupedChats[$date][] = $message;
                        }

                        $counter = 0;
                        foreach ($groupedChats as $date => $messages):
                            if ($counter >= 3)
                                break;
                            ?>
                            <a href="#" class="list-group-item list-group-item-action"
                                onclick="scrollToDate('<?php echo $date; ?>')">
                                <div class="d-flex w-100 justify-content-between">
                                    <small><?php echo date('d F Y', strtotime($date)); ?></small>
                                    <small class="text-muted"><?php echo count($messages); ?> pesan</small>
                                </div>
                            </a>
                            <?php
                            $counter++;
                        endforeach;
                        ?>

                        <?php if (empty($chatHistory)): ?>
                            <div class="text-center py-3">
                                <small class="text-muted">Belum ada riwayat chat</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

<script>
    // Scroll chat to bottom
    function scrollChatToBottom() {
        const chatContainer = document.getElementById('chatContainer');
        chatContainer.scrollTop = chatContainer.scrollHeight;
    }

    // Send message
    function sendMessage(event) {
        event.preventDefault();

        const messageInput = document.getElementById('messageInput');
        const message = messageInput.value.trim();
        const isUrgent = document.getElementById('urgentCheck').checked;

        if (!message) {
            showNotification('Silakan ketik pesan terlebih dahulu', 'warning');
            return;
        }

        // Add message to chat UI immediately
        const timestamp = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        const chatContainer = document.getElementById('chatContainer');

        const messageHtml = `
        <div class="message-wrapper mb-3">
            <div class="d-flex justify-content-end">
                <div class="message-bubble customer-message">
                    <div class="message-content">
                        ${message.replace(/\n/g, '<br>')}
                    </div>
                    <div class="message-time text-end">
                        <small class="text-muted">
                            ${timestamp}
                            <i class="fas fa-check text-muted ms-1" title="Mengirim..."></i>
                        </small>
                    </div>
                    ${isUrgent ? '<div class="message-urgent"><span class="badge bg-danger"><i class="fas fa-exclamation-circle"></i> Urgent</span></div>' : ''}
                </div>
            </div>
        </div>
    `;

        chatContainer.insertAdjacentHTML('beforeend', messageHtml);
        scrollChatToBottom();

        // Send to server
        fetch('../../api/chat_send.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                message: message,
                is_urgent: isUrgent
            })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update check mark
                    const lastMessage = chatContainer.querySelector('.message-wrapper:last-child .fa-check');
                    if (lastMessage) {
                        lastMessage.className = 'fas fa-check-double text-success ms-1';
                        lastMessage.title = 'Terkirim';
                    }
                    messageInput.value = '';
                    document.getElementById('urgentCheck').checked = false;
                } else {
                    showNotification('Gagal mengirim pesan: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                showNotification('Terjadi kesalahan saat mengirim pesan', 'danger');
                console.error('Error:', error);
            });
    }

    // Refresh chat
    function refreshChat() {
        const chatContainer = document.getElementById('chatContainer');
        chatContainer.innerHTML = '<div class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Memuat pesan...</div>';

        fetch('../../api/chat_get.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            })
            .catch(error => {
                showNotification('Gagal memuat pesan', 'danger');
            });
    }

    // Insert predefined message
    function insertPredefinedMessage(type) {
        const messages = {
            'order_status': 'Halo, saya ingin mengecek status pesanan saya.',
            'shipping_info': 'Bisa berikan informasi tentang pengiriman pesanan saya?',
            'return_policy': 'Saya ingin mengetahui kebijakan retur produk.',
            'payment_issue': 'Ada masalah dengan pembayaran saya, bisa dibantu?'
        };

        const messageInput = document.getElementById('messageInput');
        if (messageInput) {
            messageInput.value = messages[type] || '';
            messageInput.focus();
        }
    }

    // Scroll to specific date
    function scrollToDate(date) {
        const dateElement = document.querySelector(`[data-date="${date}"]`);
        if (dateElement) {
            dateElement.scrollIntoView({ behavior: 'smooth' });
        }
    }

    // Show notification
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        animation: slideInRight 0.3s ease;
    `;
        notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'} me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

        document.body.appendChild(notification);

        // Auto remove after 3 seconds
        setTimeout(() => {
            notification.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }

    // Auto-scroll to bottom on load
    document.addEventListener('DOMContentLoaded', function () {
        scrollChatToBottom();

        // Auto-refresh chat every 30 seconds
        setInterval(refreshChat, 30000);

        // Auto-resize textarea
        const messageInput = document.getElementById('messageInput');
        if (messageInput) {
            messageInput.addEventListener('input', function () {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });

            // Focus on input
            messageInput.focus();
        }

        // Add date markers to chat
        const chatContainer = document.getElementById('chatContainer');
        const messages = chatContainer.querySelectorAll('.message-wrapper');
        let lastDate = '';

        messages.forEach(message => {
            const timeElement = message.querySelector('.message-time small');
            if (timeElement) {
                const timeText = timeElement.textContent;
                // Extract date logic would go here
                // For now, just add data attribute
                message.setAttribute('data-date', new Date().toISOString().split('T')[0]);
            }
        });
    });

    // Add CSS for animations
    const style = document.createElement('style');
    style.textContent = `
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
    
    .message-bubble {
        max-width: 70%;
        padding: 10px 15px;
        border-radius: 15px;
        position: relative;
    }
    
    .customer-message {
        background-color: #452829;
        color: white;
        border-bottom-right-radius: 5px;
    }
    
    .support-message {
        background-color: #f1f3f5;
        color: #212529;
        border-bottom-left-radius: 5px;
    }
    
    .message-content {
        margin-bottom: 5px;
        word-wrap: break-word;
    }
    
    .message-time {
        font-size: 0.75rem;
    }
    
    .message-header {
        margin-bottom: 5px;
        border-bottom: 1px solid rgba(0,0,0,0.1);
        padding-bottom: 3px;
    }
    
    .message-urgent {
        position: absolute;
        top: -8px;
        right: 10px;
    }
    
    #chatContainer::-webkit-scrollbar {
        width: 6px;
    }
    
    #chatContainer::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 3px;
    }
    
    #chatContainer::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 3px;
    }
    
    #chatContainer::-webkit-scrollbar-thumb:hover {
        background: #555;
    }
    
    .bg-primary {
        background-color: #452829 !important;
    }
    
    .border-success {
        border-color: #28a745 !important;
    }
    
    .btn-primary {
        background-color: #452829;
        border-color: #452829;
    }
    
    .btn-primary:hover {
        background-color: #57595B;
        border-color: #57595B;
    }
    
    .btn-outline-primary {
        color: #452829;
        border-color: #452829;
    }
    
    .btn-outline-primary:hover {
        background-color: #452829;
        border-color: #452829;
        color: white;
    }
`;
    document.head.appendChild(style);
</script>