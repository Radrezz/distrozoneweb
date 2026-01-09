<?php
// includes/favicon-config.php

// Tentukan base path berdasarkan lokasi file
$faviconPath = '';

// Deteksi environment dan atur path yang sesuai
if (strpos($_SERVER['PHP_SELF'], 'admin') !== false) {
    // Admin panel
    $faviconPath = '../../';
} elseif (strpos($_SERVER['PHP_SELF'], 'kasir') !== false) {
    // Kasir panel
    $faviconPath = '../../';
} elseif (strpos($_SERVER['PHP_SELF'], 'pages/') !== false) {
    // Customer area dalam pages/
    $faviconPath = '../../';
} else {
    // Root level
    $faviconPath = '';
}

// Return HTML untuk favicon
function getFaviconHTML($basePath = '')
{
    return <<<HTML
<!-- Favicon -->
<link rel="apple-touch-icon" sizes="180x180" href="{$basePath}favicon/apple-touch-icon.png" />
<link rel="icon" type="image/png" sizes="32x32" href="{$basePath}favicon/favicon-32x32.png" />
<link rel="icon" type="image/png" sizes="16x16" href="{$basePath}favicon/favicon-16x16.png" />
<link rel="manifest" href="{$basePath}favicon/site.webmanifest" />
HTML;
}
?>