<?php
// pages/admin/karyawan.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/database.php';
require_once '../../libs/auth.php';

$auth = new Auth();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

$userData = $auth->getCurrentUser();

// Handle actions
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? 0;

// Handle status change
if (isset($_GET['toggle_status']) && $id > 0) {
    $stmt = $conn->prepare("SELECT status FROM users WHERE id_user = ? AND role IN ('kasir', 'admin')");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $newStatus = $user['status'] === 'active' ? 'inactive' : 'active';

        $updateStmt = $conn->prepare("UPDATE users SET status = ? WHERE id_user = ?");
        $updateStmt->bind_param("si", $newStatus, $id);
        if ($updateStmt->execute()) {
            $_SESSION['success'] = 'Status karyawan berhasil diubah';
        }
    }
    header('Location: karyawan.php');
    exit();
}

// Handle delete
if ($action === 'delete' && $id > 0) {
    if ($id != $_SESSION['user_id']) {
        $stmt = $conn->prepare("UPDATE users SET status = 'inactive' WHERE id_user = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Karyawan berhasil dinonaktifkan';
        }
    } else {
        $_SESSION['error'] = 'Tidak dapat menonaktifkan akun sendiri';
    }
    header('Location: karyawan.php');
    exit();
}

// Get all karyawan
$search = $_GET['search'] ?? '';
$role = $_GET['role'] ?? 'all';
$status = $_GET['status'] ?? 'active';

$where = ["u.role != 'customer'"];
$params = [];
$types = '';

if (!empty($search)) {
    $where[] = "(u.username LIKE ? OR u.nama_lengkap LIKE ? OR u.email LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'sss';
}

if ($role !== 'all') {
    $where[] = "u.role = ?";
    $params[] = $role;
    $types .= 's';
}

if ($status !== 'all') {
    $where[] = "u.status = ?";
    $params[] = $status;
    $types .= 's';
}

$whereClause = 'WHERE ' . implode(' AND ', $where);


$query = "
    SELECT 
        u.*, 
        creator.username as created_by_name,
        COUNT(DISTINCT toff.id_transaksi) as total_transaksi_offline
    FROM users u
    LEFT JOIN users creator ON creator.id_user = u.created_by
    LEFT JOIN transaksi_offline toff ON toff.id_kasir = u.id_user
    {$whereClause}
    GROUP BY u.id_user
    ORDER BY u.created_at DESC
";

if ($params) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $karyawan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $result = $conn->query($query);
    $karyawan = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

$pageTitle = 'Kelola Pengguna';
include '../../includes/nav-admin.php';
?>

