<?php
// pages/customer/dashboard.php
session_start();
require_once '../../config/database.php';

// Cek login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../../login.php');
    exit();
}

// Ambil data customer
$customer = [];
$stmt = $conn->prepare("SELECT * FROM users WHERE id_user = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

// Statistik pesanan
$orderStats = [
    'total' => 0,
    'pending' => 0,
    'waiting_payment' => 0,
    'verified' => 0,
    'processing' => 0,
    'shipped' => 0,
    'delivered' => 0,
    'cancelled' => 0
];

$stmt = $conn->prepare("
    SELECT status, COUNT(*) as count 
    FROM transaksi_online 
    WHERE id_customer = ? 
    GROUP BY status
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $statusKey = strtolower($row['status']);
    if (isset($orderStats[$statusKey])) {
        $orderStats[$statusKey] = $row['count'];
    }
    $orderStats['total'] += $row['count'];
}

// Pesanan terbaru
$recentOrders = [];
$query = "
    SELECT * FROM transaksi_online 
    WHERE id_customer = ? 
    ORDER BY tanggal_pesanan DESC 
    LIMIT 5
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$recentOrders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Produk rekomendasi (terlaris)
$recommendedProducts = [];
$query = "
    SELECT p.*, 
           (SELECT COUNT(*) FROM detail_transaksi_online dto 
            JOIN transaksi_online t ON t.id_transaksi_online = dto.id_transaksi_online 
            WHERE dto.id_produk = p.id_produk) as total_sold
    FROM produk p 
    WHERE p.status = 'available' AND p.stok > 0 
    ORDER BY total_sold DESC, p.created_at DESC 
    LIMIT 4
";
$result = $conn->query($query);
if ($result) {
    $recommendedProducts = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
}

// Hitung cart dari session
$cartCount = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// Settings toko
$settings = [];
$result = $conn->query("SELECT setting_key, setting_value FROM system_settings WHERE is_public = 1");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo htmlspecialchars($settings['store_name'] ?? 'DistroZone'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/customer.css">
</head>

<body>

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

    <!-- Main Content -->
    <div class="dashboard-container">
        <div class="container">
            <!-- Welcome Banner -->
            <div class="welcome-banner animate-fade-up">
                <div class="welcome-content">
                    <h1>Selamat datang, <?php echo htmlspecialchars($customer['nama_lengkap']); ?>! 👋</h1>
                    <p>Kelola pesanan, lihat produk terbaru, dan nikmati pengalaman belanja terbaik di DistroZone</p>
                    <div class="user-badge">
                        <div class="user-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div>
                            <strong>Customer</strong>
                            <div><?php echo date('d F Y, H:i'); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card primary animate-fade-up animate-delay-1">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $orderStats['total']; ?></h3>
                        <p>Total Pesanan</p>
                    </div>
                </div>

                <div class="stat-card success animate-fade-up animate-delay-2">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $orderStats['waiting_payment'] + $orderStats['processing']; ?></h3>
                        <p>Dalam Proses</p>
                    </div>
                </div>

                <div class="stat-card info animate-fade-up animate-delay-3">
                    <div class="stat-icon">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $orderStats['shipped']; ?></h3>
                        <p>Sedang Dikirim</p>
                    </div>
                </div>

                <div class="stat-card warning animate-fade-up animate-delay-4">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $cartCount; ?></h3>
                        <p>Keranjang Belanja</p>
                    </div>
                </div>
            </div>

            <!-- Main Grid -->
            <div class="dashboard-grid">
                <!-- Left Column -->
                <div>
                    <!-- Recent Orders -->
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-history"></i> Pesanan Terbaru</h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recentOrders)): ?>
                                <div class="table-responsive">
                                    <table class="orders-table">
                                        <thead>
                                            <tr>
                                                <th>Kode</th>
                                                <th>Tanggal</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentOrders as $order): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($order['kode_transaksi']); ?></strong>
                                                    </td>
                                                    <td><?php echo date('d/m/Y', strtotime($order['tanggal_pesanan'])); ?></td>
                                                    <td>Rp <?php echo number_format($order['total_pesanan'], 0, ',', '.'); ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $statusClass = 'status-' . $order['status'];
                                                        $statusText = '';
                                                        switch ($order['status']) {
                                                            case 'pending':
                                                                $statusText = 'Menunggu';
                                                                break;
                                                            case 'waiting_payment':
                                                                $statusText = 'Menunggu Bayar';
                                                                break;
                                                            case 'verified':
                                                                $statusText = 'Terverifikasi';
                                                                break;
                                                            case 'processing':
                                                                $statusText = 'Diproses';
                                                                break;
                                                            case 'shipped':
                                                                $statusText = 'Dikirim';
                                                                break;
                                                            case 'delivered':
                                                                $statusText = 'Sampai';
                                                                break;
                                                            case 'cancelled':
                                                                $statusText = 'Dibatalkan';
                                                                break;
                                                            default:
                                                                $statusText = $order['status'];
                                                        }
                                                        ?>
                                                        <span class="status-badge <?php echo $statusClass; ?>">
                                                            <?php echo $statusText; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="order_detail.php?id=<?php echo $order['id_transaksi_online']; ?>"
                                                            class="btn-view">
                                                            <i class="fas fa-eye"></i> Detail
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-shopping-bag"></i>
                                    <p>Belum ada pesanan</p>
                                    <a href="produk.php" class="btn-add-cart" style="margin-top: 1rem;">
                                        <i class="fas fa-store"></i> Mulai Belanja
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Recommended Products -->
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-star"></i> Rekomendasi Untuk Anda</h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recommendedProducts)): ?>
                                <div class="products-grid">
                                    <?php foreach ($recommendedProducts as $index => $product): ?>
                                        <div class="product-card animate-fade-up animate-delay-<?php echo ($index % 4) + 1; ?>">
                                            <div class="product-image">
                                                <?php
                                                $imageFile = !empty($product['foto_kaos'])
                                                    ? "../../assets/images/products/{$product['foto_kaos']}"
                                                    : "../../assets/images/default-product.jpg";
                                                ?>
                                                <img src="<?php echo $imageFile; ?>"
                                                    alt="<?php echo htmlspecialchars($product['merek_kaos']); ?>">
                                                <div class="product-badge">
                                                    <?php if (isset($product['total_sold']) && $product['total_sold'] > 0): ?>
                                                        <span class="badge-best">Terlaris</span>
                                                    <?php endif; ?>
                                                    <span class="badge-stock"><?php echo $product['stok']; ?> pcs</span>
                                                </div>
                                            </div>
                                            <div class="product-info">
                                                <h4 class="product-title">
                                                    <?php echo htmlspecialchars($product['merek_kaos']); ?>
                                                </h4>
                                                <div class="product-meta">
                                                    <span><?php echo $product['ukuran']; ?></span>
                                                    <span>•</span>
                                                    <span><?php echo $product['tipe_kaos'] == 'lengan_panjang' ? 'L. Panjang' : 'L. Pendek'; ?></span>
                                                </div>
                                                <div class="product-price">
                                                    Rp <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?>
                                                </div>
                                                <div class="product-actions">
                                                    <button class="btn-add-cart" data-id="<?php echo $product['id_produk']; ?>"
                                                        data-name="<?php echo htmlspecialchars($product['merek_kaos']); ?>"
                                                        data-price="<?php echo $product['harga_jual']; ?>">
                                                        <i class="fas fa-cart-plus"></i> Keranjang
                                                    </button>
                                                    <a href="produk_detail.php?id=<?php echo $product['id_produk']; ?>"
                                                        class="btn-view">
                                                        <i class="fas fa-eye"></i> Lihat
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div style="text-align: center; margin-top: 2rem;">
                                    <a href="produk.php" class="btn-add-cart"
                                        style="display: inline-flex; padding: 0.75rem 2rem;">
                                        <i class="fas fa-store"></i> Lihat Semua Produk
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-tshirt"></i>
                                    <p>Belum ada produk tersedia</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div>
                    <!-- Quick Actions -->
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-bolt"></i> Aksi Cepat</h3>
                        </div>
                        <div class="card-body">
                            <div class="quick-actions">
                                <a href="produk.php" class="action-btn">
                                    <i class="fas fa-store"></i>
                                    <div class="action-content">
                                        <h4>Belanja Sekarang</h4>
                                        <p>Temukan produk terbaru</p>
                                    </div>
                                </a>

                                <a href="cart.php" class="action-btn">
                                    <i class="fas fa-shopping-cart"></i>
                                    <div class="action-content">
                                        <h4>Keranjang Saya</h4>
                                        <p><?php echo $cartCount; ?> item</p>
                                    </div>
                                </a>

                                <a href="order_history.php" class="action-btn">
                                    <i class="fas fa-history"></i>
                                    <div class="action-content">
                                        <h4>Riwayat Pesanan</h4>
                                        <p><?php echo $orderStats['total']; ?> pesanan</p>
                                    </div>
                                </a>

                                <a href="chat.php" class="action-btn">
                                    <i class="fas fa-headset"></i>
                                    <div class="action-content">
                                        <h4>Chat Support</h4>
                                        <p>Butuh bantuan?</p>
                                    </div>
                                </a>

                                <a href="profile.php" class="action-btn">
                                    <i class="fas fa-user-edit"></i>
                                    <div class="action-content">
                                        <h4>Edit Profil</h4>
                                        <p>Perbarui data Anda</p>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- User Info -->
                    <div class="card user-info-card">
                        <div class="card-body">
                            <div class="user-avatar-large">
                                <?php if (!empty($customer['foto_profil'])): ?>
                                    <img src="../../assets/images/profiles/<?php echo htmlspecialchars($customer['foto_profil']); ?>"
                                        alt="Profile"
                                        style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                                <?php else: ?>
                                    <i class="fas fa-user"></i>
                                <?php endif; ?>
                            </div>
                            <h3><?php echo htmlspecialchars($customer['nama_lengkap']); ?></h3>
                            <p style="color: #718096; margin-bottom: 1.5rem;">
                                <?php echo htmlspecialchars($customer['email']); ?>
                            </p>

                            <ul class="user-details">
                                <li>
                                    <i class="fas fa-phone"></i>
                                    <span><?php echo htmlspecialchars($customer['no_telepon'] ?? 'Belum diisi'); ?></span>
                                </li>
                                <li>
                                    <i class="fas fa-calendar"></i>
                                    <span>Bergabung:
                                        <?php echo date('d/m/Y', strtotime($customer['created_at'])); ?></span>
                                </li>
                                <?php if ($customer['last_login']): ?>
                                    <li>
                                        <i class="fas fa-sign-in-alt"></i>
                                        <span>Login terakhir:
                                            <?php echo date('d/m/Y H:i', strtotime($customer['last_login'])); ?></span>
                                    </li>
                                <?php endif; ?>
                            </ul>

                            <a href="profile.php" class="btn-add-cart" style="width: 100%;">
                                <i class="fas fa-user-edit"></i> Edit Profil
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer"></div>

    <?php include '../../includes/footer.php'; ?>

    <script>
        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function () {
            console.log('Dashboard loaded');

            // Hide loading screen
            setTimeout(() => {
                const loadingScreen = document.getElementById('loadingScreen');
                if (loadingScreen) {
                    loadingScreen.classList.add('fade-out');
                    setTimeout(() => {
                        loadingScreen.style.display = 'none';
                    }, 500);
                }
            }, 300);

            // Mobile menu toggle
            const navToggle = document.getElementById('navToggle');
            const navMenu = document.getElementById('navMenu');

            if (navToggle && navMenu) {
                navToggle.addEventListener('click', () => {
                    navMenu.classList.toggle('active');
                    navToggle.innerHTML = navMenu.classList.contains('active')
                        ? '<i class="fas fa-times"></i>'
                        : '<i class="fas fa-bars"></i>';
                });

                // Close menu when clicking outside
                document.addEventListener('click', (e) => {
                    if (!navMenu.contains(e.target) && !navToggle.contains(e.target)) {
                        navMenu.classList.remove('active');
                        navToggle.innerHTML = '<i class="fas fa-bars"></i>';
                    }
                });
            }

            // Add to cart functionality
            document.querySelectorAll('.btn-add-cart').forEach(button => {
                button.addEventListener('click', function () {
                    const productId = this.getAttribute('data-id');
                    const productName = this.getAttribute('data-name');
                    const price = this.getAttribute('data-price');

                    addToCart(productId, productName, price);
                });
            });

            // Animate elements on scroll
            const observerOptions = {
                root: null,
                rootMargin: '0px',
                threshold: 0.1
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.animation = 'fadeUp 0.6s ease forwards';
                    }
                });
            }, observerOptions);

            // Observe animated elements
            document.querySelectorAll('.animate-fade-up').forEach(el => {
                observer.observe(el);
            });
        });

        // Add to cart function
        function addToCart(productId, productName, price) {
            const button = event.target.closest('button');
            const originalHTML = button.innerHTML;

            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            button.disabled = true;

            // Prepare form data
            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('quantity', 1);
            formData.append('action', 'add_to_cart');

            // Send AJAX request
            fetch('../../api/cart_api.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast('✓ ' + productName + ' ditambahkan ke keranjang!', 'success');

                        // Update cart count in navbar
                        const cartCount = document.querySelector('.cart-count');
                        if (cartCount) {
                            cartCount.textContent = data.cart_count || '1';
                            cartCount.style.display = 'inline-flex';
                        } else {
                            // Create cart count if doesn't exist
                            const cartLink = document.querySelector('.cart-link');
                            if (cartLink) {
                                const newCartCount = document.createElement('span');
                                newCartCount.className = 'cart-count';
                                newCartCount.textContent = data.cart_count || '1';
                                cartLink.appendChild(newCartCount);
                            }
                        }

                        // Update cart count in quick actions
                        const cartAction = document.querySelector('.action-btn:nth-child(2) p');
                        if (cartAction) {
                            cartAction.textContent = (data.cart_count || 1) + ' item';
                        }
                    } else {
                        showToast(data.message || 'Gagal menambahkan ke keranjang', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('Terjadi kesalahan', 'error');
                })
                .finally(() => {
                    setTimeout(() => {
                        button.innerHTML = originalHTML;
                        button.disabled = false;
                    }, 500);
                });
        }

        // Show toast notification
        function showToast(message, type = 'success') {
            const toastContainer = document.getElementById('toastContainer');
            if (!toastContainer) return;

            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
            `;

            toastContainer.appendChild(toast);

            // Remove after 3 seconds
            setTimeout(() => {
                toast.style.animation = 'slideInRight 0.3s ease reverse, fadeOut 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Navbar scroll effect
        let lastScroll = 0;
        const navbar = document.querySelector('.navbar');

        if (navbar) {
            window.addEventListener('scroll', () => {
                const currentScroll = window.pageYOffset;

                if (currentScroll <= 100) {
                    navbar.classList.remove('hidden');
                    return;
                }

                if (currentScroll > lastScroll && currentScroll > 100) {
                    navbar.classList.add('hidden');
                } else {
                    navbar.classList.remove('hidden');
                }

                lastScroll = currentScroll;
            });
        }
    </script>
</body>

</html>