<?php
require_once 'config.php';
require_once 'db.php';

class Auth {
    private $conn;
    
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    // Generate OTP
    public function generateOTP($user_id, $email, $purpose) {
        $otp = sprintf("%06d", mt_rand(1, 999999));
        $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));
        
        $stmt = $this->conn->prepare("INSERT INTO email_verifications (user_id, email, otp_code, purpose, expires_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $user_id, $email, $otp, $purpose, $expires);
        
        if($stmt->execute()) {
            return $otp;
        }
        return false;
    }
    
    // Verify OTP
    public function verifyOTP($email, $otp, $purpose) {
        $stmt = $this->conn->prepare("SELECT * FROM email_verifications WHERE email = ? AND otp_code = ? AND purpose = ? AND expires_at > NOW() AND is_used = 0 ORDER BY created_at DESC LIMIT 1");
        $stmt->bind_param("sss", $email, $otp, $purpose);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows == 1) {
            $data = $result->fetch_assoc();
            
            // Mark as used
            $stmt = $this->conn->prepare("UPDATE email_verifications SET is_used = 1 WHERE id = ?");
            $stmt->bind_param("i", $data['id']);
            $stmt->execute();
            
            return $data['user_id'];
        }
        return false;
    }
    
    // Send OTP Email (simplified version - replace with PHPMailer later)
    public function sendOTPEmail($email, $otp, $name = 'User') {
        $subject = "Your OTP Code - Barangay San Roque";
        $message = "Hello $name,\n\nYour OTP code is: $otp\n\nThis code will expire in 15 minutes.\n\nThank you,\nBarangay San Roque";
        $headers = "From: noreply@barangaysanroque.gov.ph";
        
        return mail($email, $subject, $message, $headers);
    }
    
    // Resident Registration
    public function registerResident($data) {
        // Check if email exists
        $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $data['email']);
        $stmt->execute();
        
        if($stmt->get_result()->num_rows > 0) {
            return ['success' => false, 'message' => 'Email already registered'];
        }
        
        // Hash password
        $hashed = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Insert user
        $stmt = $this->conn->prepare("INSERT INTO users (email, password, first_name, last_name, role, status) VALUES (?, ?, ?, ?, 'resident', 'pending')");
        $stmt->bind_param("ssss", $data['email'], $hashed, $data['first_name'], $data['last_name']);
        
        if($stmt->execute()) {
            $user_id = $this->conn->insert_id;
            
            // Insert resident profile
            $stmt = $this->conn->prepare("INSERT INTO resident_profiles (user_id, birth_date, civil_status, occupation, address, phone) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssss", $user_id, $data['birth_date'], $data['civil_status'], $data['occupation'], $data['address'], $data['phone']);
            $stmt->execute();
            
            // Generate OTP for email verification
            $otp = $this->generateOTP($user_id, $data['email'], 'registration');
            $this->sendOTPEmail($data['email'], $otp, $data['first_name']);
            
            return ['success' => true, 'message' => 'Registration successful. Please check your email for OTP.', 'user_id' => $user_id];
        }
        
        return ['success' => false, 'message' => 'Registration failed'];
    }
    
    // Login - Send OTP
    public function sendLoginOTP($email) {
        // Check if user exists and get role
        $stmt = $this->conn->prepare("SELECT id, first_name, last_name, role FROM users WHERE email = ? AND status = 'active'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Generate OTP
            $otp = $this->generateOTP($user['id'], $email, 'login');
            $this->sendOTPEmail($email, $otp, $user['first_name']);
            
            return ['success' => true, 'message' => 'OTP sent to your email', 'user_id' => $user['id'], 'role' => $user['role']];
        }
        
        return ['success' => false, 'message' => 'Email not found or account not active'];
    }
    
    // Verify Login OTP and create session
    public function verifyLoginOTP($email, $otp) {
        $user_id = $this->verifyOTP($email, $otp, 'login');
        
        if($user_id) {
            // Get user details
            $stmt = $this->conn->prepare("SELECT id, email, first_name, last_name, role FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            
            // Start session
            session_start();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_role'] = $user['role'];
            
            return ['success' => true, 'role' => $user['role']];
        }
        
        return ['success' => false, 'message' => 'Invalid or expired OTP'];
    }
}
?>