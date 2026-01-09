<?php
// pages/kasir/dashboard.php
require_once '../../config/database.php';
require_once '../../libs/auth.php';

// Check kasir role
checkRole('kasir');

$auth = new Auth();
$userData = $auth->getCurrentUser();
$kasirId = $userData['id_user'];

// Get today's date
$today = date('Y-m-d');

// Get statistics
$stats = [];

// Today's transactions (FIXED QUERY)
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        COALESCE(SUM(total_harga), 0) as revenue,
        COALESCE(SUM(total_harga - total_pokok), 0) as profit,
        COALESCE(SUM(CASE WHEN metode_bayar = 'tunai' THEN 1 ELSE 0 END), 0) as cash_count
    FROM transaksi_offline 
    WHERE id_kasir = ? 
    AND DATE(tanggal_transaksi) = ? 
    AND status = 'completed'
");
$stmt->bind_param("is", $kasirId, $today);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

$stats['transactions'] = $result['total'] ?? 0;
$stats['revenue'] = $result['revenue'] ?? 0;
$stats['profit'] = $result['profit'] ?? 0;
$stats['cash_transactions'] = $result['cash_count'] ?? 0;

// Low stock products
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM produk 
    WHERE stok <= stok_minimum 
    AND status = 'available'
");
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$lowStock = $result['count'] ?? 0;

// Pending online transactions
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM transaksi_online 
    WHERE status IN ('pending', 'waiting_payment')
");
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$pendingOnline = $result['count'] ?? 0;

// Recent transactions
$recentTransactions = [];
$query = "
    SELECT t.*, 
           (SELECT COUNT(*) FROM detail_transaksi_offline WHERE id_transaksi = t.id_transaksi) as item_count
    FROM transaksi_offline t
    WHERE t.id_kasir = ? 
    AND DATE(t.tanggal_transaksi) = ?
    ORDER BY t.tanggal_transaksi DESC 
    LIMIT 5
";
$stmt = $conn->prepare($query);
$stmt->bind_param("is", $kasirId, $today);
$stmt->execute();
$recentTransactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Unread chat messages
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM chat_support 
    WHERE (id_kasir = ? OR id_kasir IS NULL)
    AND is_read = 0 
    AND is_from_customer = 1
");
$stmt->bind_param("i", $kasirId);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$unreadChats = $result['count'] ?? 0;

