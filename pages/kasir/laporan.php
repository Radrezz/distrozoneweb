<?php
// pages/kasir/laporan.php
require_once '../../config/database.php';
require_once '../../libs/auth.php';

// Check kasir role
checkRole('kasir');

$auth = new Auth();
$userData = $auth->getCurrentUser();

// Get date filter
$filterDate = $_GET['tanggal'] ?? date('Y-m-d');
$kasirId = $userData['id_user'];

// Get daily report
$report = [];
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_transactions,
        COALESCE(SUM(total_harga), 0) as total_revenue,
        COALESCE(SUM(total_pokok), 0) as total_cost,
        COALESCE(SUM(total_harga - total_pokok), 0) as total_profit,
        COALESCE(SUM(CASE WHEN metode_bayar = 'tunai' THEN total_harga ELSE 0 END), 0) as cash_total,
        COALESCE(SUM(CASE WHEN metode_bayar = 'qris' THEN total_harga ELSE 0 END), 0) as qris_total,
        COALESCE(SUM(CASE WHEN metode_bayar = 'transfer' THEN total_harga ELSE 0 END), 0) as transfer_total
    FROM transaksi_offline 
    WHERE id_kasir = ? 
    AND DATE(tanggal_transaksi) = ? 
    AND status = 'completed'
");
$stmt->bind_param("is", $kasirId, $filterDate);
$stmt->execute();
$report = $stmt->get_result()->fetch_assoc();

// Get transactions list for the day
$transactions = [];
$query = "
    SELECT * FROM transaksi_offline 
    WHERE id_kasir = ? 
    AND DATE(tanggal_transaksi) = ? 
    AND status = 'completed'
    ORDER BY tanggal_transaksi DESC
";
$stmt = $conn->prepare($query);
$stmt->bind_param("is", $kasirId, $filterDate);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    $transactions = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
}

// Get payment method breakdown
$paymentMethods = [
    'tunai' => $report['cash_total'] ?? 0,
    'qris' => $report['qris_total'] ?? 0,
    'transfer' => $report['transfer_total'] ?? 0
];

// Calculate percentages - FIX: Avoid division by zero
$totalRevenue = $report['total_revenue'] ?? 0;
$cashPercent = $totalRevenue > 0 ? ($paymentMethods['tunai'] / $totalRevenue) * 100 : 0;
$qrisPercent = $totalRevenue > 0 ? ($paymentMethods['qris'] / $totalRevenue) * 100 : 0;
$transferPercent = $totalRevenue > 0 ? ($paymentMethods['transfer'] / $totalRevenue) * 100 : 0;

