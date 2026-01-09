<?php
// logout.php
require_once 'config/database.php';

// Log activity
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("
        INSERT INTO activity_logs (id_user, role, action, details, ip_address, user_agent) 
        VALUES (?, ?, 'logout', 'User logged out', ?, ?)
    ");

    $ip = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    $stmt->bind_param("isss", $_SESSION['user_id'], $_SESSION['role'], $ip, $userAgent);
    $stmt->execute();
}

// Destroy session
session_destroy();

// Clear any existing output
ob_clean();

// Redirect to home
header('Location: index.php');
exit();
?>