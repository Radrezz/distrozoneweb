<?php
// pages/admin/settings.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/database.php';
require_once '../../libs/auth.php';

$auth = new Auth();

// Check admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

$userData = $auth->getCurrentUser();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $successMessages = [];
    $errorMessages = [];

    // Update system settings
    if (isset($_POST['update_settings'])) {
        $settings = $_POST['settings'] ?? [];

        foreach ($settings as $key => $value) {
            $stmt = $conn->prepare("UPDATE system_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
            $stmt->bind_param("ss", $value, $key);
            if (!$stmt->execute()) {
                $errorMessages[] = "Gagal mengupdate setting: $key";
            }
        }

        if (empty($errorMessages)) {
            $_SESSION['success'] = 'Settings berhasil diperbarui';
        } else {
            $_SESSION['error'] = implode('<br>', $errorMessages);
        }

        header('Location: settings.php');
        exit();
    }

    // Update jam operasional
    if (isset($_POST['update_jam_operasional'])) {
        $jamData = $_POST['jam'] ?? [];

        foreach ($jamData as $id => $data) {
            $stmt = $conn->prepare("
                UPDATE jam_operasional 
                SET buka_offline = ?, tutup_offline = ?, 
                    buka_online = ?, tutup_online = ?,
                    is_libur_offline = ?, is_libur_online = ?,
                    keterangan = ?, updated_at = NOW()
                WHERE id_operasional = ?
            ");

            $buka_offline = !empty($data['buka_offline']) ? $data['buka_offline'] : null;
            $tutup_offline = !empty($data['tutup_offline']) ? $data['tutup_offline'] : null;
            $buka_online = !empty($data['buka_online']) ? $data['buka_online'] : null;
            $tutup_online = !empty($data['tutup_online']) ? $data['tutup_online'] : null;
            $is_libur_offline = isset($data['is_libur_offline']) ? 1 : 0;
            $is_libur_online = isset($data['is_libur_online']) ? 1 : 0;
            $keterangan = $data['keterangan'] ?? '';

            $stmt->bind_param(
                "ssssiisi",
                $buka_offline,
                $tutup_offline,
                $buka_online,
                $tutup_online,
                $is_libur_offline,
                $is_libur_online,
                $keterangan,
                $id
            );

            if (!$stmt->execute()) {
                $errorMessages[] = "Gagal mengupdate jam operasional hari: " . $id;
            }
        }

        if (empty($errorMessages)) {
            $_SESSION['success'] = 'Jam operasional berhasil diperbarui';
        } else {
            $_SESSION['error'] = implode('<br>', $errorMessages);
        }

        header('Location: settings.php');
        exit();
    }

    // Update tarif ongkir
    if (isset($_POST['update_ongkir'])) {
        $ongkirData = $_POST['ongkir'] ?? [];

        foreach ($ongkirData as $id => $data) {
            $stmt = $conn->prepare("
                UPDATE tarif_ongkir 
                SET ongkir_per_kg = ?, estimasi_hari = ?, 
                    status = ?, updated_at = NOW()
                WHERE id_tarif = ?
            ");

            $ongkir_per_kg = $data['ongkir_per_kg'] ?? 0;
            $estimasi_hari = $data['estimasi_hari'] ?? '';
            $status = $data['status'] ?? 'active';

            $stmt->bind_param("dssi", $ongkir_per_kg, $estimasi_hari, $status, $id);

            if (!$stmt->execute()) {
                $errorMessages[] = "Gagal mengupdate tarif ongkir: " . $id;
            }
        }

        if (empty($errorMessages)) {
            $_SESSION['success'] = 'Tarif ongkir berhasil diperbarui';
        } else {
            $_SESSION['error'] = implode('<br>', $errorMessages);
        }

        header('Location: settings.php');
        exit();
    }

    // Add new ongkir
    if (isset($_POST['add_ongkir'])) {
        $wilayah = $_POST['new_wilayah'] ?? '';
        $ongkir_per_kg = $_POST['new_ongkir_per_kg'] ?? 0;
        $estimasi_hari = $_POST['new_estimasi_hari'] ?? '';

        if (!empty($wilayah)) {
            $stmt = $conn->prepare("
                INSERT INTO tarif_ongkir (wilayah, ongkir_per_kg, estimasi_hari, status)
                VALUES (?, ?, ?, 'active')
            ");

            $stmt->bind_param("sds", $wilayah, $ongkir_per_kg, $estimasi_hari);

            if ($stmt->execute()) {
                $_SESSION['success'] = 'Tarif ongkir baru berhasil ditambahkan';
            } else {
                $_SESSION['error'] = 'Gagal menambahkan tarif ongkir baru';
            }
        }

        header('Location: settings.php');
        exit();
    }
}

// Get system settings
$settings = [];
$settingsQuery = $conn->query("SELECT * FROM system_settings ORDER BY kategori, setting_key");
if ($settingsQuery) {
    while ($row = $settingsQuery->fetch_assoc()) {
        $settings[$row['setting_key']] = $row;
    }
}

// Get jam operasional
$jamOperasional = [];
$jamQuery = $conn->query("SELECT * FROM jam_operasional ORDER BY FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')");
if ($jamQuery) {
    $jamOperasional = $jamQuery->fetch_all(MYSQLI_ASSOC);
}

// Get tarif ongkir
$tarifOngkir = [];
$ongkirQuery = $conn->query("SELECT * FROM tarif_ongkir ORDER BY wilayah");
if ($ongkirQuery) {
    $tarifOngkir = $ongkirQuery->fetch_all(MYSQLI_ASSOC);
}

$pageTitle = 'Settings';
include '../../includes/nav-admin.php';
?>

<div class="container">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-left">
        <div>
            <p class="text-muted mb-0">Kelola pengaturan sistem DistroZone</p>
        </div>
    </div>

    <!-- Success/Error Messages -->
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

    <!-- Settings Tabs -->
    <div class="admin-card animate-scale">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" id="settingsTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general"
                        type="button" role="tab">
                        <i class="fas fa-cog me-2"></i> General Settings
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="jam-operasional-tab" data-bs-toggle="tab"
                        data-bs-target="#jam-operasional" type="button" role="tab">
                        <i class="fas fa-clock me-2"></i> Jam Operasional
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="ongkir-tab" data-bs-toggle="tab" data-bs-target="#ongkir" type="button"
                        role="tab">
                        <i class="fas fa-truck me-2"></i> Tarif Ongkir
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="struk-tab" data-bs-toggle="tab" data-bs-target="#struk" type="button"
                        role="tab">
                        <i class="fas fa-receipt me-2"></i> Template Struk
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="system-tab" data-bs-toggle="tab" data-bs-target="#system" type="button"
                        role="tab">
                        <i class="fas fa-server me-2"></i> System Info
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body">
            <div class="tab-content" id="settingsTabContent">
                <!-- General Settings Tab -->
                <div class="tab-pane fade show active" id="general" role="tabpanel">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <h4 class="mb-3 text-primary"><i class="fas fa-store me-2"></i>Informasi Toko</h4>

                                <div class="form-group">
                                    <label class="form-label">Nama Toko</label>
                                    <input type="text" class="form-control" name="settings[store_name]"
                                        value="<?php echo htmlspecialchars($settings['store_name']['setting_value'] ?? ''); ?>"
                                        required>
                                    <small class="form-text text-muted">Nama toko yang akan ditampilkan di seluruh
                                        sistem</small>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Alamat Toko</label>
                                    <textarea class="form-control" name="settings[store_address]"
                                        rows="3"><?php echo htmlspecialchars($settings['store_address']['setting_value'] ?? ''); ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Telepon Toko</label>
                                    <input type="text" class="form-control" name="settings[store_phone]"
                                        value="<?php echo htmlspecialchars($settings['store_phone']['setting_value'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Email Toko</label>
                                    <input type="email" class="form-control" name="settings[store_email]"
                                        value="<?php echo htmlspecialchars($settings['store_email']['setting_value'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <h4 class="mb-3 text-primary"><i class="fas fa-money-bill-wave me-2"></i>Pengaturan
                                    Keuangan</h4>

                                <div class="form-group">
                                    <label class="form-label">Persentase Pajak (%)</label>
                                    <input type="number" class="form-control" name="settings[tax_rate]" step="0.01"
                                        min="0" max="100"
                                        value="<?php echo htmlspecialchars($settings['tax_rate']['setting_value'] ?? '0'); ?>">
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Simbol Mata Uang</label>
                                    <input type="text" class="form-control" name="settings[currency]"
                                        value="<?php echo htmlspecialchars($settings['currency']['setting_value'] ?? 'Rp'); ?>">
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Kapasitas Pengiriman (kaos per kg)</label>
                                    <input type="number" class="form-control" name="settings[shipping_kg_capacity]"
                                        min="1"
                                        value="<?php echo htmlspecialchars($settings['shipping_kg_capacity']['setting_value'] ?? '3'); ?>">
                                </div>

                                <h4 class="mb-3 text-primary mt-4"><i class="fas fa-credit-card me-2"></i>Rekening
                                    Pembayaran</h4>

                                <div class="form-group">
                                    <label class="form-label">Rekening Transfer Online</label>
                                    <textarea class="form-control" name="settings[online_payment_account]"
                                        rows="2"><?php echo htmlspecialchars($settings['online_payment_account']['setting_value'] ?? ''); ?></textarea>
                                    <small class="form-text text-muted">Contoh: 1234567890 BCA a.n Owner
                                        DistroZone</small>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" name="update_settings" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i> Simpan Settings
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Jam Operasional Tab -->
                <div class="tab-pane fade" id="jam-operasional" role="tabpanel">
                    <form method="POST">
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Hari</th>
                                        <th>Offline</th>
                                        <th>Online</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($jamOperasional as $jam): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo $jam['hari']; ?></strong>
                                            </td>
                                            <td>
                                                <div class="row g-2">
                                                    <div class="col-5">
                                                        <input type="time" class="form-control"
                                                            name="jam[<?php echo $jam['id_operasional']; ?>][buka_offline]"
                                                            value="<?php echo $jam['buka_offline']; ?>">
                                                    </div>
                                                    <div class="col-5">
                                                        <input type="time" class="form-control"
                                                            name="jam[<?php echo $jam['id_operasional']; ?>][tutup_offline]"
                                                            value="<?php echo $jam['tutup_offline']; ?>">
                                                    </div>
                                                    <div class="col-2">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox"
                                                                name="jam[<?php echo $jam['id_operasional']; ?>][is_libur_offline]"
                                                                value="1" <?php echo $jam['is_libur_offline'] ? 'checked' : ''; ?>>
                                                            <label class="form-check-label">Libur</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="row g-2">
                                                    <div class="col-5">
                                                        <input type="time" class="form-control"
                                                            name="jam[<?php echo $jam['id_operasional']; ?>][buka_online]"
                                                            value="<?php echo $jam['buka_online']; ?>">
                                                    </div>
                                                    <div class="col-5">
                                                        <input type="time" class="form-control"
                                                            name="jam[<?php echo $jam['id_operasional']; ?>][tutup_online]"
                                                            value="<?php echo $jam['tutup_online']; ?>">
                                                    </div>
                                                    <div class="col-2">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox"
                                                                name="jam[<?php echo $jam['id_operasional']; ?>][is_libur_online]"
                                                                value="1" <?php echo $jam['is_libur_online'] ? 'checked' : ''; ?>>
                                                            <label class="form-check-label">Libur</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control"
                                                    name="jam[<?php echo $jam['id_operasional']; ?>][keterangan]"
                                                    value="<?php echo htmlspecialchars($jam['keterangan']); ?>"
                                                    placeholder="Keterangan...">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" name="update_jam_operasional" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i> Simpan Jam Operasional
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Tarif Ongkir Tab -->
                <div class="tab-pane fade" id="ongkir" role="tabpanel">
                    <form method="POST">
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Wilayah</th>
                                        <th class="text-end">Ongkir per Kg</th>
                                        <th>Estimasi</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tarifOngkir as $tarif): ?>
                                        <tr>
                                            <td>
                                                <input type="text" class="form-control"
                                                    name="ongkir[<?php echo $tarif['id_tarif']; ?>][wilayah]"
                                                    value="<?php echo htmlspecialchars($tarif['wilayah']); ?>">
                                            </td>
                                            <td class="text-end">
                                                <div class="input-group">
                                                    <span class="input-group-text">Rp</span>
                                                    <input type="number" class="form-control"
                                                        name="ongkir[<?php echo $tarif['id_tarif']; ?>][ongkir_per_kg]"
                                                        step="1000" min="0" value="<?php echo $tarif['ongkir_per_kg']; ?>">
                                                </div>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control"
                                                    name="ongkir[<?php echo $tarif['id_tarif']; ?>][estimasi_hari]"
                                                    value="<?php echo htmlspecialchars($tarif['estimasi_hari']); ?>">
                                            </td>
                                            <td>
                                                <select class="form-select"
                                                    name="ongkir[<?php echo $tarif['id_tarif']; ?>][status]">
                                                    <option value="active" <?php echo $tarif['status'] == 'active' ? 'selected' : ''; ?>>Aktif</option>
                                                    <option value="inactive" <?php echo $tarif['status'] == 'inactive' ? 'selected' : ''; ?>>Tidak Aktif</option>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <button type="submit" name="update_ongkir" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i> Simpan Tarif Ongkir
                            </button>
                        </div>
                    </form>

                    <!-- Add New Ongkir -->
                    <div class="admin-card mt-4">
                        <div class="card-header">
                            <h5><i class="fas fa-plus me-2"></i>Tambah Tarif Ongkir Baru</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Wilayah</label>
                                    <input type="text" class="form-control" name="new_wilayah" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Ongkir per Kg (Rp)</label>
                                    <input type="number" class="form-control" name="new_ongkir_per_kg" step="1000"
                                        min="0" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Estimasi Hari</label>
                                    <input type="text" class="form-control" name="new_estimasi_hari"
                                        placeholder="Contoh: 1-2 hari" required>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" name="add_ongkir" class="btn btn-success w-100">
                                        <i class="fas fa-plus me-1"></i> Tambah
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Template Struk Tab -->
                <div class="tab-pane fade" id="struk" role="tabpanel">
                    <?php
                    // Get struk templates
                    $templates = [];
                    $templateQuery = $conn->query("SELECT * FROM struk_template ORDER BY is_default DESC, created_at DESC");
                    if ($templateQuery) {
                        $templates = $templateQuery->fetch_all(MYSQLI_ASSOC);
                    }
                    ?>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="admin-card">
                                <div class="card-header">
                                    <h5><i class="fas fa-receipt me-2"></i>Template Struk</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($templates)): ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                                            <p class="text-muted mb-3">Belum ada template struk</p>
                                            <a href="struk_template.php?action=add" class="btn btn-primary">
                                                <i class="fas fa-plus me-2"></i> Buat Template Baru
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="admin-table">
                                                <thead>
                                                    <tr>
                                                        <th>Nama Template</th>
                                                        <th>Font Size</th>
                                                        <th>Show Logo</th>
                                                        <th>Show QR</th>
                                                        <th>Default</th>
                                                        <th class="text-center">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($templates as $template): ?>
                                                        <tr>
                                                            <td>
                                                                <strong><?php echo htmlspecialchars($template['nama_template']); ?></strong>
                                                                <?php if ($template['is_default']): ?>
                                                                    <span class="badge badge-success ms-2">Default</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td><?php echo $template['font_size']; ?>px</td>
                                                            <td>
                                                                <span
                                                                    class="badge <?php echo $template['show_logo'] ? 'badge-success' : 'badge-secondary'; ?>">
                                                                    <?php echo $template['show_logo'] ? 'Ya' : 'Tidak'; ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span
                                                                    class="badge <?php echo $template['show_qr'] ? 'badge-success' : 'badge-secondary'; ?>">
                                                                    <?php echo $template['show_qr'] ? 'Ya' : 'Tidak'; ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span
                                                                    class="badge <?php echo $template['is_default'] ? 'badge-success' : 'badge-secondary'; ?>">
                                                                    <?php echo $template['is_default'] ? 'Ya' : 'Tidak'; ?>
                                                                </span>
                                                            </td>
                                                            <td class="text-center">
                                                                <div class="btn-group btn-group-sm">
                                                                    <a href="struk_template.php?action=edit&id=<?php echo $template['id_template']; ?>"
                                                                        class="btn btn-primary">
                                                                        <i class="fas fa-edit"></i>
                                                                    </a>
                                                                    <?php if (!$template['is_default']): ?>
                                                                        <a href="struk_template.php?action=delete&id=<?php echo $template['id_template']; ?>"
                                                                            class="btn btn-danger"
                                                                            onclick="return confirm('Hapus template ini?')">
                                                                            <i class="fas fa-trash"></i>
                                                                        </a>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="admin-card">
                                <div class="card-header">
                                    <h5><i class="fas fa-info-circle me-2"></i>Informasi</h5>
                                </div>
                                <div class="card-body">
                                    <p class="text-muted">
                                        Template struk digunakan untuk mencetak struk transaksi offline.
                                        Anda dapat mengatur header, footer, dan tampilan struk sesuai kebutuhan.
                                    </p>
                                    <div class="alert alert-info">
                                        <i class="fas fa-lightbulb me-2"></i>
                                        <strong>Tips:</strong> Gunakan template default untuk struk reguler.
                                        Buat template khusus untuk kebutuhan spesifik seperti promo atau event.
                                    </div>
                                    <a href="struk_template.php?action=add" class="btn btn-primary w-100 mt-2">
                                        <i class="fas fa-plus me-2"></i> Buat Template Baru
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- System Info Tab -->
                <div class="tab-pane fade" id="system" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="admin-card">
                                <div class="card-header">
                                    <h5><i class="fas fa-server me-2"></i>Server Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="system-info">
                                        <div class="mb-3 d-flex align-items-center">
                                            <i class="fas fa-database text-primary me-3 fa-lg"></i>
                                            <div>
                                                <div class="fw-bold">Database Server</div>
                                                <small
                                                    class="text-muted"><?php echo explode(' ', $conn->host_info)[0]; ?></small>
                                            </div>
                                        </div>
                                        <div class="mb-3 d-flex align-items-center">
                                            <i class="fas fa-server text-success me-3 fa-lg"></i>
                                            <div>
                                                <div class="fw-bold">PHP Version</div>
                                                <small class="text-muted"><?php echo phpversion(); ?></small>
                                            </div>
                                        </div>
                                        <div class="mb-3 d-flex align-items-center">
                                            <i class="fas fa-calendar-day text-warning me-3 fa-lg"></i>
                                            <div>
                                                <div class="fw-bold">Waktu Server</div>
                                                <small class="text-muted"><?php echo date('Y-m-d H:i:s'); ?></small>
                                            </div>
                                        </div>
                                        <div class="mb-3 d-flex align-items-center">
                                            <i class="fas fa-users text-info me-3 fa-lg"></i>
                                            <div>
                                                <div class="fw-bold">Session Data</div>
                                                <small class="text-muted"><?php echo count($_SESSION); ?> data
                                                    session</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="admin-card">
                                <div class="card-header">
                                    <h5><i class="fas fa-chart-bar me-2"></i>System Statistics</h5>
                                </div>
                                <div class="card-body">
                                    <div class="system-info">
                                        <?php
                                        // Get system stats
                                        $productCount = $conn->query("SELECT COUNT(*) as total FROM produk WHERE status != 'discontinued'")->fetch_assoc()['total'];
                                        $userCount = $conn->query("SELECT COUNT(*) as total FROM users WHERE status = 'active'")->fetch_assoc()['total'];
                                        $transactionCount = $conn->query("SELECT COUNT(*) as total FROM transaksi_offline WHERE status = 'completed'")->fetch_assoc()['total'];
                                        $onlineTransactionCount = $conn->query("SELECT COUNT(*) as total FROM transaksi_online WHERE status IN ('delivered', 'shipped', 'processing', 'verified')")->fetch_assoc()['total'];
                                        ?>

                                        <div class="mb-3 d-flex align-items-center">
                                            <i class="fas fa-tshirt text-primary me-3 fa-lg"></i>
                                            <div>
                                                <div class="fw-bold">Total Produk Aktif</div>
                                                <small class="text-muted"><?php echo number_format($productCount); ?>
                                                    produk</small>
                                            </div>
                                        </div>
                                        <div class="mb-3 d-flex align-items-center">
                                            <i class="fas fa-user text-success me-3 fa-lg"></i>
                                            <div>
                                                <div class="fw-bold">Total Pengguna Aktif</div>
                                                <small class="text-muted"><?php echo number_format($userCount); ?>
                                                    user</small>
                                            </div>
                                        </div>
                                        <div class="mb-3 d-flex align-items-center">
                                            <i class="fas fa-store text-warning me-3 fa-lg"></i>
                                            <div>
                                                <div class="fw-bold">Total Transaksi Offline</div>
                                                <small
                                                    class="text-muted"><?php echo number_format($transactionCount); ?>
                                                    transaksi</small>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-globe text-info me-3 fa-lg"></i>
                                            <div>
                                                <div class="fw-bold">Total Transaksi Online</div>
                                                <small
                                                    class="text-muted"><?php echo number_format($onlineTransactionCount); ?>
                                                    transaksi</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Database Backup -->
                    <div class="admin-card mt-4">
                        <div class="card-header">
                            <h5><i class="fas fa-database me-2"></i>Database Backup</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted">
                                Lakukan backup database secara berkala untuk menjaga keamanan data.
                                Backup file akan disimpan di server.
                            </p>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Perhatian:</strong> Pastikan Anda memiliki akses ke server untuk mendownload
                                file backup.
                            </div>
                            <button class="btn btn-success" onclick="backupDatabase()">
                                <i class="fas fa-download me-2"></i> Backup Database Sekarang
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function backupDatabase() {
        if (confirm('Lakukan backup database sekarang? Proses ini mungkin memakan waktu beberapa menit.')) {
            window.location.href = 'backup_database.php';
        }
    }

    // Initialize Bootstrap tabs
    document.addEventListener('DOMContentLoaded', function () {
        var triggerTabList = [].slice.call(document.querySelectorAll('#settingsTab button'));
        triggerTabList.forEach(function (triggerEl) {
            var tabTrigger = new bootstrap.Tab(triggerEl);
            triggerEl.addEventListener('click', function (event) {
                event.preventDefault();
                tabTrigger.show();
            });
        });
    });
</script>

<?php include '../../includes/admin-footer.php'; ?>
<script src="../../js/admin.js"></script>