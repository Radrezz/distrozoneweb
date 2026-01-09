<?php
// pages/customer/produk.php
require_once '../../config/database.php';

// Check if user is logged in as customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../../index.php');
    exit();
}

// Pagination
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$perPage = 12;
$offset = ($page - 1) * $perPage;

// Filters
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? 'all';
$size = $_GET['size'] ?? 'all';
$minPrice = $_GET['min_price'] ?? '';
$maxPrice = $_GET['max_price'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

// Build query
$where = ["p.status = 'available'", "p.stok > 0"];
$params = [];
$types = '';

// Search
if (!empty($search)) {
    $where[] = "(p.merek_kaos LIKE ? OR p.deskripsi LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss';
}

// Category filter
if ($category !== 'all') {
    $where[] = "p.tipe_kaos = ?";
    $params[] = $category;
    $types .= 's';
}

// Size filter
if ($size !== 'all') {
    $where[] = "p.ukuran = ?";
    $params[] = $size;
    $types .= 's';
}

// Price filter
if (!empty($minPrice)) {
    $where[] = "p.harga_jual >= ?";
    $params[] = $minPrice;
    $types .= 'i';
}

if (!empty($maxPrice)) {
    $where[] = "p.harga_jual <= ?";
    $params[] = $maxPrice;
    $types .= 'i';
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Sorting
$orderBy = 'p.created_at DESC';
switch ($sort) {
    case 'price_low':
        $orderBy = 'p.harga_jual ASC';
        break;
    case 'price_high':
        $orderBy = 'p.harga_jual DESC';
        break;
    case 'name':
        $orderBy = 'p.merek_kaos ASC';
        break;
    case 'popular':
        $orderBy = 'total_sold DESC';
        break;
}

// Get total count
$countQuery = "
    SELECT COUNT(*) as total 
    FROM produk p 
    {$whereClause}
";
$countStmt = $conn->prepare($countQuery);
if ($params) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalResult = $countStmt->get_result();
$totalRows = $totalResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $perPage);

// Get products with sales data
$query = "
    SELECT p.*, 
           COALESCE((SELECT SUM(dto.jumlah) 
                     FROM detail_transaksi_online dto
                     JOIN transaksi_online to ON to.id_transaksi_online = dto.id_transaksi_online
                     WHERE dto.id_produk = p.id_produk 
                     AND to.status IN ('delivered', 'shipped')), 0) as total_sold
    FROM produk p 
    {$whereClause}
    ORDER BY {$orderBy}
    LIMIT ? OFFSET ?
";

$params[] = $perPage;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get categories for filter
$categories = $conn->query("SELECT DISTINCT tipe_kaos FROM produk WHERE tipe_kaos IS NOT NULL")->fetch_all(MYSQLI_ASSOC);

// Get sizes for filter
$sizes = $conn->query("SELECT DISTINCT ukuran FROM produk WHERE ukuran IS NOT NULL ORDER BY 
    FIELD(ukuran, 'XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL')")->fetch_all(MYSQLI_ASSOC);

// Get price range
$priceRange = $conn->query("SELECT MIN(harga_jual) as min_price, MAX(harga_jual) as max_price FROM produk WHERE status = 'available'")->fetch_assoc();
?>
<?php
$pageTitle = 'Katalog Produk';
include '../../includes/header.php';
?>


<!-- Loading Screen -->
<div class="loading-screen" id="loadingScreen">
    <div class="loading-spinner">
        <div class="spinner-circle"></div>
        <div class="spinner-text">Memuat Dashboard...</div>
    </div>
</div>

<!-- Navigation -->
<nav class="navbar">
    <div class="nav-container">
        <a href="../../index.php" class="nav-logo">
            <i class="fas fa-tshirt"></i>
            <span><?php echo htmlspecialchars($settings['store_name'] ?? 'Distro'); ?></span>
        </a>

        <div class="nav-menu" id="navMenu">
            <a href="produk.php" class="nav-link">
                <i class="fas fa-store"></i> Belanja
            </a>
            <a href="cart.php" class="nav-link cart-link">
                <i class="fas fa-shopping-cart"></i> Keranjang
                <?php if ($cartCount > 0): ?>
                    <span class="cart-count"><?php echo $cartCount; ?></span>
                <?php endif; ?>
            </a>
            <a href="order_history.php" class="nav-link">
                <i class="fas fa-history"></i> Pesanan
            </a>
            <a href="chat.php" class="nav-link">
                <i class="fas fa-headset"></i> Bantuan
            </a>
            <div class="user-dropdown">
                <button class="nav-link user-toggle">
                    <i class="fas fa-user-circle"></i>
                    <?php echo htmlspecialchars($customer['nama_lengkap']); ?>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="dropdown-menu">
                    <a href="profile.php" class="dropdown-item">
                        <i class="fas fa-user-edit"></i> Profil
                    </a>
                    <a href="../../logout.php" class="dropdown-item">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>

        <button class="nav-toggle" id="navToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</nav>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Katalog Produk</h1>
        <div>
            <button class="btn btn-primary" onclick="window.location.href='cart.php'">
                <i class="fas fa-shopping-cart"></i> Keranjang
                <?php
                $cart = json_decode(file_get_contents('php://input'), true) ?? [];
                $cartCount = count($cart);
                if ($cartCount > 0): ?>
                    <span class="badge bg-danger"><?php echo $cartCount; ?></span>
                <?php endif; ?>
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="GET" id="filterForm" class="row g-3">
                <!-- Search -->
                <div class="col-md-3">
                    <label class="form-label">Cari Produk</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Cari merek kaos..."
                            value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-outline-primary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>

                <!-- Category -->
                <div class="col-md-2">
                    <label class="form-label">Tipe Kaos</label>
                    <select class="form-select" name="category" onchange="this.form.submit()">
                        <option value="all" <?php echo $category === 'all' ? 'selected' : ''; ?>>Semua Tipe</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['tipe_kaos']); ?>" <?php echo $category === $cat['tipe_kaos'] ? 'selected' : ''; ?>>
                                <?php echo $cat['tipe_kaos'] == 'lengan_panjang' ? 'Lengan Panjang' : 'Lengan Pendek'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Size -->
                <div class="col-md-2">
                    <label class="form-label">Ukuran</label>
                    <select class="form-select" name="size" onchange="this.form.submit()">
                        <option value="all" <?php echo $size === 'all' ? 'selected' : ''; ?>>Semua Ukuran</option>
                        <?php foreach ($sizes as $sizeOpt): ?>
                            <option value="<?php echo htmlspecialchars($sizeOpt['ukuran']); ?>" <?php echo $size === $sizeOpt['ukuran'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($sizeOpt['ukuran']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Price Range -->
                <div class="col-md-3">
                    <label class="form-label">Rentang Harga</label>
                    <div class="input-group">
                        <input type="number" class="form-control" name="min_price" placeholder="Min"
                            value="<?php echo htmlspecialchars($minPrice); ?>" min="0">
                        <span class="input-group-text">-</span>
                        <input type="number" class="form-control" name="max_price" placeholder="Max"
                            value="<?php echo htmlspecialchars($maxPrice); ?>" min="0">
                    </div>
                </div>

                <!-- Sort -->
                <div class="col-md-2">
                    <label class="form-label">Urutkan</label>
                    <select class="form-select" name="sort" onchange="this.form.submit()">
                        <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Terbaru</option>
                        <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Harga Terendah
                        </option>
                        <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Harga Tertinggi
                        </option>
                        <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Nama A-Z</option>
                        <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Terlaris</option>
                    </select>
                </div>

                <!-- Action Buttons -->
                <div class="col-md-12 mt-3">
                    <div class="d-flex justify-content-between">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Terapkan Filter
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="resetFilters()">
                            <i class="fas fa-redo"></i> Reset Filter
                        </button>
                        <div class="text-muted">
                            Menampilkan <?php echo count($products); ?> dari <?php echo $totalRows; ?> produk
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Products Grid -->
    <div class="row">
        <?php if (empty($products)): ?>
            <div class="col-12">
                <div class="card shadow text-center py-5">
                    <i class="fas fa-tshirt fa-4x text-muted mb-3"></i>
                    <h4>Tidak ada produk ditemukan</h4>
                    <p class="text-muted">Coba ubah filter pencarian Anda</p>
                    <button class="btn btn-primary" onclick="resetFilters()">
                        <i class="fas fa-redo"></i> Reset Filter
                    </button>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
                <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                    <div class="card product-card h-100">
                        <div class="product-image position-relative">
                            <?php
                            $imageFile = !empty($product['foto_kaos'])
                                ? "../../assets/images/products/{$product['foto_kaos']}"
                                : "../../assets/images/default-product.jpg";
                            ?>
                            <img src="<?php echo $imageFile; ?>" class="card-img-top"
                                alt="<?php echo htmlspecialchars($product['merek_kaos']); ?>" loading="lazy">

                            <!-- Product badges -->
                            <div class="product-badges position-absolute top-0 start-0 p-2">
                                <?php if ($product['total_sold'] > 10): ?>
                                    <span class="badge bg-danger">Terlaris</span>
                                <?php endif; ?>
                                <?php if ($product['stok'] <= $product['stok_minimum']): ?>
                                    <span class="badge bg-warning">Stok Terbatas</span>
                                <?php endif; ?>
                            </div>

                            <!-- Quick actions -->
                            <div
                                class="product-overlay position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-50 d-flex align-items-center justify-content-center opacity-0 transition-all">
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-light quick-view"
                                        data-id="<?php echo $product['id_produk']; ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-primary add-to-cart"
                                        data-id="<?php echo $product['id_produk']; ?>"
                                        data-name="<?php echo htmlspecialchars($product['merek_kaos']); ?>"
                                        data-price="<?php echo $product['harga_jual']; ?>">
                                        <i class="fas fa-cart-plus"></i>
                                    </button>
                                    <a href="produk_detail.php?id=<?php echo $product['id_produk']; ?>"
                                        class="btn btn-sm btn-info">
                                        <i class="fas fa-info-circle"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="card-body">
                            <h6 class="card-title text-truncate"
                                title="<?php echo htmlspecialchars($product['merek_kaos']); ?>">
                                <?php echo htmlspecialchars($product['merek_kaos']); ?>
                            </h6>

                            <div class="product-meta small text-muted mb-2">
                                <div class="d-flex justify-content-between">
                                    <span>
                                        <i class="fas fa-ruler-combined"></i> <?php echo $product['ukuran']; ?>
                                    </span>
                                    <span>
                                        <?php echo $product['tipe_kaos'] == 'lengan_panjang' ? 'L. Panjang' : 'L. Pendek'; ?>
                                    </span>
                                </div>
                                <div class="d-flex align-items-center mt-1">
                                    <div class="color-dot me-1"
                                        style="background-color: <?php echo htmlspecialchars($this->getColorHex($product['warna_kaos'])); ?>">
                                    </div>
                                    <?php echo htmlspecialchars($product['warna_kaos']); ?>
                                </div>
                            </div>

                            <div class="product-price mb-3">
                                <h5 class="text-primary mb-0">
                                    Rp <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?>
                                </h5>
                                <?php if ($product['harga_pokok'] > 0): ?>
                                    <small class="text-muted">
                                        Margin:
                                        <?php echo round((($product['harga_jual'] - $product['harga_pokok']) / $product['harga_pokok']) * 100); ?>%
                                    </small>
                                <?php endif; ?>
                            </div>

                            <div class="product-stock d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-<?php echo $product['stok'] > 0 ? 'success' : 'danger'; ?>">
                                        <i class="fas fa-box"></i> <?php echo $product['stok']; ?> pcs
                                    </span>
                                </div>
                                <?php if ($product['total_sold'] > 0): ?>
                                    <small class="text-muted">
                                        <i class="fas fa-fire"></i> Terjual <?php echo $product['total_sold']; ?>
                                    </small>
                                <?php endif; ?>
                            </div>

                            <div class="mt-3">
                                <button class="btn btn-primary w-100 add-to-cart" data-id="<?php echo $product['id_produk']; ?>"
                                    data-name="<?php echo htmlspecialchars($product['merek_kaos']); ?>"
                                    data-price="<?php echo $product['harga_jual']; ?>">
                                    <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <nav aria-label="Page navigation" class="mt-4">
            <ul class="pagination justify-content-center">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query($_GET); ?>">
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
                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query($_GET); ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<!-- Quick View Modal -->
<div class="modal fade" id="quickViewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Produk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="quickViewContent">
                <!-- Content loaded via AJAX -->
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

<script>
    // Reset filters
    function resetFilters() {
        window.location.href = 'produk.php';
    }

    // Add to cart
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.add-to-cart').forEach(button => {
            button.addEventListener('click', function () {
                const productId = this.getAttribute('data-id');
                const productName = this.getAttribute('data-name');
                const price = this.getAttribute('data-price');

                addToCart(productId, productName, price);
            });
        });

        // Quick view
        document.querySelectorAll('.quick-view').forEach(button => {
            button.addEventListener('click', function () {
                const productId = this.getAttribute('data-id');
                showQuickView(productId);
            });
        });

        // Product card hover effects
        document.querySelectorAll('.product-card').forEach(card => {
            card.addEventListener('mouseenter', function () {
                this.querySelector('.product-overlay').classList.remove('opacity-0');
            });

            card.addEventListener('mouseleave', function () {
                this.querySelector('.product-overlay').classList.add('opacity-0');
            });
        });
    });

    function addToCart(productId, productName, price) {
        // Show loading state
        const button = event.target.closest('button');
        const originalHTML = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        button.disabled = true;

        // Get existing cart from localStorage
        let cart = JSON.parse(localStorage.getItem('distrozone_cart')) || [];

        // Check if product already in cart
        const existingItem = cart.find(item => item.id === productId);

        if (existingItem) {
            existingItem.quantity += 1;
        } else {
            cart.push({
                id: productId,
                name: productName,
                price: parseFloat(price),
                quantity: 1,
                timestamp: Date.now()
            });
        }

        // Save to localStorage
        localStorage.setItem('distrozone_cart', JSON.stringify(cart));

        // Update cart count
        updateCartCount();

        // Reset button
        setTimeout(() => {
            button.innerHTML = originalHTML;
            button.disabled = false;

            // Show success message
            showNotification('"' + productName + '" berhasil ditambahkan ke keranjang!', 'success');
        }, 500);
    }

    function updateCartCount() {
        const cart = JSON.parse(localStorage.getItem('distrozone_cart')) || [];
        const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);

        // Update cart count in navbar
        document.querySelectorAll('.cart-count').forEach(badge => {
            if (totalItems > 0) {
                badge.textContent = totalItems;
                badge.style.display = 'inline-flex';
            } else {
                badge.style.display = 'none';
            }
        });
    }

    function showQuickView(productId) {
        // Load product details via AJAX
        fetch(`../../api/get_produk.php?id=${productId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const product = data.product;
                    const modalContent = document.getElementById('quickViewContent');

                    modalContent.innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <img src="${product.foto_kaos ? '../../assets/images/products/' + product.foto_kaos : '../../assets/images/default-product.jpg'}" 
                                 class="img-fluid rounded" 
                                 alt="${product.merek_kaos}">
                        </div>
                        <div class="col-md-6">
                            <h4>${product.merek_kaos}</h4>
                            <p class="text-muted">${product.deskripsi || 'Tidak ada deskripsi'}</p>
                            
                            <div class="mb-3">
                                <strong>Spesifikasi:</strong>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-ruler-combined"></i> Ukuran: ${product.ukuran}</li>
                                    <li><i class="fas fa-tshirt"></i> Tipe: ${product.tipe_kaos == 'lengan_panjang' ? 'Lengan Panjang' : 'Lengan Pendek'}</li>
                                    <li><i class="fas fa-palette"></i> Warna: ${product.warna_kaos}</li>
                                    <li><i class="fas fa-box"></i> Stok: ${product.stok} pcs</li>
                                    <li><i class="fas fa-weight"></i> Berat: ${product.berat_per_pcs || '0.33'} kg/pcs</li>
                                </ul>
                            </div>
                            
                            <div class="mb-4">
                                <h3 class="text-primary">Rp ${parseInt(product.harga_jual).toLocaleString('id-ID')}</h3>
                                ${product.harga_pokok > 0 ? `
                                    <small class="text-muted">
                                        HPP: Rp ${parseInt(product.harga_pokok).toLocaleString('id-ID')} | 
                                        Margin: ${Math.round(((product.harga_jual - product.harga_pokok) / product.harga_pokok) * 100)}%
                                    </small>
                                ` : ''}
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button class="btn btn-primary btn-lg add-to-cart"
                                        data-id="${product.id_produk}"
                                        data-name="${product.merek_kaos}"
                                        data-price="${product.harga_jual}"
                                        onclick="addToCart('${product.id_produk}', '${product.merek_kaos}', ${product.harga_jual})">
                                    <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                                </button>
                                <a href="produk_detail.php?id=${product.id_produk}" class="btn btn-outline-primary">
                                    <i class="fas fa-info-circle"></i> Lihat Detail Lengkap
                                </a>
                            </div>
                        </div>
                    </div>
                `;

                    // Show modal
                    new bootstrap.Modal(document.getElementById('quickViewModal')).show();
                }
            });
    }

    function showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        animation: slideInRight 0.3s ease;
    `;
        notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'} me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

        document.body.appendChild(notification);

        // Add animation
        const style = document.createElement('style');
        style.textContent = `
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    `;
        document.head.appendChild(style);

        // Auto remove after 3 seconds
        setTimeout(() => {
            notification.style.animation = 'slideInRight 0.3s ease reverse';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }
</script>

<style>
    .product-card {
        border: 1px solid #e3e6f0;
        border-radius: 10px;
        overflow: hidden;
        transition: all 0.3s ease;
        height: 100%;
    }

    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
    }

    .product-image {
        height: 200px;
        overflow: hidden;
        position: relative;
    }

    .product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .product-card:hover .product-image img {
        transform: scale(1.1);
    }

    .product-badges {
        z-index: 1;
    }

    .product-overlay {
        z-index: 2;
        transition: opacity 0.3s ease;
    }

    .product-card:hover .product-overlay {
        opacity: 1;
    }

    .color-dot {
        width: 15px;
        height: 15px;
        border-radius: 50%;
        display: inline-block;
        border: 1px solid #dee2e6;
    }

    .transition-all {
        transition: all 0.3s ease;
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

    .btn-primary {
        background-color: #452829;
        border-color: #452829;
    }

    .btn-primary:hover {
        background-color: #57595B;
        border-color: #57595B;
    }

    .text-truncate {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
</style>