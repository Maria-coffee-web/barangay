<?php
require_once 'config.php';
require_once 'db.php';

// Set timezone to Manila
date_default_timezone_set('Asia/Manila');

// PHPMailer - use autoload (consistent with mail_helper)
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class Auth
{
    private $conn;

    public function __construct()
    {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    // Generate OTP - FINAL WORKING VERSION
    public function generateOTP($user_id, $email, $purpose)
    {
        $otp = sprintf("%06d", mt_rand(1, 999999));

        // Get current time from MySQL
        $time_result = $this->conn->query("SELECT NOW() as mysql_time");
        $time_row = $time_result->fetch_assoc();
        $current_time = $time_row['mysql_time'];

        // Add 15 minutes
        $expires = date('Y-m-d H:i:s', strtotime($current_time . ' +15 minutes'));

        error_log("Generating OTP - Current time: $current_time, Expires: $expires");

        $stmt = $this->conn->prepare("INSERT INTO email_verifications (user_id, email, otp_code, purpose, expires_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $user_id, $email, $otp, $purpose, $expires);

        if ($stmt->execute()) {
            return $otp;
        }
        return false;
    }

    // Verify OTP - FINAL WORKING VERSION
    public function verifyOTP($email, $otp, $purpose)
    {
        // Clean inputs
        $email = trim($email);
        $otp = trim($otp);
        $purpose = trim($purpose);

        error_log("Verifying OTP - Email: $email, OTP: $otp, Purpose: $purpose");

        // Get current MySQL time
        $time_result = $this->conn->query("SELECT NOW() as mysql_time");
        $time_row = $time_result->fetch_assoc();
        $current_time = $time_row['mysql_time'];

        error_log("Current MySQL time: $current_time");

        // Direct query using MySQL time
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

            error_log("OTP found - ID: " . $data['id'] . ", Expires: " . $data['expires_at']);

            // Mark as used
            $update = $this->conn->prepare("UPDATE email_verifications SET is_used = 1 WHERE id = ?");
            $update->bind_param("i", $data['id']);

            if ($update->execute()) {
                error_log("OTP verified successfully for user_id: " . $data['user_id']);
                return $data['user_id'];
            } else {
                error_log("Failed to mark OTP as used: " . $this->conn->error);
                return false;
            }
        } else {
            error_log("No valid OTP found in database");

            // Debug: show all records
            $debug = $this->conn->query("SELECT *, 
                IF(expires_at > '$current_time', 'valid', 'expired') as status,
                TIMESTAMPDIFF(SECOND, '$current_time', expires_at) as seconds_remaining
                FROM email_verifications 
                WHERE email = '$email' 
                ORDER BY created_at DESC");

            while ($row = $debug->fetch_assoc()) {
                error_log("DB Record - OTP: {$row['otp_code']}, Purpose: {$row['purpose']}, Status: {$row['status']}, Seconds left: {$row['seconds_remaining']}, Used: {$row['is_used']}");
            }
        }

        return false;
    }

    // Get user by ID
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

    // Send OTP Email using PHPMailer
    public function sendOTPEmail($email, $otp, $name = 'User')
    {
        $mail = new PHPMailer(true);

        try {
            // Server settings - PALITAN ITO NG GMAIL MO
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'cristinatinasas96@gmail.com'; // IYONG GMAIL
            $mail->Password   = 'kvdu evnr ksiz itkg';   // APP PASSWORD
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            // Recipients
            $mail->setFrom('noreply@barangaysanroque.gov.ph', 'Barangay San Roque');
            $mail->addAddress($email, $name);

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Your OTP Code - Barangay San Roque';

            // Get expiration time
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
            error_log("OTP email sent successfully to $email");
            return true;
        } catch (Exception $e) {
            error_log("Mail error: " . $mail->ErrorInfo);
            return false;
        }
    }

    // ===== UPDATED: Resident Registration with AUTO-GENERATED TEST DATA =====
    public function registerResident($data)
    {
        // Check if email exists
        $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $data['email']);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            return ['success' => false, 'message' => 'Email already registered'];
        }

        // Hash password
        $hashed = password_hash($data['password'], PASSWORD_DEFAULT);

        // Insert user with created_at
        $stmt = $this->conn->prepare("INSERT INTO users (email, password, first_name, last_name, role, status, created_at) VALUES (?, ?, ?, ?, 'resident', 'active', NOW())");
        $stmt->bind_param("ssss", $data['email'], $hashed, $data['first_name'], $data['last_name']);

        if ($stmt->execute()) {
            $user_id = $this->conn->insert_id;

            // Insert resident profile with vaccination_status
            $stmt = $this->conn->prepare("INSERT INTO resident_profiles (user_id, middle_name, suffix, gender, birth_date, civil_status, occupation, address, phone, vaccination_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            // Set random vaccination status (0 or 1)
            $vaccination_status = rand(0, 1);

            $stmt->bind_param(
                "issssssssi",
                $user_id,
                $data['middle_name'],
                $data['suffix'],
                $data['gender'],
                $data['birth_date'],
                $data['civil_status'],
                $data['occupation'],
                $data['address'],
                $data['phone'],
                $vaccination_status
            );
            $stmt->execute();

            // ===== AUTO-GENERATE TEST DATA (only if in development mode) =====
            if (defined('GENERATE_TEST_DATA') && GENERATE_TEST_DATA === true) {
                //  $this->generateTestData($user_id, $data['first_name'], $data['last_name']);//
            }

            // Generate OTP for email verification
            $otp = $this->generateOTP($user_id, $data['email'], 'registration');
            $this->sendOTPEmail($data['email'], $otp, $data['first_name']);

            return ['success' => true, 'message' => 'Registration successful. Please check your email for OTP.', 'user_id' => $user_id];
        }

        return ['success' => false, 'message' => 'Registration failed'];
    }

    // ===== NEW FUNCTION: Auto-generate test data for new residents =====
    private function generateTestData($user_id, $first_name, $last_name)
    {

        // 1. GENERATE CERTIFICATE REQUESTS (2-4 requests)
        $cert_types = ['Barangay Clearance', 'Certificate of Indigency', 'Barangay ID', 'Residency Certificate', 'Local Employment', 'First-Time Job Seeker'];
        $statuses = ['pending', 'approved', 'released', 'rejected'];

        $num_requests = rand(2, 4);
        for ($i = 0; $i < $num_requests; $i++) {
            $type = $cert_types[array_rand($cert_types)];
            $status = $statuses[array_rand($statuses)];

            // Random date within last 30 days
            $days_ago = rand(1, 30);
            $date = date('Y-m-d H:i:s', strtotime("-$days_ago days"));

            $purpose = "Sample request for $type";

            $this->conn->query("
                INSERT INTO certificate_requests 
                (user_id, certificate_type, purpose, status, request_date, created_at) 
                VALUES 
                ($user_id, '$type', '$purpose', '$status', '$date', '$date')
            ");
        }

        // 2. GENERATE INCIDENT REPORTS (1-3 incidents)
        $incident_types = ['Baradong Kanal', 'Sirang Ilaw sa Poste', 'Ligaw na Aso', 'Basura sa Kalsada', 'Ingay ng Kapitbahayan', 'Sirang Tubig'];
        $incident_statuses = ['pending', 'investigating', 'resolved', 'dismissed'];

        $num_incidents = rand(1, 3);
        for ($i = 0; $i < $num_incidents; $i++) {
            $type = $incident_types[array_rand($incident_types)];
            $status = $incident_statuses[array_rand($incident_statuses)];

            $days_ago = rand(1, 30);
            $date = date('Y-m-d H:i:s', strtotime("-$days_ago days"));

            $location = "Phase " . rand(1, 5) . ", Barangay San Roque";
            $description = "Sample incident report: $type reported by resident.";

            $this->conn->query("
                INSERT INTO incident_reports 
                (complainant_id, incident_type, location, description, status, created_at, updated_at) 
                VALUES 
                ($user_id, '$type', '$location', '$description', '$status', '$date', '$date')
            ");
        }

        // 3. GENERATE SERVICE DISTRIBUTIONS (0-2 each)
        // Medicine Distribution
        $medicines = ['Paracetamol', 'Amoxicillin', 'Bioflu', 'Neozep', 'Vitamin C', 'Ibuprofen'];
        $num_medicine = rand(0, 2);
        for ($i = 0; $i < $num_medicine; $i++) {
            $medicine = $medicines[array_rand($medicines)];
            $quantity = rand(1, 5);
            $days_ago = rand(1, 60);
            $date = date('Y-m-d H:i:s', strtotime("-$days_ago days"));

            $this->conn->query("
                INSERT INTO medicine_distribution 
                (resident_id, medicine_name, quantity, distributed_at, created_at) 
                VALUES 
                ($user_id, '$medicine', $quantity, '$date', '$date')
            ");
        }

        // Relief Distribution
        $relief_types = ['Food Pack', 'Hygiene Kit', 'Rice Pack', 'Canned Goods', 'Noodles Pack'];
        $num_relief = rand(0, 2);
        for ($i = 0; $i < $num_relief; $i++) {
            $type = $relief_types[array_rand($relief_types)];
            $items = "Rice, Canned Goods, Noodles";
            $days_ago = rand(1, 60);
            $date = date('Y-m-d H:i:s', strtotime("-$days_ago days"));

            $this->conn->query("
                INSERT INTO relief_distribution 
                (resident_id, package_type, items, distributed_at, created_at) 
                VALUES 
                ($user_id, '$type', '$items', '$date', '$date')
            ");
        }

        // Cash Assistance
        $amounts = [500, 1000, 1500, 2000, 3000];
        $purposes = ['Medical', 'Financial', 'Educational', 'Emergency'];
        $num_cash = rand(0, 2);
        for ($i = 0; $i < $num_cash; $i++) {
            $amount = $amounts[array_rand($amounts)];
            $purpose = $purposes[array_rand($purposes)] . " Assistance";
            $days_ago = rand(1, 60);
            $date = date('Y-m-d H:i:s', strtotime("-$days_ago days"));

            $this->conn->query("
                INSERT INTO cash_assistance 
                (resident_id, amount, purpose, distributed_at, created_at) 
                VALUES 
                ($user_id, $amount, '$purpose', '$date', '$date')
            ");
        }

        error_log("✅ Test data generated for resident ID: $user_id ($first_name $last_name)");
    }

    // Login - Send OTP
    public function sendLoginOTP($email)
    {
        // Check if user exists and get role
        $stmt = $this->conn->prepare("SELECT id, first_name, last_name, role FROM users WHERE email = ? AND status = 'active'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();

            // Generate OTP
            $otp = $this->generateOTP($user['id'], $email, 'login');
            $this->sendOTPEmail($email, $otp, $user['first_name']);

            return ['success' => true, 'message' => 'OTP sent to your email', 'user_id' => $user['id'], 'role' => $user['role']];
        }

        return ['success' => false, 'message' => 'Email not found or account not active'];
    }

    // Verify Login OTP and create session
    public function verifyLoginOTP($email, $otp)
    {
        $user_id = $this->verifyOTP($email, $otp, 'login');

        if ($user_id) {
            // Get user details
            $stmt = $this->conn->prepare("SELECT id, email, first_name, last_name, role, last_login FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            // Start session only if not already started
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_role'] = $user['role'];

            // ✅ I-UPDATE ANG LAST LOGIN TIMESTAMP
            $update = $this->conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $update->bind_param("i", $user_id);
            $update->execute();

            return ['success' => true, 'role' => $user['role']];
        }

        return ['success' => false, 'message' => 'Invalid or expired OTP'];
    }
}
?>