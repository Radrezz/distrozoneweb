<?php
// libs/auth.php

require_once __DIR__ . '/../config/database.php';

error_log("=== " . date('Y-m-d H:i:s') . " - auth.php loaded ===");

class Auth
{
    private $conn;

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;

        if (!$this->conn) {
            error_log("Auth Constructor: Database connection is NULL!");
            throw new Exception("Database connection failed");
        }

        error_log("Auth object created. Connection active: " . ($this->conn->ping() ? "YES" : "NO"));
    }

    // ============================================
    // LOGIN FUNCTION (DIPERBAIKI)
    // ============================================

    public function login($username, $password)
    {
        error_log("=========== LOGIN ATTEMPT ===========");
        error_log("Username: '$username'");

        try {
            // 1. Query database untuk user
            $sql = "SELECT id_user, username, password, role, nama_lengkap, email, status 
                    FROM users 
                    WHERE username = ? AND status = 'active' 
                    LIMIT 1";

            error_log("SQL: $sql");

            $stmt = $this->conn->prepare($sql);
            if (!$stmt) {
                error_log("Prepare failed: " . $this->conn->error);
                return false;
            }

            $stmt->bind_param("s", $username);

            if (!$stmt->execute()) {
                error_log("Execute failed: " . $stmt->error);
                return false;
            }

            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                error_log("No active user found with username: $username");
                return false;
            }

            $user = $result->fetch_assoc();

            error_log("User found:");
            error_log("- ID: " . $user['id_user']);
            error_log("- Username: " . $user['username']);
            error_log("- Role: " . $user['role']);
            error_log("- Hash prefix: " . substr($user['password'], 0, 30));

            // 2. Verifikasi password (FIXED)
            $passwordValid = password_verify($password, $user['password']);
            error_log("Password verification: " . ($passwordValid ? "SUCCESS" : "FAILED"));

            // TAMBAH KODE INI:
            if (!$passwordValid) {
                error_log("=== DETAILED PASSWORD DEBUG ===");
                error_log("Input password: '$password'");
                error_log("Stored hash: " . $user['password']);

                // Check algorithm
                $hashParts = explode('$', $user['password']);
                if (count($hashParts) >= 4) {
                    error_log("Hash algorithm: \$" . $hashParts[1] . "\$" . $hashParts[2]);
                    error_log("Hash cost: " . $hashParts[2]);
                }

                // Try manual verification with different passwords
                error_log("Trying common passwords:");
                $commonPasswords = ['admindistro', 'admin123', 'password', 'Admin123', 'admin'];
                foreach ($commonPasswords as $commonPass) {
                    $testResult = password_verify($commonPass, $user['password']);
                    error_log("  '$commonPass': " . ($testResult ? "✓ MATCHES" : "✗ NO MATCH"));
                    if ($testResult) {
                        error_log("  FOUND! Correct password is: '$commonPass'");
                    }
                }

                return false;
            }

            if (!$passwordValid) {
                // Debug tambahan
                error_log("=== PASSWORD DEBUG ===");
                error_log("Input password length: " . strlen($password));
                error_log("Stored hash: " . $user['password']);

                // Coba hash password input untuk melihat hasilnya
                $testHash = password_hash($password, PASSWORD_DEFAULT);
                error_log("Test hash from input: " . $testHash);

                return false;
            }

            // 3. Set session
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['email'] = $user['email'];

            error_log("Session set:");
            error_log("- user_id: " . $_SESSION['user_id']);
            error_log("- username: " . $_SESSION['username']);
            error_log("- role: " . $_SESSION['role']);

            // 4. Update last login
            $this->updateLastLogin($user['id_user']);

            // 5. Log activity
            $this->logActivity(
                $user['id_user'],
                $user['role'],
                'login',
                'User logged in'
            );

            error_log("=========== LOGIN SUCCESSFUL ===========");
            return true;

        } catch (Exception $e) {
            error_log("Login Exception: " . $e->getMessage());
            return false;
        }
    }

    // ============================================
    // UPDATE LAST LOGIN
    // ============================================

    private function updateLastLogin($userId)
    {
        try {
            $sql = "UPDATE users 
                    SET last_login = NOW(), 
                        last_ip = ? 
                    WHERE id_user = ?";

            $stmt = $this->conn->prepare($sql);
            if (!$stmt) {
                error_log("UpdateLastLogin prepare failed: " . $this->conn->error);
                return;
            }

            $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $stmt->bind_param("si", $ip, $userId);

            if (!$stmt->execute()) {
                error_log("UpdateLastLogin execute failed: " . $stmt->error);
            } else {
                error_log("Last login updated for user $userId");
            }

        } catch (Exception $e) {
            error_log("UpdateLastLogin Exception: " . $e->getMessage());
        }
    }

    // ============================================
    // LOG ACTIVITY (DIPERBAIKI)
    // ============================================

    private function logActivity($userId, $role, $action, $details)
    {
        try {
            $sql = "INSERT INTO activity_logs (
                id_user, role, action, details, 
                ip_address, user_agent, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, NOW())";

            $stmt = $this->conn->prepare($sql);
            if (!$stmt) {
                error_log("LogActivity prepare failed: " . $this->conn->error);
                return;
            }

            $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

            $stmt->bind_param(
                "isssss",
                $userId,
                $role,
                $action,
                $details,
                $ip,
                $userAgent
            );

            if ($stmt->execute()) {
                error_log("Activity logged: $action");
            } else {
                error_log("LogActivity execute failed: " . $stmt->error);
            }

        } catch (Exception $e) {
            error_log("LogActivity Exception: " . $e->getMessage());
        }
    }

    // ============================================
    // REGISTER CUSTOMER
    // ============================================

    public function registerCustomer($data)
    {
        error_log("=========== REGISTER ATTEMPT ===========");

        try {
            // Check existing user
            $checkSql = "SELECT id_user FROM users WHERE username = ? OR email = ?";
            $checkStmt = $this->conn->prepare($checkSql);
            $checkStmt->bind_param("ss", $data['username'], $data['email']);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();

            if ($checkResult->num_rows > 0) {
                error_log("Username or email already exists");
                return ['success' => false, 'message' => 'Username atau email sudah terdaftar'];
            }

            // Hash password
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);

            // Insert new customer
            $insertSql = "INSERT INTO users (
                username, password, role, nama_lengkap, 
                email, no_telepon, alamat, status, created_at
            ) VALUES (?, ?, 'customer', ?, ?, ?, ?, 'active', NOW())";

            $insertStmt = $this->conn->prepare($insertSql);
            $insertStmt->bind_param(
                "ssssss",
                $data['username'],
                $hashedPassword,
                $data['nama_lengkap'],
                $data['email'],
                $data['no_telepon'],
                $data['alamat']
            );

            if ($insertStmt->execute()) {
                $userId = $insertStmt->insert_id;
                error_log("User registered. ID: $userId");

                // Log activity
                $this->logActivity($userId, 'guest', 'register', 'New customer registered');

                return [
                    'success' => true,
                    'user_id' => $userId,
                    'message' => 'Registration successful'
                ];
            } else {
                error_log("Insert failed: " . $insertStmt->error);
                return ['success' => false, 'message' => 'Registration failed'];
            }

        } catch (Exception $e) {
            error_log("Register Exception: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error'];
        }
    }

    // ============================================
    // AUTHENTICATION CHECK
    // ============================================

    public function isAuthenticated()
    {
        return isset($_SESSION['user_id']) &&
            isset($_SESSION['username']) &&
            isset($_SESSION['role']);
    }

    // ============================================
    // GET CURRENT USER
    // ============================================

    public function getCurrentUser()
    {
        if (!$this->isAuthenticated()) {
            return null;
        }

        try {
            $sql = "SELECT * FROM users WHERE id_user = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $_SESSION['user_id']);

            if ($stmt->execute()) {
                $result = $stmt->get_result();
                return $result->fetch_assoc();
            }

            return null;

        } catch (Exception $e) {
            error_log("GetCurrentUser Exception: " . $e->getMessage());
            return null;
        }
    }

    // ============================================
    // LOGOUT
    // ============================================

    public function logout()
    {
        error_log("=========== LOGOUT ===========");

        if ($this->isAuthenticated()) {
            $this->logActivity(
                $_SESSION['user_id'],
                $_SESSION['role'],
                'logout',
                'User logged out'
            );
            error_log("User " . $_SESSION['username'] . " logged out");
        }

        // Clear session
        $_SESSION = array();
        session_destroy();

        // Redirect to login
        header('Location: ../login.php');
        exit();
    }

    // ============================================
    // PASSWORD MANAGEMENT
    // ============================================

    public function changePassword($userId, $currentPassword, $newPassword)
    {
        try {
            // Get current password
            $sql = "SELECT password FROM users WHERE id_user = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows !== 1) {
                return ['success' => false, 'message' => 'User not found'];
            }

            $user = $result->fetch_assoc();

            // Verify current password
            if (!password_verify($currentPassword, $user['password'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }

            // Hash new password
            $newHashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            // Update password
            $updateSql = "UPDATE users SET password = ?, updated_at = NOW() WHERE id_user = ?";
            $updateStmt = $this->conn->prepare($updateSql);
            $updateStmt->bind_param("si", $newHashedPassword, $userId);

            if ($updateStmt->execute()) {
                $this->logActivity($userId, $_SESSION['role'], 'change_password', 'Password changed');
                return ['success' => true, 'message' => 'Password changed successfully'];
            } else {
                return ['success' => false, 'message' => 'Failed to update password'];
            }

        } catch (Exception $e) {
            error_log("ChangePassword Exception: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error'];
        }
    }
}
?>