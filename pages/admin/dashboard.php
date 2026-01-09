<?php
// pages/admin/dashboard.php
require_once '../../config/database.php';
require_once '../../libs/auth.php';
$auth = new Auth();

// Check admin role
checkRole('admin');

$userData = $auth->getCurrentUser();

// Get statistics
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$startOfMonth = date('Y-m-01');
$startOfWeek = date('Y-m-d', strtotime('monday this week'));

// Total statistics
$stats = [];

// Products
$result = $conn->query("SELECT COUNT(*) as total FROM produk WHERE status != 'discontinued'");
$stats['total_products'] = $result->fetch_assoc()['total'];

// Customers
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer' AND status = 'active'");
$stats['total_customers'] = $result->fetch_assoc()['total'];

// Kasir
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'kasir' AND status = 'active'");
$stats['total_kasir'] = $result->fetch_assoc()['total'];

// Today's revenue (offline + online)
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(total_harga), 0) as revenue 
    FROM transaksi_offline 
    WHERE DATE(tanggal_transaksi) = ? AND status = 'completed'
");
$stmt->bind_param("s", $today);
$stmt->execute();
$offlineToday = $stmt->get_result()->fetch_assoc()['revenue'];

$stmt = $conn->prepare("
    SELECT COALESCE(SUM(total_pesanan), 0) as revenue 
    FROM transaksi_online 
    WHERE DATE(tanggal_pesanan) = ? AND status IN ('delivered', 'shipped', 'processing', 'verified')
");
$stmt->bind_param("s", $today);
$stmt->execute();
$onlineToday = $stmt->get_result()->fetch_assoc()['revenue'];

$stats['today_revenue'] = $offlineToday + $onlineToday;

// Yesterday's revenue for comparison
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(total_harga), 0) as revenue 
    FROM transaksi_offline 
    WHERE DATE(tanggal_transaksi) = ? AND status = 'completed'
");
$stmt->bind_param("s", $yesterday);
$stmt->execute();
$offlineYesterday = $stmt->get_result()->fetch_assoc()['revenue'];

$stmt = $conn->prepare("
    SELECT COALESCE(SUM(total_pesanan), 0) as revenue 
    FROM transaksi_online 
    WHERE DATE(tanggal_pesanan) = ? AND status IN ('delivered', 'shipped', 'processing', 'verified')
");
$stmt->bind_param("s", $yesterday);
$stmt->execute();
$onlineYesterday = $stmt->get_result()->fetch_assoc()['revenue'];

$yesterdayRevenue = $offlineYesterday + $onlineYesterday;

// Monthly revenue
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(total_harga), 0) as revenue 
    FROM transaksi_offline 
    WHERE DATE(tanggal_transaksi) >= ? AND status = 'completed'
");
$stmt->bind_param("s", $startOfMonth);
$stmt->execute();
$offlineMonth = $stmt->get_result()->fetch_assoc()['revenue'];

