<?php
// pages/admin/inventory_log.php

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
$tipe = $_GET['tipe'] ?? 'all';
$produk = $_GET['produk'] ?? 'all';
$user = $_GET['user'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$where = ["1=1"];
$params = [];
$types = '';

if (!empty($search)) {
    $where[] = "(p.kode_produk LIKE ? OR p.merek_kaos LIKE ? OR u.nama_lengkap LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'sss';
}

if ($tipe !== 'all') {
    $where[] = "il.tipe = ?";
    $params[] = $tipe;
    $types .= 's';
}

if ($produk !== 'all') {
    $where[] = "il.id_produk = ?";
    $params[] = $produk;
    $types .= 'i';
}

if ($user !== 'all') {
    $where[] = "il.created_by = ?";
    $params[] = $user;
    $types .= 'i';
}

$where[] = "il.created_at BETWEEN ? AND ?";
$params[] = $startDate . ' 00:00:00';
$params[] = $endDate . ' 23:59:59';
$types .= 'ss';

$whereClause = implode(' AND ', $where);

// Get total count
$countQuery = "
    SELECT COUNT(*) as total 
    FROM inventory_log il
    LEFT JOIN produk p ON p.id_produk = il.id_produk
    LEFT JOIN users u ON u.id_user = il.created_by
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
$perPage = 15;
$offset = ($page - 1) * $perPage;
$totalPages = ceil($totalRows / $perPage);

// Get inventory logs
$query = "
    SELECT 
        il.*,
        p.kode_produk,
        p.merek_kaos,
        p.tipe_kaos,
        p.ukuran,
        u.nama_lengkap as user_nama,
        u.username as user_username,
        u.role as user_role
    FROM inventory_log il
    LEFT JOIN produk p ON p.id_produk = il.id_produk
    LEFT JOIN users u ON u.id_user = il.created_by
    WHERE {$whereClause}
    ORDER BY il.created_at DESC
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
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get produk list for filter
$produkList = [];
$produkQuery = $conn->query("SELECT id_produk, kode_produk, merek_kaos FROM produk WHERE status != 'discontinued' ORDER BY merek_kaos");
if ($produkQuery) {
    $produkList = $produkQuery->fetch_all(MYSQLI_ASSOC);
}

// Get user list for filter
$userList = [];
$userQuery = $conn->query("SELECT id_user, username, nama_lengkap, role FROM users WHERE status = 'active' ORDER BY nama_lengkap");
if ($userQuery) {
    $userList = $userQuery->fetch_all(MYSQLI_ASSOC);
}

// Summary statistics
$summaryQuery = "
    SELECT 
        COUNT(*) as total_log,
        SUM(CASE WHEN il.tipe = 'in' THEN il.jumlah ELSE 0 END) as total_in,
        SUM(CASE WHEN il.tipe = 'out' THEN il.jumlah ELSE 0 END) as total_out,
        SUM(CASE WHEN il.tipe = 'adjust' THEN ABS(il.jumlah) ELSE 0 END) as total_adjust
    FROM inventory_log il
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

$pageTitle = 'Log Stok Inventory';
include '../../includes/nav-admin.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-left">
        <div>
            <p class="text-muted mb-0">Total <?php echo number_format($totalRows); ?> log ditemukan</p>
        </div>
        <div class="d-flex gap-2">
            <a href="produk.php" class="btn btn-primary">
                <i class="fas fa-box me-2"></i> Kelola Produk
            </a>
            <button class="btn btn-success" onclick="exportToExcel('logsTable', 'inventory_log.xls')">
                <i class="fas fa-file-excel me-2"></i> Export Excel
            </button>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="stats-grid mb-4">
        <div class="stat-card stat-card-primary animate-scale delay-1">
            <div class="stat-icon stat-icon-primary">
                <i class="fas fa-history"></i>
            </div>
            <div class="stat-value"><?php echo number_format($summary['total_log'] ?? 0); ?></div>
            <div class="stat-label">Total Log</div>
            <div class="stat-trend">
                <i class="fas fa-chart-line me-1"></i> Periode terpilih
            </div>
        </div>

        <div class="stat-card stat-card-success animate-scale delay-2">
            <div class="stat-icon stat-icon-success">
                <i class="fas fa-arrow-down"></i>
            </div>
            <div class="stat-value"><?php echo number_format($summary['total_in'] ?? 0); ?></div>
            <div class="stat-label">Stok Masuk</div>
            <div class="stat-trend trend-positive">
                <i class="fas fa-plus-circle me-1"></i> Penambahan
            </div>
        </div>

        <div class="stat-card stat-card-danger animate-scale delay-3">
            <div class="stat-icon stat-icon-danger">
                <i class="fas fa-arrow-up"></i>
            </div>
            <div class="stat-value"><?php echo number_format($summary['total_out'] ?? 0); ?></div>
            <div class="stat-label">Stok Keluar</div>
            <div class="stat-trend trend-negative">
                <i class="fas fa-minus-circle me-1"></i> Pengurangan
            </div>
        </div>

        <div class="stat-card stat-card-warning animate-scale delay-4">
            <div class="stat-icon stat-icon-warning">
                <i class="fas fa-exchange-alt"></i>
            </div>
            <div class="stat-value"><?php echo number_format($summary['total_adjust'] ?? 0); ?></div>
            <div class="stat-label">Penyesuaian</div>
            <div class="stat-trend">
                <i class="fas fa-sync-alt me-1"></i> Adjustment
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="admin-card mb-4 animate-scale">
        <div class="card-header">
            <h3><i class="fas fa-filter me-2"></i>Filter Log Stok</h3>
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
                        <label class="form-label">Tipe</label>
                        <select class="form-select" name="tipe">
                            <option value="all" <?php echo $tipe === 'all' ? 'selected' : ''; ?>>Semua Tipe</option>
                            <option value="in" <?php echo $tipe === 'in' ? 'selected' : ''; ?>>Masuk</option>
                            <option value="out" <?php echo $tipe === 'out' ? 'selected' : ''; ?>>Keluar</option>
                            <option value="adjust" <?php echo $tipe === 'adjust' ? 'selected' : ''; ?>>Penyesuaian
                            </option>
                            <option value="opname" <?php echo $tipe === 'opname' ? 'selected' : ''; ?>>Opname</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Produk</label>
                        <select class="form-select" name="produk">
                            <option value="all" <?php echo $produk === 'all' ? 'selected' : ''; ?>>Semua Produk</option>
                            <?php foreach ($produkList as $p): ?>
                                <option value="<?php echo $p['id_produk']; ?>" <?php echo $produk == $p['id_produk'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($p['kode_produk'] . ' - ' . $p['merek_kaos']); ?>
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
                    <div class="col-md-4">
                        <label class="form-label">User</label>
                        <select class="form-select" name="user">
                            <option value="all" <?php echo $user === 'all' ? 'selected' : ''; ?>>Semua User</option>
                            <?php foreach ($userList as $u): ?>
                                <option value="<?php echo $u['id_user']; ?>" <?php echo $user == $u['id_user'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($u['nama_lengkap'] . ' (' . $u['role'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Cari Kode/Nama Produk/User</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="search"
                                placeholder="Cari kode, nama produk, atau user..."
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

    <!-- Inventory Logs Table -->
    <div class="admin-card animate-on-scroll">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3><i class="fas fa-list me-2"></i>Daftar Log Stok</h3>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-primary" onclick="printElement('logsTable')">
                    <i class="fas fa-print me-2"></i> Print
                </button>
            </div>
        </div>

        <div class="card-body">
            <?php if (empty($logs)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-boxes fa-3x text-muted mb-3"></i>
                    <p class="text-muted mb-3">Tidak ada log stok ditemukan</p>
                    <?php if ($search || $tipe !== 'all' || $produk !== 'all' || $user !== 'all'): ?>
                        <a href="inventory_log.php" class="btn btn-outline-primary">
                            <i class="fas fa-times me-2"></i> Hapus Filter
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table" id="logsTable">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Produk</th>
                                <th>Tipe</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Stok Sebelum</th>
                                <th class="text-end">Stok Sesudah</th>
                                <th>User</th>
                                <th>Keterangan</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $index => $log): ?>
                                <tr class="animate-on-scroll" style="transition-delay: <?php echo $index * 0.05; ?>s">
                                    <td>
                                        <?php echo date('d/m/Y', strtotime($log['created_at'])); ?>
                                        <br>
                                        <small
                                            class="text-muted"><?php echo date('H:i:s', strtotime($log['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="product-avatar-sm me-2">
                                                <i class="fas fa-tshirt"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($log['kode_produk']); ?></div>
                                                <small
                                                    class="text-muted"><?php echo htmlspecialchars($log['merek_kaos']); ?></small>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo $log['tipe_kaos'] == 'lengan_panjang' ? 'L. Panjang' : 'L. Pendek'; ?>
                                                    - <?php echo $log['ukuran']; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        $tipeConfig = [
                                            'in' => ['badge-success', 'Masuk', 'fas fa-arrow-down'],
                                            'out' => ['badge-danger', 'Keluar', 'fas fa-arrow-up'],
                                            'adjust' => ['badge-warning', 'Adjust', 'fas fa-exchange-alt'],
                                            'opname' => ['badge-info', 'Opname', 'fas fa-clipboard-check']
                                        ];
                                        $tipeInfo = $tipeConfig[$log['tipe']] ?? ['badge-secondary', $log['tipe'], 'fas fa-question'];
                                        ?>
                                        <span class="badge <?php echo $tipeInfo[0]; ?>">
                                            <i class="<?php echo $tipeInfo[2]; ?> me-1"></i>
                                            <?php echo $tipeInfo[1]; ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($log['tipe'] === 'adjust'): ?>
                                            <span class="fw-bold text-warning">
                                                <?php echo ($log['jumlah'] > 0 ? '+' : '') . $log['jumlah']; ?>
                                            </span>
                                        <?php elseif ($log['tipe'] === 'in'): ?>
                                            <span class="fw-bold text-success">
                                                +<?php echo $log['jumlah']; ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="fw-bold text-danger">
                                                -<?php echo $log['jumlah']; ?>
                                            </span>
                                        <?php endif; ?>
                                        <br>
                                        <small class="text-muted">pcs</small>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-muted"><?php echo $log['stok_sebelum']; ?> pcs</span>
                                    </td>
                                    <td class="text-end">
                                        <span
                                            class="fw-bold <?php echo $log['stok_sesudah'] <= 0 ? 'text-danger' : 'text-success'; ?>">
                                            <?php echo $log['stok_sesudah']; ?> pcs
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar-sm me-2">
                                                <?php echo strtoupper(substr($log['user_nama'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($log['user_nama']); ?></div>
                                                <small
                                                    class="text-muted">@<?php echo htmlspecialchars($log['user_username']); ?></small>
                                                <br>
                                                <small class="badge badge-secondary"><?php echo $log['user_role']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($log['keterangan']): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($log['keterangan']); ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-info"
                                            onclick="viewLogDetail(<?php echo $log['id_log']; ?>)">
                                            <i class="fas fa-info-circle me-1"></i> Detail
                                        </button>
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

    function viewLogDetail(id) {
        // Open log detail modal or page
        window.open('inventory_log_detail.php?id=' + id, '_blank');
    }
</script>

<?php include '../../includes/admin-footer.php'; ?>
<script src="../../js/admin.js"></script>