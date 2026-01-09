<?php
// pages/customer/cart.php
session_start();
require_once '../../config/database.php';

// Check if user is logged in as customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../../login.php');
    exit();
}

// Get customer data for shipping address
$customerData = [];
$stmt = $conn->prepare("SELECT * FROM users WHERE id_user = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$customerData = $stmt->get_result()->fetch_assoc();

// Get shipping rates
$shippingRates = $conn->query("SELECT * FROM tarif_ongkir WHERE status = 'active'")->fetch_all(MYSQLI_ASSOC);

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
    <title>Keranjang Belanja - <?php echo htmlspecialchars($settings['store_name'] ?? 'DistroZone'); ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/customer.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- Loading Screen -->
    <div class="loading-screen" id="loadingScreen">
        <div class="loading-spinner">
            <div class="spinner-circle"></div>
            <div class="spinner-text">Memuat Keranjang...</div>
        </div>
    </div>

    <!-- Navigation -->
    <?php include '../../includes/nav-customer.php'; ?>

    <!-- Main Content -->
    <div class="dashboard-container">
        <div class="container">
            <!-- Page Header -->
            <div class="page-header cart-header">
                <h1>Keranjang Belanja</h1>
                <p>Tinjau dan kelola barang belanjaan Anda</p>
            </div>

            <div class="cart-layout">
                <!-- Left Column - Cart Items -->
                <div class="cart-main">
                    <!-- Empty Cart -->
                    <div id="emptyCart" class="empty-state cart-empty">
                        <i class="fas fa-shopping-cart fa-4x"></i>
                        <h3>Keranjang Anda kosong</h3>
                        <p class="text-muted">Tambahkan beberapa produk untuk mulai berbelanja</p>
                        <a href="produk.php" class="btn-primary">
                            <i class="fas fa-store"></i> Lihat Produk
                        </a>
                    </div>

                    <!-- Cart Items -->
                    <div id="cartContent" style="display: none;">
                        <!-- Cart Items Header -->
                        <div class="cart-header-info">
                            <h3><i class="fas fa-shopping-cart"></i> Item dalam Keranjang</h3>
                            <span class="cart-count-badge" id="cartCountBadge">0 item</span>
                        </div>

                        <!-- Cart Items Table -->
                        <div class="cart-items-table">
                            <div class="table-responsive">
                                <table class="cart-table">
                                    <thead>
                                        <tr>
                                            <th width="80">Gambar</th>
                                            <th>Produk</th>
                                            <th width="120">Harga</th>
                                            <th width="150">Jumlah</th>
                                            <th width="120">Subtotal</th>
                                            <th width="60">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="cartItemsBody">
                                        <!-- Items loaded via JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Cart Summary -->
                        <div class="cart-summary">
                            <div class="summary-row">
                                <span>Subtotal Produk:</span>
                                <span class="summary-value" id="cartSubtotal">Rp 0</span>
                            </div>
                            <div class="summary-row">
                                <span>Biaya Pengiriman:</span>
                                <span class="summary-value" id="cartShipping">Rp 0</span>
                            </div>
                            <div class="summary-divider"></div>
                            <div class="summary-row total-row">
                                <span>Total:</span>
                                <span class="summary-total" id="cartTotal">Rp 0</span>
                            </div>
                        </div>

                        <!-- Cart Actions -->
                        <div class="cart-actions">
                            <a href="produk.php" class="btn-secondary">
                                <i class="fas fa-arrow-left"></i> Lanjutkan Belanja
                            </a>
                            <button class="btn-primary" id="checkoutBtn" onclick="proceedToCheckout()">
                                <i class="fas fa-check"></i> Proses ke Checkout
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Shipping & Info -->
                <div class="cart-sidebar">
                    <!-- Shipping Calculator -->
                    <div class="card shipping-card">
                        <div class="card-header">
                            <h3><i class="fas fa-shipping-fast"></i> Kalkulator Pengiriman</h3>
                        </div>
                        <div class="card-body">
                            <div class="shipping-form">
                                <div class="form-group">
                                    <label class="form-label">Wilayah Pengiriman</label>
                                    <select class="form-select" id="shippingRegion" onchange="calculateShipping()">
                                        <option value="">Pilih Wilayah</option>
                                        <?php foreach ($shippingRates as $rate): ?>
                                                <option value="<?php echo htmlspecialchars($rate['wilayah']); ?>"
                                                    data-rate="<?php echo $rate['ongkir_per_kg']; ?>"
                                                    data-estimate="<?php echo htmlspecialchars($rate['estimasi_hari'] ?? '1-3 hari'); ?>">
                                                    <?php echo htmlspecialchars($rate['wilayah']); ?> -
                                                    Rp <?php echo number_format($rate['ongkir_per_kg'], 0, ',', '.'); ?>/kg
                                                </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Berat Total</label>
                                    <div class="input-with-suffix">
                                        <input type="number" class="form-control" id="totalWeight" value="0" readonly>
                                        <span class="input-suffix">kg</span>
                                    </div>
                                    <small class="form-hint">*1 kg dapat memuat 3 kaos</small>
                                </div>
                                
                                <div class="shipping-info">
                                    <div class="info-row">
                                        <span>Biaya Pengiriman:</span>
                                        <strong id="shippingCost">Rp 0</strong>
                                    </div>
                                    <div class="info-row">
                                        <span>Estimasi:</span>
                                        <strong id="shippingEstimate">-</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Customer Info -->
                    <div class="card info-card">
                        <div class="card-header">
                            <h3><i class="fas fa-user"></i> Info Pengiriman</h3>
                        </div>
                        <div class="card-body">
                            <div class="customer-info">
                                <div class="info-section">
                                    <strong><?php echo htmlspecialchars($customerData['nama_lengkap']); ?></strong>
                                    <p class="info-detail">
                                        <i class="fas fa-phone"></i>
                                        <?php echo htmlspecialchars($customerData['no_telepon']); ?>
                                    </p>
                                </div>
                                
                                <div class="info-section">
                                    <strong>Alamat:</strong>
                                    <p class="info-detail address">
                                        <?php echo htmlspecialchars($customerData['alamat']); ?>
                                    </p>
                                </div>
                                
                                <a href="profile.php" class="btn-secondary full-width">
                                    <i class="fas fa-edit"></i> Ubah Alamat
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Methods -->
                    <div class="card payment-card">
                        <div class="card-header">
                            <h3><i class="fas fa-credit-card"></i> Metode Pembayaran</h3>
                        </div>
                        <div class="card-body">
                            <div class="payment-options">
                                <div class="payment-option">
                                    <input type="radio" name="paymentMethod" id="transferBank" value="transfer" checked>
                                    <label for="transferBank">
                                        <i class="fas fa-university"></i> Transfer Bank
                                    </label>
                                </div>
                                
                                <div class="payment-details">
                                    <strong>Rekening Pembayaran:</strong>
                                    <ul class="bank-list">
                                        <li><strong>BCA:</strong> 1234567890 a.n Owner DistroZone</li>
                                        <li><strong>Mandiri:</strong> 0987654321 a.n Owner DistroZone</li>
                                    </ul>
                                    <small class="payment-note">*Harap transfer sesuai total yang tertera</small>
                                </div>
                            </div>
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
        // Initialize cart
        let cart = JSON.parse(localStorage.getItem('distrozone_cart')) || [];
        let shippingRates = <?php echo json_encode($shippingRates); ?>;

        document.addEventListener('DOMContentLoaded', function () {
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

            loadCart();
            updateCartSummary();
        });

        function loadCart() {
            const cartItemsBody = document.getElementById('cartItemsBody');
            const emptyCart = document.getElementById('emptyCart');
            const cartContent = document.getElementById('cartContent');
            const cartCountBadge = document.getElementById('cartCountBadge');
            const checkoutBtn = document.getElementById('checkoutBtn');

            if (cart.length === 0) {
                emptyCart.style.display = 'block';
                cartContent.style.display = 'none';
                cartCountBadge.textContent = '0 item';
                checkoutBtn.disabled = true;
                checkoutBtn.classList.add('disabled');
                return;
            }

            emptyCart.style.display = 'none';
            cartContent.style.display = 'block';
            cartCountBadge.textContent = `${cart.length} ${cart.length === 1 ? 'item' : 'items'}`;
            checkoutBtn.disabled = false;
            checkoutBtn.classList.remove('disabled');

            // Clear table body
            cartItemsBody.innerHTML = '';

            // Calculate total weight
            let totalWeight = 0;

            // Add items to table
            cart.forEach((item, index) => {
                const subtotal = item.price * item.quantity;
                totalWeight += (0.33 * item.quantity); // Each shirt weighs 0.33kg

                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>
                        <div class="cart-item-image">
                            <img src="${item.image || '../../assets/images/default-product.jpg'}" 
                                 alt="${item.name}" 
                                 onerror="this.src='../../assets/images/default-product.jpg'">
                        </div>
                    </td>
                    <td>
                        <div class="cart-item-info">
                            <strong class="item-name">${item.name}</strong><br>
                            <small class="item-code">Kode: PROD-${item.id.toString().padStart(4, '0')}</small>
                            <div class="item-details">
                                <span class="item-price">Rp ${item.price.toLocaleString('id-ID')}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="cart-item-price">
                            <strong>Rp ${item.price.toLocaleString('id-ID')}</strong>
                        </div>
                    </td>
                    <td>
                        <div class="quantity-control">
                            <button class="qty-btn minus" onclick="updateQuantity(${index}, -1)">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" class="qty-input" 
                                   value="${item.quantity}" min="1" 
                                   onchange="updateQuantity(${index}, 0, this.value)"
                                   onkeyup="updateQuantity(${index}, 0, this.value)">
                            <button class="qty-btn plus" onclick="updateQuantity(${index}, 1)">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </td>
                    <td>
                        <div class="cart-item-subtotal">
                            <strong class="text-success">Rp ${subtotal.toLocaleString('id-ID')}</strong>
                        </div>
                    </td>
                    <td>
                        <button class="btn-remove" onclick="removeFromCart(${index})" title="Hapus">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                `;
                cartItemsBody.appendChild(row);
            });

            // Update total weight
            document.getElementById('totalWeight').value = Math.ceil(totalWeight * 10) / 10; // 1 decimal

            // Calculate shipping if region selected
            calculateShipping();
        }

        function updateQuantity(index, change, newValue = null) {
            if (newValue !== null) {
                cart[index].quantity = parseInt(newValue) || 1;
            } else {
                cart[index].quantity += change;
            }

            // Ensure quantity is at least 1
            if (cart[index].quantity < 1) {
                cart[index].quantity = 1;
            }

            // Save to localStorage
            localStorage.setItem('distrozone_cart', JSON.stringify(cart));

            // Reload cart
            loadCart();
            updateCartSummary();
            updateCartCount();
        }

        function removeFromCart(index) {
            if (confirm('Hapus produk ini dari keranjang?')) {
                cart.splice(index, 1);
                localStorage.setItem('distrozone_cart', JSON.stringify(cart));
                loadCart();
                updateCartSummary();
                updateCartCount();
                showToast('Produk dihapus dari keranjang', 'info');
            }
        }

        function calculateShipping() {
            const regionSelect = document.getElementById('shippingRegion');
            const selectedOption = regionSelect.options[regionSelect.selectedIndex];
            const shippingCostElement = document.getElementById('shippingCost');
            const cartShippingElement = document.getElementById('cartShipping');
            const shippingEstimateElement = document.getElementById('shippingEstimate');

            if (!selectedOption.value || cart.length === 0) {
                shippingCostElement.textContent = 'Rp 0';
                cartShippingElement.textContent = 'Rp 0';
                shippingEstimateElement.textContent = '-';
                updateCartSummary(0);
                return;
            }

            const ratePerKg = parseFloat(selectedOption.getAttribute('data-rate'));
            const totalWeight = parseFloat(document.getElementById('totalWeight').value) || 1;
            const shippingCost = ratePerKg * Math.ceil(totalWeight);

            shippingCostElement.textContent = `Rp ${shippingCost.toLocaleString('id-ID')}`;
            cartShippingElement.textContent = `Rp ${shippingCost.toLocaleString('id-ID')}`;

            // Find estimate
            const estimate = selectedOption.getAttribute('data-estimate');
            shippingEstimateElement.textContent = estimate || '1-3 hari';

            updateCartSummary(shippingCost);
        }

        function updateCartSummary(shippingCost = 0) {
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const total = subtotal + shippingCost;

            document.getElementById('cartSubtotal').textContent = `Rp ${subtotal.toLocaleString('id-ID')}`;
            document.getElementById('cartTotal').textContent = `Rp ${total.toLocaleString('id-ID')}`;
        }

        function updateCartCount() {
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);

            // Update cart count in navbar
            document.querySelectorAll('.cart-count').forEach(badge => {
                if (totalItems > 0) {
                    badge.textContent = totalItems;
                    badge.style.display = 'inline-flex';
                } else {
                    badge.style.display = 'none';
                }
            });
        }

        function proceedToCheckout() {
            if (cart.length === 0) {
                showToast('Keranjang Anda kosong', 'warning');
                return;
            }

            const shippingRegion = document.getElementById('shippingRegion').value;
            if (!shippingRegion) {
                showToast('Silakan pilih wilayah pengiriman', 'warning');
                return;
            }

            // Prepare checkout data
            const checkoutData = {
                cart: cart,
                shippingRegion: shippingRegion,
                shippingCost: parseFloat(document.getElementById('shippingCost').textContent.replace(/[^\d]/g, '') || 0),
                subtotal: cart.reduce((sum, item) => sum + (item.price * item.quantity), 0),
                paymentMethod: document.querySelector('input[name="paymentMethod"]:checked').value
            };

            // Save to sessionStorage
            sessionStorage.setItem('checkoutData', JSON.stringify(checkoutData));

            // Redirect to checkout page
            window.location.href = 'checkout.php';
        }

        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'} me-2"></i>
                ${message}
            `;

            document.getElementById('toastContainer').appendChild(toast);

            // Auto remove after 3 seconds
            setTimeout(() => {
                toast.style.animation = 'slideInRight 0.3s ease reverse';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
    </script>

    <style>
        /* Cart specific styles */
        .cart-header {
            margin-bottom: 2rem;
        }

        .cart-header h1 {
            color: var(--color-primary);
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
        }

        .cart-header p {
            color: var(--color-gray);
            font-size: 1.1rem;
        }

        .cart-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        @media (max-width: 992px) {
            .cart-layout {
                grid-template-columns: 1fr;
            }
        }

        .cart-main {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .cart-empty {
            padding: 4rem 2rem;
            text-align: center;
        }

        .cart-empty i {
            color: var(--color-gray-light);
            margin-bottom: 1.5rem;
        }

        .cart-empty h3 {
            margin-bottom: 0.5rem;
            color: var(--color-secondary);
        }

        .cart-header-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--color-gray-light);
        }

        .cart-header-info h3 {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--color-primary);
        }

        .cart-header-info h3 i {
            color: var(--color-accent);
        }

        .cart-count-badge {
            background: var(--color-primary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .cart-items-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .cart-table {
            width: 100%;
            border-collapse: collapse;
        }

        .cart-table th {
            background: var(--color-accent-light);
            color: var(--color-secondary);
            font-weight: 600;
            padding: 1rem;
            text-align: left;
            border-bottom: 2px solid var(--color-gray-light);
        }

        .cart-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--color-gray-light);
            vertical-align: middle;
        }

        .cart-table tr:hover {
            background: rgba(232, 209, 197, 0.05);
        }

        .cart-item-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            overflow: hidden;
            background: var(--color-accent-light);
        }

        .cart-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .cart-item-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .item-name {
            color: var(--color-dark);
            font-size: 1rem;
            font-weight: 600;
        }

        .item-code {
            color: var(--color-gray);
            font-size: 0.85rem;
        }

        .item-details {
            display: flex;
            gap: 1rem;
            margin-top: 0.5rem;
            font-size: 0.9rem;
            color: var(--color-secondary);
        }

        .cart-item-price {
            font-weight: 600;
            color: var(--color-primary);
        }

        .quantity-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .qty-btn {
            width: 32px;
            height: 32px;
            border: 1px solid var(--color-gray-light);
            background: white;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--color-secondary);
        }

        .qty-btn:hover {
            background: var(--color-primary);
            border-color: var(--color-primary);
            color: white;
        }

        .qty-input {
            width: 50px;
            height: 32px;
            text-align: center;
            border: 1px solid var(--color-gray-light);
            border-radius: 6px;
            font-weight: 600;
            color: var(--color-dark);
        }

        .qty-input:focus {
            outline: none;
            border-color: var(--color-primary);
            box-shadow: 0 0 0 2px rgba(69, 40, 41, 0.1);
        }

        .cart-item-subtotal {
            font-weight: 700;
            color: var(--color-success);
        }

        .btn-remove {
            width: 36px;
            height: 36px;
            border: 1px solid var(--color-gray-light);
            background: white;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--color-danger);
        }

        .btn-remove:hover {
            background: var(--color-danger);
            border-color: var(--color-danger);
            color: white;
        }

        .cart-summary {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-top: 1rem;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            color: var(--color-secondary);
        }

        .summary-value {
            font-weight: 600;
            color: var(--color-dark);
        }

        .summary-divider {
            height: 1px;
            background: var(--color-gray-light);
            margin: 0.5rem 0;
        }

        .total-row {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--color-primary);
        }

        .summary-total {
            font-size: 1.3rem;
            color: var(--color-primary);
        }

        .cart-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--color-gray-light);
        }

        .cart-actions .btn-primary.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Sidebar styles */
        .cart-sidebar {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .shipping-card .card-header,
        .info-card .card-header,
        .payment-card .card-header {
            background: var(--color-accent-light);
            border-bottom: 1px solid var(--color-gray-light);
            padding: 1.25rem 1.5rem;
        }

        .shipping-card .card-header h3,
        .info-card .card-header h3,
        .payment-card .card-header h3 {
            margin: 0;
            font-size: 1.1rem;
            color: var(--color-primary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .shipping-card .card-body,
        .info-card .card-body,
        .payment-card .card-body {
            padding: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--color-secondary);
        }

        .form-select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--color-gray-light);
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-select:focus {
            outline: none;
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px rgba(69, 40, 41, 0.1);
        }

        .input-with-suffix {
            display: flex;
            align-items: center;
        }

        .input-with-suffix input {
            flex: 1;
            border-right: none;
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        .input-suffix {
            padding: 0.75rem 1rem;
            background: var(--color-accent-light);
            border: 1px solid var(--color-gray-light);
            border-left: none;
            border-top-right-radius: 8px;
            border-bottom-right-radius: 8px;
            color: var(--color-secondary);
            font-weight: 600;
        }

        .form-hint {
            display: block;
            margin-top: 0.25rem;
            color: var(--color-gray);
            font-size: 0.85rem;
        }

        .shipping-info {
            background: var(--color-accent-light);
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            color: var(--color-secondary);
        }

        .info-row strong {
            color: var(--color-primary);
        }

        /* Customer info */
        .customer-info {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .info-section {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .info-detail {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--color-secondary);
            margin: 0;
        }

        .info-detail i {
            color: var(--color-primary);
            width: 16px;
        }

        .address {
            line-height: 1.5;
            background: var(--color-accent-light);
            padding: 0.75rem;
            border-radius: 8px;
            font-size: 0.95rem;
        }

        .full-width {
            width: 100%;
        }

        /* Payment options */
        .payment-options {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .payment-option {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem;
            background: var(--color-accent-light);
            border-radius: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .payment-option:hover {
            background: rgba(232, 209, 197, 0.3);
        }

        .payment-option input[type="radio"] {
            margin: 0;
        }

        .payment-option label {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin: 0;
            cursor: pointer;
            flex: 1;
        }

        .payment-option label i {
            color: var(--color-primary);
        }

        .payment-details {
            padding: 1rem;
            background: var(--color-accent-light);
            border-radius: 8px;
            margin-top: 0.5rem;
        }

        .bank-list {
            list-style: none;
            padding: 0;
            margin: 0.75rem 0;
        }

        .bank-list li {
            padding: 0.5rem 0;
            color: var(--color-secondary);
        }

        .bank-list li strong {
            color: var(--color-primary);
        }

        .payment-note {
            display: block;
            color: var(--color-gray);
            font-size: 0.85rem;
            font-style: italic;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .cart-table {
                display: block;
                overflow-x: auto;
            }
            
            .cart-header-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .cart-actions {
                flex-direction: column;
                gap: 1rem;
            }
            
            .cart-actions a,
            .cart-actions button {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 576px) {
            .cart-table th,
            .cart-table td {
                padding: 0.75rem;
            }
            
            .cart-item-image {
                width: 50px;
                height: 50px;
            }
            
            .quantity-control {
                flex-direction: column;
                gap: 0.25rem;
            }
            
            .qty-input {
                width: 60px;
            }
        }
    </style>
</body>
</html>