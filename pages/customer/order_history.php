<?php
// pages/customer/order_history.php
require_once '../../config/database.php';

// Check if user is logged in as customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../../index.php');
    exit();
}

$customerId = $_SESSION['user_id'];

// Get customer data
$customerData = [];
$stmt = $conn->prepare("SELECT * FROM users WHERE id_user = ?");
$stmt->bind_param("i", $customerId);
$stmt->execute();
$customerData = $stmt->get_result()->fetch_assoc();

// Pagination
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Filters
$status = $_GET['status'] ?? 'all';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$where = ["id_customer = ?"];
$params = [$customerId];
$types = 'i';

if ($status !== 'all') {
    $where[] = "status = ?";
    $params[] = $status;
    $types .= 's';
}

if (!empty($dateFrom)) {
    $where[] = "DATE(tanggal_pesanan) >= ?";
    $params[] = $dateFrom;
    $types .= 's';
}

if (!empty($dateTo)) {
    $where[] = "DATE(tanggal_pesanan) <= ?";
    $params[] = $dateTo;
    $types .= 's';
}

if (!empty($search)) {
    $where[] = "(kode_transaksi LIKE ? OR alamat_pengiriman LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss';
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM transaksi_online {$whereClause}";
$countStmt = $conn->prepare($countQuery);
$countStmt->bind_param($types, ...$params);
$countStmt->execute();
$totalResult = $countStmt->get_result();
$totalRows = $totalResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $perPage);

// Get orders
$query = "
    SELECT * FROM transaksi_online 
    {$whereClause}
    ORDER BY tanggal_pesanan DESC 
    LIMIT ? OFFSET ?
";

$params[] = $perPage;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get order statistics
$orderStats = [];
$statsQuery = "
    SELECT status, COUNT(*) as count 
    FROM transaksi_online 
    WHERE id_customer = ?
    GROUP BY status