// Set default values if report is empty
if (!$report) {
    $report = [
        'total_transactions' => 0,
        'total_revenue' => 0,
        'total_cost' => 0,
        'total_profit' => 0,
        'cash_total' => 0,
        'qris_total' => 0,
        'transfer_total' => 0
    ];
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Harian Kasir - DistroZone</title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Custom CSS -->
    <link href="../../assets/css/kasir.css" rel="stylesheet">

    <style>
        /* Additional report styles */
        .border-left-primary {
            border-left: 4px solid var(--color-dark) !important;
        }

        .border-left-success {
            border-left: 4px solid var(--color-success) !important;
        }

        .border-left-info {
            border-left: 4px solid var(--color-info) !important;
        }

        .border-left-warning {
            border-left: 4px solid var(--color-warning) !important;
        }

        .chart-container {
            position: relative;
            height: 250px;
            width: 100%;
        }

        .payment-breakdown {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .payment-method-card {
            background: var(--color-white);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--shadow-sm);
            transition: all var(--transition-normal);
        }

        .payment-method-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .payment-icon {
            width: 60px;
            height: 60px;
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
            color: white;
        }

        .cash-icon {
            background: linear-gradient(135deg, var(--color-success), #20c997);
        }

        .qris-icon {
            background: linear-gradient(135deg, var(--color-primary), #2980b9);
        }

        .transfer-icon {
            background: linear-gradient(135deg, var(--color-info), #6f42c1);
        }

        @media print {
            .no-print {
                display: none !important;
            }

            .container-fluid {
                padding: 0 !important;
            }

            .card {
                border: 1px solid #000 !important;
                box-shadow: none !important;
            }

            .btn {
                display: none !important;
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
                    <i class="fas fa-chart-bar text-gradient"></i> Laporan Harian Kasir
                </h1>
                <p class="lead text-muted">
                    <i class="fas fa-user-tie me-2"></i>Kasir:
                    <?php echo htmlspecialchars($userData['nama_lengkap']); ?>
                </p>
            </div>
            <div class="d-flex gap-2 no-print">
                <form method="GET" class="d-flex gap-2">
                    <input type="date" name="tanggal" class="form-control"
                        value="<?php echo htmlspecialchars($filterDate); ?>">
                    <button type="submit" class="btn btn-primary hover-lift">
                        <i class="fas fa-search"></i> Tampilkan
                    </button>
                </form>
                <button type="button" class="btn btn-success hover-lift" onclick="printReport()">
                    <i class="fas fa-print"></i> Cetak
                </button>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="dashboard-grid mb-4">
            <!-- Total Transactions -->
            <div class="stat-card animate-slide-left stagger-delay-1 border-left-primary">
                <div class="stat-card-icon bg-gradient-primary">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h2 class="stat-card-value"><?php echo $report['total_transactions']; ?></h2>
                <p class="stat-card-label">Total Transaksi</p>
                <div class="mt-2">
                    <small class="text-muted">
                        <i class="fas fa-calendar me-1"></i>
                        <?php echo date('d F Y', strtotime($filterDate)); ?>
                    </small>
                </div>
            </div>

            <!-- Total Revenue -->
            <div class="stat-card animate-slide-up stagger-delay-2 border-left-success">
                <div class="stat-card-icon bg-gradient-success">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <h2 class="stat-card-value">
                    Rp <?php echo number_format($report['total_revenue'], 0, ',', '.'); ?>
                </h2>
                <p class="stat-card-label">Total Pendapatan</p>
                <div class="mt-2">
                    <small class="text-muted">
                        <i class="fas fa-arrow-up text-success me-1"></i>
                        <?php echo $report['total_transactions']; ?> transaksi berhasil
                    </small>
                </div>
            </div>

            <!-- Total Cost -->
            <div class="stat-card animate-slide-up stagger-delay-3 border-left-info">
                <div class="stat-card-icon bg-gradient-info">
                    <i class="fas fa-box"></i>
                </div>
                <h2 class="stat-card-value">
                    Rp <?php echo number_format($report['total_cost'], 0, ',', '.'); ?>
                </h2>
                <p class="stat-card-label">Total Pokok</p>
                <div class="mt-2">
                    <small class="text-muted">
                        <i class="fas fa-percentage me-1"></i>
                        <?php echo $report['total_revenue'] > 0 ? round(($report['total_cost'] / $report['total_revenue']) * 100, 1) : 0; ?>%
                        dari pendapatan
                    </small>
                </div>
            </div>

            <!-- Total Profit -->
            <div class="stat-card animate-slide-right stagger-delay-4 border-left-warning">
                <div class="stat-card-icon bg-gradient-accent">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h2 class="stat-card-value">
                    Rp <?php echo number_format($report['total_profit'], 0, ',', '.'); ?>
                </h2>
                <p class="stat-card-label">Laba Kotor</p>
                <div class="mt-2">
                    <small class="text-muted">
                        <i class="fas fa-percentage me-1"></i>
                        <?php echo $report['total_revenue'] > 0 ? round(($report['total_profit'] / $report['total_revenue']) * 100, 1) : 0; ?>%
                        margin
                    </small>
                </div>
            </div>
        </div>

        <!-- Report Content -->
        <div class="row">
            <!-- Left Column: Transactions List -->
            <div class="col-lg-8">
                <div class="card shadow mb-4 animate-fade-up">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0">
                                <i class="fas fa-list me-2"></i> Daftar Transaksi
                                <small class="text-muted">Tanggal:
                                    <?php echo date('d F Y', strtotime($filterDate)); ?></small>
                            </h4>
                            <span class="badge bg-primary"><?php echo count($transactions); ?> transaksi</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($transactions)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-receipt fa-4x text-muted mb-3"></i>
                                <h5 class="text-muted">Tidak ada transaksi pada tanggal ini</h5>
                                <p class="text-muted">Silakan pilih tanggal lain atau mulai transaksi baru</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Kode</th>
                                            <th>Waktu</th>
                                            <th>Total</th>
                                            <th>Pokok</th>
                                            <th>Laba</th>
                                            <th>Pembayaran</th>
                                            <th class="no-print">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($transactions as $index => $transaction): ?>
                                            <tr class="animate-fade-up"
                                                style="transition-delay: <?php echo ($index * 0.05); ?>s">
                                                <td>
                                                    <strong
                                                        class="text-primary"><?php echo htmlspecialchars($transaction['kode_transaksi']); ?></strong>
                                                </td>
                                                <td>
                                                    <div>
                                                        <?php echo date('H:i', strtotime($transaction['tanggal_transaksi'])); ?>
                                                    </div>
                                                    <small
                                                        class="text-muted"><?php echo date('d/m', strtotime($transaction['tanggal_transaksi'])); ?></small>
                                                </td>
                                                <td class="text-success">
                                                    <strong>Rp
                                                        <?php echo number_format($transaction['total_harga'], 0, ',', '.'); ?></strong>
                                                </td>
                                                <td class="text-muted">
                                                    Rp <?php echo number_format($transaction['total_pokok'], 0, ',', '.'); ?>
                                                </td>
                                                <td class="text-primary">
                                                    <strong>Rp
                                                        <?php echo number_format($transaction['total_harga'] - $transaction['total_pokok'], 0, ',', '.'); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php
                                                    echo $transaction['metode_bayar'] == 'tunai' ? 'success' :
                                                        ($transaction['metode_bayar'] == 'qris' ? 'primary' : 'info');
                                                    ?>">
                                                        <?php echo ucfirst($transaction['metode_bayar']); ?>
                                                    </span>
                                                </td>
                                                <td class="no-print">
                                                    <a href="transaksi.php?action=view&id=<?php echo $transaction['id_transaksi']; ?>"
                                                        class="btn btn-sm btn-info hover-lift">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="table-dark">
                                        <tr>
                                            <th colspan="2">TOTAL</th>
                                            <th>Rp <?php echo number_format($report['total_revenue'], 0, ',', '.'); ?>
                                            </th>
                                            <th>Rp <?php echo number_format($report['total_cost'], 0, ',', '.'); ?>
                                            </th>
                                            <th>Rp <?php echo number_format($report['total_profit'], 0, ',', '.'); ?>
                                            </th>
                                            <th colspan="2"></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Charts and Summary -->
            <div class="col-lg-4">
                <!-- Payment Method Breakdown -->
                <div class="card shadow mb-4 animate-slide-right">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="fas fa-credit-card me-2 text-success"></i> Metode Pembayaran
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="paymentChart"></canvas>
                        </div>

                        <div class="payment-breakdown mt-4">
                            <!-- Cash -->
                            <div class="payment-method-card animate-scale-in" style="transition-delay: 0.1s">
                                <div class="payment-icon cash-icon">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                                <h5 class="mb-2">Tunai</h5>
                                <div class="text-success fw-bold mb-2">
                                    Rp <?php echo number_format($paymentMethods['tunai'], 0, ',', '.'); ?>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-success" style="width: <?php echo $cashPercent; ?>%">
                                    </div>
                                </div>
                                <small class="text-muted mt-2 d-block"><?php echo round($cashPercent, 1); ?>%</small>
                            </div>

                            <!-- QRIS -->
                            <div class="payment-method-card animate-scale-in" style="transition-delay: 0.2s">
                                <div class="payment-icon qris-icon">
                                    <i class="fas fa-qrcode"></i>
                                </div>
                                <h5 class="mb-2">QRIS</h5>
                                <div class="text-primary fw-bold mb-2">
                                    Rp <?php echo number_format($paymentMethods['qris'], 0, ',', '.'); ?>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-primary" style="width: <?php echo $qrisPercent; ?>%">
                                    </div>
                                </div>
                                <small class="text-muted mt-2 d-block"><?php echo round($qrisPercent, 1); ?>%</small>
                            </div>

                            <!-- Transfer -->
                            <div class="payment-method-card animate-scale-in" style="transition-delay: 0.3s">
                                <div class="payment-icon transfer-icon">
                                    <i class="fas fa-exchange-alt"></i>
                                </div>
                                <h5 class="mb-2">Transfer</h5>
                                <div class="text-info fw-bold mb-2">
                                    Rp <?php echo number_format($paymentMethods['transfer'], 0, ',', '.'); ?>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-info" style="width: <?php echo $transferPercent; ?>%">
                                    </div>
                                </div>
                                <small
                                    class="text-muted mt-2 d-block"><?php echo round($transferPercent, 1); ?>%</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Daily Summary -->
                <div class="card shadow animate-scale-in">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="fas fa-file-alt me-2 text-dark"></i> Ringkasan Harian
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong>Tanggal:</strong>
                                <span><?php echo date('d F Y', strtotime($filterDate)); ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong>Kasir:</strong>
                                <span><?php echo htmlspecialchars($userData['nama_lengkap']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <strong>Jam Cetak:</strong>
                                <span><?php echo date('H:i:s'); ?></span>
                            </div>
                        </div>

                        <div class="bg-light p-3 rounded">
                            <h6 class="text-center mb-3 text-gradient">RINCIAN KEUANGAN</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td>Jumlah Transaksi:</td>
                                    <td class="text-end">
                                        <strong><?php echo $report['total_transactions']; ?></strong>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Total Penjualan:</td>
                                    <td class="text-end text-success">
                                        <strong>Rp
                                            <?php echo number_format($report['total_revenue'], 0, ',', '.'); ?></strong>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Total Pokok:</td>
                                    <td class="text-end text-muted">
                                        Rp <?php echo number_format($report['total_cost'], 0, ',', '.'); ?>
                                    </td>
                                </tr>
                                <tr class="border-top">
                                    <td>Laba Kotor:</td>
                                    <td class="text-end text-primary">
                                        <strong>Rp
                                            <?php echo number_format($report['total_profit'], 0, ',', '.'); ?></strong>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Margin:</td>
                                    <td class="text-end text-info">
                                        <strong><?php echo $report['total_revenue'] > 0 ? round(($report['total_profit'] / $report['total_revenue']) * 100, 1) : 0; ?>%</strong>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <div class="text-center mt-4 no-print">
                            <button class="btn btn-primary hover-lift" onclick="printReport()">
                                <i class="fas fa-print"></i> Cetak Laporan
                            </button>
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

            pageTransition.classList.add('fade-out');
            setTimeout(() => {
                pageTransition.style.display = 'none';
            }, 300);

            // Initialize Intersection Observer for animations
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-on-scroll');
                    }
                });
            }, { threshold: 0.1 });

            // Observe all animated elements
            document.querySelectorAll('.animate-fade-up, .animate-slide-left, .animate-slide-right, .animate-slide-up, .animate-scale-in, .animate-rotate-in').forEach(el => {
                observer.observe(el);
            });

            // Payment Method Chart
            const paymentCtx = document.getElementById('paymentChart').getContext('2d');
            const paymentChart = new Chart(paymentCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Tunai', 'QRIS', 'Transfer'],
                    datasets: [{
                        data: [
                            <?php echo $paymentMethods['tunai']; ?>,
                            <?php echo $paymentMethods['qris']; ?>,
                            <?php echo $paymentMethods['transfer']; ?>
                        ],
                        backgroundColor: [
                            '#28a745',
                            '#007bff',
                            '#17a2b8'
                        ],
                        borderWidth: 1,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true,
                                font: {
                                    family: "'Segoe UI', system-ui",
                                    size: 12
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    let label = context.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    label += 'Rp ' + context.parsed.toLocaleString('id-ID');
                                    return label;
                                }
                            }
                        }
                    },
                    cutout: '70%'
                }
            });
        });

        // Print report function
        function printReport() {
            // Show loading animation
            const printBtn = event?.currentTarget;
            if (printBtn) {
                const originalHTML = printBtn.innerHTML;
                printBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mencetak...';
                printBtn.disabled = true;
            }

            // Create a print-friendly report
            const reportContent = `
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Laporan Kasir - <?php echo date('d F Y', strtotime($filterDate)); ?></title>
                    <meta charset="UTF-8">
                    <style>
                        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
                        
                        body { 
                            font-family: 'Inter', Arial, sans-serif; 
                            margin: 0;
                            padding: 20px;
                            background: #f8f9fa;
                        }
                        
                        .report-container {
                            max-width: 800px;
                            margin: 0 auto;
                            background: white;
                            border-radius: 15px;
                            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
                            padding: 30px;
                        }
                        
                        .header {
                            text-align: center;
                            margin-bottom: 30px;
                            padding-bottom: 20px;
                            border-bottom: 2px solid #452829;
                        }
                        
                        .header h1 {
                            color: #452829;
                            margin: 0 0 10px 0;
                            font-size: 28px;
                        }
                        
                        .header .subtitle {
                            color: #57595B;
                            font-size: 16px;
                        }
                        
                        .summary-grid {
                            display: grid;
                            grid-template-columns: repeat(2, 1fr);
                            gap: 20px;
                            margin: 30px 0;
                        }
                        
                        .summary-card {
                            background: linear-gradient(135deg, #452829, #57595B);
                            color: white;
                            padding: 20px;
                            border-radius: 10px;
                            text-align: center;
                        }
                        
                        .summary-card.warning {
                            background: linear-gradient(135deg, #ffc107, #fd7e14);
                        }
                        
                        .summary-card.success {
                            background: linear-gradient(135deg, #28a745, #20c997);
                        }
                        
                        .summary-card.info {
                            background: linear-gradient(135deg, #17a2b8, #6f42c1);
                        }
                        
                        .summary-value {
                            font-size: 32px;
                            font-weight: 700;
                            margin: 10px 0;
                        }
                        
                        .summary-label {
                            font-size: 14px;
                            opacity: 0.9;
                        }
                        
                        .details {
                            background: #f8f9fa;
                            padding: 20px;
                            border-radius: 10px;
                            margin: 30px 0;
                        }
                        
                        .detail-row {
                            display: flex;
                            justify-content: space-between;
                            padding: 10px 0;
                            border-bottom: 1px solid #dee2e6;
                        }
                        
                        .detail-row:last-child {
                            border-bottom: none;
                        }
                        
                        .detail-label {
                            color: #495057;
                        }
                        
                        .detail-value {
                            font-weight: 600;
                            color: #452829;
                        }
                        
                        .payment-methods {
                            display: grid;
                            grid-template-columns: repeat(3, 1fr);
                            gap: 15px;
                            margin: 20px 0;
                        }
                        
                        .payment-method {
                            text-align: center;
                            padding: 15px;
                            border-radius: 8px;
                            background: #f8f9fa;
                        }
                        
                        .footer {
                            text-align: center;
                            margin-top: 40px;
                            padding-top: 20px;
                            border-top: 1px solid #dee2e6;
                            color: #57595B;
                            font-size: 14px;
                        }
                        
                        .signature {
                            margin-top: 40px;
                            text-align: center;
                        }
                        
                        .signature-line {
                            width: 200px;
                            height: 1px;
                            background: #452829;
                            margin: 20px auto;
                        }
                        
                        @media print {
                            body { 
                                padding: 0;
                                background: white;
                            }
                            
                            .report-container {
                                box-shadow: none;
                                padding: 0;
                            }
                        }
                    </style>
                </head>
                <body>
                    <div class="report-container">
                        <div class="header">
                            <h1>LAPORAN KASIR HARIAN</h1>
                            <div class="subtitle">
                                DistroZone - <?php echo date('d F Y', strtotime($filterDate)); ?>
                            </div>
                        </div>
                        
                        <div class="details">
                            <div class="detail-row">
                                <div class="detail-label">Nama Kasir</div>
                                <div class="detail-value"><?php echo htmlspecialchars($userData['nama_lengkap']); ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Tanggal Laporan</div>
                                <div class="detail-value"><?php echo date('d F Y', strtotime($filterDate)); ?></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Waktu Cetak</div>
                                <div class="detail-value"><?php echo date('H:i:s'); ?></div>
                            </div>
                        </div>
                        
                        <div class="summary-grid">
                            <div class="summary-card">
                                <div class="summary-value"><?php echo $report['total_transactions']; ?></div>
                                <div class="summary-label">TOTAL TRANSAKSI</div>
                            </div>
                            
                            <div class="summary-card success">
                                <div class="summary-value">Rp <?php echo number_format($report['total_revenue'], 0, ',', '.'); ?></div>
                                <div class="summary-label">PENDAPATAN</div>
                            </div>
                            
                            <div class="summary-card info">
                                <div class="summary-value">Rp <?php echo number_format($report['total_cost'], 0, ',', '.'); ?></div>
                                <div class="summary-label">TOTAL POKOK</div>
                            </div>
                            
                            <div class="summary-card warning">
                                <div class="summary-value">Rp <?php echo number_format($report['total_profit'], 0, ',', '.'); ?></div>
                                <div class="summary-label">LABA KOTOR</div>
                            </div>
                        </div>
                        
                        <?php if ($report['total_revenue'] > 0): ?>
                        <h3 style="color: #452829; margin: 30px 0 20px 0;">Metode Pembayaran</h3>
                        <div class="payment-methods">
                            <div class="payment-method">
                                <h4>Tunai</h4>
                                <p class="detail-value">Rp <?php echo number_format($paymentMethods['tunai'], 0, ',', '.'); ?></p>
                                <small><?php echo round($cashPercent, 1); ?>%</small>
                            </div>
                            <div class="payment-method">
                                <h4>QRIS</h4>
                                <p class="detail-value">Rp <?php echo number_format($paymentMethods['qris'], 0, ',', '.'); ?></p>
                                <small><?php echo round($qrisPercent, 1); ?>%</small>
                            </div>
                            <div class="payment-method">
                                <h4>Transfer</h4>
                                <p class="detail-value">Rp <?php echo number_format($paymentMethods['transfer'], 0, ',', '.'); ?></p>
                                <small><?php echo round($transferPercent, 1); ?>%</small>
                            </div>
                        </div>
                        <?php else: ?>
                        <div style="text-align: center; padding: 40px; color: #6c757d;">
                            <i class="fas fa-receipt" style="font-size: 48px; margin-bottom: 20px; display: block;"></i>
                            <h3>Tidak ada transaksi pada tanggal ini</h3>
                        </div>
                        <?php endif; ?>
                        
                        <div class="signature">
                            <div class="signature-line"></div>
                            <div style="margin-top: 10px;">
                                <?php echo htmlspecialchars($userData['nama_lengkap']); ?><br>
                                <small>Kasir DistroZone</small>
                            </div>
                        </div>
                        
                        <div class="footer">
                            <p>Dicetak pada: <?php echo date('d F Y H:i:s'); ?></p>
                            <p>※ Laporan ini dicetak dari sistem DistroZone</p>
                        </div>
                    </div>
                </body>
                </html>
            `;

            const printWindow = window.open('', '_blank', 'width=900,height=700');
            printWindow.document.write(reportContent);
            printWindow.document.close();

            // Reset button after a delay
            if (printBtn) {
                setTimeout(() => {
                    printBtn.innerHTML = originalHTML;
                    printBtn.disabled = false;
                }, 1000);
            }

            // Auto print after content loads
            setTimeout(() => {
                printWindow.print();
                printWindow.onafterprint = () => {
                    printWindow.close();
                };
            }, 500);
        }
    </script>
</body>

</html>