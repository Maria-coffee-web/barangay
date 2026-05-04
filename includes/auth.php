<?php
require_once 'config.php';
require_once 'db.php';

date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Auth
{
    private $conn;

    public function __construct()
    {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function generateOTP($user_id, $email, $purpose)
    {
        $otp = sprintf("%06d", mt_rand(1, 999999));
        $time_result = $this->conn->query("SELECT NOW() as mysql_time");
        $time_row = $time_result->fetch_assoc();
        $current_time = $time_row['mysql_time'];
        $expires = date('Y-m-d H:i:s', strtotime($current_time . ' +15 minutes'));
        $stmt = $this->conn->prepare("INSERT INTO email_verifications (user_id, email, otp_code, purpose, expires_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $user_id, $email, $otp, $purpose, $expires);
        if ($stmt->execute()) {
            return $otp;
        }
        return false;
    }

    public function verifyOTP($email, $otp, $purpose)
    {
        $email = trim($email);
        $otp = trim($otp);
        $purpose = trim($purpose);
        $time_result = $this->conn->query("SELECT NOW() as mysql_time");
        $time_row = $time_result->fetch_assoc();
        $current_time = $time_row['mysql_time'];
        $sql = "SELECT * FROM email_verifications 
                WHERE email = '$email' 
                AND otp_code = '$otp' 
                AND purpose = '$purpose' 
                AND expires_at > '$current_time'
                AND is_used = 0 
                ORDER BY created_at DESC 
                LIMIT 1";
        $result = $this->conn->query($sql);
        if ($result && $result->num_rows == 1) {
            $data = $result->fetch_assoc();
            $update = $this->conn->prepare("UPDATE email_verifications SET is_used = 1 WHERE id = ?");
            $update->bind_param("i", $data['id']);
            $update->execute();
            return $data['user_id'];
        }
        return false;
    }

    public function getUserById($user_id)
    {
        $stmt = $this->conn->prepare("SELECT id, email, first_name, last_name, role FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows == 1) {
            return $result->fetch_assoc();
        }
        return null;
    }

    public function sendOTPEmail($email, $otp, $name = 'User')
    {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'cristinatinasas96@gmail.com';
            $mail->Password   = 'kvdu evnr ksiz itkg';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->setFrom('noreply@barangaysanroque.gov.ph', 'Barangay San Roque');
            $mail->addAddress($email, $name);
            $mail->isHTML(true);
            $mail->Subject = 'Your OTP Code - Barangay San Roque';
            $expires_time = date('h:i A', strtotime('+15 minutes'));
            $mail->Body    = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                    <div style='background-color: #556B2F; color: white; padding: 20px; text-align: center;'>
                        <h2>Barangay San Roque</h2>
                    </div>
                    <div style='padding: 30px; background-color: #f9f9f9;'>
                        <h3>Hello $name!</h3>
                        <p>Your One-Time Password (OTP) is:</p>
                        <div style='font-size: 32px; font-weight: bold; color: #556B2F; text-align: center; padding: 20px; background: white; border-radius: 10px; margin: 20px 0; letter-spacing: 5px;'>
                            $otp
                        </div>
                        <p>This code will expire in <strong>15 minutes</strong> (until $expires_time).</p>
                        <p>If you didn't request this, please ignore this email.</p>
                    </div>
                    <div style='text-align: center; padding: 20px; color: #666; font-size: 12px;'>
                        <p>&copy; " . date('Y') . " Barangay San Roque. All rights reserved.</p>
                    </div>
                </div>
            ";
            $mail->send();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public function registerResident($data)
    {
        $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $data['email']);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            return ['success' => false, 'message' => 'Email already registered'];
        }
        $hashed = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare("INSERT INTO users (email, password, first_name, last_name, role, status, created_at) VALUES (?, ?, ?, ?, 'resident', 'active', NOW())");
        $stmt->bind_param("ssss", $data['email'], $hashed, $data['first_name'], $data['last_name']);
        if ($stmt->execute()) {
            $user_id = $this->conn->insert_id;
            $stmt = $this->conn->prepare("INSERT INTO resident_profiles (user_id, middle_name, suffix, gender, birth_date, civil_status, occupation, address, phone, vaccination_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $vaccination_status = rand(0, 1);
            $stmt->bind_param("issssssssi", $user_id, $data['middle_name'], $data['suffix'], $data['gender'], $data['birth_date'], $data['civil_status'], $data['occupation'], $data['address'], $data['phone'], $vaccination_status);
            $stmt->execute();
            $otp = $this->generateOTP($user_id, $data['email'], 'registration');
            $this->sendOTPEmail($data['email'], $otp, $data['first_name']);
            return ['success' => true, 'message' => 'Registration successful. Please check your email for OTP.', 'user_id' => $user_id];
        }
        return ['success' => false, 'message' => 'Registration failed'];
    }

    public function sendLoginOTP($email)
    {
        $stmt = $this->conn->prepare("SELECT id, first_name, last_name, role FROM users WHERE email = ? AND status = 'active'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            $otp = $this->generateOTP($user['id'], $email, 'login');
            $this->sendOTPEmail($email, $otp, $user['first_name']);
            return ['success' => true, 'message' => 'OTP sent to your email', 'user_id' => $user['id'], 'role' => $user['role']];
        }
        return ['success' => false, 'message' => 'Email not found or account not active'];
    }

    public function verifyLoginOTP($email, $otp)
    {
        $user_id = $this->verifyOTP($email, $otp, 'login');
        if ($user_id) {
            $stmt = $this->conn->prepare("SELECT id, email, first_name, last_name, role FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['last_activity'] = time();
            
            $update_activity = $this->conn->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
            $update_activity->bind_param("i", $user_id);
            $update_activity->execute();
            
            return ['success' => true, 'role' => $user['role']];
        }
        return ['success' => false, 'message' => 'Invalid or expired OTP'];
    }

    // ===== FINAL WORKING LOGOUT =====
    public function logout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (isset($_SESSION['user_id'])) {
            $stmt = $this->conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $stmt->close();
        }
        
        $_SESSION = array();
        session_destroy();
    }

    // ===== FINAL WORKING TIMEOUT CHECKER =====
    public function checkSessionTimeout($timeout_minutes = 2)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // If no user logged in, return true (no timeout needed)
        if (!isset($_SESSION['user_id'])) {
            return true;
        }
        
        $timeout_seconds = $timeout_minutes * 60;
        $current_time = time();
        
        // Initialize last_activity if not set
        if (!isset($_SESSION['last_activity'])) {
            $_SESSION['last_activity'] = $current_time;
            return true;
        }
        
        $elapsed = $current_time - $_SESSION['last_activity'];
        
        if ($elapsed > $timeout_seconds) {
            // Timeout occurred - record in database
            $stmt = $this->conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $stmt->close();
            
            // Destroy session
            $_SESSION = array();
            session_destroy();
            
            return false;
        }
        
        // Update last activity
        $_SESSION['last_activity'] = $current_time;
        return true;
    }

    public function checkAuth($required_role = null)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['user_id'])) {
            header('Location: /barangay_san_roque/public/login.php');
            exit;
        }
        
        if ($required_role && $_SESSION['user_role'] != $required_role) {
            header('Location: /barangay_san_roque/public/login.php');
            exit;
        }
        
        return true;
    }
}
?>