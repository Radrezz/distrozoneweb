<?php
// WEB_APP/index.php
session_start();
require_once 'config/database.php';

// If user is logged in, redirect to their dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: pages/admin/dashboard.php');
            exit();
        case 'kasir':
            header('Location: pages/kasir/dashboard.php');
            exit();
        case 'customer':
            header('Location: pages/customer/dashboard.php');
            exit();
    }
}

// Get featured products
$products = [];
try {
    $query = "SELECT * FROM produk WHERE status = 'available' AND stok > 0 ORDER BY created_at DESC LIMIT 6";
    $result = $conn->query($query);
    if ($result) {
        $products = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
    }
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
}

// Get store settings
$settings = [];
$result = $conn->query("SELECT setting_key, setting_value FROM system_settings WHERE is_public = 1");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Get today's operational hours
$today = date('N'); // 1=Monday, 7=Sunday
$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$todayIndo = $days[$today - 1];

$stmt = $conn->prepare("SELECT * FROM jam_operasional WHERE hari = ?");
$stmt->bind_param("s", $todayIndo);
$stmt->execute();
$todayOperational = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get shipping rates
$shippingRates = [];
$result = $conn->query("SELECT wilayah, ongkir_per_kg, estimasi_hari FROM tarif_ongkir WHERE status = 'active' LIMIT 4");
while ($row = $result->fetch_assoc()) {
    $shippingRates[] = $row;
}

