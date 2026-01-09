<?php
// login.php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/libs/auth.php';

$auth = new Auth();
$error = '';
$success = '';

// Get store settings
$settings = [];
$result = $conn->query("SELECT setting_key, setting_value FROM system_settings WHERE is_public = 1");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

error_log("=== LOGIN PAGE ACCESSED ===");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    error_log("Form submitted - Username: '$username'");

    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi';
        error_log("Validation failed: Empty fields");
    } else {
        if ($auth->login($username, $password)) {
            error_log("Login successful, redirecting...");

            // Debug session
            error_log("Session role: " . $_SESSION['role']);

            // Redirect berdasarkan role
            switch ($_SESSION['role']) {
                case 'admin':
                    header('Location: pages/admin/dashboard.php');
                    break;
                case 'kasir':
                    header('Location: pages/kasir/dashboard.php');
                    break;
                case 'customer':
                    header('Location: pages/customer/dashboard.php');
                    break;
                default:
                    header('Location: index.php');
            }
            exit();
        } else {
            $error = 'Username atau password salah';
            error_log("Login failed in login.php");
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo htmlspecialchars($settings['store_name'] ?? 'DistroZone'); ?></title>
    <meta name="description" content="Login ke akun DistroZone untuk akses penuh ke semua fitur dan produk eksklusif">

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
            <div class="spinner-text">Loading Login Page...</div>
        </div>
    </div>

    <!-- Navigation (Simplified) -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-logo">
                <i class="fas fa-tshirt"></i>
                <?php echo htmlspecialchars($settings['store_name'] ?? 'DistroZone'); ?>
            </a>

            <div class="nav-menu" id="navMenu">
                <a href="index.php" class="nav-link">
                    <i class="fas fa-home"></i> Beranda
                </a>
                <a href="register.php" class="nav-link btn-secondary">
                    <i class="fas fa-user-plus"></i> Daftar
                </a>
            </div>

            <div class="nav-toggle" id="navToggle">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>

    <!-- Login Section -->
    <section class="section login-section">
        <div class="container">
            <div class="login-content">
                <div class="login-image animate-slide-left">
                    <div class="login-illustration">
                        <div class="illustration-frame">
                            <i class="fas fa-user-shield" style="font-size: 8rem; color: var(--color-cream);"></i>
                        </div>
                        <div class="illustration-text">
                            <h3>Login Aman & Terpercaya</h3>
                            <p>Akses semua fitur eksklusif DistroZone dengan akun Anda</p>
                        </div>
                    </div>

                    <div class="login-features">
                        <div class="feature-item">
                            <i class="fas fa-bolt"></i>
                            <span>Akses Cepat ke Dashboard</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-shopping-cart"></i>
                            <span>Lacak Pesanan</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-gift"></i>
                            <span>Penawaran Eksklusif</span>
                        </div>
                    </div>
                </div>

                <div class="login-form animate-slide-right">
                    <div class="login-header">
                        <h1 class="section-title">
                            Login
                        </h1>
                        <p class="section-subtitle">
                            Selamat datang kembali di
                            <?php echo htmlspecialchars($settings['store_name'] ?? 'DistroZone'); ?>
                        </p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-error animate-slide-up">
                            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success animate-slide-up">
                            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="" class="animate-slide-up" id="loginForm">
                        <div class="form-group">
                            <div class="input-with-icon">
                                <i class="fas fa-user"></i>
                                <input type="text" id="username" name="username" class="form-control"
                                    placeholder="Username atau Email" required autofocus
                                    value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                            </div>
                            <small class="form-help">Masukkan username atau email terdaftar</small>
                        </div>

                        <div class="form-group">
                            <div class="input-with-icon">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="password" name="password" class="form-control"
                                    placeholder="Password" required>
                                <button type="button" class="toggle-password" onclick="togglePassword()">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <small class="form-help">
                                <a href="#" class="forgot-password">Lupa password?</a>
                            </small>
                        </div>

                        <div class="form-group remember-me animate-slide-up">
                            <label class="checkbox-container">
                                <input type="checkbox" id="remember" name="remember">
                                <span class="checkmark"></span>
                                Ingat saya
                            </label>
                        </div>

                        <button type="submit" class="btn-primary btn-large btn-login animate-slide-up">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </button>

                    </form>

                    <div class="login-footer animate-fade-up">
                        <p>Belum punya akun? <a href="register.php" class="highlight-link">Daftar sekarang</a></p>
                        <p><a href="index.php" class="back-home"><i class="fas fa-arrow-left"></i> Kembali ke
                                Beranda</a></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="assets/js/landing.js"></script>
</body>

</html>