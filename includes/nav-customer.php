<?php
// includes/nav-customer.php

if (!isset($_SESSION)) {
    session_start();
}

// Dapatkan data pelanggan
$customer = [];
if (isset($_SESSION['user_id'])) {
    require_once '../config/database.php';
    $stmt = $conn->prepare("SELECT nama_lengkap, foto_profil FROM users WHERE id_user = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $customer = $stmt->get_result()->fetch_assoc();
}

// Hitung item keranjang
$cartCount = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// Ambil settings toko
$settings = [];
if (isset($conn)) {
    $result = $conn->query("SELECT setting_key, setting_value FROM system_settings WHERE is_public = 1 LIMIT 1");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
}
?>

<!-- Navigation -->
<nav class="navbar">
    <div class="nav-container">
        <a href="../../index.php" class="nav-logo">
            <i class="fas fa-tshirt"></i>
            <span><?php echo htmlspecialchars($settings['store_name'] ?? 'DistroZone'); ?></span>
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
                    <?php if (!empty($customer['foto_profil'])): ?>
                        <img src="../../assets/images/profiles/<?php echo htmlspecialchars($customer['foto_profil']); ?>"
                            class="user-avatar-small" alt="Profile">
                    <?php else: ?>
                        <div class="user-avatar-small">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php endif; ?>
                    <?php echo htmlspecialchars($customer['nama_lengkap'] ?? 'Customer'); ?>
                    <i class="fas fa-chevron-down dropdown-icon"></i>
                </button>
                <div class="dropdown-menu">
                    <a href="profile.php" class="dropdown-item">
                        <i class="fas fa-user-edit"></i> Profil
                    </a>
                    <a href="order_history.php" class="dropdown-item">
                        <i class="fas fa-history"></i> Pesanan Saya
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="../../logout.php" class="dropdown-item logout-item">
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

<script>
    // Mobile menu toggle
    document.addEventListener('DOMContentLoaded', function () {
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

        // Update cart count from localStorage
        function updateCartCount() {
            const cart = JSON.parse(localStorage.getItem('distrozone_cart')) || [];
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);

            const cartCountElements = document.querySelectorAll('.cart-count');
            cartCountElements.forEach(element => {
                if (totalItems > 0) {
                    element.textContent = totalItems;
                    element.style.display = 'inline-flex';
                } else {
                    element.style.display = 'none';
                }
            });
        }

        // Update cart count on page load
        updateCartCount();
    });
</script>