<?php
// includes/admin-header.php
require_once 'favicon-config.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Admin Panel'; ?> - DistroZone</title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- Admin CSS -->
    <link rel="stylesheet" href="../../assets/css/admin.css">

    <!-- Favicon -->
    <?php echo getFaviconHTML('../../'); ?>
</head>

<body class="admin-container">
    <!-- Sidebar -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <a href="dashboard.php" class="brand-logo">
                <div class="logo-icon">DZ</div>
                <div class="logo-text">
                    <h2>DistroZone</h2>
                    <small>Admin Panel</small>
                </div>
            </a>
        </div>

        <nav class="sidebar-menu">
            <a href="dashboard.php"
                class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>

            <div class="sidebar-divider"></div>

            <a href="produk.php"
                class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'produk.php' ? 'active' : ''; ?>">
                <i class="fas fa-tshirt"></i>
                Kelola Produk
            </a>

            <a href="karyawan.php"
                class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'karyawan.php' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                Kelola Pengguna
            </a>

            <div class="sidebar-divider"></div>

            <a href="laporan.php"
                class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i>
                Laporan
            </a>

            <a href="transaksi_online.php"
                class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'transaksi_online.php' ? 'active' : ''; ?>">
                <i class="fas fa-globe"></i>
                Transaksi Online
            </a>

            <a href="transaksi_offline.php"
                class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'transaksi_offline.php' ? 'active' : ''; ?>">
                <i class="fas fa-store"></i>
                Transaksi Offline
            </a>

            <a href="inventory_log.php"
                class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'inventory_log.php' ? 'active' : ''; ?>">
                <i class="fas fa-boxes"></i>
                Log Stok
            </a>

            <div class="sidebar-divider"></div>

            <a href="settings.php"
                class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i>
                Settings
            </a>

            <div class="sidebar-divider"></div>

            <a href="../../logout.php" class="sidebar-item" style="background: var(--color-dark);
  color: var(--color-light);">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                Logout
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="admin-main" id="adminMain">
        <!-- Header -->
        <header class="admin-header">
            <div class="header-left">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title"><?php echo $pageTitle ?? 'Admin Panel'; ?></h1>
            </div>

            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($userData['nama_lengkap'] ?? 'A', 0, 1)); ?>
                </div>
                <div class="user-details">
                    <div class="user-name"><?php echo htmlspecialchars($userData['nama_lengkap'] ?? 'Admin'); ?></div>
                    <div class="user-role"><?php echo $_SESSION['role'] ?? 'admin'; ?></div>
                </div>
            </div>
        </header>

        <!-- Content Area -->
        <div class="container-fluid p-4">
            <!-- Konten halaman akan dimasukkan di sini -->
            <?php if (isset($pageContent))
                echo $pageContent; ?>
        </div>