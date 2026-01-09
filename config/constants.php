<?php
// WEB_APP/config/constants.php

// Application constants
define('APP_NAME', 'DistroZone');
define('APP_VERSION', '1.0.0');
define('SITE_URL', 'http://localhost/distrozone');

// Paths
define('BASE_PATH', dirname(dirname(__FILE__)));
define('UPLOAD_PATH', BASE_PATH . '/assets/images/uploads/');
define('PRODUCT_IMG_PATH', UPLOAD_PATH . 'products/');
define('PROFILE_IMG_PATH', UPLOAD_PATH . 'profiles/');

// Pagination
define('ITEMS_PER_PAGE', 12);

// Order status
$ORDER_STATUS = [
    'pending' => 'Menunggu',
    'waiting_payment' => 'Menunggu Bayar',
    'verified' => 'Terverifikasi',
    'processing' => 'Diproses',
    'shipped' => 'Dikirim',
    'delivered' => 'Sampai',
    'cancelled' => 'Dibatalkan'
];

// Product status
$PRODUCT_STATUS = [
    'available' => 'Tersedia',
    'out_of_stock' => 'Habis',
    'discontinued' => 'Tidak Diproduksi'
];

// Transaction status
$TRANSACTION_STATUS = [
    'pending' => 'Pending',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',
    'refunded' => 'Dikembalikan'
];

// Shipping rates per kg (from database)
$SHIPPING_RATES = [
    'Jakarta' => 24000,
    'Depok' => 24000,
    'Bekasi' => 25000,
    'Tangerang' => 25000,
    'Bogor' => 27000,
    'Seluruh Wilayah Jawa Barat' => 31000,
    'Seluruh Wilayah Jawa Tengah' => 39000,
    'Seluruh Wilayah Jawa Timur' => 47000
];

// Helper functions
function formatRupiah($amount)
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function formatDate($date, $format = 'd/m/Y H:i')
{
    return date($format, strtotime($date));
}

function getStatusBadge($status, $type = 'order')
{
    $badges = [
        'order' => [
            'pending' => 'warning',
            'waiting_payment' => 'info',
            'verified' => 'primary',
            'processing' => 'secondary',
            'shipped' => 'success',
            'delivered' => 'dark',
            'cancelled' => 'danger'
        ],
        'product' => [
            'available' => 'success',
            'out_of_stock' => 'danger',
            'discontinued' => 'secondary'
        ],
        'transaction' => [
            'pending' => 'warning',
            'completed' => 'success',
            'cancelled' => 'danger',
            'refunded' => 'info'
        ]
    ];

    $color = $badges[$type][$status] ?? 'secondary';
    return '<span class="badge badge-' . $color . '">' .
        (${strtoupper($type) . '_STATUS'}[$status] ?? $status) .
        '</span>';
}
?>