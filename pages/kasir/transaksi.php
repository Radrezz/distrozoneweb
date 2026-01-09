<?php
// pages/kasir/transaksi.php
require_once '../../config/database.php';
require_once '../../libs/auth.php';

// Check kasir role
checkRole('kasir');

$auth = new Auth();
$userData = $auth->getCurrentUser();
$kasirId = $userData['id_user'];

// Handle actions
$action = $_GET['action'] ?? 'list';
$transactionId = $_GET['id'] ?? null;

// View transaction details
if ($action == 'view' && $transactionId) {
    // Get transaction
    $stmt = $conn->prepare("
        SELECT t.*, u.nama_lengkap as kasir_name
        FROM transaksi_offline t
        JOIN users u ON t.id_kasir = u.id_user
        WHERE t.id_transaksi = ? AND t.id_kasir = ?
    ");
    $stmt->bind_param("ii", $transactionId, $kasirId);
    $stmt->execute();
    $transaction = $stmt->get_result()->fetch_assoc();

    if (!$transaction) {
        header("Location: transaksi.php?error=Transaksi tidak ditemukan");
        exit();
    }

    // Get transaction items
    $stmt = $conn->prepare("
        SELECT d.*, p.kode_produk, p.merek_kaos, p.tipe_kaos, p.ukuran, p.warna_kaos
        FROM detail_transaksi_offline d
        JOIN produk p ON d.id_produk = p.id_produk
        WHERE d.id_transaksi = ?
    ");
    $stmt->bind_param("i", $transactionId);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $action == 'view' ? 'Detail Transaksi' : 'Riwayat Transaksi'; ?> - Kasir DistroZone</title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom CSS -->
    <link href="../../assets/css/kasir.css" rel="stylesheet">

    <style>
        /* Additional transaction styles */
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .status-completed {
            background: linear-gradient(135deg, var(--color-success), #20c997);
            color: white;
        }

        .status-pending {
            background: linear-gradient(135deg, var(--color-warning), #fd7e14);
            color: white;
        }

        .status-cancelled {
            background: linear-gradient(135deg, var(--color-danger), #e83e8c);
            color: white;
        }

        .payment-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
        }

        .receipt-print {
            background: linear-gradient(135deg, var(--color-white), var(--color-light));
            border-radius: var(--radius-lg);
            padding: 2rem;
            margin-top: 2rem;
            box-shadow: var(--shadow-md);
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px dashed var(--color-cream);
        }

        .receipt-body {
            font-family: 'Courier New', monospace;
        }

        .receipt-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--color-cream);
        }

        .receipt-total {
            border-top: 2px solid var(--color-dark);
            margin-top: 1rem;
            padding-top: 1rem;
            font-weight: bold;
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
        <?php if ($action == 'view' && isset($transaction)): ?>
            <!-- View Transaction Details -->
            <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-up">
                <div>
                    <h1 class="display-4 mb-2">
                        <i class="fas fa-receipt text-gradient"></i> Detail Transaksi
                    </h1>
                    <p class="lead text-muted">Kode: <?php echo htmlspecialchars($transaction['kode_transaksi']); ?></p>
                </div>
                <div class="d-flex gap-2">
                    <a href="transaksi.php" class="btn btn-secondary hover-lift">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button onclick="printReceipt()" class="btn btn-primary hover-lift">
                        <i class="fas fa-print"></i> Cetak Struk
                    </button>
                </div>
            </div>

            <!-- Transaction Info Cards -->
            <div class="dashboard-grid mb-4">
                <!-- Transaction Info Card -->
                <div class="stat-card animate-slide-left stagger-delay-1">
                    <div class="stat-card-icon bg-gradient-primary">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <h3 class="mb-3">Informasi Transaksi</h3>
                    <div class="transaction-info">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Kode:</span>
                            <strong><?php echo htmlspecialchars($transaction['kode_transaksi']); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Tanggal:</span>
                            <span><?php echo date('d F Y H:i', strtotime($transaction['tanggal_transaksi'])); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Kasir:</span>
                            <span><?php echo htmlspecialchars($transaction['kasir_name']); ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Status:</span>
                            <span class="status-badge status-<?php echo $transaction['status']; ?>">
                                <?php echo ucfirst($transaction['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Payment Info Card -->
                <div class="stat-card animate-slide-up stagger-delay-2">
                    <div class="stat-card-icon bg-gradient-success">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <h3 class="mb-3">Pembayaran</h3>
                    <div class="payment-info">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Metode:</span>
                            <span class="badge bg-primary payment-badge">
                                <?php echo ucfirst($transaction['metode_bayar']); ?>
                            </span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Total:</span>
                            <span class="text-success fw-bold">Rp
                                <?php echo number_format($transaction['total_harga'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Dibayar:</span>
                            <span class="text-info">Rp
                                <?php echo number_format($transaction['jumlah_bayar'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Kembali:</span>
                            <span class="text-warning fw-bold">Rp
                                <?php echo number_format($transaction['jumlah_kembali'], 0, ',', '.'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Profit Info Card -->
                <div class="stat-card animate-slide-right stagger-delay-3">
                    <div class="stat-card-icon bg-gradient-accent">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3 class="mb-3">Analisis Keuntungan</h3>
                    <div class="profit-info">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Total Pokok:</span>
                            <span class="text-muted">Rp
                                <?php echo number_format($transaction['total_pokok'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Laba Kotor:</span>
                            <span class="text-primary fw-bold">Rp
                                <?php echo number_format($transaction['total_harga'] - $transaction['total_pokok'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <?php
                            $margin = $transaction['total_harga'] > 0 ?
                                (($transaction['total_harga'] - $transaction['total_pokok']) / $transaction['total_harga']) * 100 : 0;
                            ?>
                            <div class="progress-bar bg-gradient-accent" style="width: <?php echo $margin; ?>%"></div>
                        </div>
                        <small class="text-muted d-block mt-2">Margin: <?php echo round($margin, 1); ?>%</small>
                    </div>
                </div>
            </div>

            <!-- Transaction Items Table -->
            <div class="card shadow animate-fade-up">
                <div class="card-header">
                    <h4 class="mb-0">
                        <i class="fas fa-shopping-cart me-2"></i> Daftar Produk
                    </h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Kode Produk</th>
                                    <th>Produk</th>
                                    <th>Warna</th>
                                    <th class="text-center">Ukuran</th>
                                    <th class="text-center">Jumlah</th>
                                    <th class="text-end">Harga Satuan</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($items)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            <i class="fas fa-shopping-cart fa-3x mb-3"></i><br>
                                            Tidak ada item
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $counter = 1;
                                    $totalItems = 0; ?>
                                    <?php foreach ($items as $item): ?>
                                        <?php $totalItems += $item['jumlah']; ?>
                                        <tr class="animate-fade-up" style="transition-delay: <?php echo ($counter * 0.1); ?>s">
                                            <td><?php echo $counter++; ?></td>
                                            <td>
                                                <span
                                                    class="badge bg-secondary"><?php echo htmlspecialchars($item['kode_produk']); ?></span>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($item['merek_kaos']); ?></strong>
                                                <small
                                                    class="d-block text-muted"><?php echo htmlspecialchars($item['tipe_kaos']); ?></small>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="color-dot"
                                                        style="background-color: <?php echo htmlspecialchars($item['warna_kaos']); ?>">
                                                    </div>
                                                    <?php echo htmlspecialchars($item['warna_kaos']); ?>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-info"><?php echo htmlspecialchars($item['ukuran']); ?></span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-primary"><?php echo $item['jumlah']; ?></span>
                                            </td>
                                            <td class="text-end">Rp <?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?>
                                            </td>
                                            <td class="text-end text-success fw-bold">
                                                Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <tfoot class="table-dark">
                                <tr>
                                    <th colspan="5" class="text-end">TOTAL (<?php echo $totalItems; ?> item)</th>
                                    <th class="text-center"><?php echo array_sum(array_column($items, 'jumlah')); ?></th>
                                    <th colspan="2" class="text-end">Rp
                                        <?php echo number_format($transaction['total_harga'], 0, ',', '.'); ?>
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Notes Section -->
            <?php if ($transaction['catatan']): ?>
                <div class="card shadow mt-4 animate-slide-up">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="fas fa-sticky-note me-2"></i> Catatan Transaksi
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-light">
                            <i class="fas fa-quote-left text-muted me-2"></i>
                            <?php echo nl2br(htmlspecialchars($transaction['catatan'])); ?>
                            <i class="fas fa-quote-right text-muted ms-2"></i>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Receipt Preview -->
            <div class="receipt-print animate-scale-in" id="receiptPreview" style="display: none;">
                <div class="receipt-header">
                    <h3 class="text-gradient">DISTROZONE</h3>
                    <p class="text-muted">Jl. Raya Pegangsaan Timur No.29H<br>
                        Kelapa Gading Jakarta<br>
                        Telp: 021-1234567</p>

                    <div class="d-flex justify-content-between">
                        <div class="text-start">
                            <p class="mb-1">Kode: <?php echo $transaction['kode_transaksi']; ?></p>
                            <p class="mb-1">Tanggal:
                                <?php echo date('d/m/Y H:i', strtotime($transaction['tanggal_transaksi'])); ?>
                            </p>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Kasir: <?php echo htmlspecialchars($userData['nama_lengkap']); ?></p>
                            <p class="mb-1">Metode: <?php echo strtoupper($transaction['metode_bayar']); ?></p>
                        </div>
                    </div>
                </div>

                <div class="receipt-body">
                    <?php foreach ($items as $item): ?>
                        <div class="receipt-item">
                            <div>
                                <strong><?php echo substr($item['merek_kaos'], 0, 20); ?></strong>
                                <div class="small text-muted"><?php echo $item['ukuran']; ?> •
                                    <?php echo $item['warna_kaos']; ?>
                                </div>
                            </div>
                            <div class="text-end">
                                <div><?php echo $item['jumlah']; ?> × Rp
                                    <?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?>
                                </div>
                                <strong>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></strong>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="receipt-total">
                        <div class="d-flex justify-content-between">
                            <span>TOTAL:</span>
                            <strong>Rp <?php echo number_format($transaction['total_harga'], 0, ',', '.'); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>BAYAR:</span>
                            <strong>Rp <?php echo number_format($transaction['jumlah_bayar'], 0, ',', '.'); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>KEMBALI:</span>
                            <strong class="text-primary">Rp
                                <?php echo number_format($transaction['jumlah_kembali'], 0, ',', '.'); ?></strong>
                        </div>
                    </div>

                    <div class="text-center mt-4">
                        <p class="text-muted small">
                            Terima kasih telah berbelanja di DistroZone<br>
                            Barang yang sudah dibeli tidak dapat ditukar/dikembalikan
                        </p>
                    </div>
                </div>
            </div>

            <!-- Print Receipt Script -->
            <script>
                function printReceipt() {
                    const receiptContent = document.getElementById('receiptPreview').innerHTML;

                    const printWindow = window.open('', '_blank', 'width=400,height=600');
                    printWindow.document.write(`
                        <html>
                        <head>
                            <title>Struk Transaksi - <?php echo $transaction['kode_transaksi']; ?></title>
                            <style>
                                body { 
                                    font-family: 'Courier New', monospace; 
                                    font-size: 12px; 
                                    margin: 0;
                                    padding: 10px;
                                }
                                .receipt-header { text-align: center; margin-bottom: 15px; }
                                .receipt-item { display: flex; justify-content: space-between; padding: 3px 0; }
                                .receipt-total { border-top: 1px dashed #000; margin-top: 10px; padding-top: 10px; }
                                .text-gradient { 
                                    background: linear-gradient(135deg, #452829, #dc9861);
                                    -webkit-background-clip: text;
                                    -webkit-text-fill-color: transparent;
                                }
                            </style>
                        </head>
                        <body>
                            ${receiptContent}
                        </body>
                        </html>
                    `);
                printWindow.document.close();

                setTimeout(() => {
                    printWindow.print();
                    printWindow.close();
                }, 500);
            }
        </script>

        <?php else: ?>
        <!-- Transaction List -->
        <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-up">
            <div>
                <h1 class="display-4 mb-2">
                    <i class="fas fa-history text-gradient"></i> Riwayat Transaksi
                </h1>
                <p class="lead text-muted">Kelola dan pantau transaksi kasir</p>
            </div>
            <div>
                <a href="../transaksi.php?action=new" class="btn btn-primary hover-lift">
                    <i class="fas fa-plus"></i> Transaksi Baru
                </a>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="card shadow mb-4 animate-slide-up">
            <div class="card-header">
                <h4 class="mb-0">
                    <i class="fas fa-filter me-2"></i> Filter Transaksi
                </h4>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Mulai</label>
                        <input type="date" name="start_date" class="form-control"
                            value="<?php echo $_GET['start_date'] ?? date('Y-m-01'); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Akhir</label>
                        <input type="date" name="end_date" class="form-control"
                            value="<?php echo $_GET['end_date'] ?? date('Y-m-d'); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-control">
                            <option value="">Semua Status</option>
                            <option value="completed" <?php echo ($_GET['status'] ?? '') == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="pending" <?php echo ($_GET['status'] ?? '') == 'pending' ? 'selected' : ''; ?>>
                                Pending</option>
                            <option value="cancelled" <?php echo ($_GET['status'] ?? '') == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100 hover-lift">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="card shadow animate-fade-up">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">
                        <i class="fas fa-table me-2"></i> Daftar Transaksi
                    </h4>
                    <span class="badge bg-primary" id="totalTransactions">0 transaksi</span>
                </div>
            </div>
            <div class="card-body">
                <?php
                // Build query with filters
                $whereClauses = ["id_kasir = $kasirId"];
                $params = [];
                $types = "";

                if (!empty($_GET['start_date'])) {
                    $whereClauses[] = "DATE(tanggal_transaksi) >= ?";
                    $params[] = $_GET['start_date'];
                    $types .= "s";
                }

                if (!empty($_GET['end_date'])) {
                    $whereClauses[] = "DATE(tanggal_transaksi) <= ?";
                    $params[] = $_GET['end_date'];
                    $types .= "s";
                }

                if (!empty($_GET['status'])) {
                    $whereClauses[] = "status = ?";
                    $params[] = $_GET['status'];
                    $types .= "s";
                }

                $whereSQL = implode(" AND ", $whereClauses);
                $query = "SELECT * FROM transaksi_offline WHERE $whereSQL ORDER BY tanggal_transaksi DESC";

                // Execute query
                if (!empty($params)) {
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                } else {
                    $result = $conn->query($query);
                }

                $transactions = $result->fetch_all(MYSQLI_ASSOC);
                ?>

                <?php if (empty($transactions)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-receipt fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Tidak ada transaksi ditemukan</h5>
                    <p class="text-muted">Coba ubah filter pencarian atau mulai transaksi baru</p>
                    <a href="../transaksi.php?action=new" class="btn btn-primary hover-lift mt-3">
                        <i class="fas fa-plus"></i> Buat Transaksi Baru
                    </a>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="transactionsTable">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Tanggal</th>
                                <th>Total</th>
                                <th>Metode Bayar</th>
                                <th>Status</th>
                                <th>Item</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $index => $transaction): ?>
                            <?php
                            // Get item count for this transaction
                            $stmt = $conn->prepare("SELECT COUNT(*) as item_count FROM detail_transaksi_offline WHERE id_transaksi = ?");
                            $stmt->bind_param("i", $transaction['id_transaksi']);
                            $stmt->execute();
                            $itemCount = $stmt->get_result()->fetch_assoc()['item_count'] ?? 0;
                            ?>
                            <tr class="animate-fade-up" style="transition-delay: <?php echo ($index * 0.05); ?>s">
                                <td>
                                    <strong
                                        class="text-primary"><?php echo htmlspecialchars($transaction['kode_transaksi']); ?></strong>
                                </td>
                                <td>
                                    <div><?php echo date('d/m/Y', strtotime($transaction['tanggal_transaksi'])); ?>
                                    </div>
                                    <small
                                        class="text-muted"><?php echo date('H:i', strtotime($transaction['tanggal_transaksi'])); ?></small>
                                </td>
                                <td>
                                    <div class="text-success fw-bold">Rp
                                        <?php echo number_format($transaction['total_harga'], 0, ',', '.'); ?>
                                    </div>
                                    <small class="text-muted">Pokok: Rp
                                        <?php echo number_format($transaction['total_pokok'], 0, ',', '.'); ?></small>
                                </td>
                                <td>
                                    <span class="badge payment-badge bg-<?php
                                    echo $transaction['metode_bayar'] == 'tunai' ? 'success' :
                                        ($transaction['metode_bayar'] == 'qris' ? 'primary' : 'info');
                                    ?>">
                                        <i
                                            class="fas fa-<?php echo $transaction['metode_bayar'] == 'tunai' ? 'money-bill' :
                                                ($transaction['metode_bayar'] == 'qris' ? 'qrcode' : 'exchange-alt'); ?> me-1"></i>
                                        <?php echo ucfirst($transaction['metode_bayar']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $transaction['status']; ?>">
                                        <i
                                            class="fas fa-<?php echo $transaction['status'] == 'completed' ? 'check-circle' :
                                                ($transaction['status'] == 'pending' ? 'clock' : 'times-circle'); ?> me-1"></i>
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-secondary"><?php echo $itemCount; ?> item</span>
                                </td>
                                <td>
                                    <a href="?action=view&id=<?php echo $transaction['id_transaksi']; ?>"
                                        class="btn btn-sm btn-info hover-lift">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Summary Cards -->
                <div class="dashboard-grid mt-4 animate-slide-up">
                    <div class="stat-card">
                        <div class="stat-card-icon bg-gradient-primary">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <h2 class="stat-card-value"><?php echo count($transactions); ?></h2>
                        <p class="stat-card-label">Total Transaksi</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-icon bg-gradient-success">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <h2 class="stat-card-value">
                            Rp <?php
                            $totalRevenue = array_sum(array_column($transactions, 'total_harga'));
                            echo number_format($totalRevenue, 0, ',', '.');
                            ?>
                        </h2>
                        <p class="stat-card-label">Total Pendapatan</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-icon bg-gradient-accent">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <?php
                        $totalCost = array_sum(array_column($transactions, 'total_pokok'));
                        $totalProfit = $totalRevenue - $totalCost;
                        $avgProfit = count($transactions) > 0 ? $totalProfit / count($transactions) : 0;
                        ?>
                        <h2 class="stat-card-value">Rp <?php echo number_format($avgProfit, 0, ',', '.'); ?></h2>
                        <p class="stat-card-label">Rata-rata Laba/Transaksi</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-icon bg-gradient-info">
                            <i class="fas fa-percentage"></i>
                        </div>
                        <?php
                        $completedCount = count(array_filter($transactions, fn($t) => $t['status'] == 'completed'));
                        $completionRate = count($transactions) > 0 ? ($completedCount / count($transactions)) * 100 : 0;
                        ?>
                        <h2 class="stat-card-value"><?php echo round($completionRate, 1); ?>%</h2>
                        <p class="stat-card-label">Completion Rate</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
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
            document.querySelectorAll('.animate-fade-up, .animate-slide-left, .animate-slide-right, .animate-slide-up, .animate-scale-in').forEach(el => {
                observer.observe(el);
            });

            // Update total transactions count
            const transactions = document.querySelectorAll('#transactionsTable tbody tr');
            if (transactions.length > 0) {
                document.getElementById('totalTransactions').textContent = transactions.length + ' transaksi';
            }
        });
    </script>
</body>

</html>