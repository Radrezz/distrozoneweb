<?php
// api/cart_api.php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

switch ($action) {
    case 'get_cart_count':
        $count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
        echo json_encode(['success' => true, 'count' => $count]);
        break;

    case 'add_to_cart':
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
            echo json_encode(['success' => false, 'message' => 'Silakan login sebagai customer']);
            break;
        }

        $productId = $_POST['product_id'] ?? 0;
        $quantity = $_POST['quantity'] ?? 1;

        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        // Cek stok produk
        $stmt = $conn->prepare("SELECT * FROM produk WHERE id_produk = ? AND status = 'available'");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();

        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
            break;
        }

        if ($product['stok'] < $quantity) {
            echo json_encode(['success' => false, 'message' => 'Stok tidak mencukupi']);
            break;
        }

        // Tambah ke cart
        $cartItem = [
            'id_produk' => $productId,
            'jumlah' => $quantity,
            'harga' => $product['harga_jual'],
            'nama' => $product['merek_kaos']
        ];

        $_SESSION['cart'][] = $cartItem;

        echo json_encode(['success' => true, 'message' => 'Produk ditambahkan ke keranjang', 'count' => count($_SESSION['cart'])]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Action tidak valid']);
}