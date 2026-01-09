<?php
// pages/customer/checkout.php
require_once '../../config/database.php';

// Check if user is logged in as customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../../index.php');
    exit();
}

// Check if cart is not empty
$cart = json_decode(file_get_contents('php://input'), true) ?? [];
if (empty($cart)) {
    header('Location: cart.php');
    exit();
}

// Get customer data
$customerData = [];
$stmt = $conn->prepare("SELECT * FROM users WHERE id_user = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$customerData = $stmt->get_result()->fetch_assoc();

// Get shipping rates
$shippingRates = $conn->query("SELECT * FROM tarif_ongkir WHERE status = 'active'")->fetch_all(MYSQLI_ASSOC);

// Generate transaction code
$transactionCode = 'TRX-' . date('Ymd') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);

// Calculate weights and totals
$totalWeight = 0;
$subtotal = 0;
$items = [];

// In real implementation, get cart from session
// For demo, we'll use sample data
$sampleCart = [
    ['id' => 1, 'name' => 'Cotton Supply Blue', 'price' => 55000, 'quantity' => 2],
    ['id' => 2, 'name' => 'DistroZone Original', 'price' => 75000, 'quantity' => 1]
];

foreach ($sampleCart as $item) {
    $totalWeight += (0.33 * $item['quantity']);
    $subtotal += ($item['price'] * $item['quantity']);
    $items[] = $item;
}

