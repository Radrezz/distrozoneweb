<?php
// pages/admin/laporan.php
require_once '../../config/database.php';
require_once '../../libs/auth.php';

$auth = new Auth();
checkRole('admin');
$userData = $auth->getCurrentUser();

// Date range
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$reportType = $_GET['type'] ?? 'daily';

// Validate dates
if (strtotime($startDate) > strtotime($endDate)) {
    $temp = $startDate;
    $startDate = $endDate;
    $endDate = $temp;
}

// Get sales report
$salesData = [];
if ($reportType === 'daily') {
    $query = "
        SELECT 
            DATE(tanggal_transaksi) as date,
            COUNT(*) as transaction_count,
            SUM(total_harga) as total_income,
            SUM(total_pokok) as total_cost,
            SUM(total_harga - total_pokok) as total_profit
        FROM transaksi_offline 
        WHERE tanggal_transaksi BETWEEN ? AND ?
            AND status = 'completed'
        GROUP BY DATE(tanggal_transaksi)
        ORDER BY date DESC
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $startDate, $endDate);
    $stmt->execute();
    $salesData = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get top products
$topProducts = [];
$query = "
    SELECT 
        p.merek_kaos,
        p.kode_produk,
        SUM(dto.jumlah) as total_sold,
        SUM(dto.subtotal) as total_revenue,
        SUM(dto.subtotal_pokok) as total_cost,
        SUM(dto.laba) as total_profit
    FROM detail_transaksi_offline dto
    JOIN produk p ON p.id_produk = dto.id_produk
    JOIN transaksi_offline t ON t.id_transaksi = dto.id_transaksi
    WHERE t.tanggal_transaksi BETWEEN ? AND ?
        AND t.status = 'completed'
    GROUP BY p.id_produk
    ORDER BY total_sold DESC
    LIMIT 10
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();
$topProducts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get top kasir
$topKasir = [];
$query = "
    SELECT 
        u.nama_lengkap,
        u.username,
        COUNT(t.id_transaksi) as transaction_count,
        SUM(t.total_harga) as total_income
    FROM transaksi_offline t
    JOIN users u ON u.id_user = t.id_kasir
    WHERE t.tanggal_transaksi BETWEEN ? AND ?
        AND t.status = 'completed'
    GROUP BY u.id_user
    ORDER BY total_income DESC
    LIMIT 10
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();
$topKasir = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Summary statistics
$summary = [
    'total_transactions' => 0,
    'total_income' => 0,
    'total_cost' => 0,
    'total_profit' => 0,
    'avg_profit_margin' => 0
];

if (!empty($salesData)) {
    $summary['total_transactions'] = array_sum(array_column($salesData, 'transaction_count'));
    $summary['total_income'] = array_sum(array_column($salesData, 'total_income'));
    $summary['total_cost'] = array_sum(array_column($salesData, 'total_cost'));
    $summary['total_profit'] = array_sum(array_column($salesData, 'total_profit'));
    $summary['avg_profit_margin'] = $summary['total_cost'] > 0 ?
        ($summary['total_profit'] / $summary['total_cost']) * 100 : 0;
}

