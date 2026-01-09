<?php
// pages/admin/transaksi_offline.php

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
$kasir = $_GET['kasir'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$where = ["1=1"];
$params = [];
$types = '';

if (!empty($search)) {
    $where[] = "(t.kode_transaksi LIKE ? OR u.nama_lengkap LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss';
}

if ($status !== 'all') {
    $where[] = "t.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($kasir !== 'all') {
    $where[] = "t.id_kasir = ?";
    $params[] = $kasir;
    $types .= 'i';
}

$where[] = "t.tanggal_transaksi BETWEEN ? AND ?";
$params[] = $startDate . ' 00:00:00';
$params[] = $endDate . ' 23:59:59';
$types .= 'ss';

$whereClause = implode(' AND ', $where);

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM transaksi_offline t WHERE {$whereClause}";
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
        u.nama_lengkap as kasir_nama,
        u.username as kasir_username,
        COUNT(d.id_detail) as jumlah_item,
        SUM(d.jumlah) as total_item
    FROM transaksi_offline t
    LEFT JOIN users u ON u.id_user = t.id_kasir
    LEFT JOIN detail_transaksi_offline d ON d.id_transaksi = t.id_transaksi
    WHERE {$whereClause}
    GROUP BY t.id_transaksi
    ORDER BY t.tanggal_transaksi DESC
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

// Get kasir list for filter
$kasirList = [];
$kasirQuery = $conn->query("SELECT id_user, username, nama_lengkap FROM users WHERE role = 'kasir' AND status = 'active' ORDER BY nama_lengkap");
if ($kasirQuery) {
    $kasirList = $kasirQuery->fetch_all(MYSQLI_ASSOC);
}

// Summary statistics
$summaryQuery = "
    SELECT 
        COUNT(*) as total_transaksi,
        SUM(total_harga) as total_pendapatan,
        SUM(total_pokok) as total_pokok,
        SUM(total_harga - total_pokok) as total_laba,
        AVG(total_harga - total_pokok) as rata_laba
    FROM transaksi_offline t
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

$pageTitle = 'Transaksi Offline';
include '../../includes/nav-admin.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-left">
        <div>
            <p class="text-muted mb-0">Total <?php echo number_format($totalRows); ?> transaksi ditemukan</p>
        </div>
        <div class="d-flex gap-2">
            <a href="../kasir/pos.php" class="btn btn-primary" target="_blank">
                <i class="fas fa-cash-register me-2"></i> Kasir POS
            </a>
            <button class="btn btn-success" onclick="exportToExcel('transactionsTable', 'transaksi_offline.xls')">
                <i class="fas fa-file-excel me-2"></i> Export Excel
            </button>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="stats-grid mb-4">
        <div class="stat-card stat-card-primary animate-scale delay-1">
            <div class="stat-icon stat-icon-primary">
                <i class="fas fa-shopping-cart"></i>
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
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-value">Rp <?php echo number_format($summary['total_laba'] ?? 0, 0, ',', '.'); ?></div>
            <div class="stat-label">Total Laba</div>
            <div class="stat-trend trend-positive">
                <i class="fas fa-arrow-up me-1"></i> Net profit
            </div>
        </div>

        <div class="stat-card stat-card-warning animate-scale delay-4">
            <div class="stat-icon stat-icon-warning">
                <i class="fas fa-percentage"></i>
            </div>
            <div class="stat-value">
                <?php echo number_format(($summary['total_pokok'] ?? 0) > 0 ? ($summary['total_laba'] / $summary['total_pokok']) * 100 : 0, 2); ?>%
            </div>
            <div class="stat-label">Margin Laba</div>
            <div class="stat-trend">
                <i class="fas fa-chart-pie me-1"></i> Profit margin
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

                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Selesai
                            </option>
                            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending
                            </option>
                            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Dibatalkan
                            </option>
                            <option value="refunded" <?php echo $status === 'refunded' ? 'selected' : ''; ?>>Refund
                            </option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Kasir</label>
                        <select class="form-select" name="kasir">
                            <option value="all" <?php echo $kasir === 'all' ? 'selected' : ''; ?>>Semua Kasir</option>
                            <?php foreach ($kasirList as $k): ?>
                                <option value="<?php echo $k['id_user']; ?>" <?php echo $kasir == $k['id_user'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($k['nama_lengkap']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter me-2"></i> Filter
                        </button>
                    </div>
                </div>

                <div class="row g-3 mt-2">
                    <div class="col-md-6">
                        <label class="form-label">Cari Kode/Nama Kasir</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="search"
                                placeholder="Cari kode transaksi atau nama kasir..."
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
            <h3><i class="fas fa-list me-2"></i>Daftar Transaksi</h3>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-primary" onclick="printElement('transactionsTable')">
                    <i class="fas fa-print me-2"></i> Print
                </button>
            </div>
        </div>

        <div class="card-body">
            <?php if (empty($transactions)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                    <p class="text-muted mb-3">Tidak ada transaksi ditemukan</p>
                    <?php if ($search || $status !== 'all' || $kasir !== 'all'): ?>
                        <a href="transaksi_offline.php" class="btn btn-outline-primary">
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
                                <th>Kasir</th>
                                <th class="text-end">Jumlah Item</th>
                                <th class="text-end">Total Harga</th>
                                <th class="text-end">Laba</th>
                                <th>Metode Bayar</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $index => $t): ?>
                                <tr class="animate-on-scroll" style="transition-delay: <?php echo $index * 0.05; ?>s">
                                    <td>
                                        <strong><?php echo htmlspecialchars($t['kode_transaksi']); ?></strong>
                                        <?php if ($t['is_draft']): ?>
                                            <span class="badge badge-warning ms-1">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo date('d/m/Y H:i', strtotime($t['tanggal_transaksi'])); ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar-sm me-2">
                                                <?php echo strtoupper(substr($t['kasir_nama'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($t['kasir_nama']); ?></div>
                                                <small
                                                    class="text-muted">@<?php echo htmlspecialchars($t['kasir_username']); ?></small>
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
                                            <?php echo number_format($t['total_harga'], 0, ',', '.'); ?></strong>
                                        <br>
                                        <small class="text-muted">
                                            Bayar: Rp <?php echo number_format($t['jumlah_bayar'], 0, ',', '.'); ?>
                                        </small>
                                        <?php if ($t['jumlah_kembali'] > 0): ?>
                                            <br>
                                            <small class="text-success">
                                                Kembali: Rp <?php echo number_format($t['jumlah_kembali'], 0, ',', '.'); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <span class="fw-bold text-success">
                                            Rp <?php echo number_format($t['total_harga'] - $t['total_pokok'], 0, ',', '.'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $methodBadge = [
                                            'tunai' => 'badge-success',
                                            'qris' => 'badge-primary',
                                            'transfer' => 'badge-info'
                                        ][$t['metode_bayar']] ?? 'badge-secondary';
                                        ?>
                                        <span class="badge <?php echo $methodBadge; ?>">
                                            <?php echo ucfirst($t['metode_bayar']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $statusBadge = [
                                            'completed' => 'badge-success',
                                            'pending' => 'badge-warning',
                                            'cancelled' => 'badge-danger',
                                            'refunded' => 'badge-secondary'
                                        ][$t['status']] ?? 'badge-secondary';
                                        ?>
                                        <span class="badge <?php echo $statusBadge; ?>">
                                            <?php echo ucfirst($t['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group-vertical btn-group-sm">
                                            <button type="button" class="btn btn-info"
                                                onclick="viewTransaction(<?php echo $t['id_transaksi']; ?>)">
                                                <i class="fas fa-eye me-1"></i> Detail
                                            </button>
                                            <?php if ($t['struk_path']): ?>
                                                <a href="<?php echo htmlspecialchars($t['struk_path']); ?>"
                                                    class="btn btn-secondary" target="_blank">
                                                    <i class="fas fa-receipt me-1"></i> Struk
                                                </a>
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
        // Open transaction detail modal or page
        window.open('transaksi_detail.php?id=' + id, '_blank');
    }
</script>

<?php include '../../includes/admin-footer.php'; ?>
<script src="../../js/admin.js"></script>