// Get transaction statistics
$stats = [];
$result = $conn->query("SELECT 
    (SELECT COUNT(*) FROM users WHERE role = 'customer' AND status = 'active') as total_customers,
    (SELECT COUNT(*) FROM produk WHERE status = 'available') as total_products,
    (SELECT COUNT(*) FROM transaksi_online WHERE status = 'delivered') as delivered_orders");
if ($result) {
    $stats = $result->fetch_assoc();
}

// Cart count
$cartCount = 0;
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'customer') {
    // You might want to get actual cart count from database or session
    $cartCount = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($settings['store_name'] ?? 'DistroZone'); ?> - Toko Kaos Distro Premium</title>
    <meta name="description"
        content="DistroZone - Toko kaos distro premium dengan berbagai model, warna, dan ukuran. Belanja online dengan kualitas terbaik.">

    <!-- Favicon -->
    <link rel="apple-touch-icon" sizes="180x180" href="favicon/apple-touch-icon.png" />
    <link rel="icon" type="image/png" sizes="32x32" href="favicon/favicon-32x32.png" />
    <link rel="icon" type="image/png" sizes="16x16" href="favicon/favicon-16x16.png" />
    <link rel="manifest" href="favicon/site.webmanifest" />

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="assets/css/landing.css">
</head>

<body>
    <!-- Loading Animation -->
    <div class="loading-screen" id="loadingScreen">
        <div class="loading-spinner">
            <div class="spinner-circle"></div>
            <div class="spinner-text">Loading <?php echo $settings['store_name'] ?? 'DistroZone'; ?>...</div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-logo">
                <i class="fas fa-tshirt"></i>
                <?php echo htmlspecialchars($settings['store_name'] ?? 'DistroZone'); ?>
            </a>

            <div class="nav-menu" id="navMenu">
                <a href="#products" class="nav-link">
                    <i class="fas fa-store"></i> Produk
                </a>
                <a href="#shipping" class="nav-link">
                    <i class="fas fa-truck"></i> Pengiriman
                </a>
                <a href="#operational" class="nav-link">
                    <i class="fas fa-clock"></i>Operasional
                </a>
                <a href="#about" class="nav-link">
                    <i class="fas fa-info-circle"></i> Tentang
                </a>

                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="login.php" class="nav-link btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                    <a href="register.php" class="nav-link btn-secondary">
                        <i class="fas fa-user-plus"></i> Daftar
                    </a>
                <?php else: ?>
                    <a href="pages/<?php echo $_SESSION['role']; ?>/dashboard.php" class="nav-link btn-primary">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="pages/auth/logout.php" class="nav-link btn-secondary">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                <?php endif; ?>
            </div>

            <div class="nav-toggle" id="navToggle">
                <i class="fas fa-bars"></i>
            </div>

            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer' && $cartCount > 0): ?>
                <a href="pages/customer/cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count" id="cartCount"><?php echo $cartCount; ?></span>
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section" id="hero">
        <div class="hero-content">
            <h1 class="hero-title">
                <span class="text-reveal">Toko Kaos Distro</span>
                <span class="text-reveal highlight">Premium</span>
            </h1>
            <p class="hero-subtitle">
                <?php echo $settings['store_name'] ?? 'DistroZone'; ?> menghadirkan koleksi kaos distro berkualitas
                premium
                dengan desain eksklusif. Bahan nyaman, sablon awet, dan model terkini untuk gaya sehari-hari Anda.
            </p>
            <div class="hero-buttons">
                <a href="#products" class="btn-primary btn-large btn-pulse">
                    <i class="fas fa-shopping-bag"></i> Belanja Sekarang
                </a>
                <a href="#about" class="btn-secondary btn-large">
                    <i class="fas fa-info-circle"></i> Pelajari Lebih Lanjut
                </a>
            </div>
        </div>

        <div class="hero-image">
            <div class="floating-images">
                <div class="floating-1"></div>
                <div class="floating-2"></div>
                <div class="floating-3"></div>
            </div>
        </div>

        <!-- Scroll Indicator -->
        <div class="scroll-indicator">
            <i class="fas fa-chevron-down"></i>
        </div>
    </section>

    <!-- Features Section -->
    <section class="section features-section">
        <div class="container">
            <h2 class="section-title animate-fade-up">
                Kenapa Memilih <span class="highlight">DistroZone?</span>
            </h2>
            <p class="section-subtitle animate-fade-up">
                Kami menawarkan pengalaman berbelanja kaos distro terbaik
            </p>

            <div class="features-grid">
                <div class="feature-card animate-slide-left">
                    <div class="feature-icon">
                        <i class="fas fa-award"></i>
                    </div>
                    <h3>Kualitas Premium</h3>
                    <p>Bahan katun combed 30s dengan sablon yang tahan lama</p>
                </div>

                <div class="feature-card animate-slide-up">
                    <div class="feature-icon">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <h3>Pengiriman Cepat</h3>
                    <p>Pengiriman ke seluruh Jawa dengan estimasi 2-3 hari</p>
                </div>

                <div class="feature-card animate-slide-up">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3>Customer Service</h3>
                    <p>Layanan 10.00 - 17.00 tanpa hari libur</p>
                </div>

                <div class="feature-card animate-slide-right">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Garansi Kualitas</h3>
                    <p>Garansi 30 hari untuk produk cacat</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Products Preview -->
    <section class="section products-section" id="products">
        <div class="container">
            <h2 class="section-title animate-fade-up">
                Produk <span class="highlight">Terbaru</span>
            </h2>
            <p class="section-subtitle animate-fade-up">
                Koleksi kaos distro eksklusif kami
            </p>

            <?php if (!empty($products)): ?>
                <div class="products-grid">
                    <?php foreach ($products as $index => $product): ?>
                        <?php
                        $animationClass = '';
                        if ($index % 3 === 0) {
                            $animationClass = 'animate-slide-left';
                        } elseif ($index % 3 === 1) {
                            $animationClass = 'animate-slide-up';
                        } else {
                            $animationClass = 'animate-slide-right';
                        }
                        ?>
                        <div class="product-card <?php echo $animationClass; ?>">
                            <div class="product-image">
                                <?php
                                $imageFile = !empty($product['foto_kaos']) ? "assets/images/products/{$product['foto_kaos']}" : "https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80";
                                ?>
                                <img src="<?php echo $imageFile; ?>"
                                    alt="<?php echo htmlspecialchars($product['merek_kaos']); ?>" loading="lazy">
                                <div class="product-badge">
                                    <span class="badge-new">NEW</span>
                                    <span class="badge-stock">Stok: <?php echo $product['stok']; ?></span>
                                </div>
                                <!-- Quick View Overlay -->
                                <div class="product-overlay">
                                    <button class="btn-quick-view" data-id="<?php echo $product['id_produk']; ?>">
                                        <i class="fas fa-eye"></i> Quick View
                                    </button>
                                </div>
                            </div>
                            <div class="product-info">
                                <h3><?php echo htmlspecialchars($product['merek_kaos']); ?></h3>
                                <p class="product-meta">
                                    <span class="color-dot"
                                        style="background-color: <?php echo htmlspecialchars($product['warna_kaos']); ?>"></span>
                                    <?php echo htmlspecialchars($product['warna_kaos']); ?> •
                                    <?php echo htmlspecialchars($product['ukuran']); ?> •
                                    <?php echo $product['tipe_kaos'] == 'lengan_panjang' ? 'L.Panjang' : 'L.Pendek'; ?>
                                </p>
                                <div class="product-price">
                                    <span class="price">Rp
                                        <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?></span>
                                </div>
                                <div class="product-actions">
                                    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
                                        <button class="btn-add-cart" data-id="<?php echo $product['id_produk']; ?>">
                                            <i class="fas fa-cart-plus"></i> Tambah
                                        </button>
                                    <?php endif; ?>
                                    <a href="pages/customer/detail-produk.php?id=<?php echo $product['id_produk']; ?>"
                                        class="btn-view-details">
                                        <i class="fas fa-info-circle"></i> Detail
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state animate-fade-up text-center">
                    <i class="fas fa-tshirt" style="font-size: 3rem; color: var(--color-gray); margin-bottom: 1rem;"></i>
                    <h3>Belum ada produk tersedia</h3>
                    <p>Stok sedang diperbarui, silakan coba lagi nanti</p>
                </div>
            <?php endif; ?>

            <div class="text-center animate-fade-up mt-3">
                <a href="<?php echo isset($_SESSION['user_id']) ? 'pages/customer/produk.php' : 'login.php'; ?>"
                    class="btn-primary btn-large">
                    <i class="fas fa-store"></i> Lihat Semua Produk
                </a>
            </div>
        </div>
    </section>

    <!-- Shipping Section -->
    <section id="shipping" class="section">
        <div class="container">
            <h2 class="section-title animate-fade-up">
                Tarif <span class="highlight">Pengiriman</span>
            </h2>
            <p class="section-subtitle animate-fade-up">
                Kami melayani pengiriman ke seluruh wilayah Jawa dengan harga terjangkau
            </p>

            <div class="shipping-section animate-fade-up">
                <table class="shipping-table">
                    <thead>
                        <tr>
                            <th>Wilayah Pengiriman</th>
                            <th>Ongkos Kirim per Kg</th>
                            <th>Estimasi Pengiriman</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($shippingRates)): ?>
                            <?php foreach ($shippingRates as $index => $rate): ?>
                                <tr class="animate-slide-up">
                                    <td><?php echo htmlspecialchars($rate['wilayah']); ?></td>
                                    <td>Rp <?php echo number_format($rate['ongkir_per_kg'], 0, ',', '.'); ?></td>
                                    <td><?php echo htmlspecialchars($rate['estimasi_hari']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center; padding: 2rem;">Data tarif sedang diperbarui</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div
                    style="padding: 1rem; background: var(--color-light); font-size: 0.9rem; color: var(--color-gray); border-radius: 0 0 var(--radius-lg) var(--radius-lg);">
                    <i class="fas fa-info-circle"></i> Note: 1 kg dapat memuat 3 kaos, minimal pengiriman dihitung 1 kg
                </div>
            </div>
        </div>
    </section>

    <!-- Operational Hours Section -->
    <section id="operational" class="section">
        <div class="container">
            <h2 class="section-title animate-fade-up">
                Jam <span class="highlight">Operasional</span>
            </h2>
            <p class="section-subtitle animate-fade-up">
                Kami siap melayani Anda sesuai dengan jam operasional berikut
            </p>

            <div class="hours-card animate-fade-up">
                <h3><i class="fas fa-clock"></i> Jadwal Buka Toko</h3>

                <div class="hours-grid">
                    <?php
                    $result = $conn->query("SELECT * FROM jam_operasional ORDER BY 
                        CASE hari 
                            WHEN 'Senin' THEN 1
                            WHEN 'Selasa' THEN 2
                            WHEN 'Rabu' THEN 3
                            WHEN 'Kamis' THEN 4
                            WHEN 'Jumat' THEN 5
                            WHEN 'Sabtu' THEN 6
                            WHEN 'Minggu' THEN 7
                        END");

                    $counter = 0;
                    while ($day = $result->fetch_assoc()):
                        $counter++;
                        ?>
                        <div
                            class="hour-item <?php echo $day['hari'] == $todayIndo ? 'hour-today' : ''; ?> animate-slide-up">
                            <span class="hour-day">
                                <?php echo $day['hari']; ?>
                                <?php if ($day['hari'] == $todayIndo): ?>
                                    <span
                                        style="background: var(--color-accent); color: white; padding: 2px 8px; border-radius: 4px; font-size: 0.7rem; margin-left: 5px;">HARI
                                        INI</span>
                                <?php endif; ?>
                            </span>
                            <span class="hour-time">
                                <?php if ($day['is_libur_offline']): ?>
                                    <span style="color: var(--color-accent);">Libur Offline</span>
                                <?php elseif ($day['buka_offline']): ?>
                                    <?php echo date('H:i', strtotime($day['buka_offline'])); ?> -
                                    <?php echo date('H:i', strtotime($day['tutup_offline'])); ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </span>
                        </div>
                    <?php endwhile; ?>
                </div>

                <div class="hour-today animate-fade-up">
                    <strong>Informasi Hari Ini (<?php echo $todayIndo; ?>):</strong><br>
                    <small>
                        Offline:
                        <?php if ($todayOperational['is_libur_offline']): ?>
                            <span style="color: var(--color-accent);">Libur</span>
                        <?php elseif ($todayOperational['buka_offline']): ?>
                            <?php echo date('H:i', strtotime($todayOperational['buka_offline'])); ?> -
                            <?php echo date('H:i', strtotime($todayOperational['tutup_offline'])); ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                        | Online:
                        <?php if ($todayOperational['is_libur_online']): ?>
                            <span style="color: var(--color-accent);">Libur</span>
                        <?php else: ?>
                            <?php echo date('H:i', strtotime($todayOperational['buka_online'])); ?> -
                            <?php echo date('H:i', strtotime($todayOperational['tutup_online'])); ?>
                        <?php endif; ?>
                    </small>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="section about-section">
        <div class="container">
            <div class="about-content">
                <h2 class="section-title animate-slide-left">
                    Tentang <span class="highlight">DistroZone</span>
                </h2>
                <p class="animate-slide-left">
                    <?php echo $settings['store_name'] ?? 'DistroZone'; ?> adalah toko kaos distro premium yang
                    berdiri sejak 2019. Kami berkomitmen untuk menyediakan kaos dengan kualitas terbaik,
                    bahan nyaman, dan desain eksklusif.
                </p>
                <div class="about-features">
                    <div class="about-feature animate-slide-left">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <h4>Lokasi Toko</h4>
                            <p><?php echo $settings['store_address'] ?? 'Jl. Raya Pegangsaan Timur No.29H Kelapa Gading Jakarta'; ?>
                            </p>
                        </div>
                    </div>
                    <div class="about-feature animate-slide-left">
                        <i class="fas fa-clock"></i>
                        <div>
                            <h4>Jam Operasional</h4>
                            <p>Offline: 10.00 - 20.00 (Senin libur)<br>
                                Online: 10.00 - 17.00 (Setiap hari)</p>
                        </div>
                    </div>
                    <div class="about-feature animate-slide-left">
                        <i class="fas fa-phone"></i>
                        <div>
                            <h4>Kontak</h4>
                            <p><?php echo $settings['store_phone'] ?? '021-1234567'; ?><br>
                                <?php echo $settings['store_email'] ?? 'info@distrozone.com'; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="about-image animate-slide-right">
                <div class="image-frame">
                    <img src="assets/images/logo.jpeg" alt="Toko DistroZone" loading="lazy">
                </div>
                <!-- Floating Badge -->
                <div class="floating-badge animate-slide-right">
                    <i class="fas fa-star"></i> 5.0 Rating
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="section contact-section">
        <div class="container">
            <h2 class="section-title animate-fade-up">
                Hubungi <span class="highlight">Kami</span>
            </h2>

            <div class="contact-grid">
                <div class="contact-info">
                    <div class="contact-item animate-slide-left">
                        <div class="contact-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div>
                            <h4>Telepon</h4>
                            <p><?php echo $settings['store_phone'] ?? '021-1234567'; ?></p>
                        </div>
                    </div>
                    <div class="contact-item animate-slide-left">
                        <div class="contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <h4>Email</h4>
                            <p><?php echo $settings['store_email'] ?? 'info@distrozone.com'; ?></p>
                        </div>
                    </div>
                    <div class="contact-item animate-slide-left">
                        <div class="contact-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <h4>Alamat</h4>
                            <p><?php echo $settings['store_address'] ?? 'Jln. Raya Pegangsaan Timur No.29H Kelapa Gading, Jakarta Utara'; ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="contact-form animate-slide-right">
                    <form id="contactForm">
                        <div class="form-group">
                            <input type="text" placeholder="Nama Lengkap" required class="animate-slide-up">
                        </div>
                        <div class="form-group">
                            <input type="email" placeholder="Email" required class="animate-slide-up">
                        </div>
                        <div class="form-group">
                            <textarea placeholder="Pesan Anda" rows="4" required class="animate-slide-up"></textarea>
                        </div>
                        <button type="submit" class="btn-primary btn-large animate-slide-up">
                            <i class="fas fa-paper-plane"></i> Kirim Pesan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
    <script src="assets/js/landing.js"></script>

</body>

</html>