<div class="container">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-left">
        <div>
            <p class="text-muted">Total <?php echo count($karyawan); ?> karyawan ditemukan</p>
        </div>

        <a href="karyawan.php?action=add" class="btn btn-primary">
            <i class="fas fa-user-plus me-2"></i>Tambah Pengguna
        </a>
    </div>

    <!-- Summary Stats -->
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="stat-card stat-card-primary animate-scale delay-1">
                <div class="stat-icon stat-icon-primary">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-value">
                    <?php echo count(array_filter($karyawan, fn($k) => $k['role'] === 'admin')); ?>
                </div>
                <div class="stat-label">Total Admin</div>
                <div class="stat-trend">
                    <i class="fas fa-users me-1"></i> Superuser
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card stat-card-success animate-scale delay-2">
                <div class="stat-icon stat-icon-success">
                    <i class="fas fa-cash-register"></i>
                </div>
                <div class="stat-value">
                    <?php echo count(array_filter($karyawan, fn($k) => $k['role'] === 'kasir' && $k['status'] === 'active')); ?>
                </div>
                <div class="stat-label">Kasir Aktif</div>
                <div class="stat-trend">
                    <i class="fas fa-check-circle me-1"></i> Siap kerja
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card stat-card-warning animate-scale delay-3">
                <div class="stat-icon stat-icon-warning">
                    <i class="fas fa-user-slash"></i>
                </div>
                <div class="stat-value">
                    <?php echo count(array_filter($karyawan, fn($k) => $k['status'] === 'inactive')); ?>
                </div>
                <div class="stat-label">Nonaktif</div>
                <div class="stat-trend">
                    <i class="fas fa-exclamation-circle me-1"></i> Tidak dapat login
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="admin-card mb-4 animate-scale">
        <div class="card-header">
            <h3><i class="fas fa-filter me-2"></i>Filter Pengguna</h3>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="page" value="1">

                <div class="col-md-4">
                    <label class="form-label">Cari Pengguna</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Cari nama atau username..."
                            value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-outline-primary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Role</label>
                    <select class="form-select" name="role">
                        <option value="all" <?php echo $role === 'all' ? 'selected' : ''; ?>>Semua Role</option>
                        <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="kasir" <?php echo $role === 'kasir' ? 'selected' : ''; ?>>Kasir</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status">
                        <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Aktif</option>
                        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Tidak Aktif
                        </option>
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

    <!-- Karyawan Table -->
    <div class="admin-card animate-on-scroll">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3><i class="fas fa-list me-2"></i>Daftar Pengguna</h3>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-success"
                    onclick="exportToExcel('karyawanTable', 'karyawan_distrozone.xls')">
                    <i class="fas fa-file-excel me-2"></i> Export Excel
                </button>
                <button class="btn btn-sm btn-primary" onclick="printElement('karyawanTable')">
                    <i class="fas fa-print me-2"></i> Print
                </button>
            </div>
        </div>

        <div class="card-body">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible animate-fade-left">
                    <i class="fas fa-check-circle me-2"></i> <?php echo $_SESSION['success']; ?>
                    <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible animate-fade-left">
                    <i class="fas fa-exclamation-circle me-2"></i> <?php echo $_SESSION['error']; ?>
                    <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="admin-table table-hover" id="karyawanTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Foto</th>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>Role</th>
                            <th>Kontak</th>
                            <th>Status</th>
                            <th>Transaksi</th>
                            <th>Terakhir Login</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($karyawan)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-5">
                                    <i class="fas fa-users fa-3x text-muted mb-3 d-block"></i>
                                    <p class="text-muted mb-3">Tidak ada Pengguna ditemukan</p>
                                    <a href="karyawan.php?action=add" class="btn btn-primary">
                                        <i class="fas fa-user-plus me-2"></i> Tambah Pengguna
                                    </a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($karyawan as $index => $k): ?>
                                <tr class="animate-on-scroll" style="transition-delay: <?php echo $index * 0.05; ?>s">
                                    <td>
                                        <small
                                            class="text-muted">#<?php echo str_pad($k['id_user'], 4, '0', STR_PAD_LEFT); ?></small>
                                    </td>
                                    <td>
                                        <?php if (!empty($k['foto_profil']) && file_exists('../../assets/images/profiles/' . $k['foto_profil'])): ?>
                                            <img src="../../assets/images/profiles/<?php echo htmlspecialchars($k['foto_profil']); ?>"
                                                alt="<?php echo htmlspecialchars($k['nama_lengkap']); ?>" class="rounded-circle"
                                                style="width: 50px; height: 50px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-primary text-white d-flex align-items-center justify-content-center rounded-circle"
                                                style="width: 50px; height: 50px;">
                                                <i class="fas fa-user fa-lg"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong class="d-block"><?php echo htmlspecialchars($k['username']); ?></strong>
                                        <small class="text-muted"><?php echo htmlspecialchars($k['email'] ?? 'N/A'); ?></small>
                                    </td>
                                    <td>
                                        <strong class="d-block"><?php echo htmlspecialchars($k['nama_lengkap']); ?></strong>
                                        <?php if (!empty($k['nik'])): ?>
                                            <small class="text-muted">NIK: <?php echo htmlspecialchars($k['nik']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $roleBadge = $k['role'] === 'admin' ? 'bg-danger' : 'bg-info';
                                        ?>
                                        <span class="badge <?php echo $roleBadge; ?> mb-2">
                                            <?php echo strtoupper($k['role']); ?>
                                        </span>
                                        <br>
                                        <small class="text-muted d-block">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo date('d/m/Y', strtotime($k['created_at'])); ?>
                                        </small>
                                        <?php if (!empty($k['created_by_name'])): ?>
                                            <small class="text-muted d-block">
                                                <i class="fas fa-user me-1"></i>
                                                <?php echo htmlspecialchars($k['created_by_name']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($k['no_telepon'])): ?>
                                            <div class="mb-1">
                                                <i class="fas fa-phone text-primary me-1"></i>
                                                <?php echo htmlspecialchars($k['no_telepon']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($k['alamat'])): ?>
                                            <small class="text-muted d-block" style="max-width: 200px;">
                                                <i class="fas fa-map-marker-alt text-primary me-1"></i>
                                                <?php echo htmlspecialchars($k['alamat']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = $k['status'] === 'active' ? 'bg-success' : 'bg-danger';
                                        ?>
                                        <span class="badge <?php echo $statusClass; ?> mb-2">
                                            <?php echo $k['status'] === 'active' ? 'AKTIF' : 'NONAKTIF'; ?>
                                        </span>
                                        <br>
                                        <?php if ($k['id_user'] != $_SESSION['user_id']): ?>
                                            <a href="karyawan.php?toggle_status=1&id=<?php echo $k['id_user']; ?>"
                                                class="text-decoration-none small"
                                                onclick="return confirm('Ubah status karyawan ini?')">
                                                <i class="fas fa-exchange-alt me-1"></i> Ubah Status
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="text-center">
                                            <div class="h4 mb-0 text-primary">
                                                <?php echo $k['total_transaksi_offline'] ?? 0; ?>
                                            </div>
                                            <small class="text-muted">Transaksi</small>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($k['last_login'])): ?>
                                            <div class="mb-1">
                                                <i class="fas fa-clock text-primary me-1"></i>
                                                <?php echo date('d/m/Y H:i', strtotime($k['last_login'])); ?>
                                            </div>
                                            <small class="text-muted">
                                                <i class="fas fa-network-wired me-1"></i>
                                                <?php echo htmlspecialchars($k['last_ip'] ?? 'N/A'); ?>
                                            </small>
                                        <?php else: ?>
                                            <span class="text-muted">Belum pernah login</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <a href="karyawan.php?action=edit&id=<?php echo $k['id_user']; ?>"
                                                class="btn btn-primary btn-sm">
                                                <i class="fas fa-edit me-1"></i> Edit
                                            </a>

                                            <?php if ($k['id_user'] != $_SESSION['user_id']): ?>
                                                <button type="button" class="btn btn-danger btn-sm" onclick="if(confirm('Nonaktifkan karyawan <?php echo addslashes($k['nama_lengkap']); ?>?')) {
                                                    window.location.href='karyawan.php?action=delete&id=<?php echo $k['id_user']; ?>';
                                                }">
                                                    <i class="fas fa-user-slash me-1"></i> Nonaktifkan
                                                </button>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-secondary btn-sm" disabled>
                                                    <i class="fas fa-user me-1"></i> Akun Anda
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function exportToExcel(tableId, filename) {
        var table = document.getElementById(tableId);
        var html = table.outerHTML;
        var blob = new Blob([html], { type: 'application/vnd.ms-excel' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = filename;
        a.click();
    }

    function printElement(elementId) {
        var printContent = document.getElementById(elementId).outerHTML;
        var originalContent = document.body.innerHTML;

        document.body.innerHTML = printContent;
        window.print();
        document.body.innerHTML = originalContent;
        window.location.reload();
    }
</script>

<script src="../../js/admin.js"></script>
<?php include '../../includes/admin-footer.php'; ?>