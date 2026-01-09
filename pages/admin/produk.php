<?php
// pages/admin/produk.php

// ✅ PERBAIKAN: Mulai session di awal
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/database.php';
require_once '../../libs/auth.php';

$auth = new Auth();

// ✅ PERBAIKAN 1: Gunakan fungsi checkRole() yang benar
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

$userData = $auth->getCurrentUser();

// Debug: Cek apakah user data ada
if (!$userData) {
    die("Error: User tidak ditemukan. Pastikan Anda sudah login.");
}

// Get action
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? 0;

// ✅ PERBAIKAN 2: Tambahkan session_start() sebelum menggunakan $_SESSION
if (!isset($_SESSION)) {
    session_start();
}

// Handle delete
if ($action === 'delete' && $id > 0) {
    // ✅ PERBAIKAN 3: Cek apakah produk ada sebelum delete
    $checkStmt = $conn->prepare("SELECT id_produk FROM produk WHERE id_produk = ?");
    $checkStmt->bind_param("i", $id);
    $checkStmt->execute();
    
    if ($checkStmt->get_result()->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE produk SET status = 'discontinued' WHERE id_produk = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Produk berhasil dihapus (discontinued)';
        } else {
            $_SESSION['error'] = 'Gagal menghapus produk';
        }
    } else {
        $_SESSION['error'] = 'Produk tidak ditemukan';
    }
    
    header('Location: produk.php');
    exit();
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Search and filters
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? 'all';
$category = $_GET['category'] ?? 'all';

// Build query
$where = ["1=1"]; // ✅ PERBAIKAN 4: Mulai dengan kondisi selalu benar
$params = [];
$types = '';

if (!empty($search)) {
    $where[] = "(merek_kaos LIKE ? OR kode_produk LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss';
}

if ($status !== 'all') {
    $where[] = "status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($category !== 'all') {
    $where[] = "tipe_kaos = ?";
    $params[] = $category;
    $types .= 's';
}

$whereClause = implode(' AND ', $where);

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM produk WHERE {$whereClause}";
if ($params) {
    $countStmt = $conn->prepare($countQuery);
    $countStmt->bind_param($types, ...$params);
    $countStmt->execute();
    $totalResult = $countStmt->get_result();
    $totalRows = $totalResult->fetch_assoc()['total'];
} else {
    $result = $conn->query($countQuery);
    $totalRows = $result->fetch_assoc()['total'];
}

$totalPages = ceil($totalRows / $perPage);

// Get products
$query = "
    SELECT p.*, u.username as created_by_name 
    FROM produk p 
    LEFT JOIN users u ON p.created_by = u.id_user 
    WHERE {$whereClause}
    ORDER BY p.created_at DESC 
    LIMIT ? OFFSET ?
";

// ✅ PERBAIKAN 5: Handle parameter dengan benar
$params[] = $perPage;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result) {
    $products = $result->fetch_all(MYSQLI_ASSOC);
} else {
    $products = [];
    error_log("Query error: " . $conn->error);
}

// Debug: Cek apakah produk ditemukan
if (empty($products)) {
    error_log("Tidak ada produk ditemukan. Query: " . $query);
    error_log("Total rows: " . $totalRows);
}

// Get categories
$categories = [];
$catResult = $conn->query("SELECT DISTINCT tipe_kaos FROM produk WHERE tipe_kaos IS NOT NULL");
if ($catResult) {
    $categories = $catResult->fetch_all(MYSQLI_ASSOC);
    $catResult->free();
}

// ✅ PERBAIKAN 6: Tambahkan fungsi getColorHex() helper
function getColorHex($colorName) {
    $colors = [
        'Blue Terracota' => '#4F7CAC',
        'White' => '#FFFFFF',
        'Black' => '#000000',
        'Red' => '#FF0000',
        'Blue' => '#0000FF',
        'Green' => '#00FF00',
        'Yellow' => '#FFFF00',
        'Gray' => '#808080',
        'Navy' => '#000080',
        'Maroon' => '#800000',
        'Purple' => '#800080',
        'Orange' => '#FFA500',
        'Pink' => '#FFC0CB',
        'Brown' => '#A52A2A'
    ];
    
    return $colors[$colorName] ?? '#CCCCCC';
}

