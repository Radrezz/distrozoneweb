<?php
// includes/nav-kasir.php


if (!isset($_SESSION)) {
    session_start();
}

// Dapatkan data kasir
$kasir = [];
$settings = [];

// Coba beberapa kemungkinan path untuk database.php
$databasePaths = [
    __DIR__ . '/../../config/database.php',  // Dari includes/
    $_SERVER['DOCUMENT_ROOT'] . '/distrozone/config/database.php', // Absolute path
    dirname(__DIR__, 2) . '/config/database.php', // Dua level ke atas
];

$databaseLoaded = false;
foreach ($databasePaths as $dbPath) {
    if (file_exists($dbPath)) {
        require_once $dbPath;
        $databaseLoaded = true;
        break;
    }
}

if (!$databaseLoaded) {
    // Debug: Tampilkan error tapi jangan crash
    error_log("Database file not found. Checked paths: " . implode(', ', $databasePaths));

    // Tetap lanjutkan, mungkin database sudah dimuat sebelumnya
    if (!isset($conn)) {
        die("Database connection failed. Please contact administrator.");
    }
}

if (isset($_SESSION['user_id']) && isset($conn)) {
    try {
        $stmt = $conn->prepare("SELECT nama_lengkap, foto_profil FROM users WHERE id_user = ?");
        if ($stmt) {
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result) {
                $kasir = $result->fetch_assoc();
            }
            $stmt->close();
        }
    } catch (Exception $e) {
        error_log("Error fetching kasir data: " . $e->getMessage());
    }
}

// Ambil settings toko
if (isset($conn)) {
    try {
        $result = $conn->query("SELECT setting_key, setting_value FROM system_settings WHERE is_public = 1");
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
            $result->free();
        }
    } catch (Exception $e) {
        error_log("Error fetching settings: " . $e->getMessage());
    }
}

// Tentukan base URL untuk link
$currentDir = dirname($_SERVER['PHP_SELF']);
if (strpos($currentDir, 'pages/kasir') !== false) {
    // Jika diakses dari pages/kasir/
    $basePath = '../../';
} else {
    // Default
    $basePath = '';
}
?>


<!-- Navigation Kasir -->
<nav class="navbar">
    <div class="nav-container">
        <a href="<?php echo $basePath; ?>pages/kasir/dashboard.php" class="nav-logo">
            <i class="fas fa-tshirt"></i>
            <span><?php echo htmlspecialchars($settings['store_name'] ?? 'DistroZone'); ?>
                <span class="highlight">Kasir</span>
            </span>
        </a>

        <div class="nav-menu" id="navMenu">
            <a href="<?php echo $basePath; ?>pages/kasir/dashboard.php" class="nav-link">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="<?php echo $basePath; ?>pages/kasir/transaksi.php" class="nav-link">
                <i class="fas fa-exchange-alt"></i> Transaksi
            </a>
            <a href="<?php echo $basePath; ?>pages/kasir/laporan.php" class="nav-link">
                <i class="fas fa-chart-bar"></i> Laporan
            </a>
            <a href="<?php echo $basePath; ?>pages/kasir/chat_support.php" class="nav-link">
                <i class="fas fa-comments"></i> Chat Support
            </a>

            <!-- User Dropdown -->
            <div class="user-dropdown">
                <button class="nav-link user-toggle">
                    <?php if (!empty($kasir['foto_profil'])): ?>
                        <?php
                        $profileImage = $basePath . 'assets/images/profiles/' . htmlspecialchars($kasir['foto_profil']);
                        $profileExists = file_exists($_SERVER['DOCUMENT_ROOT'] . '/distrozone/' . str_replace('../', '', $profileImage));
                        ?>
                        <img src="<?php echo $profileExists ? $profileImage : ($basePath . 'assets/images/default-avatar.jpg'); ?>"
                            class="user-avatar-small" alt="Profile"
                            onerror="this.src='<?php echo $basePath; ?>assets/images/default-avatar.jpg'">
                    <?php else: ?>
                        <div class="user-avatar-small">
                            <i class="fas fa-user-tie"></i>
                        </div>
                    <?php endif; ?>
                    <?php echo htmlspecialchars($kasir['nama_lengkap'] ?? 'Kasir'); ?>
                    <i class="fas fa-chevron-down dropdown-icon"></i>
                </button>
                <div class="dropdown-menu">
                    <a href="<?php echo $basePath; ?>pages/kasir/profile.php" class="dropdown-item">
                        <i class="fas fa-user-edit"></i> Profil Kasir
                    </a>
                    <a href="<?php echo $basePath; ?>pages/kasir/laporan.php" class="dropdown-item">
                        <i class="fas fa-file-alt"></i> Laporan Harian
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="<?php echo $basePath; ?>logout.php" class="dropdown-item logout-item">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>

        <!-- Mobile Menu Toggle -->
        <button class="nav-toggle" id="navToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</nav>

