<?php
// register.php
session_start();
require_once 'config/database.php';
require_once 'libs/auth.php';

$auth = new Auth();
$error = '';
$success = '';

// Get store settings
$settings = [];
$result = $conn->query("SELECT setting_key, setting_value FROM system_settings WHERE is_public = 1");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'username' => trim($_POST['username']),
        'password' => $_POST['password'],
        'confirm_password' => $_POST['confirm_password'],
        'nama_lengkap' => trim($_POST['nama_lengkap']),
        'email' => trim($_POST['email']),
        'no_telepon' => trim($_POST['no_telepon']),
        'alamat' => trim($_POST['alamat'])
    ];

    // Validation
    if (empty($data['username']) || empty($data['password']) || empty($data['nama_lengkap'])) {
        $error = 'Username, password, dan nama lengkap harus diisi';
    } elseif ($data['password'] !== $data['confirm_password']) {
        $error = 'Password dan konfirmasi password tidak cocok';
    } elseif (strlen($data['password']) < 6) {
        $error = 'Password minimal 6 karakter';
    } elseif ($auth->registerCustomer($data)) {
        $success = 'Pendaftaran berhasil! Silakan login.';
        header('refresh:3;url=login.php');
    } else {
        $error = 'Username atau email sudah terdaftar';
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - <?php echo htmlspecialchars($settings['store_name'] ?? 'DistroZone'); ?></title>
    <meta name="description"
        content="Daftar sebagai member DistroZone untuk mendapatkan akses eksklusif dan promo spesial">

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
            <div class="spinner-text">Loading Registration...</div>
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
                <a href="index.php" class="nav-link">
                    <i class="fas fa-home"></i> Beranda
                </a>
                <a href="login.php" class="nav-link btn-secondary">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            </div>

            <div class="nav-toggle" id="navToggle">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>

    <!-- Register Section -->
    <section class="section register-section">
        <div class="container">
            <div class="register-content">
                <div class="register-header text-center animate-fade-up">
                    <h1 class="section-title">
                        Bergabung dengan <span class="highlight">DistroZone</span>
                    </h1>
                    <p class="section-subtitle">
                        Daftar sekarang dan dapatkan akses ke produk eksklusif & promo spesial
                    </p>
                </div>

                <!-- Progress Steps -->
                <div class="progress-container animate-slide-up">
                    <div class="progress-steps">
                        <div class="step active">
                            <i class="fas fa-user"></i>
                            <span class="step-label">Data Diri</span>
                        </div>
                        <div class="step">
                            <i class="fas fa-lock"></i>
                            <span class="step-label">Keamanan</span>
                        </div>
                        <div class="step">
                            <i class="fas fa-check"></i>
                            <span class="step-label">Selesai</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 33%"></div>
                        </div>
                    </div>
                </div>

                <div class="register-grid">
                    <div class="register-benefits animate-slide-left">
                        <div class="benefits-card">
                            <h3><i class="fas fa-gift"></i> Keuntungan Member</h3>
                            <ul class="benefits-list">
                                <li>
                                    <i class="fas fa-check-circle"></i>
                                    <span>Diskon khusus member hingga 20%</span>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle"></i>
                                    <span>Akses produk eksklusif dan pre-order</span>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle"></i>
                                    <span>Prioritas pengiriman dan pelayanan</span>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle"></i>
                                    <span>Akumulasi poin untuk setiap pembelian</span>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle"></i>
                                    <span>Update produk baru via email</span>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle"></i>
                                    <span>Garansi dan after-sales service</span>
                                </li>
                            </ul>

                            <div class="member-stats">
                                <div class="stat-item">
                                    <div class="stat-number">10K+</div>
                                    <div class="stat-label">Member Aktif</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-number">4.9</div>
                                    <div class="stat-label">Rating Member</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="register-form animate-slide-right">
                        <?php if ($error): ?>
                            <div class="alert alert-error animate-slide-up">
                                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success animate-slide-up">
                                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                                <p>Redirect ke halaman login dalam 3 detik...</p>
                                <div class="progress-redirect">
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: 100%; animation: progress 3s linear;">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" id="registerForm" class="animate-fade-up">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-user"></i> Nama Lengkap
                                    </label>
                                    <input type="text" name="nama_lengkap" class="form-control"
                                        placeholder="Masukkan nama lengkap" required
                                        value="<?php echo isset($_POST['nama_lengkap']) ? htmlspecialchars($_POST['nama_lengkap']) : ''; ?>">
                                </div>

                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-at"></i> Username
                                    </label>
                                    <input type="text" name="username" class="form-control"
                                        placeholder="Pilih username unik" required
                                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                                    <div class="username-status" id="usernameStatus"></div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-envelope"></i> Email
                                    </label>
                                    <input type="email" name="email" class="form-control" placeholder="email@contoh.com"
                                        required
                                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                </div>

                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-phone"></i> No. Telepon
                                    </label>
                                    <input type="tel" name="no_telepon" class="form-control"
                                        placeholder="0812-3456-7890" required
                                        value="<?php echo isset($_POST['no_telepon']) ? htmlspecialchars($_POST['no_telepon']) : ''; ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-map-marker-alt"></i> Alamat
                                </label>
                                <textarea name="alamat" class="form-control" rows="3"
                                    placeholder="Alamat lengkap untuk pengiriman"
                                    required><?php echo isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : ''; ?></textarea>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-lock"></i> Password
                                    </label>
                                    <div class="password-with-strength">
                                        <div class="input-with-icon">
                                            <i class="fas fa-lock"></i>
                                            <input type="password" name="password" id="password" class="form-control"
                                                placeholder="Minimal 6 karakter" required
                                                onkeyup="checkPasswordStrength()">
                                            <button type="button" class="toggle-password"
                                                onclick="togglePassword('password')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <div class="strength-meter">
                                            <div class="strength-label">Kekuatan password:</div>
                                            <div class="strength-bars">
                                                <div class="strength-bar" id="strengthBar1"></div>
                                                <div class="strength-bar" id="strengthBar2"></div>
                                                <div class="strength-bar" id="strengthBar3"></div>
                                                <div class="strength-bar" id="strengthBar4"></div>
                                            </div>
                                            <div class="strength-text" id="strengthText"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-lock"></i> Konfirmasi Password
                                    </label>
                                    <div class="input-with-icon">
                                        <i class="fas fa-lock"></i>
                                        <input type="password" name="confirm_password" id="confirmPassword"
                                            class="form-control" placeholder="Ulangi password" required
                                            onkeyup="checkPasswordMatch()">
                                        <button type="button" class="toggle-password"
                                            onclick="togglePassword('confirmPassword')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="password-match" id="passwordMatch"></div>
                                </div>
                            </div>

                            <div class="terms-section animate-slide-up">
                                <div class="terms-card">
                                    <h4><i class="fas fa-file-contract"></i> Syarat & Ketentuan</h4>
                                    <div class="terms-content">
                                        <p>Dengan mendaftar, Anda menyetujui:</p>
                                        <ul>
                                            <li>Data yang diisi adalah benar dan valid</li>
                                            <li>Mematuhi aturan yang berlaku di DistroZone</li>
                                            <li>Bertanggung jawab atas keamanan akun</li>
                                        </ul>
                                    </div>
                                    <label class="checkbox-container terms-checkbox">
                                        <input type="checkbox" id="terms" name="terms" required>
                                        <span class="checkmark"></span>
                                        Saya telah membaca dan menyetujui syarat & ketentuan
                                    </label>
                                </div>
                            </div>

                            <div class="form-actions animate-slide-up">
                                <button type="submit" class="btn-primary btn-large btn-register">
                                    <i class="fas fa-user-plus"></i> Daftar Sekarang
                                </button>
                                <p class="register-note">
                                    Dengan mendaftar, Anda setuju dengan <a href="#">Kebijakan Privasi</a> kami
                                </p>
                            </div>
                        </form>

                        <div class="login-redirect animate-fade-up">
                            <p>Sudah punya akun? <a href="login.php" class="highlight-link">Login di sini</a></p>
                            <p><a href="index.php" class="back-home"><i class="fas fa-arrow-left"></i> Kembali ke
                                    Beranda</a></p>
                        </div>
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