";
$statsStmt = $conn->prepare($statsQuery);
$statsStmt->bind_param("i", $customerId);
$statsStmt->execute();
$statsResult = $statsStmt->get_result();
while ($row = $statsResult->fetch_assoc()) {
    $orderStats[$row['status']] = $row['count'];
}
$orderStats['total'] = array_sum($orderStats);
?>
<?php
$pageTitle = 'Riwayat Pesanan';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Riwayat Pesanan</h1>
        <div>
            <span class="badge bg-primary">Total: <?php echo $orderStats['total']; ?> pesanan</span>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-2 col-sm-4 col-6 mb-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Menunggu
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $orderStats['pending'] ?? 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-2 col-sm-4 col-6 mb-3">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Diproses
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $orderStats['processing'] ?? 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-sync-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-2 col-sm-4 col-6 mb-3">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Dikirim
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $orderStats['shipped'] ?? 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-truck fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-2 col-sm-4 col-6 mb-3">
            <div class="card border-left-dark shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-dark text-uppercase mb-1">
                                Sampai
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $orderStats['delivered'] ?? 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-2 col-sm-4 col-6 mb-3">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Batal
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $orderStats['cancelled'] ?? 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-2 col-sm-4 col-6 mb-3">
            <div class="card border-left-secondary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">
                                Total Belanja
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php
                                $totalSpentQuery = "
                                    SELECT COALESCE(SUM(total_pesanan), 0) as total 
                                    FROM transaksi_online 
                                    WHERE id_customer = ? 
                                    AND status IN ('delivered', 'shipped')
                                ";
                                $totalStmt = $conn->prepare($totalSpentQuery);
                                $totalStmt->bind_param("i", $customerId);
                                $totalStmt->execute();
                                $totalResult = $totalStmt->get_result();
                                $totalSpent = $totalResult->fetch_assoc()['total'];
                                ?>
                                <?php echo floor($totalSpent / 100000); ?>K
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Status Pesanan</label>
                    <select class="form-select" name="status">
                        <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                        <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Menunggu</option>
                        <option value="waiting_payment" <?php echo $status === 'waiting_payment' ? 'selected' : ''; ?>>
                            Menunggu Bayar</option>
                        <option value="verified" <?php echo $status === 'verified' ? 'selected' : ''; ?>>Terverifikasi
                        </option>
                        <option value="processing" <?php echo $status === 'processing' ? 'selected' : ''; ?>>Diproses
                        </option>
                        <option value="shipped" <?php echo $status === 'shipped' ? 'selected' : ''; ?>>Dikirim</option>
                        <option value="delivered" <?php echo $status === 'delivered' ? 'selected' : ''; ?>>Sampai</option>
                        <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Dibatalkan
                        </option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Dari Tanggal</label>
                    <input type="date" class="form-control" name="date_from"
                        value="<?php echo htmlspecialchars($dateFrom); ?>" max="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" class="form-control" name="date_to"
                        value="<?php echo htmlspecialchars($dateTo); ?>" max="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Cari Kode/Alamat</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Kode transaksi atau alamat"
                            value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-outline-primary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>

                <div class="col-md-12 mt-3">
                    <div class="d-flex justify-content-between">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Terapkan Filter
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="resetFilters()">
                            <i class="fas fa-redo"></i> Reset Filter
                        </button>
                        <div class="text-muted">
                            Menampilkan <?php echo count($orders); ?> dari <?php echo $totalRows; ?> pesanan
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="card shadow">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-history"></i> Daftar Pesanan
            </h6>
            <div>
                <button class="btn btn-sm btn-success" onclick="printOrders()">
                    <i class="fas fa-print"></i> Cetak
                </button>
            </div>
        </div>

        <div class="card-body">
            <?php if (empty($orders)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-shopping-bag fa-4x text-muted mb-3"></i>
                    <h4>Tidak ada pesanan ditemukan</h4>
                    <p class="text-muted mb-4">Mulai belanja untuk melihat riwayat pesanan Anda</p>
                    <a href="produk.php" class="btn btn-primary">
                        <i class="fas fa-store"></i> Mulai Belanja
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Kode Transaksi</th>
                                <th>Tanggal Pesan</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Resi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                // Get order items count
                                $itemsQuery = "
                                SELECT COUNT(*) as count, SUM(jumlah) as total_qty 
                                FROM detail_transaksi_online 
                                WHERE id_transaksi_online = ?
                            ";
                                $itemsStmt = $conn->prepare($itemsQuery);
                                $itemsStmt->bind_param("i", $order['id_transaksi_online']);
                                $itemsStmt->execute();
                                $itemsResult = $itemsStmt->get_result();
                                $itemsData = $itemsResult->fetch_assoc();
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($order['kode_transaksi']); ?></strong>
                                        <?php if ($order['verified_by']): ?>
                                            <br>
                                            <small class="text-muted">
                                                Diverifikasi oleh: <?php echo $order['verified_by']; ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo date('d/m/Y', strtotime($order['tanggal_pesanan'])); ?>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo date('H:i', strtotime($order['tanggal_pesanan'])); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php echo $itemsData['count']; ?> produk
                                        <br>
                                        <small class="text-muted">
                                            <?php echo $itemsData['total_qty']; ?> pcs
                                        </small>
                                    </td>
                                    <td>
                                        <strong>Rp <?php echo number_format($order['total_pesanan'], 0, ',', '.'); ?></strong>
                                        <br>
                                        <small class="text-muted">
                                            Produk: Rp <?php echo number_format($order['total_harga_produk'], 0, ',', '.'); ?>
                                            <br>
                                            Ongkir: Rp <?php echo number_format($order['total_ongkir'], 0, ',', '.'); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = '';
                                        $statusText = '';
                                        switch ($order['status']) {
                                            case 'pending':
                                                $statusClass = 'warning';
                                                $statusText = 'Menunggu';
                                                break;
                                            case 'waiting_payment':
                                                $statusClass = 'info';
                                                $statusText = 'Menunggu Bayar';
                                                break;
                                            case 'verified':
                                                $statusClass = 'primary';
                                                $statusText = 'Terverifikasi';
                                                break;
                                            case 'processing':
                                                $statusClass = 'secondary';
                                                $statusText = 'Diproses';
                                                break;
                                            case 'shipped':
                                                $statusClass = 'success';
                                                $statusText = 'Dikirim';
                                                break;
                                            case 'delivered':
                                                $statusClass = 'dark';
                                                $statusText = 'Sampai';
                                                break;
                                            case 'cancelled':
                                                $statusClass = 'danger';
                                                $statusText = 'Dibatalkan';
                                                break;
                                            default:
                                                $statusClass = 'light';
                                                $statusText = $order['status'];
                                        }
                                        ?>
                                        <span class="badge bg-<?php echo $statusClass; ?>">
                                            <?php echo $statusText; ?>
                                        </span>
                                        <?php if ($order['tanggal_verifikasi']): ?>
                                            <br>
                                            <small class="text-muted">
                                                Verif: <?php echo date('d/m/Y', strtotime($order['tanggal_verifikasi'])); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($order['no_resi']): ?>
                                            <code><?php echo htmlspecialchars($order['no_resi']); ?></code>
                                            <br>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($order['wilayah_pengiriman']); ?>
                                            </small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="order_detail.php?id=<?php echo $order['id_transaksi_online']; ?>"
                                                class="btn btn-info" title="Detail">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($order['status'] === 'pending' || $order['status'] === 'waiting_payment'): ?>
                                                <button class="btn btn-warning"
                                                    onclick="cancelOrder(<?php echo $order['id_transaksi_online']; ?>, '<?php echo htmlspecialchars($order['kode_transaksi']); ?>')"
                                                    title="Batalkan">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($order['status'] === 'delivered'): ?>
                                                <button class="btn btn-success"
                                                    onclick="downloadInvoice(<?php echo $order['id_transaksi_online']; ?>)"
                                                    title="Invoice">
                                                    <i class="fas fa-file-invoice"></i>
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
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link"
                                    href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query($_GET); ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query($_GET); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link"
                                    href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query($_GET); ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Order Statistics Chart -->
    <div class="card shadow mt-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-chart-bar"></i> Statistik Pesanan
            </h6>
        </div>
        <div class="card-body">
            <canvas id="ordersChart" height="100"></canvas>
        </div>
    </div>
</div>

<!-- Cancel Order Modal -->
<div class="modal fade" id="cancelOrderModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Batalkan Pesanan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin membatalkan pesanan <strong id="orderCode"></strong>?</p>
                <p class="text-danger"><small>Pesanan yang sudah dibatalkan tidak dapat dikembalikan.</small></p>
                <div class="mb-3">
                    <label class="form-label">Alasan Pembatalan</label>
                    <textarea class="form-control" id="cancelReason" rows="3"
                        placeholder="Berikan alasan pembatalan pesanan..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="confirmCancel">Ya, Batalkan Pesanan</button>
            </div>
        </div>
    </div>
</div>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<?php include '../../includes/footer.php'; ?>

<script>
    let cancelOrderId = null;

    // Reset filters
    function resetFilters() {
        window.location.href = 'order_history.php';
    }

    // Print orders
    function printOrders() {
        const printContent = document.querySelector('.card.shadow').outerHTML;
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
        <html>
        <head>
            <title>Riwayat Pesanan - DistroZone</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                th { background: #f8f9fa; border: 1px solid #dee2e6; padding: 8px; }
                td { border: 1px solid #dee2e6; padding: 8px; }
                .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; }
                .bg-warning { background: #ffc107; }
                .bg-success { background: #28a745; color: white; }
                .bg-danger { background: #dc3545; color: white; }
                .text-center { text-align: center; }
                .text-end { text-align: right; }
                @media print {
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <h2>Riwayat Pesanan - <?php echo htmlspecialchars($customerData['nama_lengkap']); ?></h2>
            <p>Tanggal cetak: ${new Date().toLocaleDateString('id-ID')}</p>
            ${printContent}
        </body>
        </html>
    `);
        printWindow.document.close();
        printWindow.print();
    }

    // Cancel order
    function cancelOrder(orderId, orderCode) {
        cancelOrderId = orderId;
        document.getElementById('orderCode').textContent = orderCode;
        new bootstrap.Modal(document.getElementById('cancelOrderModal')).show();
    }

    // Confirm cancel
    document.getElementById('confirmCancel').addEventListener('click', function () {
        const reason = document.getElementById('cancelReason').value;

        if (!reason.trim()) {
            alert('Silakan berikan alasan pembatalan');
            return;
        }

        // Send cancel request
        fetch('cancel_order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                orderId: cancelOrderId,
                reason: reason
            })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Pesanan berhasil dibatalkan');
                    location.reload();
                } else {
                    alert('Gagal membatalkan pesanan: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Terjadi kesalahan: ' + error);
            })
            .finally(() => {
                bootstrap.Modal.getInstance(document.getElementById('cancelOrderModal')).hide();
            });
    });

    // Download invoice
    function downloadInvoice(orderId) {
        window.open(`invoice.php?id=${orderId}`, '_blank');
    }

    // Orders chart
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('ordersChart').getContext('2d');

        // Get last 6 months
        const months = [];
        const monthData = [];

        for (let i = 5; i >= 0; i--) {
            const date = new Date();
            date.setMonth(date.getMonth() - i);
            months.push(date.toLocaleDateString('id-ID', { month: 'short' }));

            // In real app, fetch data for each month
            monthData.push(Math.floor(Math.random() * 10) + 1);
        }

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Jumlah Pesanan',
                    data: monthData,
                    borderColor: '#4e73df',
                    backgroundColor: 'rgba(78, 115, 223, 0.05)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                }
            }
        });
    });
</script>

<style>
    .card {
        border: 1px solid #e3e6f0;
        border-radius: 10px;
    }

    .card-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid #e3e6f0;
    }

    .table th {
        font-weight: 600;
        color: #452829;
        border-bottom: 2px solid #452829;
    }

    .badge {
        font-size: 0.75em;
        padding: 5px 10px;
        border-radius: 20px;
    }

    .btn-group-sm>.btn {
        padding: 0.25rem 0.5rem;
    }

    .page-item.active .page-link {
        background-color: #452829;
        border-color: #452829;
    }

    .page-link {
        color: #452829;
    }

    .page-link:hover {
        color: #57595B;
    }

    .border-left-primary {
        border-left: 4px solid #4e73df !important;
    }

    .border-left-success {
        border-left: 4px solid #1cc88a !important;
    }

    .border-left-info {
        border-left: 4px solid #36b9cc !important;
    }

    .border-left-warning {
        border-left: 4px solid #f6c23e !important;
    }

    .border-left-danger {
        border-left: 4px solid #e74a3b !important;
    }

    .border-left-secondary {
        border-left: 4px solid #858796 !important;
    }

    .border-left-dark {
        border-left: 4px solid #5a5c69 !important;
    }

    .text-xs {
        font-size: 0.7rem !important;
    }

    .font-weight-bold {
        font-weight: 700 !important;
    }

    .text-uppercase {
        text-transform: uppercase !important;
    }

    .text-gray-800 {
        color: #5a5c69 !important;
    }

    .text-gray-300 {
        color: #dddfeb !important;
    }
</style>