$pageTitle = 'Kelola Produk';
include '../../includes/nav-admin.php';
?>

<div class="container">
<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4 animate-fade-left">
    <div>
        <p class="text-muted">Total <?php echo $totalRows; ?> produk ditemukan</p>
    </div>
    <a href="produk.php?action=add" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Tambah Produk Baru
    </a>
</div>

<!-- Filter Section -->
<div class="admin-card mb-4 animate-scale">
    <div class="card-header">
        <h3><i class="fas fa-filter me-2"></i>Filter Produk</h3>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="page" value="1">
            
            <div class="col-md-4">
                <label class="form-label">Cari Produk</label>
                <div class="input-group">
                    <input type="text" class="form-control" name="search" 
                           placeholder="Cari kode atau merek..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn btn-outline-primary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
            
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                    <option value="available" <?php echo $status === 'available' ? 'selected' : ''; ?>>Tersedia</option>
                    <option value="out_of_stock" <?php echo $status === 'out_of_stock' ? 'selected' : ''; ?>>Habis</option>
                    <option value="discontinued" <?php echo $status === 'discontinued' ? 'selected' : ''; ?>>Tidak Diproduksi</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label">Tipe Kaos</label>
                <select class="form-select" name="category">
                    <option value="all" <?php echo $category === 'all' ? 'selected' : ''; ?>>Semua Tipe</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat['tipe_kaos']); ?>" 
                            <?php echo $category === $cat['tipe_kaos'] ? 'selected' : ''; ?>>
                            <?php echo $cat['tipe_kaos'] == 'lengan_panjang' ? 'Lengan Panjang' : 'Lengan Pendek'; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-2"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Products Table -->
