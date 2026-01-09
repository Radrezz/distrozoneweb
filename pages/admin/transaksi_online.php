<?php
// pages/admin/transaksi_online.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/database.php';
require_once '../../libs/auth.php';

$auth = new Auth();

// Check admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

$userData = $auth->getCurrentUser();

// Filter parameters
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$status = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$where = ["1=1"];
$params = [];
$types = '';

if (!empty($search)) {
    $where[] = "(t.kode_transaksi LIKE ? OR c.nama_lengkap LIKE ? OR t.no_resi LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'sss';
}

if ($status !== 'all') {
    $where[] = "t.status = ?";
    $params[] = $status;
    $types .= 's';
}

$where[] = "t.tanggal_pesanan BETWEEN ? AND ?";
$params[] = $startDate . ' 00:00:00';
$params[] = $endDate . ' 23:59:59';
$types .= 'ss';

$whereClause = implode(' AND ', $where);

// Get total count
$countQuery = "
    SELECT COUNT(*) as total 
    FROM transaksi_online t
    LEFT JOIN users c ON c.id_user = t.id_customer
    WHERE {$whereClause}
";

$countStmt = $conn->prepare($countQuery);
if ($params) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalResult = $countStmt->get_result();
$totalRows = $totalResult->fetch_assoc()['total'];

// Pagination
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;
$totalPages = ceil($totalRows / $perPage);

// Get transactions
$query = "
    SELECT 
        t.*,
        c.nama_lengkap as customer_nama,
        c.username as customer_username,
        k.nama_lengkap as kasir_nama,
        COUNT(d.id_detail_online) as jumlah_item,
        SUM(d.jumlah) as total_item
    FROM transaksi_online t
    LEFT JOIN users c ON c.id_user = t.id_customer
    LEFT JOIN users k ON k.id_user = t.id_kasir
    LEFT JOIN detail_transaksi_online d ON d.id_transaksi_online = t.id_transaksi_online
    WHERE {$whereClause}
    GROUP BY t.id_transaksi_online
    ORDER BY t.tanggal_pesanan DESC
    LIMIT ? OFFSET ?
";

$params[] = $perPage;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Summary statistics
$summaryQuery = "
    SELECT 
        COUNT(*) as total_transaksi,
        SUM(total_pesanan) as total_pendapatan,
        SUM(total_ongkir) as total_ongkir,
        AVG(total_pesanan) as rata_transaksi
    FROM transaksi_online t
    WHERE {$whereClause}
";

$summaryStmt = $conn->prepare($summaryQuery);
if (count($params) > 2) {
    $summaryParams = array_slice($params, 0, count($params) - 2);
    $summaryTypes = substr($types, 0, -2);
    $summaryStmt->bind_param($summaryTypes, ...$summaryParams);
}
$summaryStmt->execute();
$summary = $summaryStmt->get_result()->fetch_assoc();