$stmt = $conn->prepare("
    SELECT COALESCE(SUM(total_pesanan), 0) as revenue 
    FROM transaksi_online 
    WHERE DATE(tanggal_pesanan) >= ? AND status IN ('delivered', 'shipped', 'processing', 'verified')
");
$stmt->bind_param("s", $startOfMonth);
$stmt->execute();
$onlineMonth = $stmt->get_result()->fetch_assoc()['revenue'];

$stats['monthly_revenue'] = $offlineMonth + $onlineMonth;

// Low stock products
$lowStockProducts = [];
$query = "
    SELECT * FROM produk 
    WHERE status = 'available' 
    AND stok <= stok_minimum 
    ORDER BY stok ASC 
    LIMIT 5
";
$result = $conn->query($query);
if ($result) {
    $lowStockProducts = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
}

// Recent transactions
$recentTransactions = [];
$query = "
    (SELECT 'offline' as type, id_transaksi as id, kode_transaksi, tanggal_transaksi, total_harga, status 
     FROM transaksi_offline 
     WHERE status = 'completed' 
     ORDER BY tanggal_transaksi DESC LIMIT 5)
    UNION ALL
    (SELECT 'online' as type, id_transaksi_online as id, kode_transaksi, tanggal_pesanan as tanggal_transaksi, total_pesanan as total_harga, status 
     FROM transaksi_online 
     WHERE status IN ('verified', 'processing', 'shipped', 'delivered') 
     ORDER BY tanggal_pesanan DESC LIMIT 5)
    ORDER BY tanggal_transaksi DESC 
    LIMIT 10
";
$result = $conn->query($query);
if ($result) {
    $recentTransactions = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
}

// Recent activity logs
$recentActivities = [];
$query = "
    SELECT al.*, u.username, u.nama_lengkap 
    FROM activity_logs al
    LEFT JOIN users u ON al.id_user = u.id_user
    ORDER BY created_at DESC 
    LIMIT 10
";
$result = $conn->query($query);
if ($result) {
    $recentActivities = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
}

// Today's date
$todayIndo = date('l') == 'Monday' ? 'Senin' :
    (date('l') == 'Tuesday' ? 'Selasa' :
        (date('l') == 'Wednesday' ? 'Rabu' :
            (date('l') == 'Thursday' ? 'Kamis' :
                (date('l') == 'Friday' ? 'Jumat' :
                    (date('l') == 'Saturday' ? 'Sabtu' : 'Minggu')))));

$pageTitle = 'Dashboard Admin';
include '../../includes/nav-admin.php';
?>
<div class="container">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-left">
        <div>
            <p class="text-muted">
                Selamat datang, <strong><?php echo htmlspecialchars($userData['nama_lengkap']); ?></strong>!
                Hari ini: <?php echo $todayIndo . ', ' . date('d F Y'); ?>
            </p>
        </div>
        <div class="text-end">
            <div class="badge badge-primary p-2">Role: Admin</div>
            <div class="text-muted small mt-1"><?php echo date('H:i:s'); ?></div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card stat-card-primary animate-scale delay-1">
            <div class="stat-icon stat-icon-primary">
                <i class="fas fa-tshirt"></i>
            </div>
            <div class="stat-value"><?php echo number_format($stats['total_products']); ?></div>
            <div class="stat-label">Total Produk</div>
            <div class="stat-trend">
                <i class="fas fa-box me-1"></i> Stok tersedia
            </div>
        </div>

        <div class="stat-card stat-card-success animate-scale delay-2">
            <div class="stat-icon stat-icon-success">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-value"><?php echo number_format($stats['total_customers']); ?></div>
            <div class="stat-label">Customer Aktif</div>
            <div class="stat-trend">
                <i class="fas fa-user-check me-1"></i> Terdaftar
            </div>
        </div>

        <div class="stat-card stat-card-info animate-scale delay-3">
            <div class="stat-icon stat-icon-info">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-value">Rp <?php echo number_format($stats['today_revenue'], 0, ',', '.'); ?></div>
            <div class="stat-label">Pendapatan Hari Ini</div>
            <?php if ($yesterdayRevenue > 0): ?>
                <?php
                $change = $stats['today_revenue'] - $yesterdayRevenue;
                $percent = $yesterdayRevenue > 0 ? ($change / $yesterdayRevenue) * 100 : 0;
                ?>
                <div class="stat-trend <?php echo $change >= 0 ? 'trend-positive' : 'trend-negative'; ?>">
                    <i class="fas fa-arrow-<?php echo $change >= 0 ? 'up' : 'down'; ?> me-1"></i>
                    <?php echo number_format(abs($percent), 1); ?>% dari kemarin
                </div>
            <?php else: ?>
                <div class="stat-trend">
                    <i class="fas fa-chart-line me-1"></i> Data baru
                </div>
            <?php endif; ?>
        </div>

        <div class="stat-card stat-card-warning animate-scale delay-4">
            <div class="stat-icon stat-icon-warning">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-value">Rp <?php echo number_format($stats['monthly_revenue'], 0, ',', '.'); ?></div>
            <div class="stat-label">Pendapatan Bulan Ini</div>
            <div class="stat-trend">
                <i class="fas fa-calendar-alt me-1"></i> <?php echo date('F Y'); ?>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="row">
        <!-- Left Column -->
        <div class="col-lg-8">
            <!-- Low Stock Alert -->
            <?php if (!empty($lowStockProducts)): ?>
                <div class="admin-card animate-on-scroll">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Stok Hampir Habis</h3>
                        <a href="produk.php" class="btn btn-warning btn-sm">
                            <i class="fas fa-box me-1"></i> Kelola Stok
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Kode Produk</th>
                                        <th>Nama Produk</th>
                                        <th>Stok</th>
                                        <th>Stok Minimum</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lowStockProducts as $index => $product): ?>
                                        <tr class="animate-on-scroll" style="transition-delay: <?php echo $index * 0.1; ?>s">
                                            <td>
                                                <strong><?php echo htmlspecialchars($product['kode_produk']); ?></strong>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($product['merek_kaos']); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo $product['ukuran']; ?> -
                                                    <?php echo $product['tipe_kaos'] == 'lengan_panjang' ? 'L. Panjang' : 'L. Pendek'; ?></small>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge <?php echo $product['stok'] == 0 ? 'badge-danger' : 'badge-warning'; ?>">
                                                    <?php echo $product['stok']; ?> pcs
                                                </span>
                                            </td>
                                            <td><?php echo $product['stok_minimum']; ?> pcs</td>
                                            <td class="text-center">
                                                <a href="produk.php?action=edit&id=<?php echo $product['id_produk']; ?>"
                                                    class="btn btn-primary btn-sm">
                                                    <i class="fas fa-edit me-1"></i> Update
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Recent Transactions -->
            <div class="admin-card animate-on-scroll delay-1">
                <div class="card-header">
                    <h3><i class="fas fa-exchange-alt me-2 text-primary"></i>Transaksi Terbaru</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Tipe</th>
                                    <th>Kode</th>
                                    <th>Tanggal</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentTransactions as $index => $transaction): ?>
                                    <tr class="animate-on-scroll" style="transition-delay: <?php echo $index * 0.05; ?>s">
                                        <td>
                                            <span
                                                class="badge <?php echo $transaction['type'] == 'offline' ? 'badge-primary' : 'badge-success'; ?>">
                                                <?php echo $transaction['type'] == 'offline' ? 'Offline' : 'Online'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small
                                                class="text-muted"><?php echo htmlspecialchars($transaction['kode_transaksi']); ?></small>
                                        </td>
                                        <td><?php echo date('d/m H:i', strtotime($transaction['tanggal_transaksi'])); ?>
                                        </td>
                                        <td>
                                            <strong>Rp
                                                <?php echo number_format($transaction['total_harga'], 0, ',', '.'); ?></strong>
                                        </td>
                                        <td>
                                            <?php
                                            $statusClass = '';
                                            switch ($transaction['status']) {
                                                case 'completed':
                                                case 'delivered':
                                                    $statusClass = 'success';
                                                    break;
                                                case 'processing':
                                                case 'shipped':
                                                    $statusClass = 'primary';
                                                    break;
                                                case 'verified':
                                                    $statusClass = 'info';
                                                    break;
                                                case 'pending':
                                                case 'waiting_payment':
                                                    $statusClass = 'warning';
                                                    break;
                                                case 'cancelled':
                                                    $statusClass = 'danger';
                                                    break;
                                                default:
                                                    $statusClass = 'secondary';
                                            }
                                            ?>
                                            <span class="badge badge-<?php echo $statusClass; ?>">
                                                <?php
                                                $statusText = $transaction['status'];
                                                $statusText = str_replace('_', ' ', $statusText);
                                                echo ucfirst($statusText);
                                                ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-center gap-2 mt-3">
                        <a href="transaksi_offline.php" class="btn btn-primary">
                            <i class="fas fa-store me-1"></i> Transaksi Offline
                        </a>
                        <a href="transaksi_online.php" class="btn btn-success">
                            <i class="fas fa-globe me-1"></i> Transaksi Online
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- Quick Actions -->
            <div class="admin-card animate-fade-left">
                <div class="card-header">
                    <h3><i class="fas fa-bolt me-2 text-secondary"></i>Aksi Cepat</h3>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-6">
                            <a href="produk.php?action=add"
                                class="btn btn-primary w-100 d-flex flex-column align-items-center py-3 animate-scale delay-1">
                                <i class="fas fa-plus fa-2x mb-2"></i>
                                <span>Produk Baru</span>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="karyawan.php?action=add"
                                class="btn btn-success w-100 d-flex flex-column align-items-center py-3 animate-scale delay-2">
                                <i class="fas fa-user-plus fa-2x mb-2"></i>
                                <span>Tambah Kasir</span>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="laporan.php"
                                class="btn btn-info w-100 d-flex flex-column align-items-center py-3 animate-scale delay-3">
                                <i class="fas fa-chart-bar fa-2x mb-2"></i>
                                <span>Laporan</span>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="inventory_log.php"
                                class="btn btn-secondary w-100 d-flex flex-column align-items-center py-3 animate-scale delay-5">
                                <i class="fas fa-boxes fa-2x mb-2"></i>
                                <span>Log Stok</span>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="settings.php"
                                class="btn btn-dark w-100 d-flex flex-column align-items-center py-3 animate-scale delay-6">
                                <i class="fas fa-cog fa-2x mb-2"></i>
                                <span>Settings</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activities -->
            <div class="admin-card mt-4 animate-fade-right">
                <div class="card-header">
                    <h3><i class="fas fa-history me-2 text-primary"></i>Aktivitas Terbaru</h3>
                </div>
                <div class="card-body">
                    <div class="activity-feed" style="max-height: 300px; overflow-y: auto;">
                        <?php if (!empty($recentActivities)): ?>
                            <?php foreach ($recentActivities as $index => $activity): ?>
                                <div class="activity-item mb-3 p-3 border-start border-3 border-primary bg-light animate-on-scroll"
                                    style="transition-delay: <?php echo $index * 0.1; ?>s">
                                    <div class="d-flex justify-content-between mb-2">
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo date('H:i', strtotime($activity['created_at'])); ?>
                                        </small>
                                        <small class="badge badge-secondary">
                                            <?php echo $activity['role']; ?>
                                        </small>
                                    </div>
                                    <div class="activity-content">
                                        <strong class="d-block mb-1">
                                            <i class="fas fa-user me-1"></i>
                                            <?php echo htmlspecialchars($activity['nama_lengkap'] ?? $activity['username']); ?>
                                        </strong>
                                        <div class="text-dark mb-1"><?php echo htmlspecialchars($activity['action']); ?></div>
                                        <?php if ($activity['details']): ?>
                                            <small class="text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                <?php echo htmlspecialchars($activity['details']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-history fa-3x text-muted mb-3"></i>
                                <p class="text-muted mb-0">Belum ada aktivitas</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- System Info -->
            <div class="admin-card mt-4 animate-scale">
                <div class="card-header">
                    <h3><i class="fas fa-info-circle me-2 text-dark"></i>Info Sistem</h3>
                </div>
                <div class="card-body">
                    <div class="system-info">
                        <div class="mb-3 d-flex align-items-center">
                            <i class="fas fa-database text-primary me-3 fa-lg"></i>
                            <div>
                                <div class="fw-bold">Database</div>
                                <small class="text-muted"><?php echo explode(' ', $conn->host_info)[0]; ?></small>
                            </div>
                        </div>
                        <div class="mb-3 d-flex align-items-center">
                            <i class="fas fa-server text-success me-3 fa-lg"></i>
                            <div>
                                <div class="fw-bold">PHP Version</div>
                                <small class="text-muted"><?php echo phpversion(); ?></small>
                            </div>
                        </div>
                        <div class="mb-3 d-flex align-items-center">
                            <i class="fas fa-calendar-day text-warning me-3 fa-lg"></i>
                            <div>
                                <div class="fw-bold">Waktu Server</div>
                                <small class="text-muted"><?php echo date('H:i:s'); ?></small>
                            </div>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="fas fa-users text-info me-3 fa-lg"></i>
                            <div>
                                <div class="fw-bold">Sesi Aktif</div>
                                <small class="text-muted"><?php echo count($_SESSION); ?> sesi</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/admin-footer.php'; ?>
<script src="../../js/admin.js"></script>