$pageTitle = 'Laporan Keuangan';
include '../../includes/nav-admin.php';
?>
<div class="container">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-left">
        <div>
            <p class="text-muted">
                Periode: <?php echo date('d/m/Y', strtotime($startDate)); ?> -
                <?php echo date('d/m/Y', strtotime($endDate)); ?>
            </p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-success" onclick="printReport()">
                <i class="fas fa-print me-2"></i> Cetak Laporan
            </button>
            <button class="btn btn-primary" onclick="exportToExcel('dataTable', 'laporan_keuangan.xls')">
                <i class="fas fa-file-excel me-2"></i> Export Excel
            </button>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="admin-card mb-4 animate-scale">
        <div class="card-header">
            <h3><i class="fas fa-filter me-2"></i>Filter Laporan</h3>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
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
                    <label class="form-label">Tipe Laporan</label>
                    <select class="form-select" name="type">
                        <option value="daily" <?php echo $reportType === 'daily' ? 'selected' : ''; ?>>Harian</option>
                        <option value="monthly" <?php echo $reportType === 'monthly' ? 'selected' : ''; ?>>Bulanan
                        </option>
                        <option value="yearly" <?php echo $reportType === 'yearly' ? 'selected' : ''; ?>>Tahunan</option>
                    </select>
                </div>

                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-chart-line me-2"></i> Tampilkan Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="stats-grid mb-4">
        <div class="stat-card stat-card-primary animate-scale delay-1">
            <div class="stat-icon stat-icon-primary">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-value"><?php echo number_format($summary['total_transactions']); ?></div>
            <div class="stat-label">Total Transaksi</div>
            <div class="stat-trend">
                <i class="fas fa-exchange-alt me-1"></i>
                <?php echo $reportType === 'daily' ? 'Harian' : ($reportType === 'monthly' ? 'Bulanan' : 'Tahunan'); ?>
            </div>
        </div>

        <div class="stat-card stat-card-success animate-scale delay-2">
            <div class="stat-icon stat-icon-success">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-value">Rp <?php echo number_format($summary['total_income'], 0, ',', '.'); ?></div>
            <div class="stat-label">Total Pendapatan</div>
            <div class="stat-trend">
                <i class="fas fa-wallet me-1"></i> Bruto penjualan
            </div>
        </div>

        <div class="stat-card stat-card-info animate-scale delay-3">
            <div class="stat-icon stat-icon-info">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-value">Rp <?php echo number_format($summary['total_profit'], 0, ',', '.'); ?></div>
            <div class="stat-label">Total Laba</div>
            <div class="stat-trend trend-positive">
                <i class="fas fa-arrow-up me-1"></i> Net profit
            </div>
        </div>

        <div class="stat-card stat-card-warning animate-scale delay-4">
            <div class="stat-icon stat-icon-warning">
                <i class="fas fa-percentage"></i>
            </div>
            <div class="stat-value"><?php echo number_format($summary['avg_profit_margin'], 2); ?>%</div>
            <div class="stat-label">Margin Laba</div>
            <div
                class="stat-trend <?php echo $summary['avg_profit_margin'] > 30 ? 'trend-positive' : 'trend-negative'; ?>">
                <i class="fas fa-chart-pie me-1"></i> Profit margin
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="row">
        <!-- Sales Chart -->
        <div class="col-lg-8">
            <div class="admin-card mb-4 animate-fade-left">
                <div class="card-header">
                    <h3><i class="fas fa-chart-line me-2"></i>Grafik Penjualan Harian</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($salesData)): ?>
                        <div class="chart-area" style="position: relative; height: 300px;">
                            <canvas id="salesChart"></canvas>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Tidak ada data penjualan untuk periode ini</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Top Products -->
        <div class="col-lg-4">
            <div class="admin-card mb-4 animate-fade-right">
                <div class="card-header">
                    <h3><i class="fas fa-star me-2 text-warning"></i>10 Produk Terlaris</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th class="text-center">Terjual</th>
                                    <th class="text-end">Laba</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topProducts as $index => $product): ?>
                                    <tr class="animate-on-scroll" style="transition-delay: <?php echo $index * 0.05; ?>s">
                                        <td>
                                            <small
                                                class="text-muted d-block"><?php echo htmlspecialchars($product['kode_produk']); ?></small>
                                            <small
                                                class="fw-bold"><?php echo htmlspecialchars($product['merek_kaos']); ?></small>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-primary"><?php echo $product['total_sold']; ?></span>
                                        </td>
                                        <td class="text-end">
                                            <span class="text-success fw-bold">
                                                Rp <?php echo number_format($product['total_profit'], 0, ',', '.'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Report -->
    <div class="admin-card mb-4 animate-on-scroll">
        <div class="card-header">
            <h3><i class="fas fa-table me-2"></i>Detail Laporan Harian</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="admin-table" id="dataTable">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th class="text-center">Jumlah Transaksi</th>
                            <th class="text-end">Total Pendapatan</th>
                            <th class="text-end">Total HPP</th>
                            <th class="text-end">Total Laba</th>
                            <th class="text-end">Margin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($salesData)): ?>
                            <?php foreach ($salesData as $index => $data): ?>
                                <tr class="animate-on-scroll" style="transition-delay: <?php echo $index * 0.03; ?>s">
                                    <td>
                                        <strong><?php echo date('d/m/Y', strtotime($data['date'])); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo date('l', strtotime($data['date'])); ?></small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-info"><?php echo $data['transaction_count']; ?></span>
                                    </td>
                                    <td class="text-end">
                                        <span class="fw-bold">Rp
                                            <?php echo number_format($data['total_income'], 0, ',', '.'); ?></span>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-muted">Rp
                                            <?php echo number_format($data['total_cost'], 0, ',', '.'); ?></span>
                                    </td>
                                    <td class="text-end">
                                        <span class="fw-bold text-success">Rp
                                            <?php echo number_format($data['total_profit'], 0, ',', '.'); ?></span>
                                    </td>
                                    <td class="text-end">
                                        <?php
                                        $margin = $data['total_cost'] > 0 ? ($data['total_profit'] / $data['total_cost']) * 100 : 0;
                                        $badgeClass = $margin > 50 ? 'success' : ($margin > 30 ? 'warning' : 'danger');
                                        ?>
                                        <span class="badge badge-<?php echo $badgeClass; ?>">
                                            <?php echo number_format($margin, 2); ?>%
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="fas fa-table fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Tidak ada data untuk periode ini</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr class="bg-light">
                            <th class="text-start">TOTAL</th>
                            <th class="text-center"><?php echo number_format($summary['total_transactions']); ?></th>
                            <th class="text-end">Rp <?php echo number_format($summary['total_income'], 0, ',', '.'); ?>
                            </th>
                            <th class="text-end">Rp <?php echo number_format($summary['total_cost'], 0, ',', '.'); ?>
                            </th>
                            <th class="text-end fw-bold text-success">Rp
                                <?php echo number_format($summary['total_profit'], 0, ',', '.'); ?>
                            </th>
                            <th class="text-end fw-bold"><?php echo number_format($summary['avg_profit_margin'], 2); ?>%
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Top Kasir -->
    <div class="admin-card animate-on-scroll delay-1">
        <div class="card-header">
            <h3><i class="fas fa-user-tie me-2"></i>Performa Kasir</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Kasir</th>
                            <th>Username</th>
                            <th class="text-center">Jumlah Transaksi</th>
                            <th class="text-end">Total Pendapatan</th>
                            <th class="text-end">Rata-rata per Transaksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topKasir as $index => $kasir): ?>
                            <tr class="animate-on-scroll" style="transition-delay: <?php echo $index * 0.05; ?>s">
                                <td>
                                    <span class="badge <?php echo $index < 3 ? 'badge-warning' : 'badge-secondary'; ?>">
                                        <?php echo $index + 1; ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($kasir['nama_lengkap']); ?></strong>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo htmlspecialchars($kasir['username']); ?></small>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-info"><?php echo $kasir['transaction_count']; ?></span>
                                </td>
                                <td class="text-end">
                                    <span class="fw-bold text-primary">
                                        Rp <?php echo number_format($kasir['total_income'], 0, ',', '.'); ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <span class="text-success">
                                        Rp
                                        <?php echo number_format($kasir['transaction_count'] > 0 ? $kasir['total_income'] / $kasir['transaction_count'] : 0, 0, ',', '.'); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Print report
    function printReport() {
        const printContent = document.querySelector('.container').outerHTML;
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
        <html>
        <head>
            <title>Laporan DistroZone - <?php echo date('d/m/Y', strtotime($startDate)); ?> s/d <?php echo date('d/m/Y', strtotime($endDate)); ?></title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                th { background: #f8f9fa; border: 1px solid #dee2e6; padding: 8px; text-align: left; }
                td { border: 1px solid #dee2e6; padding: 8px; }
                .text-end { text-align: right; }
                .text-center { text-align: center; }
                .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; }
                .bg-success { background: #28a745; color: white; }
                .bg-warning { background: #ffc107; color: black; }
                .bg-danger { background: #dc3545; color: white; }
                .bg-light { background: #f8f9fa; }
                @media print {
                    .no-print, .sidebar-toggle, .admin-sidebar, .btn { display: none !important; }
                    .admin-card { border: 1px solid #ddd !important; box-shadow: none !important; }
                    .admin-header { display: none !important; }
                }
            </style>
        </head>
        <body>
            <h2>Laporan Keuangan DistroZone</h2>
            <p>Periode: <?php echo date('d/m/Y', strtotime($startDate)); ?> s/d <?php echo date('d/m/Y', strtotime($endDate)); ?></p>
            <p>Tanggal cetak: ${new Date().toLocaleDateString('id-ID')}</p>
            ${printContent}
        </body>
        </html>
    `);
        printWindow.document.close();
        printWindow.print();
    }

    // Initialize chart
    <?php if (!empty($salesData)): ?>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('salesChart').getContext('2d');

            const labels = <?php echo json_encode(array_map(fn($d) => date('d/m', strtotime($d['date'])), $salesData)); ?>;
            const incomeData = <?php echo json_encode(array_column($salesData, 'total_income')); ?>;
            const profitData = <?php echo json_encode(array_column($salesData, 'total_profit')); ?>;

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels.reverse(),
                    datasets: [
                        {
                            label: 'Pendapatan',
                            data: incomeData.reverse(),
                            borderColor: '#791414',
                            backgroundColor: 'rgba(121, 20, 20, 0.1)',
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true
                        },
                        {
                            label: 'Laba',
                            data: profitData.reverse(),
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, 0.1)',
                            borderWidth: 2,
                            tension: 0.4,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function (value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            },
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)'
                            }
                        },
                        x: {
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                font: {
                                    size: 12
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return context.dataset.label + ': Rp ' + context.raw.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    animation: {
                        duration: 2000,
                        easing: 'easeInOutQuart'
                    }
                }
            });
        });
    <?php endif; ?>
</script>
<script src="../../js/admin.js"></script>

<?php include '../../includes/admin-footer.php'; ?>