$pageTitle = 'Transaksi Online';
include '../../includes/nav-admin.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-left">
        <div>
            <p class="text-muted mb-0">Total <?php echo number_format($totalRows); ?> transaksi ditemukan</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-success" onclick="exportToExcel('transactionsTable', 'transaksi_online.xls')">
                <i class="fas fa-file-excel me-2"></i> Export Excel
            </button>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="stats-grid mb-4">
        <div class="stat-card stat-card-primary animate-scale delay-1">
            <div class="stat-icon stat-icon-primary">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <div class="stat-value"><?php echo number_format($summary['total_transaksi'] ?? 0); ?></div>
            <div class="stat-label">Total Transaksi</div>
            <div class="stat-trend">
                <i class="fas fa-chart-line me-1"></i> Periode terpilih
            </div>
        </div>

        <div class="stat-card stat-card-success animate-scale delay-2">
            <div class="stat-icon stat-icon-success">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-value">Rp <?php echo number_format($summary['total_pendapatan'] ?? 0, 0, ',', '.'); ?>
            </div>
            <div class="stat-label">Total Pendapatan</div>
            <div class="stat-trend">
                <i class="fas fa-wallet me-1"></i> Bruto penjualan
            </div>
        </div>

        <div class="stat-card stat-card-info animate-scale delay-3">
            <div class="stat-icon stat-icon-info">
                <i class="fas fa-truck"></i>
            </div>
            <div class="stat-value">Rp <?php echo number_format($summary['total_ongkir'] ?? 0, 0, ',', '.'); ?></div>
            <div class="stat-label">Total Ongkir</div>
            <div class="stat-trend">
                <i class="fas fa-shipping-fast me-1"></i> Biaya pengiriman
            </div>
        </div>

        <div class="stat-card stat-card-warning animate-scale delay-4">
            <div class="stat-icon stat-icon-warning">
                <i class="fas fa-calculator"></i>
            </div>
            <div class="stat-value">Rp <?php echo number_format($summary['rata_transaksi'] ?? 0, 0, ',', '.'); ?></div>
            <div class="stat-label">Rata-rata Transaksi</div>
            <div class="stat-trend">
                <i class="fas fa-chart-bar me-1"></i> Per transaksi
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="admin-card mb-4 animate-scale">
        <div class="card-header">
            <h3><i class="fas fa-filter me-2"></i>Filter Transaksi</h3>
        </div>
        <div class="card-body">
            <form method="GET" class="form-grid">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Mulai</label>
                        <input type="date" class="form-control" name="start_date"
                            value="<?php echo htmlspecialchars($startDate); ?>" max="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Tanggal Akhir</label>
                        <input type="date" class="form-control" name="end_date"
                            value="<?php echo htmlspecialchars($endDate); ?>" max="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending
                            </option>
                            <option value="waiting_payment" <?php echo $status === 'waiting_payment' ? 'selected' : ''; ?>>Menunggu Pembayaran</option>
                            <option value="verified" <?php echo $status === 'verified' ? 'selected' : ''; ?>>Terverifikasi
                            </option>
                            <option value="processing" <?php echo $status === 'processing' ? 'selected' : ''; ?>>Diproses
                            </option>
                            <option value="shipped" <?php echo $status === 'shipped' ? 'selected' : ''; ?>>Dikirim
                            </option>
                            <option value="delivered" <?php echo $status === 'delivered' ? 'selected' : ''; ?>>Terkirim
                            </option>
                            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Dibatalkan
                            </option>
                        </select>
                    </div>

                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter me-2"></i> Filter
                        </button>
                    </div>
                </div>

                <div class="row g-3 mt-2">
                    <div class="col-md-6">
                        <label class="form-label">Cari Kode/Customer/No Resi</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="search"
                                placeholder="Cari kode transaksi, nama customer, atau no resi..."
                                value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn btn-outline-primary" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="admin-card animate-on-scroll">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3><i class="fas fa-list me-2"></i>Daftar Transaksi Online</h3>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-primary" onclick="printElement('transactionsTable')">
                    <i class="fas fa-print me-2"></i> Print
                </button>
            </div>
        </div>

        <div class="card-body">
            <?php if (empty($transactions)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                    <p class="text-muted mb-3">Tidak ada transaksi online ditemukan</p>
                    <?php if ($search || $status !== 'all'): ?>
                        <a href="transaksi_online.php" class="btn btn-outline-primary">
                            <i class="fas fa-times me-2"></i> Hapus Filter
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table" id="transactionsTable">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Tanggal</th>
                                <th>Customer</th>
                                <th class="text-end">Jumlah Item</th>
                                <th class="text-end">Total Produk</th>
                                <th class="text-end">Ongkir</th>
                                <th>Status</th>
                                <th>No Resi</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $index => $t): ?>
                                <tr class="animate-on-scroll" style="transition-delay: <?php echo $index * 0.05; ?>s">
                                    <td>
                                        <strong><?php echo htmlspecialchars($t['kode_transaksi']); ?></strong>
                                    </td>
                                    <td>
                                        <?php echo date('d/m/Y H:i', strtotime($t['tanggal_pesanan'])); ?>
                                        <?php if ($t['tanggal_verifikasi']): ?>
                                            <br>
                                            <small class="text-muted">
                                                Verif: <?php echo date('d/m H:i', strtotime($t['tanggal_verifikasi'])); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar-sm me-2">
                                                <?php echo strtoupper(substr($t['customer_nama'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($t['customer_nama']); ?></div>
                                                <small
                                                    class="text-muted">@<?php echo htmlspecialchars($t['customer_username']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge badge-primary">
                                            <?php echo $t['jumlah_item']; ?> item
                                        </span>
                                        <?php if ($t['total_item']): ?>
                                            <br>
                                            <small class="text-muted"><?php echo $t['total_item']; ?> pcs</small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <strong class="text-primary">Rp
                                            <?php echo number_format($t['total_harga_produk'], 0, ',', '.'); ?></strong>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-success">Rp
                                            <?php echo number_format($t['total_ongkir'], 0, ',', '.'); ?></span>
                                        <br>
                                        <strong class="text-dark">Rp
                                            <?php echo number_format($t['total_pesanan'], 0, ',', '.'); ?></strong>
                                    </td>
                                    <td>
                                        <?php
                                        $statusConfig = [
                                            'pending' => ['badge-warning', 'Pending'],
                                            'waiting_payment' => ['badge-info', 'Menunggu Bayar'],
                                            'verified' => ['badge-primary', 'Terverifikasi'],
                                            'processing' => ['badge-info', 'Diproses'],
                                            'shipped' => ['badge-success', 'Dikirim'],
                                            'delivered' => ['badge-success', 'Terkirim'],
                                            'cancelled' => ['badge-danger', 'Dibatalkan']
                                        ];
                                        $statusInfo = $statusConfig[$t['status']] ?? ['badge-secondary', $t['status']];
                                        ?>
                                        <span class="badge <?php echo $statusInfo[0]; ?>">
                                            <?php echo $statusInfo[1]; ?>
                                        </span>
                                        <?php if ($t['bukti_transfer']): ?>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-receipt me-1"></i> Bukti TF
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($t['no_resi']): ?>
                                            <span class="badge badge-success"><?php echo htmlspecialchars($t['no_resi']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Belum ada</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group-vertical btn-group-sm">
                                            <button type="button" class="btn btn-info"
                                                onclick="viewTransaction(<?php echo $t['id_transaksi_online']; ?>)">
                                                <i class="fas fa-eye me-1"></i> Detail
                                            </button>
                                            <?php if ($t['status'] === 'waiting_payment' || $t['status'] === 'pending'): ?>
                                                <button type="button" class="btn btn-success"
                                                    onclick="verifyPayment(<?php echo $t['id_transaksi_online']; ?>)">
                                                    <i class="fas fa-check me-1"></i> Verifikasi
                                                </button>
                                            <?php elseif ($t['status'] === 'verified' || $t['status'] === 'processing'): ?>
                                                <button type="button" class="btn btn-primary"
                                                    onclick="updateShipping(<?php echo $t['id_transaksi_online']; ?>)">
                                                    <i class="fas fa-truck me-1"></i> Update Pengiriman
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link"
                                    href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link"
                                        href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link"
                                    href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function exportToExcel(tableId, filename) {
        var table = document.getElementById(tableId);
        var html = table.outerHTML;
        var blob = new Blob([html], { type: 'application/vnd.ms-excel' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = filename;
        a.click();
    }

    function printElement(elementId) {
        var printContent = document.getElementById(elementId).outerHTML;
        var originalContent = document.body.innerHTML;

        document.body.innerHTML = printContent;
        window.print();
        document.body.innerHTML = originalContent;
        window.location.reload();
    }

    function viewTransaction(id) {
        window.open('transaksi_online_detail.php?id=' + id, '_blank');
    }

    function verifyPayment(id) {
        if (confirm('Verifikasi pembayaran untuk transaksi ini?')) {
            window.location.href = 'transaksi_online_action.php?action=verify&id=' + id;
        }
    }

    function updateShipping(id) {
        var noResi = prompt('Masukkan nomor resi pengiriman:');
        if (noResi) {
            window.location.href = 'transaksi_online_action.php?action=update_shipping&id=' + id + '&no_resi=' + encodeURIComponent(noResi);
        }
    }
</script>

<?php include '../../includes/admin-footer.php'; ?>
<script src="../../js/admin.js"></script>