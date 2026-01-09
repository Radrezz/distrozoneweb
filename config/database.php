<?php
// config/database.php

// ============================================
// ERROR REPORTING & LOGGING
// ============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Tentukan lokasi log file
$logDir = __DIR__ . '/../logs';
$logFile = $logDir . '/error.log';

// Buat folder logs jika belum ada
if (!file_exists($logDir)) {
    mkdir($logDir, 0777, true);
}

ini_set('error_log', $logFile);
error_log("=== " . date('Y-m-d H:i:s') . " - database.php loaded ===");

// ============================================
// SESSION MANAGEMENT
// ============================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    error_log("Session started in database.php");
}

// ============================================
// DATABASE CONFIGURATION
// ============================================
$host = 'localhost';
$db_username = 'root';
$db_password = '';
$database = 'distrozone_db';
$charset = 'utf8mb4';

// ============================================
// DATABASE CONNECTION
// ============================================
$conn = new mysqli($host, $db_username, $db_password, $database);

if ($conn->connect_error) {
    $error_msg = "Database connection failed: " . $conn->connect_error;
    error_log($error_msg);
    die("<h2>Database Connection Error</h2>
         <p>Sorry, we're experiencing technical difficulties.</p>
         <p><small>Error: " . htmlspecialchars($conn->connect_error) . "</small></p>");
}

error_log("Database connection successful to: $database");

// Set charset
if (!$conn->set_charset($charset)) {
    error_log("Error loading character set $charset: " . $conn->error);
}

// ============================================
// TIMEZONE SETTINGS
// ============================================
date_default_timezone_set('Asia/Jakarta');

// ============================================
// HELPER FUNCTIONS
// ============================================

function isLoggedIn()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

function checkRole($requiredRole)
{
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $requiredRole) {
        // Redirect berdasarkan role atau ke login
        if (isset($_SESSION['role'])) {
            switch ($_SESSION['role']) {
                case 'admin':
                    header('Location: ../pages/admin/dashboard.php');
                    break;
                case 'kasir':
                    header('Location: ../pages/kasir/dashboard.php');
                    break;
                case 'customer':
                    header('Location: ../pages/customer/dashboard.php');
                    break;
                default:
                    header('Location: ../../login.php');
            }
        } else {
            header('Location: ../../login.php');
        }
        exit();
    }
}

function sanitize($input)
{
    global $conn;
    if (!is_string($input)) {
        return $input;
    }
    return mysqli_real_escape_string($conn, htmlspecialchars(trim($input)));
}

function getCurrentDateTime()
{
    return date('Y-m-d H:i:s');
}

function formatCurrency($amount)
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Auto-close connection on script end
register_shutdown_function(function () use ($conn) {
    if ($conn) {
        $conn->close();
    }
});
?>