<style>
    /* Navbar Kasir Styles */
    .navbar {
        position: fixed;
        top: 0;
        width: 100%;
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(15px);
        padding: 0;
        z-index: 1000;
        box-shadow: var(--shadow-sm);
        transition: all var(--transition-normal);
        border-bottom: 1px solid rgba(232, 209, 197, 0.2);
        height: 70px;
    }

    .nav-container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 2rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: 70px;
    }

    .nav-logo {
        display: flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--color-dark);
        padding: 0.5rem 0;
        transition: transform var(--transition-normal);
    }

    .nav-logo:hover {
        transform: scale(1.02);
    }

    .nav-logo i {
        color: var(--color-dark);
        font-size: 1.8rem;
    }

    .highlight {
        color: var(--color-accent);
        position: relative;
        font-style: italic;
    }

    .nav-menu {
        display: flex;
        align-items: center;
        gap: 1rem;
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .nav-link {
        display: flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        color: var(--color-gray);
        font-weight: 500;
        padding: 0.6rem 1rem;
        border-radius: var(--radius-md);
        transition: all var(--transition-normal);
        font-size: 0.95rem;
        position: relative;
        white-space: nowrap;
        border: 2px solid transparent;
    }

    .nav-link::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 0;
        height: 2px;
        background: var(--color-accent);
        transition: width var(--transition-normal);
    }

    .nav-link:hover::after {
        width: 70%;
    }

    .nav-link:hover {
        color: var(--color-dark);
        background: rgba(232, 209, 197, 0.1);
        border-color: var(--color-cream);
    }

    /* User Dropdown */
    .user-dropdown {
        position: relative;
    }

    .user-toggle {
        background: none;
        border: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 0.5rem 1rem;
    }

    .user-avatar-small {
        width: 35px;
        height: 35px;
        border-radius: var(--radius-full);
        background: linear-gradient(135deg, var(--color-dark), var(--color-accent));
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
    }

    .user-avatar-small img {
        width: 100%;
        height: 100%;
        border-radius: var(--radius-full);
        object-fit: cover;
        border: 2px solid rgba(255, 255, 255, 0.3);
    }

    .dropdown-menu {
        position: absolute;
        top: 100%;
        right: 0;
        background: var(--color-white);
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-lg);
        padding: 0.5rem 0;
        min-width: 200px;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-10px);
        transition: all var(--transition-normal);
        z-index: 1000;
        border: 1px solid rgba(232, 209, 197, 0.2);
    }

    .user-dropdown:hover .dropdown-menu {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }

    .dropdown-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 0.75rem 1rem;
        text-decoration: none;
        color: var(--color-gray);
        transition: all var(--transition-fast);
    }

    .dropdown-item:hover {
        background: var(--color-light);
        color: var(--color-dark);
    }

    .dropdown-divider {
        height: 1px;
        background: var(--color-cream);
        margin: 0.5rem 0;
    }

    .logout-item {
        color: var(--color-danger);
    }

    .logout-item:hover {
        background: rgba(220, 53, 69, 0.1);
    }

    /* Mobile Menu */
    .nav-toggle {
        display: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: var(--color-dark);
        background: none;
        border: none;
        padding: 0.5rem;
        margin: 0;
    }

    @media (max-width: 992px) {
        .nav-container {
            padding: 0 1rem;
        }

        .nav-menu {
            position: fixed;
            top: 70px;
            left: 0;
            width: 100%;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(15px);
            flex-direction: column;
            padding: 1rem;
            box-shadow: var(--shadow-md);
            transform: translateY(-100%);
            opacity: 0;
            visibility: hidden;
            transition: all var(--transition-normal);
            z-index: 999;
            border-top: 1px solid rgba(232, 209, 197, 0.2);
            gap: 0.5rem;
        }

        .nav-menu.active {
            transform: translateY(0);
            opacity: 1;
            visibility: visible;
        }

        .nav-link {
            width: 100%;
            justify-content: center;
            padding: 0.8rem 1rem;
            font-size: 1rem;
        }

        .nav-toggle {
            display: block;
        }

        .user-dropdown {
            width: 100%;
        }

        .dropdown-menu {
            position: static;
            box-shadow: none;
            opacity: 1;
            visibility: visible;
            transform: none;
            background: transparent;
            padding: 0;
            display: none;
            border: none;
        }

        .user-dropdown:hover .dropdown-menu,
        .user-dropdown.active .dropdown-menu {
            display: block;
        }
    }
</style>

<script>
    // Mobile menu toggle
    document.addEventListener('DOMContentLoaded', function () {
        const navToggle = document.getElementById('navToggle');
        const navMenu = document.getElementById('navMenu');
        const userToggle = document.querySelector('.user-toggle');
        const userDropdown = document.querySelector('.user-dropdown');
        const dropdownMenu = document.querySelector('.dropdown-menu');

        // Toggle mobile menu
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

                    if (window.innerWidth <= 992 && dropdownMenu) {
                        dropdownMenu.style.display = 'none';
                        userDropdown.classList.remove('active');
                    }
                }
            });
        }

        // Mobile dropdown toggle
        if (userToggle && window.innerWidth <= 992) {
            userToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                e.preventDefault();

                const isActive = userDropdown.classList.contains('active');
                userDropdown.classList.toggle('active');
                dropdownMenu.style.display = isActive ? 'none' : 'block';

                // Close other dropdowns if any
                document.querySelectorAll('.user-dropdown.active').forEach(dropdown => {
                    if (dropdown !== userDropdown) {
                        dropdown.classList.remove('active');
                        dropdown.querySelector('.dropdown-menu').style.display = 'none';
                    }
                });
            });
        }

        // Desktop dropdown hover
        if (window.innerWidth > 992) {
            // Auto close dropdown when clicking outside on desktop
            document.addEventListener('click', (e) => {
                if (!userDropdown.contains(e.target)) {
                    dropdownMenu.style.opacity = 0;
                    dropdownMenu.style.visibility = 'hidden';
                    dropdownMenu.style.transform = 'translateY(-10px)';
                }
            });
        }

        // Handle window resize
        window.addEventListener('resize', function () {
            if (window.innerWidth > 992) {
                // Reset for desktop
                if (dropdownMenu) {
                    dropdownMenu.style.display = '';
                    userDropdown.classList.remove('active');
                }
                if (navMenu) {
                    navMenu.classList.remove('active');
                    if (navToggle) {
                        navToggle.innerHTML = '<i class="fas fa-bars"></i>';
                    }
                }
            }
        });
    });
</script>