$totalWeight = ceil($totalWeight);
?>
<?php
$pageTitle = 'Checkout';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <!-- Checkout Progress -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 text-center">
                            <div class="checkout-step active">
                                <div class="step-number">1</div>
                                <div class="step-title">Keranjang</div>
                            </div>
                        </div>
                        <div class="col-md-3 text-center">
                            <div class="checkout-step active">
                                <div class="step-number">2</div>
                                <div class="step-title">Checkout</div>
                            </div>
                        </div>
                        <div class="col-md-3 text-center">
                            <div class="checkout-step">
                                <div class="step-number">3</div>
                                <div class="step-title">Pembayaran</div>
                            </div>
                        </div>
                        <div class="col-md-3 text-center">
                            <div class="checkout-step">
                                <div class="step-number">4</div>
                                <div class="step-title">Selesai</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Left Column - Order Details -->
        <div class="col-lg-8">
            <!-- Order Summary -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-shopping-bag"></i> Ringkasan Pesanan
                    </h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Harga</th>
                                    <th>Jumlah</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                            <br>
                                            <small class="text-muted">Kode:
                                                PROD-<?php echo str_pad($item['id'], 4, '0', STR_PAD_LEFT); ?></small>
                                        </td>
                                        <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td class="text-success">
                                            <strong>Rp
                                                <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Shipping Address -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-map-marker-alt"></i> Alamat Pengiriman
                    </h6>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                        data-bs-target="#addressModal">
                        <i class="fas fa-edit"></i> Ubah
                    </button>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Alamat Utama</h6>
                            <p>
                                <strong><?php echo htmlspecialchars($customerData['nama_lengkap']); ?></strong><br>
                                <?php echo htmlspecialchars($customerData['alamat']); ?><br>
                                <i class="fas fa-phone"></i>
                                <?php echo htmlspecialchars($customerData['no_telepon']); ?>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <h6><i class="fas fa-info-circle"></i> Catatan Pengiriman</h6>
                                <p class="mb-0 small">
                                    Pastikan alamat pengiriman sudah benar.
                                    Pengiriman hanya melayani wilayah Jawa.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Shipping Method -->
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-shipping-fast"></i> Metode Pengiriman
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Pilih Wilayah</label>
                            <select class="form-select" id="shippingRegion" onchange="updateShipping()">
                                <option value="">Pilih wilayah pengiriman</option>
                                <?php foreach ($shippingRates as $rate): ?>
                                    <option value="<?php echo $rate['id_tarif']; ?>"
                                        data-rate="<?php echo $rate['ongkir_per_kg']; ?>"
                                        data-estimate="<?php echo htmlspecialchars($rate['estimasi_hari']); ?>">
                                        <?php echo htmlspecialchars($rate['wilayah']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Berat Total</label>
                            <div class="input-group">
                                <input type="text" class="form-control" value="<?php echo $totalWeight; ?> kg" readonly>
                                <span class="input-group-text">
                                    <i class="fas fa-weight"></i>
                                </span>
                            </div>
                            <small class="text-muted">*1 kg = 3 kaos</small>
                        </div>
                        <div class="col-12">
                            <div class="alert alert-success" id="shippingInfo" style="display: none;">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <strong id="shippingMethod">-</strong>
                                        <br>
                                        <small id="shippingEstimate">-</small>
                                    </div>
                                    <div class="text-end">
                                        <h5 id="shippingCost">Rp 0</h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column - Order Summary & Payment -->
        <div class="col-lg-4">
            <!-- Order Summary Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-receipt"></i> Total Pembayaran
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal Produk:</span>
                        <span id="summarySubtotal">Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Biaya Pengiriman:</span>
                        <span id="summaryShipping">Rp 0</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <h5>Total:</h5>
                        <h4 class="text-primary" id="summaryTotal">Rp
                            <?php echo number_format($subtotal, 0, ',', '.'); ?></h4>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Kode Transaksi</label>
                        <input type="text" class="form-control" value="<?php echo $transactionCode; ?>" readonly>
                    </div>

                    <button type="button" class="btn btn-primary btn-lg w-100" onclick="processCheckout()">
                        <i class="fas fa-lock"></i> Proses Pembayaran
                    </button>

                    <div class="alert alert-warning small mt-3">
                        <i class="fas fa-exclamation-triangle"></i>
                        Pastikan semua data sudah benar sebelum melakukan pembayaran
                    </div>
                </div>
            </div>

            <!-- Payment Methods -->
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-credit-card"></i> Metode Pembayaran
                    </h6>
                </div>
                <div class="card-body">
                    <div class="payment-method">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="paymentMethod" id="transferBank"
                                value="transfer" checked>
                            <label class="form-check-label w-100" for="transferBank">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="fas fa-university fa-2x text-primary"></i>
                                        <span class="ms-2">Transfer Bank</span>
                                    </div>
                                    <i class="fas fa-check-circle text-success"></i>
                                </div>
                            </label>
                        </div>

                        <div id="bankDetails" class="alert alert-info">
                            <h6><i class="fas fa-info-circle"></i> Instruksi Pembayaran:</h6>
                            <ol class="small mb-0">
                                <li>Transfer ke rekening berikut:</li>
                                <li><strong>BCA: 1234567890</strong> a.n Owner DistroZone</li>
                                <li>Jumlah transfer sesuai total yang tertera</li>
                                <li>Upload bukti transfer setelah checkout</li>
                                <li>Pesanan akan diproses setelah verifikasi</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Address Modal -->
<div class="modal fade" id="addressModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ubah Alamat Pengiriman</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addressForm">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control"
                                value="<?php echo htmlspecialchars($customerData['nama_lengkap']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">No. Telepon</label>
                            <input type="tel" class="form-control"
                                value="<?php echo htmlspecialchars($customerData['no_telepon']); ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat Lengkap</label>
                            <textarea class="form-control" rows="3"
                                required><?php echo htmlspecialchars($customerData['alamat']); ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Provinsi</label>
                            <select class="form-select" required>
                                <option value="">Pilih Provinsi</option>
                                <option value="Jawa Barat" selected>Jawa Barat</option>
                                <option value="Jawa Tengah">Jawa Tengah</option>
                                <option value="Jawa Timur">Jawa Timur</option>
                                <option value="DKI Jakarta">DKI Jakarta</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kota/Kabupaten</label>
                            <input type="text" class="form-control" value="Sidoarjo" required>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" onclick="saveAddress()">Simpan</button>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

<script>
    // Initialize shipping calculation
    let shippingCost = 0;
    let totalWeight = <?php echo $totalWeight; ?>;
    let subtotal = <?php echo $subtotal; ?>;

    function updateShipping() {
        const select = document.getElementById('shippingRegion');
        const selectedOption = select.options[select.selectedIndex];
        const shippingInfo = document.getElementById('shippingInfo');

        if (!selectedOption.value) {
            shippingInfo.style.display = 'none';
            shippingCost = 0;
            updateSummary();
            return;
        }

        const ratePerKg = parseFloat(selectedOption.getAttribute('data-rate'));
        const estimate = selectedOption.getAttribute('data-estimate');
        const regionText = selectedOption.text.split(' - ')[0];

        shippingCost = ratePerKg * totalWeight;

        // Update display
        document.getElementById('shippingMethod').textContent = regionText;
        document.getElementById('shippingEstimate').textContent = `Estimasi: ${estimate || '1-3 hari'}`;
        document.getElementById('shippingCost').textContent = `Rp ${Math.ceil(shippingCost).toLocaleString('id-ID')}`;
        shippingInfo.style.display = 'block';

        // Update summary
        updateSummary();
    }

    function updateSummary() {
        document.getElementById('summaryShipping').textContent = `Rp ${Math.ceil(shippingCost).toLocaleString('id-ID')}`;
        const total = subtotal + shippingCost;
        document.getElementById('summaryTotal').textContent = `Rp ${Math.ceil(total).toLocaleString('id-ID')}`;
    }

    function saveAddress() {
        // In real implementation, save address via AJAX
        alert('Alamat berhasil disimpan!');
        $('#addressModal').modal('hide');
    }

    function processCheckout() {
        const shippingRegion = document.getElementById('shippingRegion');
        if (!shippingRegion.value) {
            alert('Silakan pilih wilayah pengiriman');
            return;
        }

        // Collect checkout data
        const checkoutData = {
            transactionCode: '<?php echo $transactionCode; ?>',
            items: <?php echo json_encode($items); ?>,
            subtotal: subtotal,
            shippingCost: shippingCost,
            total: subtotal + shippingCost,
            shippingRegion: shippingRegion.options[shippingRegion.selectedIndex].text,
            paymentMethod: document.querySelector('input[name="paymentMethod"]:checked').value,
            customer: {
                name: '<?php echo htmlspecialchars($customerData['nama_lengkap']); ?>',
                phone: '<?php echo htmlspecialchars($customerData['no_telepon']); ?>',
                address: '<?php echo htmlspecialchars($customerData['alamat']); ?>'
            }
        };

        // Show confirmation
        if (confirm('Apakah Anda yakin ingin melanjutkan pembayaran?')) {
            // In real implementation, submit to server
            console.log('Checkout data:', checkoutData);

            // Show loading
            const button = event.target;
            const originalHTML = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
            button.disabled = true;

            // Simulate API call
            setTimeout(() => {
                // Redirect to payment page
                window.location.href = `payment.php?trx=<?php echo $transactionCode; ?>&total=${checkoutData.total}`;
            }, 1500);
        }
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function () {
        // Select first shipping region by default
        const shippingSelect = document.getElementById('shippingRegion');
        if (shippingSelect.options.length > 1) {
            shippingSelect.selectedIndex = 1; // Select first real option (skip "Pilih wilayah")
            updateShipping();
        }
    });
</script>

<style>
    .checkout-step {
        position: relative;
        padding: 10px;
    }

    .step-number {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #e9ecef;
        color: #6c757d;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 10px;
        font-weight: bold;
        font-size: 1.2rem;
    }

    .checkout-step.active .step-number {
        background: #452829;
        color: white;
    }

    .step-title {
        font-size: 0.9rem;
        color: #6c757d;
    }

    .checkout-step.active .step-title {
        color: #452829;
        font-weight: 600;
    }

    .payment-method .form-check-label {
        padding: 15px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .payment-method .form-check-input:checked+.form-check-label {
        border-color: #452829;
        background-color: rgba(69, 40, 41, 0.05);
    }

    .payment-method .fa-check-circle {
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .payment-method .form-check-input:checked+.form-check-label .fa-check-circle {
        opacity: 1;
    }

    .card {
        border: 1px solid #e3e6f0;
        border-radius: 10px;
    }

    .btn-primary {
        background-color: #452829;
        border-color: #452829;
    }

    .btn-primary:hover {
        background-color: #57595B;
        border-color: #57595B;
    }

    .alert-info {
        background-color: #e7f3ff;
        border-color: #b8daff;
        color: #004085;
    }

    .alert-success {
        background-color: #d4edda;
        border-color: #c3e6cb;
        color: #155724;
    }
</style>