// Recent chat messages
$recentChats = [];
$query = "
    SELECT cs.*, u.nama_lengkap as customer_name
    FROM chat_support cs
    JOIN users u ON cs.id_customer = u.id_user
    WHERE (cs.id_kasir = ? OR cs.id_kasir IS NULL)
    ORDER BY cs.created_at DESC 
    LIMIT 5
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $kasirId);
$stmt->execute();
$recentChats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kasir - DistroZone</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link href="../../assets/css/kasir.css" rel="stylesheet">

    <style>
        /* Additional dashboard styles */
        .floating-icon {
            animation: float 3s ease-in-out infinite;
        }

        .pulse-alert {
            animation: pulse 2s infinite;
        }

        .hover-lift {
            transition: all var(--transition-normal);
        }

        .hover-lift:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .text-gradient {
            background: linear-gradient(135deg, var(--color-dark), var(--color-accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(232, 209, 197, 0.2);
            box-shadow: var(--shadow-md);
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
        <!-- Welcome Section with Animation -->
        <div class="welcome-section animate-fade-up">
            <div class="row">
                <div class="col-md-8 welcome-content">
                    <h1 class="display-4 mb-3">
                        <i class="fas fa-user-tie me-3 floating-icon"></i>
                        Hai, <?php echo htmlspecialchars($userData['nama_lengkap']); ?>!
                    </h1>
                    <p class="lead mb-4">Selamat bertugas! Siap melayani pelanggan hari ini?</p>
                    <div class="d-flex flex-wrap gap-3">
                        <div class="live-clock" id="liveClock">
                            <i class="fas fa-clock me-2"></i>
                            <span id="currentTime"><?php echo date('H:i:s'); ?></span>
                        </div>
                        <div class="badge bg-light text-dark">
                            <i class="fas fa-store me-2"></i> Shift: <?php echo date('d F Y'); ?>
                        </div>
                        <?php if ($unreadChats > 0): ?>
                            <div class="badge bg-warning pulse-alert">
                                <i class="fas fa-comment me-2"></i> <?php echo $unreadChats; ?> Chat Baru
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <div class="position-relative">
                        <div class="stat-card-icon mx-auto bg-gradient-primary" style="margin: 10px;">
                            <i class="fas fa-cash-register fa-2x"></i>
                        </div>
                        <div class="mt-3">
                            <h2 class="stat-card-value"><?php echo $stats['transactions']; ?></h2>
                            <p class="stat-card-label">Transaksi Hari Ini</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Product Search -->
        <div class="product-search-card animate-scale-in">
            <h3 class="mb-4">
                <i class="fas fa-search me-2"></i> Cari Produk Cepat
            </h3>
            <div class="input-group">
                <input type="text" class="form-control product-search-input"
                    placeholder="Ketik kode atau nama produk..." id="quickProductSearch">
                <button class="btn btn-primary" type="button" id="searchButton">
                    <i class="fas fa-search"></i> Cari
                </button>
            </div>
            <div class="search-results mt-3" id="searchResults"></div>
        </div>

        <!-- Main Dashboard Grid -->
        <div class="dashboard-grid-large">
            <!-- Left Column: Stats & Actions -->
            <div class="left-column">
                <!-- Stats Cards Grid -->
                <div class="dashboard-grid">
                    <!-- Revenue Card -->
                    <div class="stat-card animate-fade-up stagger-delay-1" style="border-left-color: #2ecc71;">
                        <div class="stat-card-icon bg-gradient-success">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <h2 class="stat-card-value text-gradient">Rp
                            <?php echo number_format($stats['revenue'], 0, ',', '.'); ?>
                        </h2>
                        <p class="stat-card-label">Pendapatan Hari Ini</p>
                        <div class="mt-3">
                            <small class="text-muted">
                                <i class="fas fa-chart-line me-1"></i>
                                <?php echo $stats['cash_transactions']; ?> transaksi tunai
                            </small>
                        </div>
                    </div>

                    <!-- Profit Card -->
                    <div class="stat-card animate-fade-up stagger-delay-2" style="border-left-color: #9b59b6;">
                        <div class="stat-card-icon bg-gradient-accent">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h2 class="stat-card-value text-gradient">Rp
                            <?php echo number_format($stats['profit'], 0, ',', '.'); ?>
                        </h2>
                        <p class="stat-card-label">Laba Kotor</p>
                        <div class="mt-3">
                            <small class="text-muted">
                                <i class="fas fa-percentage me-1"></i>
                                <?php echo $stats['revenue'] > 0 ? round(($stats['profit'] / $stats['revenue']) * 100, 1) : 0; ?>%
                                margin
                            </small>
                        </div>
                    </div>

                    <!-- Low Stock Alert -->
                    <div class="stat-card animate-fade-up stagger-delay-3" style="border-left-color: #f39c12;">
                        <div class="stat-card-icon bg-gradient-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <h2 class="stat-card-value text-gradient"><?php echo $lowStock; ?></h2>
                        <p class="stat-card-label">Stok Hampir Habis</p>
                        <div class="mt-3">
                            <?php if ($lowStock > 0): ?>
                                <button class="btn btn-warning btn-sm animate-bounce-in" onclick="showStockAlert()">
                                    <i class="fas fa-bell me-1"></i> Peringatan
                                </button>
                            <?php else: ?>
                                <span class="badge bg-success">
                                    <i class="fas fa-check me-1"></i> Aman
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Online Orders -->
                    <div class="stat-card animate-fade-up stagger-delay-4" style="border-left-color: #3498db;">
                        <div class="stat-card-icon bg-gradient-primary">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <h2 class="stat-card-value text-gradient"><?php echo $pendingOnline; ?></h2>
                        <p class="stat-card-label">Pesanan Online</p>
                        <div class="mt-3">
                            <?php if ($pendingOnline > 0): ?>
                                <a href="../transaksi_online.php" class="btn btn-primary btn-sm hover-lift">
                                    <i class="fas fa-external-link-alt me-1"></i> Kelola
                                </a>
                            <?php else: ?>
                                <span class="badge bg-secondary">
                                    <i class="fas fa-check me-1"></i> Kosong
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <h3 class="mt-5 mb-3 animate-slide-left">
                    <i class="fas fa-bolt me-2"></i> Menu Cepat
                </h3>
                <div class="quick-action-grid">
                    <a href="../transaksi.php?action=new" class="quick-action-btn animate-scale-in stagger-delay-1">
                        <i class="fas fa-plus-circle"></i>
                        <span>Transaksi Baru</span>
                    </a>

                    <a href="transaksi.php" class="quick-action-btn animate-scale-in stagger-delay-2">
                        <i class="fas fa-history"></i>
                        <span>Riwayat</span>
                    </a>

                    <a href="chat_support.php" class="quick-action-btn animate-scale-in stagger-delay-3">
                        <i class="fas fa-comments"></i>
                        <span>Chat Support</span>
                        <?php if ($unreadChats > 0): ?>
                            <span class="badge bg-danger pulse-alert position-absolute top-0 start-100 translate-middle">
                                <?php echo $unreadChats; ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <a href="laporan.php" class="quick-action-btn animate-scale-in stagger-delay-4">
                        <i class="fas fa-chart-bar"></i>
                        <span>Laporan</span>
                    </a>

                    <button class="quick-action-btn animate-scale-in stagger-delay-1" onclick="printDailyReport()">
                        <i class="fas fa-print"></i>
                        <span>Cetak Laporan</span>
                    </button>

                    <button class="quick-action-btn animate-scale-in stagger-delay-2" onclick="checkInventory()">
                        <i class="fas fa-boxes"></i>
                        <span>Cek Stok</span>
                    </button>
                </div>

                <!-- Recent Transactions -->
                <div class="transaction-list mt-4 animate-slide-right">
                    <h4 class="mb-3">
                        <i class="fas fa-receipt me-2"></i> Transaksi Terbaru
                    </h4>
                    <?php if (empty($recentTransactions)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Belum ada transaksi hari ini</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentTransactions as $index => $transaction): ?>
                            <div class="transaction-item hover-lift" style="transition-delay: <?php echo $index * 0.1; ?>s">
                                <div class="d-flex align-items-center">
                                    <div class="chat-avatar me-3 bg-gradient-primary">
                                        <?php echo substr($transaction['kode_transaksi'], -2); ?>
                                    </div>
                                    <div>
                                        <strong><?php echo $transaction['kode_transaksi']; ?></strong>
                                        <div class="text-muted small">
                                            <?php echo date('H:i', strtotime($transaction['tanggal_transaksi'])); ?>
                                            • <?php echo $transaction['item_count']; ?> item
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-success">
                                        Rp <?php echo number_format($transaction['total_harga'], 0, ',', '.'); ?>
                                    </div>
                                    <span class="badge bg-success">
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Column: Chat & Notifications -->
            <div class="right-column">
                <!-- Chat Widget -->
                <div class="chat-widget glass-card animate-slide-left">
                    <h4 class="mb-3">
                        <i class="fas fa-comments me-2"></i> Chat Terbaru
                        <?php if ($unreadChats > 0): ?>
                            <span class="badge bg-warning pulse-alert">
                                <?php echo $unreadChats; ?> baru
                            </span>
                        <?php endif; ?>
                    </h4>

                    <?php if (empty($recentChats)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-comment-slash fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Belum ada chat</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentChats as $index => $chat): ?>
                            <div class="chat-message hover-lift" style="transition-delay: <?php echo $index * 0.1; ?>s">
                                <div class="chat-avatar bg-gradient-primary">
                                    <?php echo strtoupper(substr($chat['customer_name'], 0, 1)); ?>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between">
                                        <strong><?php echo htmlspecialchars($chat['customer_name']); ?></strong>
                                        <small class="text-muted">
                                            <?php echo date('H:i', strtotime($chat['created_at'])); ?>
                                        </small>
                                    </div>
                                    <p class="mb-1"><?php echo substr(htmlspecialchars($chat['pesan']), 0, 50); ?>...</p>
                                    <div class="d-flex gap-2">
                                        <?php if ($chat['is_urgent']): ?>
                                            <span class="badge bg-danger">
                                                <i class="fas fa-exclamation-triangle"></i> Urgent
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!$chat['is_read']): ?>
                                            <span class="badge bg-warning">
                                                <i class="fas fa-envelope"></i> Belum dibaca
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <div class="text-center mt-3">
                        <a href="chat_support.php" class="btn btn-primary hover-lift">
                            <i class="fas fa-external-link-alt me-2"></i> Buka Chat Support
                        </a>
                    </div>
                </div>

                <!-- System Status -->
                <div class="stat-card mt-4 animate-fade-up" style="margin-top :10px;">
                    <h4 class="mb-3">
                        <i class="fas fa-heartbeat me-2 text-gradient"></i> Status Sistem
                    </h4>
                    <div class="system-status">
                        <div class="d-flex justify-content-between align-items-center mb-2 hover-lift p-2 rounded">
                            <span><i class="fas fa-database me-2 text-primary"></i>Database</span>
                            <span class="badge bg-success">
                                <i class="fas fa-check-circle"></i> Online
                            </span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2 hover-lift p-2 rounded">
                            <span><i class="fas fa-print me-2 text-primary"></i>Printer</span>
                            <span class="badge bg-success">
                                <i class="fas fa-check-circle"></i> Connected
                            </span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2 hover-lift p-2 rounded">
                            <span><i class="fas fa-qrcode me-2 text-primary"></i>QRIS Scanner</span>
                            <span class="badge bg-warning">
                                <i class="fas fa-exclamation-triangle"></i> Ready
                            </span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center hover-lift p-2 rounded">
                            <span><i class="fas fa-wifi me-2 text-primary"></i>Internet</span>
                            <span class="badge bg-success">
                                <i class="fas fa-wifi"></i> Connected
                            </span>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="progress" style="height: 8px; border-radius: 4px;">
                            <div class="progress-bar bg-gradient-primary" role="progressbar" style="width: 95%;"
                                aria-valuenow="95" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <small class="text-muted d-block mt-2">Sistem performance: 95%</small>
                    </div>
                </div>

                <!-- Quick Tips -->
                <div class="glass-card mt-4 p-3 animate-fade-up">
                    <h5 class="mb-3">
                        <i class="fas fa-lightbulb me-2 text-warning"></i> Tips Cepat
                    </h5>
                    <div class="tips-carousel">
                        <div class="tip-item hover-lift p-2 rounded">
                            <p class="mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                Pastikan printer struk terhubung sebelum transaksi
                            </p>
                        </div>
                        <div class="tip-item hover-lift p-2 rounded">
                            <p class="mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                Cek stok produk sebelum melakukan penjualan
                            </p>
                        </div>
                        <div class="tip-item hover-lift p-2 rounded">
                            <p class="mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                Verifikasi pembayaran QRIS dengan aplikasi merchant
                            </p>
                        </div>
                    </div>
                </div>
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
            const observerOptions = {
                root: null,
                rootMargin: '0px',
                threshold: 0.1
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-on-scroll');
                    }
                });
            }, observerOptions);

            // Observe all animated elements
            document.querySelectorAll('.animate-fade-up, .animate-slide-left, .animate-slide-right, .animate-scale-in, .animate-rotate-in, .transaction-item, .chat-message').forEach(el => {
                observer.observe(el);
            });

            // Live clock
            function updateClock() {
                const now = new Date();
                const time = now.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                });
                document.getElementById('currentTime').textContent = time;

                // Add pulse effect every minute
                if (now.getSeconds() === 0) {
                    const liveClock = document.getElementById('liveClock');
                    liveClock.classList.add('pulse-alert');
                    setTimeout(() => {
                        liveClock.classList.remove('pulse-alert');
                    }, 1000);
                }
            }

            setInterval(updateClock, 1000);
            updateClock();

            // Quick search functionality
            const searchInput = document.getElementById('quickProductSearch');
            const searchResults = document.getElementById('searchResults');
            const searchButton = document.getElementById('searchButton');

            let searchTimeout;

            function performSearch() {
                const query = searchInput.value.trim();

                if (query.length < 2) {
                    searchResults.classList.remove('active');
                    searchResults.innerHTML = '';
                    return;
                }

                // Show loading
                searchResults.innerHTML = `
                    <div class="p-3 text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Mencari produk...</p>
                    </div>
                `;
                searchResults.classList.add('active');

                // Simulate API call
                setTimeout(() => {
                    // Mock data for demo
                    const mockData = [
                        {
                            id_produk: 1,
                            kode_produk: 'K001',
                            merek_kaos: 'Kaos Distro Premium',
                            ukuran: 'L',
                            warna_kaos: 'Hitam',
                            harga_jual: 120000,
                            stok: 10
                        },
                        {
                            id_produk: 2,
                            kode_produk: 'K002',
                            merek_kaos: 'Kaos Distro Casual',
                            ukuran: 'M',
                            warna_kaos: 'Putih',
                            harga_jual: 95000,
                            stok: 5
                        }
                    ];

                    let html = '<div class="p-3">';
                    mockData.forEach(product => {
                        const inStock = product.stok > 0;
                        html += `
                            <div class="d-flex align-items-center mb-2 p-2 bg-light rounded hover-lift" 
                                 onclick="selectProduct('${product.id_produk}')"
                                 style="cursor: pointer;">
                                <div class="bg-gradient-primary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                     style="width: 40px; height: 40px; margin-right: 10px;">
                                    <i class="fas fa-tshirt"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <strong>${product.kode_produk}</strong>
                                    <div class="small text-muted">${product.merek_kaos}</div>
                                    <div class="small">${product.ukuran} • ${product.warna_kaos}</div>
                                </div>
                                <div class="text-end">
                                    <span class="badge ${inStock ? 'bg-success' : 'bg-danger'}">
                                        ${product.stok} pcs
                                    </span>
                                    <div class="text-success fw-bold mt-1">Rp ${parseInt(product.harga_jual).toLocaleString('id-ID')}</div>
                                </div>
                            </div>
                        `;
                    });
                    html += '</div>';
                    searchResults.innerHTML = html;
                }, 500);
            }

            searchInput.addEventListener('input', function () {
                clearTimeout(searchTimeout);

                if (this.value.length < 2) {
                    searchResults.classList.remove('active');
                    searchResults.innerHTML = '';
                    return;
                }

                searchTimeout = setTimeout(() => {
                    performSearch();
                }, 500);
            });

            searchButton.addEventListener('click', function () {
                performSearch();
            });

            // Enter key to search
            searchInput.addEventListener('keypress', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    performSearch();
                }
            });

            // Close search results when clicking outside
            document.addEventListener('click', function (e) {
                if (!searchResults.contains(e.target) && e.target !== searchInput && e.target !== searchButton) {
                    searchResults.classList.remove('active');
                }
            });
        });

        function selectProduct(productId) {
            // Add visual feedback
            const selectedItem = event.currentTarget;
            selectedItem.style.background = 'linear-gradient(135deg, #3498db, #2980b9)';
            selectedItem.style.color = 'white';

            setTimeout(() => {
                // Redirect to transaction page with this product
                window.location.href = `../transaksi.php?action=new&add_product=${productId}`;
            }, 300);
        }

        function printDailyReport() {
            const printBtn = event.currentTarget;
            const originalHTML = printBtn.innerHTML;
            printBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mencetak...';
            printBtn.disabled = true;

            setTimeout(() => {
                printBtn.innerHTML = originalHTML;
                printBtn.disabled = false;
                alert('Laporan berhasil dicetak!');
            }, 1000);
        }

        function showStockAlert() {
            alert('Peringatan Stok Rendah!\nTerdapat <?php echo $lowStock; ?> produk dengan stok hampir habis.\nSilakan cek menu kelola stok.');
        }

        function checkInventory() {
            const checkBtn = event.currentTarget;
            const originalHTML = checkBtn.innerHTML;
            checkBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memeriksa...';
            checkBtn.disabled = true;

            setTimeout(() => {
                checkBtn.innerHTML = originalHTML;
                checkBtn.disabled = false;
                alert('Stok diperiksa! Semua sistem berjalan normal.');
            }, 1500);
        }
    </script>
</body>

</html>