<div class="admin-card animate-on-scroll">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3><i class="fas fa-list me-2"></i>Daftar Produk</h3>
        <div>
            <button class="btn btn-sm btn-success" onclick="exportToExcel('productsTable', 'produk_distrozone.xls')">
                <i class="fas fa-file-excel me-2"></i> Export Excel
            </button>
        </div>
    </div>
    
    <div class="card-body">
        <?php 
        // Debug: Tampilkan session messages
        if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i> 
                <?php 
                echo htmlspecialchars($_SESSION['success']); 
                unset($_SESSION['success']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i> 
                <?php 
                echo htmlspecialchars($_SESSION['error']); 
                unset($_SESSION['error']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="table-responsive">
            <table class="admin-table table-hover" id="productsTable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Merek Kaos</th>
                        <th>Tipe</th>
                        <th>Warna</th>
                        <th>Ukuran</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Dibuat</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <i class="fas fa-tshirt fa-3x text-muted mb-3 d-block"></i>
                                <p class="text-muted">Tidak ada produk ditemukan</p>
                                <?php if ($search || $status !== 'all' || $category !== 'all'): ?>
                                    <a href="produk.php" class="btn btn-outline-primary mt-2">
                                        <i class="fas fa-times me-2"></i> Hapus Filter
                                    </a>
                                <?php else: ?>
                                    <a href="produk.php?action=add" class="btn btn-primary mt-2">
                                        <i class="fas fa-plus me-2"></i> Tambah Produk Pertama
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $index => $product): ?>
                        <tr class="animate-on-scroll" style="transition-delay: <?php echo $index * 0.05; ?>s">
                            <td>
                                <strong><?php echo htmlspecialchars($product['kode_produk']); ?></strong>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php if ($product['foto_kaos'] && file_exists('../../assets/images/products/' . $product['foto_kaos'])): ?>
                                        <img src="../../assets/images/products/<?php echo htmlspecialchars($product['foto_kaos']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['merek_kaos']); ?>" 
                                             class="img-thumbnail me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-secondary text-white d-flex align-items-center justify-content-center me-3" 
                                             style="width: 50px; height: 50px; border-radius: 6px;">
                                            <i class="fas fa-tshirt fa-lg"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <strong><?php echo htmlspecialchars($product['merek_kaos']); ?></strong>
                                        <?php if ($product['deskripsi']): ?>
                                            <br><small class="text-muted"><?php echo substr(htmlspecialchars($product['deskripsi']), 0, 50); ?>...</small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php echo $product['tipe_kaos'] == 'lengan_panjang' ? 'L. Panjang' : 'L. Pendek'; ?>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="color-circle me-2" 
                                         style="width: 20px; height: 20px; border-radius: 50%; border: 1px solid #dee2e6; background: <?php echo getColorHex($product['warna_kaos']); ?>"></div>
                                    <span><?php echo htmlspecialchars($product['warna_kaos']); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?php echo $product['ukuran']; ?></span>
                            </td>
                            <td>
                                <div class="text-nowrap">
                                    <strong class="text-primary">Rp <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?></strong>
                                    <br>
                                    <small class="text-muted">
                                        HPP: Rp <?php echo number_format($product['harga_pokok'], 0, ',', '.'); ?>
                                    </small>
                                    <br>
                                    <small class="text-success">
                                        Margin: <?php echo $product['harga_pokok'] > 0 ? round((($product['harga_jual'] - $product['harga_pokok']) / $product['harga_pokok']) * 100) : 0; ?>%
                                    </small>
                                </div>
                            </td>
                            <td style="min-width: 150px;">
                                <div class="progress mb-1" style="height: 20px;">
                                    <?php
                                    $maxStock = max($product['stok'] + 10, 50);
                                    $percentage = ($product['stok'] / $maxStock) * 100;
                                    $progressClass = $product['stok'] <= $product['stok_minimum'] ? 'bg-warning' : 'bg-success';
                                    ?>
                                    <div class="progress-bar <?php echo $progressClass; ?>" 
                                         role="progressbar" 
                                         style="width: <?php echo $percentage; ?>%">
                                        <?php echo $product['stok']; ?>
                                    </div>
                                </div>
                                <small class="text-muted d-block">Min: <?php echo $product['stok_minimum']; ?> pcs</small>
                            </td>
                            <td>
                                <?php
                                $badgeClass = '';
                                switch ($product['status']) {
                                    case 'available': $badgeClass = 'bg-success'; break;
                                    case 'out_of_stock': $badgeClass = 'bg-danger'; break;
                                    case 'discontinued': $badgeClass = 'bg-secondary'; break;
                                }
                                ?>
                                <span class="badge <?php echo $badgeClass; ?>">
                                    <?php
                                    $statusLabels = [
                                        'available' => 'Tersedia',
                                        'out_of_stock' => 'Habis',
                                        'discontinued' => 'Tidak Produksi'
                                    ];
                                    echo $statusLabels[$product['status']] ?? $product['status'];
                                    ?>
                                </span>
                            </td>
                            <td>
                                <small><?php echo date('d/m/Y', strtotime($product['created_at'])); ?></small>
                                <br>
                                <small class="text-muted">Oleh: <?php echo htmlspecialchars($product['created_by_name'] ?? 'System'); ?></small>
                            </td>
                            <td>
                                <div class="btn-group-vertical btn-group-sm">
                                    <a href="produk_detail.php?id=<?php echo $product['id_produk']; ?>" 
                                       class="btn btn-info">
                                        <i class="fas fa-eye me-1"></i> Detail
                                    </a>
                                    <a href="produk.php?action=edit&id=<?php echo $product['id_produk']; ?>" 
                                       class="btn btn-primary">
                                        <i class="fas fa-edit me-1"></i> Edit
                                    </a>
                                    <button type="button" class="btn btn-danger" 
                                            onclick="if(confirm('Hapus produk <?php echo addslashes($product['merek_kaos']); ?>?')) {
                                                window.location.href='produk.php?action=delete&id=<?php echo $product['id_produk']; ?>';
                                            }">
                                        <i class="fas fa-trash me-1"></i> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>
</div>

<script>
function confirmDelete(url, productName) {
    if (confirm(`Apakah Anda yakin ingin menghapus produk "${productName}"?`)) {
        window.location.href = url;
    }
}

function exportToExcel(tableId, filename) {
    var table = document.getElementById(tableId);
    var html = table.outerHTML;
    var blob = new Blob([html], {type: 'application/vnd.ms-excel'});
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = filename;
    a.click();
}
</script>
<script src="../../js/admin.js"></script>

<?php include '../../includes/admin-footer.php'; ?>